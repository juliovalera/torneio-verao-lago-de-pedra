<?php
declare(strict_types=1);

final class Sorteio
{
    public function __construct(private PDO $db, private int $evento) {}

    private function sql(string $sql, array $params=[]): PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$this->evento, ...$params]);
        return $stmt;
    }

    public function ranking(): array
    {
        return $this->sql("SELECT i.id,i.apelido,r.posicao FROM inscricoes i
            LEFT JOIN ranking_anterior r ON r.competicao_id=i.competicao_id AND r.inscricao_id=i.id
            WHERE i.competicao_id=? AND i.estado='confirmada'
            ORDER BY r.posicao IS NULL,r.posicao,i.id")->fetchAll(PDO::FETCH_UNIQUE);
    }

    public function historico(): array
    {
        return $this->sql('SELECT * FROM sorteios WHERE competicao_id=? ORDER BY id DESC')->fetchAll();
    }

    public function grupos(string $estado, int $versao=0): array
    {
        $rows = $this->sql('SELECT s.id, t.grupo,t.pote,t.inscricao_id,t.posicao,i.apelido
            FROM sorteios s JOIN sorteio_itens t ON t.sorteio_id=s.id
            JOIN inscricoes i ON i.id=t.inscricao_id
            WHERE s.competicao_id=? AND s.estado=? AND (CAST(? AS INTEGER)=0 OR s.id=?)
            ORDER BY t.grupo,t.pote',[$estado,$versao,$versao]);
        $result = [];
        foreach ($rows as $row) $result[$row['grupo']][$row['pote']] = $row;
        return $result;
    }

    private function importar(string $csv, array $ranking): void
    {
        if (strlen($csv)>262144 || !preg_match('//u',$csv)) throw new DomainException('Use CSV UTF-8 de até 256 KiB.');
        $lines = preg_split('/\R/u', trim(preg_replace('/^\xEF\xBB\xBF/','',$csv)));
        $header = strtolower(trim(array_shift($lines)));
        $sep = str_contains($header,';') ? ';' : ',';
        if (str_getcsv($header,$sep,'"','') !== ['posicao','inscricao']) {
            throw new DomainException('O cabeçalho deve ser posicao;inscricao.');
        }
        $positions = $ids = [];
        foreach ($lines as $index=>$line) {
            if (trim($line)==='') continue;
            $fields = array_map('trim',str_getcsv($line,$sep,'"',''));
            $pos = filter_var($fields[0] ?? '',FILTER_VALIDATE_INT);
            $id = filter_var($fields[1] ?? '',FILTER_VALIDATE_INT);
            if (count($fields)!==2 || $pos<1 || !isset($ranking[$id]) || isset($positions[$pos]) || isset($ids[$id])) {
                throw new DomainException('Linha '.($index+2).' inválida. Confira posição e número da inscrição confirmada, sem repetições.');
            }
            $positions[$pos]=$id;
            $ids[$id]=true;
        }
        if (!$positions) throw new DomainException('O arquivo não tem colocações.');
        $this->sql('DELETE FROM ranking_anterior WHERE competicao_id=?');
        foreach ($positions as $pos=>$id) {
            $this->sql('INSERT INTO ranking_anterior VALUES(?,?,?)',[$id,$pos]);
        }
        $this->arquivar('previa');
    }

    private function arquivar(string $estado): void
    {
        $this->sql("UPDATE sorteios SET estado='arquivo' WHERE competicao_id=? AND estado=?",[$estado]);
    }

    private static function misturar(array $ids): array
    {
        for ($i=count($ids)-1;$i>0;$i--) {
            $j=random_int(0,$i);
            [$ids[$i],$ids[$j]]=[$ids[$j],$ids[$i]];
        }
        return $ids;
    }

    private function gerar(array $ranking, array $anterior, ?array $manual, int $usuario): void
    {
        $ordenados = array_keys(array_filter($ranking,fn($r)=>$r['posicao'] !== null));
        if (count($ordenados)<4) throw new DomainException('Informe pelo menos quatro classificados para definir os cabeças de chave.');
        $semRanking = array_values(array_diff(array_keys($ranking),$ordenados));
        $potes = array_chunk([...$ordenados,...self::misturar($semRanking)],4);
        $this->arquivar('previa');
        $this->sql("INSERT INTO sorteios(competicao_id,usuario_id,metodo,estado) VALUES(?,?,?,'previa')",
            [$usuario,$manual===null?'Automático':'Manual']);
        $versao = (int)$this->db->lastInsertId();
        foreach ($potes as $index=>$ids) {
            $pote = $index+1;
            if ($manual !== null) {
                $ids = [];
                foreach ($anterior as $grupo=>$itens) {
                    $jogador = $itens[$pote]['inscricao_id'];
                    $destino = $pote===1 ? $grupo : filter_var($manual[$jogador] ?? '',FILTER_VALIDATE_INT);
                    if ($destino<1 || $destino>4 || isset($ids[$destino-1])) {
                        throw new DomainException("Pote $pote inválido. Escolha um grupo diferente para cada jogador.");
                    }
                    $ids[$destino-1]=$jogador;
                }
            } elseif ($pote>1) {
                $ids=self::misturar($ids);
            }
            foreach ($ids as $g=>$id) {
                $this->sql('INSERT INTO sorteio_itens VALUES(?,?,?,?,?,?)',[$versao,$g+1,$pote,$id,$ranking[$id]['posicao']]);
            }
        }
    }

    public function executar(string $acao, int $usuario, int $versao=0, array $manual=[], string $csv=''): void
    {
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $urna=(new Urna($this->db,$this->evento))->estado();
            if (in_array($urna['modo'],['oficial','publicado','ensaio'],true) || $urna['potes']) {
                throw new DomainException('Esta competição usa a Central de Sorteio ao Vivo. Abra a central para continuar.');
            }
            $ranking=$this->ranking();
            if ($acao==='ranking') {
                $this->importar($csv,$ranking);
            } else {
                $limite=$this->sql('SELECT limite FROM competicoes WHERE id=?')->fetchColumn();
                if (count($ranking)!==$limite) throw new DomainException('Complete as confirmações antes do sorteio.');
                $previa=$this->grupos('previa');
                if ($acao!=='sortear' && (!$previa || $previa[1][1]['id']!==$versao)) {
                    throw new DomainException('Prévia desatualizada. Reabra a competição antes de continuar.');
                }
                if ($acao==='publicar') {
                    $this->arquivar('publicado');
                    $this->sql("UPDATE sorteios SET estado='publicado' WHERE competicao_id=? AND id=?",[$versao]);
                } elseif (in_array($acao,['sortear','ajustar'],true)) {
                    $this->gerar($ranking,$previa,$acao==='ajustar'?$manual:null,$usuario);
                } else {
                    throw new DomainException('Operação inválida.');
                }
            }
            $this->sql('INSERT INTO auditoria(competicao_id,usuario_id,acao) VALUES(?,?,?)',[$usuario,$acao]);
            $this->db->exec('COMMIT');
        } catch (Throwable $e) {
            $this->db->exec('ROLLBACK');
            throw $e;
        }
    }
}