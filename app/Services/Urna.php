<?php
declare(strict_types=1);

final class Urna
{
    private const PREFIXO='Urna · ';
    private const POTES=[
        ['Alexandre Bortolato','Rafa','Almeidense','Luís Enrico'],
        ['Leandrin','Branco','Tiago','Hugo'],
        ['Panone','Matheus Ambrosio','Mateus Adorno','Júlio'],
        ['Wellington','Giselle','Eldo','Ivinho'],
        ['Nelsinho','Alexandre Rodrigues','Mairon','Alexandre de Bebedouro']
    ];

    public function __construct(private PDO $db,private int $evento) {}

    private function sql(string $sql,array $params=[]): PDOStatement
    {
        $s=$this->db->prepare($sql);
        $s->execute([$this->evento,...$params]);
        return $s;
    }

    public function sugestoes(array $nomes): array
    {
        if ($this->evento!==1) return [];
        $potes=[];
        $nomes=array_map([Inscricoes::class,'normalizar'],$nomes);
        foreach (self::POTES as $i=>$pote) foreach ($pote as $nome) {
            $ids=array_keys($nomes,Inscricoes::normalizar($nome),true);
            if (count($ids)===1) $potes[$ids[0]]=$i+1;
        }
        return $potes;
    }

    // Cada operação grava uma versão completa com IDs, sem contatos nem resultados futuros.
    public function estado(): array
    {
        $nomes=$this->sql("SELECT id,apelido FROM inscricoes WHERE competicao_id=? AND estado='confirmada' ORDER BY id")->fetchAll(PDO::FETCH_KEY_PAIR);
        $limite=$this->sql('SELECT limite FROM competicoes WHERE id=?')->fetchColumn();
        $registro=$this->sql('SELECT id,acao FROM auditoria WHERE competicao_id=? AND acao LIKE ? ORDER BY id DESC LIMIT 1',[self::PREFIXO.'%'])->fetch();
        $estado=$registro ? json_decode(substr($registro['acao'],strlen(self::PREFIXO)),true,8,JSON_THROW_ON_ERROR) : [];
        $elenco=hash('sha256',serialize([$this->evento,$limite,array_keys($nomes)]));
        $alterado=$estado && $estado['elenco']!==$elenco;
        if ($alterado) $estado=[];
        $estado+=['elenco'=>$elenco,'modo'=>'preparo','potes'=>[],'ordem'=>[],'pausa'=>false];
        $estado['nomes']=$nomes;
        $estado['alterado']=$alterado;
        $estado['completo']=$limite===20 && count($nomes)===20;
        $estado['revisao']=hash('sha256',serialize([$elenco,$registro['id']??0,$nomes]));
        $estado['publicado']=(bool)$this->sql("SELECT 1 FROM sorteios WHERE competicao_id=? AND estado='publicado'")->fetchColumn();
        return $estado;
    }

    public static function resumo(string $acao): string
    {
        if (!str_starts_with($acao,self::PREFIXO)) return $acao;
        $s=json_decode(substr($acao,strlen(self::PREFIXO)),true);
        if (($s['passo']??'')==='recuperar') return 'Urna · Recuperado e oficializado · '.$s['recuperacao'];
        if (($s['passo']??'')==='oficializar') return 'Urna · Ensaio oficializado pela organização · 20/20';
        return 'Urna · '.$s['modo'].' · '.$s['passo'].' · '.count($s['ordem']).'/20';
    }

    public static function tela(array $s): array
    {
        $apelido=fn($id)=>$s['nomes'][$id];
        return ['modo'=>$s['modo'],'pausa'=>$s['pausa'],'revisao'=>$s['revisao'],
            'potes'=>array_map(fn($p)=>array_map($apelido,$p),$s['potes']),
            'ordem'=>array_map($apelido,$s['ordem'])];
    }

    private function potes(array $dados,array $nomes): array
    {
        $potes=array_fill(0,5,[]);
        if (count($dados)!==20) throw new DomainException('Confira os 20 confirmados.');
        foreach ($nomes as $id=>$nome) {
            $pote=$dados[$id]??null;
            if (!in_array($pote,['1','2','3','4','5'],true)) throw new DomainException('Selecione um pote para cada participante.');
            $potes[(int)$pote-1][]=$id;
        }
        foreach ($potes as $i=>$lista) {
            if (count($lista)!==4) throw new DomainException('O pote '.($i+1).' precisa ter exatamente quatro participantes.');
        }
        return $potes;
    }

    private static function conferirResultado(array $s): void
    {
        if (count($s['ordem'])!==20 || !array_is_list($s['ordem']) || !array_is_list($s['potes'])
            || count($s['potes'])!==5 || count(array_unique($s['ordem']))!==20) {
            throw new DomainException('São necessárias 20 retiradas distintas em cinco potes. Resultado preservado para conferência.');
        }
        foreach ($s['ordem'] as $i=>$id) {
            $pote=$s['potes'][intdiv($i,4)];
            if (!isset($s['nomes'][$id]) || !is_array($pote) || count($pote)!==4 || !in_array($id,$pote,true)) {
                throw new DomainException('Os participantes e potes não conferem com as retiradas. Resultado preservado para conferência.');
            }
        }
    }

    // A referência da captura só preenche a prévia quando os 20 apelidos são únicos e os potes coincidem.
    public function referencia(array $s): array
    {
        if ($this->evento!==1 || !$s['potes']) return [];
        $linhas=[
            ['Rafa','Luís Enrico','Almeidense','Alexandre Bortolato'],
            ['Hugo','Leandrin','Branco','Tiago'],
            ['Mateus Adorno','Matheus Ambrosio','Júlio','Panone'],
            ['Ivinho','Giselle','Eldo','Wellington'],
            ['Alexandre Rodrigues','Alexandre Teixeira','Nelsinho','Mairon']
        ];
        $nomes=array_map([Inscricoes::class,'normalizar'],$s['nomes']);
        $ordem=[];
        foreach ($linhas as $i=>$linha) foreach ($linha as $nome) {
            $ids=array_keys($nomes,Inscricoes::normalizar($nome),true);
            if (count($ids)!==1 || !in_array($ids[0],$s['potes'][$i],true)) return [];
            $ordem[]=$ids[0];
        }
        return $ordem;
    }

    public function ensaios(array $s): array
    {
        $lista=[];
        $rows=$this->sql("SELECT id,acao,criado_em FROM auditoria WHERE competicao_id=? AND acao LIKE ? AND inscricao_id IS NOT NULL ORDER BY id DESC",
            [self::PREFIXO.'%"passo":"retirar"%']);
        foreach ($rows as $row) {
            $antigo=json_decode(substr($row['acao'],strlen(self::PREFIXO)),true);
            if (($antigo['modo']??null)!=='ensaio' || ($antigo['elenco']??null)!==$s['elenco']
                || !is_array($antigo['ordem']??null) || count($antigo['ordem'])!==20) continue;
            $s['ordem']=$antigo['ordem'];
            try { self::conferirResultado($s); } catch (DomainException) { continue; }
            $lista[$row['id']]=['ordem'=>$s['ordem'],'data'=>date('d/m/Y H:i:s',strtotime($row['criado_em'].' UTC'))];
        }
        return $lista;
    }

    public function prever(array $s,string $origem,array $ordem): array
    {
        if ($s['modo']!=='preparo' || !$s['completo'] || $s['publicado'] || !$s['potes']) {
            throw new DomainException('A recuperação exige o modo Preparação com os cinco potes salvos e sem grupos publicados.');
        }
        if ($origem==='manual') {
            foreach ($ordem as $i=>$valor) {
                if ((!is_string($valor) && !is_int($valor)) || !preg_match('/^[1-9][0-9]*$/D',(string)$valor)) {
                    throw new DomainException('Selecione todos os participantes antes de conferir.');
                }
                $ordem[$i]=(int)$valor;
            }
        } else {
            $ordem=$this->ensaios($s)[$origem]['ordem']??throw new DomainException('Ensaio indisponível para estes participantes e potes.');
        }
        $s['ordem']=$ordem;
        self::conferirResultado($s);
        return ['origem'=>$origem,'ordem'=>$ordem,'revisao'=>$s['revisao']];
    }

    private function publicar(array $s,int $admin): void
    {
        $this->sql("UPDATE sorteios SET estado='arquivo' WHERE competicao_id=? AND estado='previa'");
        $metodo=!empty($s['ensaioOficializado'])?'Ensaio oficializado pela organização':'Ao vivo';
        if (isset($s['recuperacao'])) $metodo='Recuperação · '.$s['recuperacao'];
        $this->sql("INSERT INTO sorteios(competicao_id,usuario_id,metodo,estado) VALUES(?,?,?,'publicado')",[$admin,$metodo]);
        $versao=(int)$this->db->lastInsertId();
        $ranking=(new Sorteio($this->db,$this->evento))->ranking();
        foreach ($s['ordem'] as $i=>$id) {
            $this->sql('INSERT INTO sorteio_itens VALUES(?,?,?,?,?,?)',[$versao,$i%4+1,intdiv($i,4)+1,$id,$ranking[$id]['posicao']]);
        }
    }

    public function executar(int $admin,string $passo,string $revisao,array $dados=[],string $confirmacao=''): void
    {
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $s=$this->estado();
            if (!hash_equals($s['revisao'],$revisao)) throw new DomainException('A tela foi atualizada. Confira o último resultado antes de prosseguir.');
            if (!$s['completo'] || $s['publicado']) throw new DomainException('A urna requer 20 confirmados e nenhum grupo publicado.');
            $modo=$s['modo'];
            $n=count($s['ordem']);
            $ativo=in_array($modo,['ensaio','oficial'],true);
            $retirado=null;
            if ($passo==='recuperar') {
                if ($confirmacao!=='RECUPERAR') throw new DomainException('Digite RECUPERAR em letras maiúsculas para oficializar os grupos conferidos.');
                if (($dados['revisao']??null)!==$s['revisao']) throw new DomainException('Confira novamente a prévia.');
                $validada=$this->prever($s,$dados['origem'],$dados['ordem']);
                if ($validada['ordem']!==$dados['ordem']) throw new DomainException('O histórico mudou. Confira novamente a prévia.');
                $s['ordem']=$validada['ordem'];
                $s['recuperacao']=$dados['origem']==='manual'?'Reconstrução manual':'Ensaio #'.$dados['origem'];
                $s['modo']='oficial';
            } elseif ($passo==='preparar' && $modo==='preparo') {
                $s['potes']=$this->potes($dados,$s['nomes']);
            } elseif ($passo==='classico' && $modo==='preparo' && $s['potes']) {
                $s['potes']=[];
            } elseif ($passo==='ensaio' && $modo==='preparo' && $s['potes']) {
                $s['modo']='ensaio';
            } elseif ($passo==='oficializar' && $modo==='ensaio' && $n===20 && !$s['pausa']) {
                if ($confirmacao!=='OFICIALIZAR') throw new DomainException('Digite OFICIALIZAR em letras maiúsculas. O ensaio continua salvo.');
                self::conferirResultado($s);
                $s['modo']='oficial';
                $s['ensaioOficializado']=true;
            } elseif ($passo==='descartar' && $modo==='ensaio') {
                if ($n===20 && $confirmacao!=='DESCARTAR') throw new DomainException('Ensaio completo preservado. Para mantê-lo, escolha Oficializar este sorteio.');
                $s['modo']='preparo';
                $s['ordem']=[];
                $s['pausa']=false;
            } elseif ($passo==='oficial' && $modo==='preparo' && $s['potes'] && $confirmacao==='INICIAR') {
                $s['modo']='oficial';
            } elseif ($passo==='retirar' && $ativo && !$s['pausa'] && $n<20) {
                $restantes=array_values(array_diff($s['potes'][intdiv($n,4)],$s['ordem']));
                $retirado=$restantes[random_int(0,count($restantes)-1)];
                $s['ordem'][]=$retirado;
            } elseif ($passo==='pausa' && $ativo && $n<20) {
                $s['pausa']=!$s['pausa'];
            } elseif ($passo==='publicar' && $modo==='oficial' && $n===20 && $confirmacao==='PUBLICAR') {
                self::conferirResultado($s);
                $this->publicar($s,$admin);
                $s['modo']='publicado';
            } else {
                throw new DomainException('Operação indisponível. Confira a etapa e a confirmação solicitada.');
            }
            $s['passo']=$passo;
            unset($s['nomes'],$s['revisao'],$s['alterado'],$s['completo'],$s['publicado']);
            $this->sql('INSERT INTO auditoria(competicao_id,usuario_id,acao,inscricao_id) VALUES(?,?,?,?)',
                [$admin,self::PREFIXO.json_encode($s,JSON_THROW_ON_ERROR),$retirado]);
            $this->db->exec('COMMIT');
        } catch (Throwable $e) {
            $this->db->exec('ROLLBACK');
            throw $e;
        }
    }
}