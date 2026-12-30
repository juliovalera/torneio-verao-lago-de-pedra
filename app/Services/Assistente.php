<?php
declare(strict_types=1);

final class Assistente
{
    private array $nomes=[];
    private array $partidas=[];

    public function __construct(private PDO $db,private array $evento,private int $usuario,
        private array $grupos,private ?array $agenda,private array $jogos,private array $chaves)
    {
        foreach ($grupos as $players) foreach ($players as $p) $this->nomes[$p['inscricao_id']]=$p['apelido'];
        $this->partidas=array_merge($jogos,$chaves);
        usort($this->partidas,fn($a,$b)=>[$a['horario'],$a['campo']]<=>[$b['horario'],$b['campo']]);
    }

    private function log(string $origem,string $tipo): void
    {
        $this->db->prepare('INSERT INTO auditoria(competicao_id,usuario_id,acao) VALUES(?,?,?)')
            ->execute([$this->evento['id'],$this->usuario,"Assistente $origem · $tipo"]);
    }

    private function linha(array $j): string
    {
        $placar=$j['ga']===null?'×':"{$j['ga']} × {$j['gb']}";
        if (isset($j['pa'])) $placar.=" (prorr. {$j['pa']} × {$j['pb']})";
        return date('d/m H:i',$j['horario'])." · Campo {$j['campo']} · ".MataMata::titulo($j['grupo'])
            ." · ".$this->nomes[$j['a']]." $placar ".$this->nomes[$j['b']];
    }

    private function jogador(string $nome): int
    {
        $ids=[];
        foreach ($this->nomes as $id=>$apelido) {
            if (trim($nome)==='#'.$id || preg_match('/^'.preg_quote(trim($nome),'/').'$/iuD',$apelido)) $ids[]=$id;
        }
        if (count($ids)!==1) throw new DomainException('Apelido ausente ou repetido. Informe o número de inscrição com #.');
        return $ids[0];
    }

    private function resultado(array $m): array
    {
        $a=$this->jogador($m[1]);
        $b=$this->jogador($m[4]);
        $atuais=$this->chaves ? array_filter($this->chaves,fn($j)=>MataMata::fase($j['grupo'])===MataMata::fase(max(array_keys($this->chaves)))) : $this->jogos;
        $pares=array_values(array_filter($atuais,fn($j)=>[$j['a'],$j['b']]===[$a,$b] || [$j['b'],$j['a']]===[$a,$b]));
        if (count($pares)!==1 || $this->agenda['homologada']) throw new DomainException('Nenhum confronto único e editável para esses jogadores na fase atual.');
        $j=$pares[0];
        if (isset($j['pa'])) throw new DomainException('Use o painel para corrigir uma partida com prorrogação.');
        $antes=$this->linha($j);
        [$j['ga'],$j['gb']]=$j['a']===$a?[$m[2],$m[3]]:[$m[3],$m[2]];
        return ["Antes: $antes\nDepois: ".$this->linha($j),
            ['acao'=>$this->chaves?'eliminatoria':'placar','partida'=>(string)($j['id']??$j['grupo']),
             'ga'=>$j['ga'],'gb'=>$j['gb'],'pa'=>'','pb'=>'']];
    }

    private function organizar(int $n): array
    {
        if (!$n || !$this->agenda || $this->agenda['homologada']) throw new DomainException('Informe de 1 a 99 campos para uma agenda já criada e em andamento.');
        $cfg=$this->agenda;
        $inativos=array_map('intval',array_filter(explode(',',$cfg['inativos'])));
        $campos=0;
        for ($ativos=0;$ativos<$n;) {
            if (++$campos>99) throw new DomainException('Revise os campos inativos no painel.');
            if (!in_array($campos,$inativos,true)) $ativos++;
        }
        $cfg['campos']=$campos;
        $cfg['inativos']=implode(',',array_filter($inativos,fn($c)=>$c<=$campos));
        $plan=$this->chaves ? MataMata::programar($cfg,$this->jogos,$this->chaves) : Jogos::programar($this->jogos,$cfg);
        $linhas=[];
        foreach ($plan as $j) if ($j['ga']===null) $linhas[]=$this->linha($j);
        if (!$linhas) throw new DomainException('Não há jogos pendentes para reprogramar.');
        $ativos=implode(', ',Jogos::ativos($cfg));
        return ["Campos cadastrados: $campos. Ativos: $ativos.\nSubstituir os horários pendentes, inclusive ajustes manuais:\n".implode("\n",$linhas),
            ['acao'=>'programar','formato'=>'unico','inicio'=>date('Y-m-d\TH:i',$cfg['inicio']),
            'bloco'=>(string)$cfg['bloco'],'descanso'=>(string)$cfg['descanso'],'campos'=>(string)$n,'inativos'=>$cfg['inativos'],
            'almoco'=>isset($cfg['almoco'])?date('H:i',$cfg['almoco']):'','retorno'=>isset($cfg['retorno'])?date('H:i',$cfg['retorno']):'']];
    }

    private function consultar(string $cmd): array
    {
        if (preg_match('/^classifica[cç][ãa]o(?: (?:do )?grupo 0?([1-4]))?$/iu',$cmd,$m)) {
            $linhas=[];
            foreach (Jogos::tabela($this->grupos,$this->jogos) as $g=>$rows) {
                if (isset($m[1]) && (int)$m[1]!==$g) continue;
                $linhas[]="Grupo 0$g";
                foreach ($rows as $r) $linhas[]="{$r['pos']}º {$r['nome']} · {$r['P']} pts · {$r['V']} vitórias · saldo {$r['SG']} · {$r['GP']} gols";
            }
            return ['classificação',implode("\n",$linhas) ?: 'Grupos ainda não publicados.'];
        }
        if (preg_match('/^classificados(?: para as quartas)?$/iu',$cmd)) {
            if (!$this->jogos) return ['classificados','Fase de grupos ainda não programada.'];
            $pares=MataMata::proxima($this->grupos,$this->jogos,[]);
            $linhas=[];
            foreach ($pares as $g=>[$a,$b]) $linhas[]="Grupo 0$g · {$this->nomes[$a]} × {$this->nomes[$b]}";
            return ['classificados',($this->chaves?'Quartas confirmadas':'Prévia das quartas')."\n".implode("\n",$linhas)];
        }
        if (preg_match('/^(jogos pendentes|pr[oó]xima rodada)(?: (?:do )?grupo 0?([1-4]))?$/iu',$cmd,$m)) {
            $proxima=preg_match('/rodada$/iu',$m[1]);
            $rows=[];
            foreach ($this->partidas as $j) {
                if (isset($m[2]) && (int)$m[2]!==$j['grupo']) continue;
                if ($j['ga']!==null && ($j['grupo']<=4 || $j['ga']!==$j['gb'] || ($j['pa']??0)!==($j['pb']??0))) continue;
                $primeiro??=$j['horario'];
                if ($proxima && $primeiro!==$j['horario']) break;
                $rows[]=$this->linha($j);
            }
            return [$proxima?'próximo bloco':'pendentes',implode("\n",$rows) ?: 'Nenhuma partida pendente na programação consultada.'];
        }
        if (preg_match('/^(resultados de hoje|(?:gerar )?mensagem (?:para )?(?:o )?whatsapp)$/iu',$cmd)) {
            $linhas=[];
            foreach ($this->partidas as $j) if ($j['ga']!==null && date('Y-m-d',$j['horario'])===date('Y-m-d')) $linhas[]=$this->linha($j);
            $texto=$this->evento['nome']."\nResultados de ".date('d/m/Y')."\n".(implode("\n",$linhas) ?: 'Nenhum resultado registrado para os jogos de hoje.');
            return [stripos($cmd,'whatsapp')!==false?'rascunho WhatsApp':'resultados',$texto];
        }
        throw new DomainException('Comando não reconhecido. Confira os exemplos abaixo.');
    }

    public function pedir(string $texto,string $modo,?Closure $transporte=null): array
    {
        if (trim($texto)==='' || strlen($texto)>500 || !preg_match('/^[^\p{C}]+$/uD',$texto)) throw new DomainException('Escreva um comando curto em uma linha.');
        if (!in_array($modo,['local','OpenAI'],true)) throw new DomainException('Modo inválido.');
        $cmd=$modo==='local'?trim($texto):Interpretador::traduzir($texto,$transporte);
        $cmd=rtrim($cmd,'?. ');
        if (preg_match('/^resultado jogo ([1-9][0-9]*) (\d{1,3}) x (\d{1,3})$/iuD',$cmd,$m)) {
            $jogo=null;
            foreach ($this->jogos as $item) if ((string)$item['id']===$m[1]) $jogo=$item;
            if (!$jogo || $this->chaves) throw new DomainException('Confira o número do jogo na fase de grupos desta competição.');
            [$resposta,$dados]=$this->resultado(['','#'.$jogo['a'],$m[2],$m[3],'#'.$jogo['b']]);
            $resposta="Jogo ".$m[1]." · ".$resposta;
        } elseif (preg_match('/^resultado (?!jogo )(.+?) +(\d{1,3}) *[x×] *(\d{1,3}) +(.+)$/iu',$cmd,$m)) {
            [$resposta,$dados]=$this->resultado($m);
        } elseif (preg_match('/^organizar (\d{1,2}) (?:campos?|mesas?)$/iu',$cmd,$m)) {
            [$resposta,$dados]=$this->organizar((int)$m[1]);
        } elseif (preg_match('/^(?:cadastre|cadastrar)(?: o jogador)? (.{1,100})$/iu',$cmd,$m)) {
            if (!Inscricoes::aberto($this->evento)) throw new DomainException('Inscrições encerradas.');
            $this->log($modo,'início de cadastro');
            return ['cadastro'=>preg_match('/^jogador$/iu',$m[1])?'':$m[1],'modo'=>$modo];
        } else {
            [$tipo,$resposta]=$this->consultar($cmd);
            $this->log($modo,$tipo);
            return ['texto'=>$resposta];
        }
        $dados['versao']=(string)$this->agenda['sorteio_id'];
        $dados['revisao']=(string)$this->agenda['revisao'];
        $this->log($modo,'prévia '.$dados['acao']);
        return ['texto'=>$resposta,'dados'=>$dados,'modo'=>$modo];
    }

    public function cadastro(array $dados,string $modo): array
    {
        $d=(new Inscricoes($this->db))->validarCadastro($dados);
        $this->log($modo,'prévia de inscrição');
        return ['texto'=>"Solicitar inscrição de {$d['nome']}\nApelido público: {$d['apelido']}\nCidade: {$d['cidade']}\nWhatsApp: {$d['whatsapp']}\nSujeita à revisão da organização.",
            'dados'=>['acao'=>'inscrever']+$d,'modo'=>$modo];
    }

    public function confirmar(array $previa): void
    {
        $d=$previa['dados'];
        $origem='Assistente '.$previa['modo'].' · ';
        if ($d['acao']==='inscrever') {
            (new Inscricoes($this->db))->executar($this->evento['id'],'inscrever',$d,$this->usuario,$origem);
        } else {
            (new Jogos($this->db,$this->evento['id']))->executar($d,$this->usuario,$origem);
        }
    }
}