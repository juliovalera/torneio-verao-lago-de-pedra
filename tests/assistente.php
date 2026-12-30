<?php
function nonceBot(): string {
    $html=request('/admin?evento=1',200);
    if (!preg_match('/name="nonce" value="([a-f0-9]+)"/',$html,$m)) throw new RuntimeException('Sem prévia');
    return $m[1];
}
$botForm=['modo'=>'local','acao'=>'assistir']+$adminForm;
$numbered="resultado jogo {$j['id']} 2 x 1";
request('/index.php?acao=admin',303,['pedido'=>$numbered]+$botForm);
check(str_contains(request('/admin?evento=1',200),'Jogo '.$j['id'].' · Antes'),'prévia do jogo numerado');
request('/admin',303,['nonce'=>nonceBot(),'acao'=>'cancelar_pedido']+$adminForm);
request('/admin',422,['pedido'=>'resultado jogo 999999 2 x 1']+$botForm);
request('/admin',422,['evento'=>2,'pedido'=>$numbered]+$botForm);
request('/admin',303,['pedido'=>'cadastrar jogador']+$botForm);
check(str_contains(request('/admin?evento=1',200),'Revisar inscrição'),'cadastro por voz sem nome prévio');
request('/admin',303,['nonce'=>nonceBot(),'acao'=>'cancelar_pedido']+$adminForm);
$cmd="resultado #{$j['b']} 1 x 2 #{$j['a']}";
request('/admin',403,['csrf'=>'','pedido'=>$cmd]+$botForm);
request('/admin',422,['modo'=>'OpenAI','pedido'=>$cmd]+$botForm);
request('/admin',422,['pedido'=>'remova tudo']+$botForm);
foreach (['classificação grupo 02','próxima rodada','jogos pendentes grupo 01','gerar mensagem whatsapp','resultados de hoje'] as $q) {
    request('/admin',303,['pedido'=>$q]+$botForm);
    $view=request('/admin?evento=1',200);
    check(str_contains($view,'class="answer"') && !str_contains($view,'name="nonce"'),'consulta '.$q);
}
request('/admin',303,['pedido'=>'organizar 3 campos']+$botForm);
$stale=nonceBot();
request('/admin',303,['pedido'=>$cmd]+$botForm);
$confirm=['nonce'=>nonceBot(),'acao'=>'confirmar_pedido']+$adminForm;
request('/admin',422,['evento'=>2]+$confirm);
request('/admin',422,['nonce'=>$stale]+$confirm);
check($storage->pdo->query('SELECT COUNT(*) FROM historico_resultados')->fetchColumn()===0,'prévia não altera placar');
request('/admin',303,['acao'=>'cancelar_pedido']+$confirm);
request('/admin',422,$confirm);
request('/admin',303,['pedido'=>$numbered]+$botForm);
$confirm['nonce']=nonceBot();
request('/admin',303,['ga'=>99,'gb'=>99]+$confirm);
request('/admin',422,$confirm);
check($storage->pdo->query("SELECT COUNT(*) FROM auditoria WHERE acao LIKE 'Assistente local · placar%'")->fetchColumn()===1,'assistente auditado uma vez');
$bot=new Assistente($storage->pdo,$svc->evento(1),1,$grupos,$cfg,$rows,[]);
$fake=function(string $cmd): Closure {
    return function(array $body) use ($cmd) {
        check(!$body['store'] && !str_contains(json_encode($body),'Nome Privado'),'API sem dados privados da base');
        return [200,json_encode(['choices'=>[['finish_reason'=>'stop','message'=>['content'=>json_encode(['comando'=>$cmd])]]]])];
    };
};
$resp=$bot->pedir('quais os próximos jogos?','OpenAI',$fake('jogos pendentes grupo 02'));
check(str_contains($resp['texto'],'Grupo 02') && !str_contains($resp['texto'],'Grupo 01'),'interpretação remota simulada');
$prevBot=$bot->pedir('placar','OpenAI',$fake($cmd));
rejected(fn()=>$bot->confirmar($prevBot),'revisão antiga recusada');
rejected(fn()=>$bot->pedir('pedido','OpenAI',$fake('DROP TABLE competicoes')),'recusa instrução não autorizada');
foreach ([fn()=>[429,'{}'],fn()=>[401,'{}'],fn()=>[200,'invalido'],fn()=>throw new RuntimeException()] as $fail) {
    rejected(fn()=>$bot->pedir('mensagem','OpenAI',$fail),'falha externa isolada');
}
check(isset($bot->pedir('jogos pendentes','local')['texto']),'local continua disponível');
unset($bot);