<?php
$versao=$draw->grupos('previa')[1][1]['id'];
$draw->executar('publicar',1,$versao);
$grupos=$draw->grupos('publicado');
foreach ([$prev,$grupos] as $gr) {
    $n=count($gr[1]);
    $games=Jogos::gerar($gr);
    $pairs=[];
    foreach ($games as $match) {
        $p=[$match['a'],$match['b']];
        sort($p);
        $pairs[implode('-',$p)]=true;
    }
    check(count($games)===2*$n*($n-1) && count($pairs)===count($games),"turno único $n");
    foreach ([2,3,4,6,8] as $fields) {
        $plan=Jogos::programar($games,['campos'=>$fields,'inicio'=>strtotime('2027-01-23 09:00'),'bloco'=>25,'descanso'=>5,'inativos'=>'']);
        $last=$taken=[];
        foreach ($plan as $m) {
            if (isset($taken[$m['campo']][$m['horario']])) throw new Exception('Campo duplicado');
            $taken[$m['campo']][$m['horario']]=1;
            foreach ([$m['a'],$m['b']] as $p) {
                if ($m['horario']-($last[$p]??0)<1800) throw new Exception('Descanso insuficiente');
                $last[$p]=$m['horario'];
            }
        }
        check(count($plan)===count($games),"Agenda $fields campos");
    }
}
$setup=$adminForm+['versao'=>$versao,'revisao'=>0,'acao'=>'programar','campos'=>4,'bloco'=>25,'descanso'=>0,'inicio'=>'2027-01-23T09:00','formato'=>'unico'];
request('/admin',422,['inicio'=>'2027-01-23T23:00']+$setup);
request('/admin',303,$setup);
$jsvc=new Jogos($storage->pdo,1);
[$cfg,$rows]=$jsvc->dados($versao);
check(count($rows)===40 && $rows[39]['horario']===strtotime('2027-01-23 12:45'),'40 jogos em 10 blocos');
request('/admin',303,$adminForm+['acao'=>'destacar']);
$html=request('/admin?evento=1',200);
check(str_contains($html,'Cronômetros') && !str_contains($html,'Warning:'),'central');
request('/relogio.js',200);
$public=request('/',200);
check(str_contains($public,'13:10') && !str_contains($public,'Cronômetros') && !str_contains($public,'Nome Privado'),'tabela pública');
$j=$rows[0];
$move=['acao'=>'mover','partida'=>$j['id'],'campo'=>2,'revisao'=>1]+$setup;
request('/admin',422,$move);
request('/admin',303,['inicio'=>'2027-01-23T14:00']+$move);
$score=['acao'=>'placar','ga'=>2,'gb'=>1,'revisao'=>2]+$move;
require __DIR__.'/assistente.php';
request('/admin',422,$score);
$table=Jogos::tabela($grupos,$jsvc->dados($versao)[1]);
check($table[$j['grupo']][$j['a']]['P']===3 && $table[$j['grupo']][$j['b']]['SG']===-1,'vitória e saldo');
request('/admin',303,['revisao'=>3,'gb'=>2]+$score);
$table=Jogos::tabela($grupos,$jsvc->dados($versao)[1]);
check($table[$j['grupo']][$j['a']]['P']===1 && $table[$j['grupo']][$j['b']]['pos']===1,'correção e empate absoluto');
check($storage->pdo->query('SELECT count(*) FROM historico_resultados')->fetchColumn()===2,'histórico');
request('/admin',422,['evento'=>2,'revisao'=>4]+$score);
request('/admin',422,['acao'=>'cancelar','registro'=>$j['a']]+$adminForm);
request('/admin',303,['revisao'=>4,'inativos'=>'2']+$setup);
$rows=$jsvc->dados($versao)[1];
check(count(array_filter($rows,fn($m)=>$m['campo']===2 && $m['ga']===2))===1 && count(array_filter($rows,fn($m)=>$m['campo']===2))===1,'preservar jogo concluído e bloquear campo');
require __DIR__.'/decisoes.php';
require __DIR__.'/cadastro_bot.php';
unset($jsvc);