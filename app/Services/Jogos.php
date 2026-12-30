<?php
declare(strict_types=1);

final class Jogos
{
    public function __construct(private PDO $db, private int $evento) {}

    private function sql(string $sql, array $args=[]): PDOStatement
    {
        $s=$this->db->prepare($sql);
        $s->execute($args);
        return $s;
    }

    public function dados(int $versao): array
    {
        $agenda=$this->sql("SELECT a.* FROM agendas a JOIN sorteios s ON s.id=a.sorteio_id
            WHERE s.competicao_id=? AND s.estado='publicado' AND s.id=?",[$this->evento,$versao])->fetch();
        if (!$agenda) return [null,[]];
        $jogos=$this->sql('SELECT * FROM partidas WHERE sorteio_id=? ORDER BY horario,campo',[$versao])->fetchAll();
        return [$agenda,$jogos];
    }

    public static function gerar(array $grupos): array
    {
        $rodadas=[];
        foreach ($grupos as $grupo=>$itens) {
            $fila=array_column($itens,'inscricao_id');
            if (count($fila)%2) $fila[]=null;
            $n=count($fila);
            for ($r=1;$r<$n;$r++) {
                for ($i=0;$i<$n/2;$i++) {
                    $a=$fila[$i];
                    $b=$fila[$n-1-$i];
                    if ($a && $b) $rodadas[$r][]=['grupo'=>$grupo,'rodada'=>$r,'a'=>$a,'b'=>$b,'ga'=>null,'gb'=>null];
                }
                $ultimo=array_pop($fila);
                array_splice($fila,1,0,[$ultimo]);
            }
        }
        return array_merge(...array_values($rodadas));
    }

    private static function numero(string $valor,int $min,int $max): int
    {
        if (!preg_match('/^[0-9]{1,4}$/D',$valor) || (int)$valor<$min || (int)$valor>$max) {
            throw new DomainException("Informe valores inteiros de $min a $max.");
        }
        return (int)$valor;
    }

    private static function instante(string $valor): int
    {
        $d=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',str_replace(chr(0),'',$valor));
        if (!$d || $d->format('Y-m-d\TH:i')!==$valor) throw new DomainException('Confira a data e a hora.');
        return $d->getTimestamp();
    }

    public static function ativos(array $cfg): array
    {
        $campos=range(1,$cfg['campos']);
        if ($cfg['inativos']!=='') {
            foreach (explode(',',$cfg['inativos']) as $v) {
                $campos=array_diff($campos,[self::numero(trim($v),1,$cfg['campos'])]);
            }
        }
        if (!$campos) throw new DomainException('Mantenha pelo menos um campo ativo.');
        return array_values($campos);
    }

    private static function cabe(array $j, array $outros, array $cfg): bool
    {
        foreach ($outros as $outro) {
            $min=abs($j['horario']-$outro['horario'])/60;
            if ($min<$cfg['bloco'] && $outro['campo']===$j['campo']) return false;
            if ($min<$cfg['bloco']+$cfg['descanso'] && array_intersect([$j['a'],$j['b']],[$outro['a'],$outro['b']])) return false;
        }
        return true;
    }

    private static function pausa(array $d,int $inicio): array
    {
        $de=trim($d['almoco']??'');
        $ate=trim($d['retorno']??'');
        if ($de==='' && $ate==='') return [null,null];
        if ($de==='' || $ate==='') throw new DomainException('Preencha o início do almoço e o retorno.');
        $dia=date('Y-m-d\T',$inicio);
        $a=self::instante($dia.$de);
        $b=self::instante($dia.$ate);
        if ($b<=$a) throw new DomainException('O retorno deve ser após o início do almoço, no mesmo dia.');
        return [$a,$b];
    }

    private static function emPausa(int $hora,array $cfg): bool
    {
        return isset($cfg['almoco']) && $hora<$cfg['retorno'] && $hora+60*$cfg['bloco']>$cfg['almoco'];
    }

    private static function dia(array $j,array $cfg): void
    {
        if (self::emPausa($j['horario'],$cfg)) throw new DomainException('O bloco desta partida coincide com o almoço.');
        $dia=date('Y-m-d',$cfg['inicio']);
        if (date('Y-m-d',$j['horario'])!==$dia || date('Y-m-d',$j['horario']+60*$cfg['bloco']-1)!==$dia) {
            throw new DomainException('A programação ultrapassa o dia do evento. Ajuste horários ou campos.');
        }
    }

    public static function programar(array $jogos, array $cfg): array
    {
        $ativos=self::ativos($cfg);
        $prontos=$fila=[];
        foreach ($jogos as $j) {
            if ($j['ga']!==null) {
                self::dia($j,$cfg);
                $prontos[]=$j;
            } else $fila[]=$j;
        }
        usort($fila,fn($a,$b)=>[$a['rodada'],$a['grupo']]<=>[$b['rodada'],$b['grupo']]);
        $primeiro=$prontos ? max($cfg['inicio'],max(array_column($prontos,'horario'))+60*$cfg['bloco']) : $cfg['inicio'];
        for ($hora=$primeiro;$fila;$hora+=$cfg['bloco']*60) {
            if (self::emPausa($hora,$cfg)) $hora=$cfg['retorno'];
            self::dia(['horario'=>$hora],$cfg);
            foreach ($ativos as $campo) {
                foreach ($fila as $i=>$j) {
                    $j['horario']=$hora;
                    $j['campo']=$campo;
                    if (!self::cabe($j,$prontos,$cfg)) continue;
                    $prontos[]=$j;
                    unset($fila[$i]);
                    break;
                }
            }
        }
        return $prontos;
    }

    public function chaves(int $v): array
    {
        $rows=$this->sql("SELECT e.* FROM eliminatorias e JOIN sorteios s ON s.id=e.sorteio_id
            WHERE s.competicao_id=? AND s.estado='publicado' AND e.sorteio_id=? ORDER BY e.grupo",[$this->evento,$v])->fetchAll();
        return array_column($rows,null,'grupo');
    }

    private function agendarChaves(int $v,array $cfg,array $jogos,array $chaves): void
    {
        foreach (MataMata::programar($cfg,$jogos,$chaves) as $j) {
            if ($j['ga']!==null) continue;
            $this->sql('INSERT INTO eliminatorias(sorteio_id,grupo,a,b,horario,campo) VALUES(?,?,?,?,?,?)
                ON CONFLICT(sorteio_id,grupo) DO UPDATE SET horario=excluded.horario,campo=excluded.campo',
                [$v,$j['grupo'],$j['a'],$j['b'],$j['horario'],$j['campo']]);
        }
    }

    private function eliminatoria(array $d,int $v,int $usuario,array $grupos,array $cfg,array $jogos,array $chaves): void
    {
        if ($cfg['homologada']) throw new DomainException('Classificação já homologada.');
        if ($d['acao']==='eliminatoria') {
            $n=self::numero($d['partida'],5,12);
            if (!isset($chaves[$n]) || MataMata::fase($n)!==MataMata::fase(max(array_keys($chaves)))) {
                throw new DomainException('Apenas a fase em andamento permite alterações.');
            }
            $a=self::numero($d['ga'],0,999);
            $b=self::numero($d['gb'],0,999);
            $pa=$pb=null;
            if ($d['pa']!=='' || $d['pb']!=='') {
                if ($a!==$b) throw new DomainException('Prorrogação só é válida com empate no tempo normal.');
                $pa=self::numero($d['pa'],0,999);
                $pb=self::numero($d['pb'],0,999);
            }
            $this->sql('UPDATE eliminatorias SET ga=?,gb=?,pa=?,pb=? WHERE sorteio_id=? AND grupo=?',[$a,$b,$pa,$pb,$v,$n]);
            $this->sql('INSERT INTO historico_eliminatorias(sorteio_id,grupo,usuario_id,ga,gb,pa,pb) VALUES(?,?,?,?,?,?,?)',
                [$v,$n,$usuario,$a,$b,$pa,$pb]);
            return;
        }
        $pares=MataMata::proxima($grupos,$jogos,$chaves);
        if ($d['acao']==='homologar' && !$pares) {
            $this->sql('UPDATE agendas SET homologada=1 WHERE sorteio_id=?',[$v]);
            return;
        }
        if ($d['acao']!=='avancar' || !$pares || (string)array_key_first($pares)!==$d['fase'] || $d['formato']!=='unico') {
            throw new DomainException('Confirme os confrontos em jogo único.');
        }
        foreach ($pares as $n=>[$a,$b]) {
            $chaves[$n]=['grupo'=>$n,'a'=>$a,'b'=>$b,'ga'=>null,'gb'=>null];
        }
        $this->agendarChaves($v,$cfg,$jogos,$chaves);
    }

    public function executar(array $d,int $usuario,string $origem=''): void
    {
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $grupos=(new Sorteio($this->db,$this->evento))->grupos('publicado');
            $v=$grupos[1][1]['id'] ?? null;
            if (!$v || (string)$v!==$d['versao']) throw new DomainException('Confira os grupos publicados.');
            [$cfg,$jogos]=$this->dados($v);
            $rev=$cfg['revisao'] ?? 0;
            if ((string)$rev!==$d['revisao']) throw new DomainException('Tabela alterada. Recarregue a página.');
            $acao=$d['acao'];
            $chaves=$this->chaves($v);
            if (in_array($acao,['avancar','eliminatoria','homologar'],true)) {
                if (!$cfg) throw new DomainException('Programe os jogos primeiro.');
                $this->eliminatoria($d,$v,$usuario,$grupos,$cfg,$jogos,$chaves);
                $this->sql('UPDATE agendas SET revisao=revisao+1 WHERE sorteio_id=?',[$v]);
            } elseif ($acao==='programar') {
                if (!empty($cfg['homologada'])) throw new DomainException('Torneio encerrado.');
                if ($d['formato']!=='unico') throw new DomainException('Confirme o formato da fase de grupos.');
                $nova=['inicio'=>self::instante($d['inicio']),'campos'=>self::numero($d['campos'],1,99),
                    'inativos'=>trim($d['inativos']),'bloco'=>self::numero($d['bloco'],21,180),
                    'descanso'=>self::numero($d['descanso'],0,240)];
                [$nova['almoco'],$nova['retorno']]=self::pausa($d,$nova['inicio']);
                $planejados=self::programar($jogos ?: self::gerar($grupos),$nova);
                $this->sql('INSERT INTO agendas(sorteio_id,inicio,campos,inativos,bloco,descanso,almoco,retorno,revisao) VALUES(?,?,?,?,?,?,?,?,?) ON CONFLICT(sorteio_id) DO UPDATE SET
                    inicio=excluded.inicio,campos=excluded.campos,inativos=excluded.inativos,bloco=excluded.bloco,
                    descanso=excluded.descanso,almoco=excluded.almoco,retorno=excluded.retorno,revisao=excluded.revisao',[$v,...array_values($nova),$rev+1]);
                foreach ($planejados as $j) {
                    if ($j['ga']!==null) continue;
                    $this->sql('INSERT INTO partidas(sorteio_id,grupo,rodada,a,b,campo,horario) VALUES(?,?,?,?,?,?,?)
                        ON CONFLICT(sorteio_id,a,b) DO UPDATE SET campo=excluded.campo,horario=excluded.horario',
                        [$v,$j['grupo'],$j['rodada'],$j['a'],$j['b'],$j['campo'],$j['horario']]);
                }
                if ($chaves) $this->agendarChaves($v,$nova,$jogos,$chaves);
            } else {
                if ($chaves) throw new DomainException('A fase de grupos já foi confirmada.');
                $porId=array_column($jogos,null,'id');
                $j=$porId[$d['partida']] ?? throw new DomainException('Partida não encontrada.');
                $id=$j['id'];
                if ($acao==='placar') {
                    $a=self::numero($d['ga'],0,999);
                    $b=self::numero($d['gb'],0,999);
                    $this->sql('UPDATE partidas SET ga=?,gb=? WHERE id=?',[$a,$b,$id]);
                    $this->sql('INSERT INTO historico_resultados(partida_id,usuario_id,ga,gb) VALUES(?,?,?,?)',[$id,$usuario,$a,$b]);
                } elseif ($acao==='mover' && $j['ga']===null) {
                    unset($porId[$id]);
                    $j['horario']=self::instante($d['inicio']);
                    $j['campo']=self::numero($d['campo'],1,$cfg['campos']);
                    self::dia($j,$cfg);
                    if (!in_array($j['campo'],self::ativos($cfg),true) || !self::cabe($j,$porId,$cfg)) {
                        throw new DomainException('Campo indisponível ou conflito de horário ou descanso.');
                    }
                    $this->sql('UPDATE partidas SET horario=?,campo=? WHERE id=?',[$j['horario'],$j['campo'],$id]);
                } else throw new DomainException('Ação indisponível.');
                $this->sql('UPDATE agendas SET revisao=revisao+1 WHERE sorteio_id=?',[$v]);
            }
            $this->sql('INSERT INTO auditoria(usuario_id,competicao_id,acao) VALUES(?,?,?)',[$usuario,$this->evento,$origem.$acao.' #'.($id??$v)]);
            $this->db->exec('COMMIT');
        } catch (Throwable $e) {
            $this->db->exec('ROLLBACK');
            throw $e;
        }
    }

    public static function tabela(array $grupos,array $jogos): array
    {
        $t=[];
        foreach ($grupos as $g=>$players) foreach ($players as $p) {
            $t[$g][$p['inscricao_id']]=['nome'=>$p['apelido']]+array_fill_keys(['P','J','V','E','D','GP','GC','SG'],0);
        }
        foreach ($jogos as $j) {
            if ($j['ga']===null) continue;
            foreach (['a'=>'b','b'=>'a'] as $a=>$b) {
                $r=&$t[$j['grupo']][$j[$a]];
                $delta=$j['g'.$a]-$j['g'.$b];
                $r['J']++;
                $r[$delta>0?'V':($delta===0?'E':'D')]++;
                $r['P']+=$delta>0?3:($delta===0?1:0);
                $r['GP']+=$j['g'.$a];
                $r['GC']+=$j['g'.$b];
                $r['SG']+=$delta;
                unset($r);
            }
        }
        $key=fn($r)=>[$r['P'],$r['V'],$r['SG'],$r['GP']];
        foreach ($t as &$rows) {
            uasort($rows,fn($a,$b)=>$key($b)<=>$key($a));
            $i=0;
            $last=null;
            foreach ($rows as &$row) {
                $i++;
                if ($last!==$key($row)) $pos=$i;
                $last=$key($row);
                $row['pos']=$pos;
            }
            unset($row);
        }
        return $t;
    }
}