<?php
declare(strict_types=1);

final class Pedidos
{
    public static function atual(int $evento): array
    {
        $p=$_SESSION['pedido']??[];
        if (!$p) return [];
        if ($p['expira']<time() || $p['uid']!==$_SESSION['uid']) {
            unset($_SESSION['pedido']);
            return [];
        }
        return $p['evento']===$evento ? $p : [];
    }

    public static function processar(PDO $db,array $event,Sorteio $draw,Jogos $games): void
    {
        $id=$event['id'];
        $uid=$_SESSION['uid'];
        $acao=field('acao');
        $previa=self::atual($id);
        if ($acao!=='assistir' && (!$previa || !hash_equals($previa['nonce'],field('nonce')))) {
            throw new DomainException('Prévia vencida ou de outra competição. Faça o pedido novamente.');
        }
        $grupos=$draw->grupos('publicado');
        [$cfg,$jogos]=$grupos ? $games->dados($grupos[1][1]['id']) : [null,[]];
        $chaves=$cfg ? $games->chaves($cfg['sorteio_id']) : [];
        $bot=new Assistente($db,$event,$uid,$grupos,$cfg,$jogos,$chaves);
        if ($acao==='assistir') {
            unset($_SESSION['pedido']);
            $res=$bot->pedir(field('pedido'),field('modo'));
        } elseif ($acao==='completar_pedido' && isset($previa['cadastro'])) {
            $d=[];
            foreach (['nome','apelido','cidade','whatsapp'] as $k) $d[$k]=field($k);
            $res=$bot->cadastro($d,$previa['modo']);
        } elseif ($acao==='confirmar_pedido' && isset($previa['dados'])) {
            unset($_SESSION['pedido']);
            $bot->confirmar($previa);
            $res=['texto'=>'Alteração registrada em '.$event['nome'].'.'];
        } elseif ($acao==='cancelar_pedido') {
            unset($_SESSION['pedido']);
            $db->prepare('INSERT INTO auditoria(competicao_id,usuario_id,acao) VALUES(?,?,?)')
                ->execute([$id,$uid,'Assistente · descarte']);
            $res=['texto'=>'Pedido descartado.'];
        } else throw new DomainException('Pedido inválido.');
        $_SESSION['pedido']=$res+['uid'=>$uid,'evento'=>$id,'nonce'=>bin2hex(random_bytes(16)),'expira'=>time()+300];
    }
}