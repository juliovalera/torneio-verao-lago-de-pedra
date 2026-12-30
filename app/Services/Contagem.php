<?php
declare(strict_types=1);

final class Contagem
{
    private const PREFIXO='Contagem regressiva · ';
    public const TEXTOS=['titulo_prazo'=>'Inscrições encerram em','titulo_inicio'=>'Faltam para o torneio',
        'hoje'=>'É hoje!','andamento'=>'Torneio em andamento','encerradas'=>'Inscrições encerradas.'];

    public function __construct(private PDO $db,private int $evento) {}

    // A última decisão da organização acompanha o histórico e a restauração da competição.
    public function ler(): array
    {
        $q=$this->db->prepare('SELECT acao FROM auditoria WHERE competicao_id=? AND acao LIKE ? ORDER BY id DESC LIMIT 1');
        $q->execute([$this->evento,self::PREFIXO.'%']);
        $linha=$q->fetchColumn();
        $dados=$linha ? json_decode(substr($linha,strlen(self::PREFIXO)),true,8,JSON_THROW_ON_ERROR) : [];
        return $dados+['data_inicio'=>$this->evento===1?'2027-01-23T09:00':'','mostrar_inicio'=>true,'mostrar_prazo'=>true]+self::TEXTOS;
    }

    public function salvar(array $dados,int $admin): void
    {
        $data=$dados['data_inicio']??'';
        if ($data!=='' && (!preg_match('/^(?:19|20|21)\d\d-\d\d-\d\dT\d\d:\d\d$/D',$data)
            || !($instante=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$data)) || $instante->format('Y-m-d\TH:i')!==$data))
            throw new DomainException('Confira a data e o horário de início do torneio.');
        $cfg=['data_inicio'=>$data];
        foreach (['mostrar_inicio','mostrar_prazo'] as $k) $cfg[$k]=($dados[$k]??'')==='1';
        foreach (self::TEXTOS as $k=>$padrao) {
            $texto=trim($dados[$k]??'');
            if (!preg_match('/^[^\p{C}<>]{0,70}$/uD',$texto)) throw new DomainException('Use até 70 caracteres por mensagem, sem marcação HTML.');
            $cfg[$k]=$texto===''?$padrao:$texto;
        }
        $q=$this->db->prepare('INSERT INTO auditoria(competicao_id,usuario_id,acao) VALUES(?,?,?)');
        $q->execute([$this->evento,$admin,self::PREFIXO.json_encode($cfg,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);
    }

    public static function calendario(array $evento,int $inicio): string
    {
        $titulo=str_replace(['\\',',',';',"\r","\n"],['\\\\','\,','\;','',''],$evento['nome']);
        $linhas=['BEGIN:VCALENDAR','VERSION:2.0','PRODID:-//Lago de Pedra//Torneios//PT-BR','BEGIN:VEVENT',
            'UID:torneio-'.$evento['id'].'@projetos.tec.br','DTSTAMP:'.gmdate('Ymd\THis\Z'),
            'DTSTART:'.gmdate('Ymd\THis\Z',$inicio),'SUMMARY:'.$titulo,
            'URL:https://projetos.tec.br'.BASE_PATH.'/','END:VEVENT','END:VCALENDAR'];
        $ics='';
        foreach ($linhas as $linha) {
            while (strlen($linha)>75) {
                $n=75;
                while ((ord($linha[$n]) & 192)===128) $n--;
                $ics.=substr($linha,0,$n)."\r\n";
                $linha=' '.substr($linha,$n);
            }
            $ics.=$linha."\r\n";
        }
        return $ics;
    }
}