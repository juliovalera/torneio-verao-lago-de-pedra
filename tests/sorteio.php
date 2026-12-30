<?php
$draw=new Sorteio($storage->pdo,1);
$ids=array_keys($svc->listas($svc->evento(1))['confirmada']);
$csv="posicao;inscricao\n";
foreach (array_slice($ids,0,11) as $n=>$id) $csv.=($n+2).";$id\n";
$boundary=bin2hex(random_bytes(16));
$content='';
foreach ($adminForm+['acao'=>'ranking'] as $key=>$value) {
    $content.="--$boundary\r\nContent-Disposition: form-data; name=\"$key\"\r\n\r\n$value\r\n";
}
$content.="--$boundary\r\nContent-Disposition: form-data; name=\"ranking\"; filename=\"teste.csv\"\r\nContent-Type: text/csv\r\n\r\n$csv\r\n--$boundary--\r\n";
$context=stream_context_create(['http'=>['method'=>'POST','header'=>"Cookie: $cookie\r\nContent-Type: multipart/form-data; boundary=$boundary",'content'=>$content,'follow_location'=>0,'ignore_errors'=>true]]);
file_get_contents("http://$addr".BASE_PATH.'/admin',false,$context);
check(str_contains($http_response_header[0],'303'),'upload CSV');
rejected(fn()=>$draw->executar('ranking',1,0,[],$csv."2;1"),'ranking duplicado');
check($draw->ranking()[1]['posicao']===2,'ranking preservado');
request('/admin',303,$adminForm+['acao'=>'sortear']);
$prev=$draw->grupos('previa');
check(count($prev)===4 && count($prev[1])===4,'grupos de quatro');
$version=$prev[1][1]['id'];
$manual=[];
foreach ($prev as $num=>$players) {
    check($players[1]['inscricao_id']===$ids[$num-1],'cabeça '.$num);
    foreach ($players as $pot=>$row) {
        if ($pot>1) $manual[$row['inscricao_id']]=$num%4+1;
    }
}
check(count($manual)===12,'sem repetições');
check(str_contains(request('/admin?evento=1',200),'Prévia privada'),'prévia administrativa');
request('/admin',422,$adminForm+['acao'=>'ajustar','versao'=>$version]);
request('/admin',303,$adminForm+['acao'=>'ajustar','versao'=>$version,'grupo'=>$manual]);
request('/admin',422,$adminForm+['acao'=>'publicar','versao'=>$version]);
request('/admin',303,$adminForm+['acao'=>'destacar']);
check(!str_contains(request('/',200),'Sorteio oficial'),'prévia privada');
$new=$draw->grupos('previa');
check($new[2][2]['inscricao_id']===$prev[1][2]['inscricao_id'],'troca manual');
request('/admin',303,$adminForm+['acao'=>'publicar','versao'=>$new[1][1]['id']]);
check(str_contains(request('/',200),'Sorteio oficial'),'publicação explícita');
check(!(new Sorteio($storage->pdo,2))->grupos('publicado'),'isolamento do sorteio');
request('/admin',303,['evento'=>'2','acao'=>'destacar']+$adminForm);
unset($context);