<?php
$cfgTeste=['campos'=>4,'inativos'=>'','inicio'=>strtotime('2027-01-23 09:00'),'bloco'=>25,'descanso'=>0,
    'almoco'=>strtotime('2027-01-23 10:15'),'retorno'=>strtotime('2027-01-23 11:17')];
foreach ([$grupos,$prev] as $pessoas) {
    $programa=Jogos::programar(Jogos::gerar($pessoas),$cfgTeste);
    check($programa[8]['horario']+1500===$cfgTeste['almoco'] && $programa[12]['horario']===$cfgTeste['retorno'],'limites exatos da pausa');
    $cfgTeste['almoco']-=60;
    $programa=Jogos::programar(Jogos::gerar($pessoas),$cfgTeste);
    check($programa[8]['horario']===$cfgTeste['retorno'],'bloco cruzando almoço');
    $cfgTeste['almoco']+=60;
}
$replan=['revisao'=>5,'campos'=>8,'almoco'=>'15:30','retorno'=>'16:27']+$setup;
request('/admin',422,['retorno'=>'']+$replan);
request('/admin',422,['retorno'=>'15:15']+$replan);
request('/admin',422,['almoco'=>'14:10']+$replan);
request('/admin',303,$replan);
check(str_contains(request('/',200),'Retorno às 16:27'),'retorno público');
request('/admin',303,['pedido'=>'organizar 7 campos']+$botForm);
check($jsvc->dados($versao)[0]['campos']===8,'agenda aguarda confirmação');
request('/admin',303,['acao'=>'confirmar_pedido','nonce'=>nonceBot()]+$adminForm);
check($jsvc->dados($versao)[0]['campos']===7,'reprogramação pelo assistente');
[$cfg,$rows]=$jsvc->dados($versao);
foreach ($rows as $row) {
    if ($row['ga']===null) {
        check($row['horario']+1500<=$cfg['almoco'] || $row['horario']>=$cfg['retorno'],'sem choque');
        $pendente=$row;
    }
}
request('/admin',422,['inicio'=>'2027-01-23T15:25','partida'=>$pendente['id'],'revisao'=>7]+$move);
$rev=7;
foreach ($rows as $row) {
    $data=['revisao'=>(string)$rev++,'partida'=>(string)$row['id'],'acao'=>'placar','versao'=>(string)$versao,
        'ga'=>$row['a']<$row['b']?'2':'0','gb'=>$row['a']<$row['b']?'0':'2'];
    $jsvc->executar($data,1);
}
$tie=$rows;
foreach ($tie as &$m) $m['ga']=$m['gb']=0;
unset($m);
rejected(fn()=>MataMata::proxima($grupos,$tie,[]),'empate absoluto bloqueia avanço');
check(str_contains(request('/admin?evento=1',200),'Prévia · Quartas'),'prévia dos cruzamentos');
$end=max(array_column($rows,'horario'))+1500;
request('/admin',303,['revisao'=>$rev++,'almoco'=>date('H:i',$end+600),'retorno'=>date('H:i',$end+2400)]+$replan);
$baseKo=['acao'=>'avancar','formato'=>'unico','versao'=>$versao]+$adminForm;
foreach ([5=>4,9=>2,11=>2] as $fase=>$qtd) {
    request('/admin',303,['fase'=>$fase,'revisao'=>$rev++]+$baseKo);
    $partidas=$jsvc->chaves($versao);
    if ($fase===5) {
        check($partidas[5]['horario']===$end+2400,'quartas respeitam almoço');
        request('/admin',422,['revisao'=>$rev]+$score);
    }
    if ($fase===9) check($partidas[9]['a']===$partidas[5]['a'] && $partidas[9]['b']===$partidas[7]['a'],'semifinal 05 x 07');
    for ($i=$fase;$i<$fase+$qtd;$i++) {
        $payload=['acao'=>'eliminatoria','partida'=>$i,'ga'=>1,'gb'=>0]+$baseKo;
        if ($i===5) {
            request('/admin',422,['revisao'=>$rev,'pa'=>1,'pb'=>0]+$payload);
            request('/admin',303,['revisao'=>$rev++,'gb'=>1,'pa'=>0,'pb'=>0]+$payload);
            request('/admin',422,['revisao'=>$rev,'fase'=>9]+$baseKo);
            $payload=['gb'=>1,'pa'=>1,'pb'=>0]+$payload;
        }
        request('/admin',303,['revisao'=>$rev++]+$payload);
    }
}
$ko=$jsvc->chaves($versao);
check(count($ko)===8 && MataMata::podio($ko)===[$ko[9]['a'],$ko[10]['a'],$ko[9]['b'],$ko[10]['b']],'decisões em jogo único');
check(!str_contains(request('/',200),'Classificação final · Troféus'),'aguarda homologação');
request('/admin',303,['acao'=>'homologar','revisao'=>$rev++]+$baseKo);
$oficial=request('/',200);
check(str_contains($oficial,'Classificação final · Troféus') && str_contains($oficial,'Campeão · ') && !str_contains($oficial,'data-contador="inicio"'),'pódio publicado');
request('/admin',422,['revisao'=>$rev]+$payload);
check(!(new Jogos($storage->pdo,2))->chaves($versao),'isolamento mata-mata');