<?php
check(str_contains($home,'data-contador="prazo"') && str_contains($home,'data-contador="inicio"'),'contadores públicos');
check(str_contains($home,'data-prazo="'.strtotime('2100-01-01 00:00').'"'),'prazo inclusivo até o último segundo');
check(abs((float)request('/index.php?recurso=hora',200)-microtime(true)*1000)<5000,'hora do servidor');
check(str_contains(request('/?calendario=1',200),'DTSTART:20270123T120000Z'),'calendário em UTC');
$alterar=['acao'=>'contagem','data_inicio'=>'2027-02-03T12:20','mostrar_inicio'=>'1','titulo_inicio'=>'Falta pouco!']+$adminForm;
request('/',422,$alterar);
request('/admin',403,['csrf'=>'']+$alterar);
request('/admin',422,['data_inicio'=>'2027-02-29T09:00']+$alterar);
request('/admin',422,['titulo_inicio'=>'<script>']+$alterar);
request('/admin',303,$alterar);
$pagina=request('/',200);
check(str_contains($pagina,'Falta pouco!') && !str_contains($pagina,'data-contador="prazo"'),'controles independentes');
check(str_contains(request('/?calendario=1',200),'DTSTART:20270203T152000Z'),'calendário atualizado');
request('/admin',303,['data_inicio'=>'2001-01-01T09:00','mostrar_prazo'=>'1']+$alterar);
check(str_contains(request('/',200),'Torneio em andamento'),'início atingido');
request('/admin',303,['data_inicio'=>'2027-01-23T09:00','mostrar_prazo'=>'1','titulo_inicio'=>'']+$alterar);
check(str_contains(request('/',200),'Faltam para o torneio'),'mensagem padrão restaurada');