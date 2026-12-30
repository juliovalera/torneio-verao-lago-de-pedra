<?php
declare(strict_types=1);

if (PHP_SAPI!=='cli') exit;
chdir(dirname(__DIR__));
$base=sys_get_temp_dir().'/lago-hom-'.bin2hex(random_bytes(8));
mkdir($base,0700);
putenv('LAGO_ENV=test');
putenv("LAGO_DATA=$base/original");
putenv('OPENAI_API_KEY');
require 'config/app.php';

function validar(bool $ok,string $label): void {
    if (!$ok) throw new RuntimeException($label);
    echo "OK $label\n";
}

function simular(Database $con,int $qtd): array {
    $db=$con->pdo;
    $ins=new Inscricoes($db);
    $id=$ins->executar(1,'criar',['limite'=>(string)$qtd,'nome'=>"Copa $qtd",'prazo'=>'2099-01-01T09:00'],1);
    $ins->executar($id,'destacar',[],1);
    $csv="posicao;inscricao\n";
    for ($i=1;$i<=$qtd;$i++) {
        $ins->executar($id,'inscrever',['nome'=>"Privado $i",'apelido'=>"Atleta $i",'cidade'=>'Teste','whatsapp'=>sprintf('1190000%04d',$i)],null);
        $registro=$db->query('SELECT max(id) FROM inscricoes')->fetchColumn();
        $ins->executar($id,'confirmar',['registro'=>$registro],1);
        $csv.="$i;$registro\n";
    }
    $draw=new Sorteio($db,$id);
    $draw->executar('ranking',1,0,[],$csv);
    if ($qtd===20 && in_array('--urna',$_SERVER['argv'],true)) {
        $urna=new Urna($db,$id);
        $potes=[];
        foreach (array_keys($draw->ranking()) as $i=>$jogador) $potes[$jogador]=(string)(intdiv($i,4)+1);
        $urna->executar(1,'preparar',$urna->estado()['revisao'],$potes);
        $urna->executar(1,'oficial',$urna->estado()['revisao'],[],'INICIAR');
        for ($i=0;$i<20;$i++) $urna->executar(1,'retirar',$urna->estado()['revisao']);
        $urna->executar(1,'publicar',$urna->estado()['revisao'],[],'PUBLICAR');
        $v=$draw->grupos('publicado')[1][1]['id'];
        validar(count($urna->estado()['ordem'])===20,'sorteio ao vivo publicado');
    } else {
        $draw->executar('sortear',1);
        $v=$draw->grupos('previa')[1][1]['id'];
        $draw->executar('publicar',1,$v);
    }
    $grupos=$draw->grupos('publicado');
    $seed=array_map(fn($g)=>$g[1]['inscricao_id'],$grupos);
    $svc=new Jogos($db,$id);
    $rev=0;
    $acao=function(array $d) use ($svc,$v,&$rev):void {
        $svc->executar($d+['revisao'=>(string)$rev,'versao'=>(string)$v,'formato'=>'unico'],1);
        $rev++;
    };
    $acao(['acao'=>'programar','inicio'=>'2027-01-23T09:00','bloco'=>'25','descanso'=>'5','campos'=>'4',
        'inativos'=>'','almoco'=>'12:00','retorno'=>'13:15']);
    [, $jogos]=$svc->dados($v);
    $contagem=[];
    foreach ($jogos as $j) {
        foreach (['a','b'] as $lado) $contagem[$j[$lado]]=($contagem[$j[$lado]]??0)+1;
        $acao(['acao'=>'placar','partida'=>$j['id'],'ga'=>$j['a']<$j['b']?'1':'0','gb'=>$j['a']<$j['b']?'0':'1']);
    }
    validar(count($contagem)===$qtd && min($contagem)===max($contagem) && min($contagem)===intdiv($qtd,4)-1,"$qtd jogadores com carga correta");
    foreach ([5=>4,9=>2,11=>2] as $fase=>$n) {
        $acao(['acao'=>'avancar','fase'=>(string)$fase]);
        for ($k=$fase;$k<$fase+$n;$k++) {
            $extra=$k===12;
            $acao(['acao'=>'eliminatoria','partida'=>(string)$k,'ga'=>$extra?'1':'2','gb'=>'1','pa'=>$extra?'1':'','pb'=>$extra?'0':'']);
        }
    }
    $acao(['acao'=>'homologar']);
    [$agenda,$jogos]=$svc->dados($v);
    $chaves=$svc->chaves($v);
    validar($chaves[9]['horario']-$chaves[5]['horario']===41*60 && $chaves[12]['horario']-$chaves[9]['horario']===41*60,'descanso exato nas transições');
    $todos=array_merge($jogos,$chaves);
    validar(count($todos)===($qtd===16?32:48) && $agenda['homologada']===1,"$qtd participantes, ".count($todos)." jogos homologados");
    validar(MataMata::podio($chaves)===[$seed[1],$seed[3],$seed[2],$seed[4]],"pódio de $qtd inclusive prorrogação");
    usort($todos,fn($a,$b)=>$a['horario']<=>$b['horario']);
    $livre=$descanso=[];
    foreach ($todos as $j) {
        $t=$j['horario'];
        $fim=$t+60*(25+($j['grupo']>4?11:0));
        if ($t<($livre[$j['campo']]??0) || $t<($descanso[$j['a']]??0) || $t<($descanso[$j['b']]??0) ||
            ($t<$agenda['retorno'] && $fim>$agenda['almoco'])) throw new RuntimeException('Conflito de programação.');
        $livre[$j['campo']]=$fim;
        $descanso[$j['a']]=$descanso[$j['b']]=$fim+300;
    }
    validar(true,"sem conflitos, último bloco até ".date('H:i',max($livre)));
    return [$id,$v];
}

function snapshot(PDO $db): array {
    $hashes=[];
    foreach (['usuarios','competicoes','inscricoes','auditoria','sorteios','sorteio_itens','ranking_anterior','agendas','partidas','eliminatorias','historico_resultados','historico_eliminatorias','enquetes','convites','migrations'] as $t) {
        $hashes[$t]=hash('sha256',serialize($db->query("SELECT * FROM $t ORDER BY rowid")->fetchAll(PDO::FETCH_NUM)));
    }
    return $hashes;
}

mkdir("$base/legado");
foreach (['001_admin.sql','002_inscricoes.sql'] as $file) copy("database/migrations/$file","$base/legado/$file");
$con=new Database(true,true);
$con->migrate("$base/legado",true);
(new Auth($con->pdo))->create('arbitro',bin2hex(random_bytes(24)));
(new Inscricoes($con->pdo))->executar(1,'inscrever',['nome'=>'Legado','apelido'=>'Antigo','cidade'=>'Teste','whatsapp'=>'11955551234'],1);
$con->migrate('database/migrations');
validar($con->pdo->query('SELECT apelido FROM inscricoes')->fetchColumn()==='Antigo','inscrição anterior preservada');
[$id16,$v16]=simular($con,16);
[$id20,$v20]=simular($con,20);
validar(!(new Jogos($con->pdo,$id16))->chaves($v20),'isolamento entre torneios completos');
$before=snapshot($con->pdo);
$file=$con->backup();
unset($con);
putenv("LAGO_DATA=$base/restaurado");
mkdir("$base/restaurado");
copy($file,"$base/restaurado/lago.sqlite");
$rest=new Database(false,true);
Database::verify($rest->pdo);
validar($rest->migrate('database/migrations')===0 && snapshot($rest->pdo)===$before,'restauração completa e migração idempotente');
unset($rest);
foreach (['original/backups','original','restaurado','legado',''] as $s) {
    foreach (glob("$base/$s/*") as $file) if (is_file($file)) unlink($file);
    rmdir("$base/$s");
}