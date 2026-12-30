<?php
declare(strict_types=1);

final class Relatorios
{
    public const TIPOS=[
        'participantes'=>'Participantes e espera',
        'grupos'=>'Grupos publicados',
        'jogos'=>'Programação e resultados',
        'classificacao'=>'Classificação dos grupos',
        'premiacao'=>'Premiação homologada',
        'enquete'=>'Confraternização',
        'historico'=>'Histórico administrativo',
        'placares'=>'Histórico de placares'
    ];

    public function __construct(private PDO $db, private int $evento) {}

    private function consulta(string $sql): array
    {
        $s=$this->db->prepare($sql);
        $s->execute(['evento'=>$this->evento]);
        return $s->fetchAll();
    }

    private static function local(string $utc): string
    {
        return date('d/m/Y H:i:s',strtotime($utc.' UTC'));
    }

    private static function placar(?int $a,?int $b): string
    {
        return $a===null ? '' : "$a × $b";
    }

    public function gerar(string $tipo,array $listas,array $grupos,array $jogos,array $chaves,?array $agenda,array $poll): array
    {
        $rows=[];
        $nomes=[];
        foreach ($grupos as $g=>$players) foreach ($players as $p) $nomes[$p['inscricao_id']]=$p['apelido'];
        switch ($tipo) {
            case 'participantes':
                $cols=['Inscrição','Apelido','Situação'];
                foreach (['confirmada'=>'Confirmada','espera'=>'Espera'] as $key=>$status) {
                    foreach ($listas[$key] as $i) $rows[]=[$i['id'],$i['apelido'],$status];
                }
                break;
            case 'grupos':
                $cols=['Grupo','Pote','Jogador'];
                foreach ($grupos as $g=>$players) foreach ($players as $p) $rows[]=[$g,$p['pote'],$p['apelido']];
                break;
            case 'jogos':
                $cols=['Data e hora','Campo','Confronto','Rodada','A','B','Placar','Prorrogação'];
                $todos=array_merge($jogos,$chaves);
                usort($todos,fn($a,$b)=>[$a['horario'],$a['campo']]<=>[$b['horario'],$b['campo']]);
                foreach ($todos as $j) {
                    $rows[]=[date('d/m/Y H:i',$j['horario']),$j['campo'],MataMata::titulo($j['grupo']),$j['rodada']??'',
                        $nomes[$j['a']],$nomes[$j['b']],self::placar($j['ga'],$j['gb'])?:'Pendente',self::placar($j['pa']??null,$j['pb']??null)];
                }
                break;
            case 'classificacao':
                $cols=['Grupo','Posição','Jogador','P','J','V','E','D','GP','GC','SG'];
                foreach (Jogos::tabela($grupos,$jogos) as $g=>$players) foreach ($players as $r) {
                    $rows[]=[$g,$r['pos'],$r['nome'],$r['P'],$r['J'],$r['V'],$r['E'],$r['D'],$r['GP'],$r['GC'],$r['SG']];
                }
                break;
            case 'premiacao':
                $cols=['Posição','Jogador'];
                if (!empty($agenda['homologada'])) foreach (MataMata::podio($chaves) as $pos=>$id) $rows[]=[$pos+1,$nomes[$id]];
                break;
            case 'enquete':
                $cols=['Opção','Votos','Percentual'];
                $rows=Enquete::resumo($poll);
                break;
            case 'historico':
                $cols=['Data e hora','Responsável','Ação','Inscrição'];
                $logs=$this->consulta("SELECT a.*,u.login FROM auditoria a LEFT JOIN usuarios u ON a.usuario_id=u.id
                    WHERE a.competicao_id=:evento ORDER BY a.id DESC");
                foreach ($logs as $l) {
                    $rows[]=[self::local($l['criado_em']),$l['login']??'Área pública',str_starts_with($l['acao'],'Contagem regressiva · ')?'Contagem regressiva atualizada':ucfirst(str_replace('_',' ',Urna::resumo($l['acao']))),$l['inscricao_id']??''];
                }
                break;
            case 'placares':
                $cols=['Data e hora','Responsável','Confronto','A','B','Placar','Prorrogação'];
                $logs=$this->consulta("SELECT h.id,h.criado_em,u.login,p.grupo,p.a,p.b,h.ga,h.gb,NULL pa,NULL pb
                    FROM historico_resultados h JOIN partidas p ON p.id=h.partida_id JOIN usuarios u ON u.id=h.usuario_id
                    JOIN sorteios s ON s.id=p.sorteio_id WHERE s.competicao_id=:evento AND s.estado='publicado'
                    UNION ALL SELECT h.id,h.criado_em,u.login,e.grupo,e.a,e.b,h.ga,h.gb,h.pa,h.pb
                    FROM historico_eliminatorias h JOIN eliminatorias e ON e.sorteio_id=h.sorteio_id AND e.grupo=h.grupo
                    JOIN usuarios u ON u.id=h.usuario_id JOIN sorteios s ON s.id=e.sorteio_id
                    WHERE s.competicao_id=:evento AND s.estado='publicado' ORDER BY 2 DESC,1 DESC");
                foreach ($logs as $l) {
                    $rows[]=[self::local($l['criado_em']),$l['login'],MataMata::titulo($l['grupo']),$nomes[$l['a']],$nomes[$l['b']],
                        self::placar($l['ga'],$l['gb']),self::placar($l['pa'],$l['pb'])];
                }
                break;
            default: throw new DomainException('Relatório inexistente.');
        }
        return [$cols,$rows];
    }

    public function csv(string $tipo,array $cols,array $rows): never
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="lago-'.$this->evento.'-'.$tipo.'.csv"');
        $out=fopen('php://output','wb');
        fwrite($out,"\xEF\xBB\xBF");
        fputcsv($out,$cols,';','"','',"\r\n");
        foreach ($rows as $row) {
            foreach ($row as $k=>$valor) {
                if (is_string($valor) && preg_match('/^\s*[=+@-]/u',$valor)) $row[$k]="'".$valor;
            }
            fputcsv($out,$row,';','"','',"\r\n");
        }
        fclose($out);
        exit;
    }
}