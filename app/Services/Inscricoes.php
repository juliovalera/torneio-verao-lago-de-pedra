<?php
declare(strict_types=1);

final class Inscricoes
{
    public function __construct(private PDO $db) {}

    private function sql(string $sql, array $args = []): PDOStatement
    {
        $s = $this->db->prepare($sql);
        $s->execute($args);
        return $s;
    }

    public function competicoes(): array
    {
        return $this->sql('SELECT * FROM competicoes ORDER BY destaque DESC,id DESC')->fetchAll();
    }

    public function evento(int $id): array
    {
        return $this->sql('SELECT * FROM competicoes WHERE id=?', [$id])->fetch()
            ?: throw new DomainException('Competição inexistente.');
    }

    public static function aberto(array $evento): bool
    {
        return date('Y-m-d\TH:i') <= $evento['prazo'];
    }

    // A posição é derivada da ordem original. Ampliar vagas jamais confirma automaticamente.
    public function listas(array $evento, bool $admin = false): array
    {
        $listas = ['confirmada'=>[], 'pendente'=>[], 'espera'=>[], 'revisao'=>[], 'cancelada'=>[]];
        $campos = $admin ? '*' : 'id,apelido,estado';
        $rows = $this->sql("SELECT $campos FROM inscricoes WHERE competicao_id=? ORDER BY id", [$evento['id']]);
        foreach ($rows as $row) {
            $listas[$row['estado']][$row['id']] = $row;
        }
        $livres = $evento['limite'] - count($listas['confirmada']);
        $listas['espera'] = array_slice($listas['pendente'], $livres, null, true);
        $listas['pendente'] = array_slice($listas['pendente'], 0, $livres, true);
        return $listas;
    }

    private function texto(array $dados, string $campo, int $max): string
    {
        $valor = trim($dados[$campo] ?? '');
        if (!preg_match("/^[\p{L}\p{N}][\p{L}\p{M}\p{N} .’'()\-]{0,".($max-1)."}$/uD", $valor)) {
            throw new DomainException("Confira o campo $campo (até $max caracteres).");
        }
        return $valor;
    }

    private function configurar(int $id, array $dados, bool $novo): int
    {
        $nome = $this->texto($dados,'nome',100);
        $limite = $dados['limite'];
        $prazo = $dados['prazo'];
        if (strlen($prazo) !== 16 || str_contains($prazo, chr(0))) throw new DomainException('Prazo inválido.');
        $data = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $prazo);
        if (!$data || $data->format('Y-m-d\TH:i') !== $prazo || !in_array($limite,['16','20'],true)) {
            throw new DomainException('Verifique o prazo e o número de vagas.');
        }
        if ($this->sql('SELECT id FROM competicoes WHERE nome=? AND id<>?', [$nome,$novo ? 0 : $id])->fetch()) {
            throw new DomainException('Já existe uma competição com esse nome.');
        }
        if ($novo) {
            $this->sql('INSERT INTO competicoes(nome,limite,prazo) VALUES(?,?,?)', [$nome,$limite,$prazo]);
            return (int)$this->db->lastInsertId();
        }
        if (count($this->listas($this->evento($id))['confirmada']) > (int)$limite) {
            throw new DomainException('Há mais confirmações que vagas.');
        }
        $this->sql('UPDATE competicoes SET nome=?, limite=?, prazo=? WHERE id=?', [$nome,$limite,$prazo,$id]);
        return $id;
    }

    public function validarCadastro(array $dados): array
    {
        $nome = $this->texto($dados,'nome',100);
        $apelido = $this->texto($dados,'apelido',40);
        $cidade = $this->texto($dados,'cidade',80);
        if (!preg_match('/\p{L}/u',$apelido) || preg_match_all('/\p{N}/u',$apelido) >= 7) {
            throw new DomainException('Use um apelido com letras e sem telefone.');
        }
        $numero = preg_replace('/[ ().-]/','',$dados['whatsapp']);
        if (!preg_match('/^(?:\+?55)?([1-9][0-9]9[0-9]{8})$/D',$numero,$m)) {
            throw new DomainException('Informe o WhatsApp com DDD e nove dígitos.');
        }
        return ['nome'=>$nome,'apelido'=>$apelido,'whatsapp'=>$m[1],'cidade'=>$cidade];
    }

    public static function normalizar(string $texto): string
    {
        $mapa=['a'=>'áàâãäÁÀÂÃÄ','e'=>'éèêëÉÈÊË','i'=>'íìîïÍÌÎÏ','o'=>'óòôõöÓÒÔÕÖ','u'=>'úùûüÚÙÛÜ','c'=>'çÇ','n'=>'ñÑ'];
        foreach ($mapa as $letra=>$grupo) $texto=preg_replace('/['.$grupo.']/u',$letra,$texto);
        return strtolower(preg_replace('/ +/', ' ', preg_replace('/\p{M}/u','',trim($texto))));
    }

    private static function identidade(array $row): array
    {
        return [self::normalizar($row['nome']),self::normalizar($row['apelido']),$row['whatsapp']];
    }

    private static function comparar(array $a,array $b): string
    {
        $nome=$a[0]===$b[0];
        $apelido=$a[1]===$b[1];
        // Um responsável pode cadastrar vários jogadores, inclusive com o mesmo apelido.
        if ($a[2]===$b[2]) return $nome ? 'Nome e WhatsApp iguais' : 'WhatsApp compartilhado';
        if ($nome && $apelido) return 'Nome e apelido iguais';
        return $apelido ? 'Apenas apelido igual' : '';
    }

    private function situacao(int $id,array $dados,int $exceto=0): string
    {
        $chave=self::identidade($dados);
        $estado='pendente';
        $rows=$this->sql("SELECT nome,apelido,whatsapp FROM inscricoes WHERE competicao_id=? AND estado<>'cancelada' AND id<>?",[$id,$exceto]);
        foreach ($rows as $row) {
            $motivo=self::comparar($chave,self::identidade($row));
            if ($motivo==='Nome e WhatsApp iguais') {
                throw new DomainException('Pode já existir uma inscrição para este participante. Confira os dados ou fale com a organização antes de reenviar.');
            }
            if ($motivo!=='' && $motivo!=='Apenas apelido igual') $estado='revisao';
        }
        return $estado;
    }

    public function duplicidades(int $id): array
    {
        // Decisões valem para o par até uma nova edição dos dados de identificação.
        $edicoes=$distintos=$pares=$indices=$chaves=$ativos=[];
        $historico=$this->sql("SELECT id,inscricao_id,acao FROM auditoria WHERE competicao_id=? AND
            (acao LIKE 'Distintos #%' OR acao LIKE '%Edição de inscrição%') ORDER BY id",[$id]);
        foreach ($historico as $linha) {
            $n=$linha['inscricao_id'];
            if (preg_match('/^Distintos #(\d+)$/',$linha['acao'],$m)) $distintos[$n.'-'.$m[1]]=$linha['id'];
            elseif (preg_match('/nome|apelido|WhatsApp/',$linha['acao'])) $edicoes[$n]=$linha['id'];
        }
        foreach ($this->sql("SELECT * FROM inscricoes WHERE competicao_id=? AND estado<>'cancelada' ORDER BY id",[$id]) as $row) {
            $n=$row['id'];
            $ativos[$n]=$row;
            $chaves[$n]=self::identidade($row);
            foreach (($indices[1][$chaves[$n][1]]??[])+($indices[2][$chaves[$n][2]]??[]) as $i) {
                $key=$i.'-'.$n;
                if (($distintos[$key]??0)>max($edicoes[$i]??0,$edicoes[$n]??0)) continue;
                $motivo=self::comparar($chaves[$i],$chaves[$n]);
                $versao=hash('sha256',serialize([$ativos[$i],$row]));
                $pares[$key]=['a'=>$ativos[$i],'b'=>$row,'motivo'=>$motivo,'versao'=>$versao];
            }
            foreach ([1,2] as $campo) $indices[$campo][$chaves[$n][$campo]][$n]=$n;
        }
        return $pares;
    }

    public static function emRevisao(array $pares,int $registro): bool
    {
        foreach ($pares as $par) {
            if ($par['motivo']!=='Apenas apelido igual' && in_array($registro,[$par['a']['id'],$par['b']['id']],true)) return true;
        }
        return false;
    }

    private function decidir(array $evento,string $acao,array $dados,int $admin): array
    {
        $id=$evento['id'];
        $pares=$this->duplicidades($id);
        $key=($dados['registro']??'').'-'.($dados['outro']??'');
        $par=$pares[$key]??null;
        if (!$par || !hash_equals($par['versao'],$dados['comparacao']??'')) {
            throw new DomainException('Comparação desatualizada. Confira as inscrições novamente.');
        }
        $a=$par['a']['id'];
        $b=$par['b']['id'];
        if ($acao==='cancelar_duplicada') {
            if ($par['b']['estado']==='confirmada') throw new DomainException('Revise o participante confirmado na lista de inscrições.');
            $this->sql("UPDATE inscricoes SET estado='cancelada' WHERE competicao_id=? AND id=?",[$id,$b]);
            return [$b,'Duplicada cancelada. Mantida #'.$a];
        }
        unset($pares[$key]);
        foreach ([$a,$b] as $n) {
            if ($par['motivo']==='Apenas apelido igual') continue;
            if (self::aberto($evento) && !self::emRevisao($pares,$n)
                && $this->sql("UPDATE inscricoes SET estado='pendente' WHERE competicao_id=? AND id=? AND estado='revisao'",[$id,$n])->rowCount()) {
                $this->sql("INSERT INTO auditoria(usuario_id,acao,competicao_id,inscricao_id) VALUES(?,'liberar',?,?)",[$admin,$id,$n]);
            }
        }
        return [$a,'Distintos #'.$b];
    }

    private function cadastrar(int $id,array $dados): int
    {
        ['nome'=>$nome,'apelido'=>$apelido,'whatsapp'=>$numero,'cidade'=>$cidade]=$this->validarCadastro($dados);
        $estado=$this->situacao($id,compact('nome','apelido')+['whatsapp'=>$numero]);
        $this->sql('INSERT INTO inscricoes(competicao_id,nome,apelido,whatsapp,cidade,estado) VALUES(?,?,?,?,?,?)',
            [$id,$nome,$apelido,$numero,$cidade,$estado]);
        return (int)$this->db->lastInsertId();
    }

    private function editar(int $id, array $dados): array
    {
        $registro = filter_var($dados['registro'] ?? '', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        if (!$registro) throw new DomainException('Inscrição inválida.');
        $atual = $this->sql('SELECT nome,apelido,whatsapp,cidade,estado FROM inscricoes WHERE competicao_id=? AND id=?',
            [$id,$registro])->fetch();
        if (!$atual) throw new DomainException('Inscrição inexistente nesta competição.');
        $novo = $this->validarCadastro($dados);
        $alterados = array_keys(array_diff_assoc($novo,$atual));
        if (!$alterados) throw new DomainException('Nenhum dado foi alterado.');
        if ($atual['estado']!=='cancelada' && (self::normalizar($novo['nome'])!==self::normalizar($atual['nome']) || $novo['whatsapp']!==$atual['whatsapp'])) {
            $this->situacao($id,$novo,$registro);
        }
        $this->sql('UPDATE inscricoes SET nome=?, apelido=?, whatsapp=?, cidade=? WHERE competicao_id=? AND id=?',
            [$novo['nome'],$novo['apelido'],$novo['whatsapp'],$novo['cidade'],$id,$registro]);
        return [$registro,'Edição de inscrição ('.implode(', ',str_replace('whatsapp','WhatsApp',$alterados)).')'];
    }

    public function executar(int $id, string $acao, array $dados, ?int $admin, string $origem=''): int
    {
        // Serializa decisões sobre vagas e duplicidade antes da primeira leitura.
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $evento = $this->evento($id);
            if (!$admin && ($acao !== 'inscrever' || !$evento['destaque'])) {
                throw new DomainException('Recarregue a página da competição.');
            }
            $registro = null;
            if ($acao === 'criar' || $acao === 'salvar') {
                $id = $this->configurar($id,$dados,$acao === 'criar');
            } elseif ($acao === 'editar_inscricao') {
                [$registro,$acao] = $this->editar($id,$dados);
            } elseif (in_array($acao,['distintos','cancelar_duplicada'],true)) {
                [$registro,$acao]=$this->decidir($evento,$acao,$dados,$admin);
            } elseif ($acao === 'destacar') {
                $this->sql('UPDATE competicoes SET destaque=0 WHERE destaque=1');
                $this->sql('UPDATE competicoes SET destaque=1 WHERE id=?',[$id]);
            } else {
                if ($acao !== 'cancelar' && !self::aberto($evento)) {
                    throw new DomainException('Prazo encerrado. A organização pode atualizar a data da competição.');
                }
                if ($acao === 'inscrever') {
                    $registro = $this->cadastrar($id,$dados);
                } else {
                    $registro = (int)($dados['registro'] ?? 0);
                    $listas = $this->listas($evento);
                    $estado = match (true) {
                        $acao === 'confirmar' && isset($listas['pendente'][$registro]) => 'confirmada',
                        $acao === 'liberar' && isset($listas['revisao'][$registro])
                            && !self::emRevisao($this->duplicidades($id),$registro) => 'pendente',
                        $acao === 'cancelar' && !isset($listas['cancelada'][$registro]) => 'cancelada',
                        default => throw new DomainException('Ação indisponível. Confira as vagas e a ordem da fila.')
                    };
                    if (!$this->sql('UPDATE inscricoes SET estado=? WHERE id=? AND competicao_id=?',[$estado,$registro,$id])->rowCount()) {
                        throw new DomainException('Inscrição inexistente nesta competição.');
                    }
                }
            }
            $this->sql('INSERT INTO auditoria(usuario_id,acao,competicao_id,inscricao_id) VALUES(?,?,?,?)',[$admin,$origem.$acao,$id,$registro]);
            $this->db->exec('COMMIT');
            return $id;
        } catch (Throwable $e) {
            $this->db->exec('ROLLBACK');
            throw $e;
        }
    }
}