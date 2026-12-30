<?php
declare(strict_types=1);

final class Enquete
{
    public const OPCOES=[
        'restaurante'=>'Almoço em um restaurante da cidade',
        'churrasco'=>'Churrasco com rateio entre os participantes'
    ];

    public function __construct(private PDO $db,private int $evento) {}

    private function sql(string $sql,array $args=[]): PDOStatement
    {
        $s=$this->db->prepare($sql);
        $s->execute([$this->evento,...$args]);
        return $s;
    }

    public function dados(): array
    {
        return $this->sql('SELECT * FROM enquetes WHERE competicao_id=?')->fetch()
            ?: ['estado'=>'inativa','restaurante'=>0,'churrasco'=>0];
    }

    public function convites(): array
    {
        return $this->sql('SELECT inscricao_id,utilizado FROM convites WHERE competicao_id=?')->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public static function resumo(array $poll): array
    {
        $total=$poll['restaurante']+$poll['churrasco'];
        $rows=[];
        foreach (self::OPCOES as $key=>$label) {
            $rows[]=[$label,$poll[$key],number_format($total ? 100*$poll[$key]/$total : 0,1,',','').'%'];
        }
        return $rows;
    }

    public function executar(string $acao,?int $admin,int $id=0,string $codigo='',string $opcao=''): ?string
    {
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $estado=$this->dados()['estado'];
            $novo=null;
            $registro=null;
            if ($acao==='votar') {
                $admin=null;
                $hash=hash('sha256',strtoupper(str_replace(['-',' '],'',trim($codigo))));
                $s=$this->sql("UPDATE convites SET utilizado=1,codigo_hash=NULL
                    WHERE competicao_id=? AND codigo_hash=? AND utilizado=0
                    AND EXISTS(SELECT 1 FROM inscricoes i JOIN competicoes c ON c.id=i.competicao_id
                        WHERE i.id=convites.inscricao_id AND i.estado='confirmada' AND c.destaque=1)",[$hash]);
                if ($estado!=='aberta' || !isset(self::OPCOES[$opcao]) || $s->rowCount()!==1) {
                    throw new DomainException('Não foi possível votar. Confira a opção, o código e se a votação está aberta.');
                }
                $this->sql($opcao==='restaurante'
                    ? 'UPDATE enquetes SET restaurante=restaurante+1 WHERE competicao_id=?'
                    : 'UPDATE enquetes SET churrasco=churrasco+1 WHERE competicao_id=?');
            } elseif (!$admin) {
                throw new DomainException('Acesso restrito.');
            } elseif ($acao==='convite' && $estado==='aberta') {
                $p=$this->sql("SELECT id FROM inscricoes WHERE competicao_id=? AND id=? AND estado='confirmada'",[$id])->fetch();
                if (!$p || ($this->convites()[$id]??0)) throw new DomainException('Inscrição indisponível para emissão.');
                $registro=$id;
                $raw=strtoupper(bin2hex(random_bytes(10)));
                $novo=implode('-',str_split($raw,4));
                $this->sql('INSERT INTO convites(competicao_id,inscricao_id,codigo_hash) VALUES(?,?,?)
                    ON CONFLICT(competicao_id,inscricao_id) DO UPDATE SET codigo_hash=excluded.codigo_hash',[$id,hash('sha256',$raw)]);
            } else {
                $proximo=match(true) {
                    $acao==='abrir_enquete' && in_array($estado,['inativa','encerrada'],true)=>'aberta',
                    $acao==='encerrar_enquete' && $estado==='aberta'=>'encerrada',
                    $acao==='publicar_enquete' && $estado==='encerrada'=>'publicada',
                    $acao==='ocultar_enquete' && $estado==='publicada'=>'encerrada',
                    default=>throw new DomainException('O estado da votação mudou. Atualize a página.')
                };
                $this->sql('INSERT INTO enquetes(competicao_id,estado) VALUES(?,?) ON CONFLICT(competicao_id) DO UPDATE SET estado=excluded.estado',[$proximo]);
            }
            $this->sql('INSERT INTO auditoria(competicao_id,usuario_id,acao,inscricao_id) VALUES(?,?,?,?)',[$admin,$acao,$registro]);
            $this->db->exec('COMMIT');
            return $novo;
        } catch (Throwable $e) {
            $this->db->exec('ROLLBACK');
            throw $e;
        }
    }
}