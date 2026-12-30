<?php
function emitir(array $form,int $id): string {
    request('/admin',303,['acao'=>'convite','registro'=>$id]+$form);
    $html=request('/admin?evento=1',200);
    check((bool)preg_match('/Código da inscrição #'.$id.' · ([A-F0-9-]{24})/u',$html,$m),'gerar código privado');
    return $m[1];
}
$form=['csrf'=>token(request('/admin?evento=1',200)),'evento'=>1];
request('/admin',303,['acao'=>'abrir_enquete']+$form);
request('/admin',422,['acao'=>'convite','registro'=>2]+$form);
request('/admin',422,['acao'=>'convite','registro'=>3]+$form);
$oldCode=emitir($form,1);
$code=emitir($form,1);
check($code!==$oldCode && !str_contains(request('/admin?evento=1',200),$code),'código exibido só uma vez');
$second=emitir($form,4);
$homePage=request('/',200);
check(!str_contains($homePage,$code) && str_contains($homePage,'Confirmar meu voto'),'enquete pública');
$vote=['acao'=>'votar','opcao'=>'restaurante','codigo'=>$code,'evento'=>1,'csrf'=>token($homePage)];
request('/',403,['csrf'=>'']+$vote);
request('/',422,['codigo'=>$oldCode]+$vote);
request('/',422,['opcao'=>'invalida']+$vote);
request('/',422,['evento'=>2]+$vote);
request('/',303,$vote);
request('/',422,$vote);
request('/admin',422,['acao'=>'convite','registro'=>1]+$form);
request('/admin',303,['acao'=>'encerrar_enquete']+$form);
request('/',422,['codigo'=>$second]+$vote);
request('/admin',303,['acao'=>'abrir_enquete']+$form);
request('/',303,['codigo'=>$second,'opcao'=>'churrasco']+$vote);
check(!str_contains(request('/',200),'50,0%'),'apuração restrita');
request('/admin',303,['acao'=>'encerrar_enquete']+$form);
request('/admin',303,['acao'=>'publicar_enquete']+$form);
check(substr_count(request('/',200),'50,0%')===2,'percentuais publicados sem duplicação');
request('/admin',303,['acao'=>'ocultar_enquete']+$form);
check(!str_contains(request('/',200),'50,0%'),'resultado oculto');
request('/admin?evento=999&relatorio=jogos',404);
request('/admin?evento=1&relatorio=teste',404);
request('/relatorio.js',200);
foreach (Relatorios::TIPOS as $type=>$title) {
    $url='/admin?evento=1&relatorio='.$type;
    $html=request($url,200);
    check(str_contains($html,$title) && str_contains($html,'<tbody>') && !str_contains($html,'Warning:'),'impressão '.$type);
    $csv=request($url.'&formato=csv',200);
    check(str_starts_with($csv,"\xEF\xBB\xBF") && str_contains($csv,';') && !str_contains($csv,'Nome Privado')
        && !str_contains($csv,'11999991111') && !str_contains($csv,$code),'CSV sem contato ou código '.$type);
    if ($type==='jogos') check(substr_count($csv,"\r\n")===49,'48 partidas no CSV');
    if ($type==='premiacao') check(substr_count($csv,"\r\n")===5,'4 premiados');
    if ($type==='enquete') check(substr_count($csv,'50,0%')===2,'percentuais CSV');
}
check(!str_contains(request('/admin?evento=2&relatorio=jogos',200),'<tbody>'),'relatórios isolados');
request('/admin?evento=2&relatorio=enquete&formato=csv',200);
if (getenv('LAGO_PRINT_TEST')) {
    foreach (['site'=>'/','painel'=>'/admin?evento=1'] as $name=>$route) {
        $fixture=request($route,200);
        $fixture=preg_replace('/name="csrf" value="[a-f0-9]+"/','name="csrf" value=""',$fixture);
        file_put_contents(getenv('LAGO_PRINT_TEST')."/$name.html",str_replace(BASE_PATH.'/','./',$fixture));
    }
    $demo=request('/admin?evento=1&relatorio=jogos',200);
    file_put_contents(getenv('LAGO_PRINT_TEST').'/report.html',str_replace(BASE_PATH.'/','./',$demo));
}