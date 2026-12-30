<?php
$frase='CONFIRMO A RESTAURAÇÃO';
$arquivo=$found[1];
$comparar=['acao'=>'prever_backup','copia'=>$arquivo]+$backupForm;
request($endpoint,422,['copia'=>$bad]+$comparar);
request($endpoint,422,['copia'=>'../lago.sqlite']+$comparar);
foreach ($copies as $antiga) {
    $n=(new PDO('sqlite:'.$antiga))->query('SELECT count(*) FROM migrations')->fetchColumn();
    if ($n<7) { request($endpoint,422,['copia'=>basename($antiga)]+$comparar); break; }
}
function revisarCopia(array $form): string {
    request('/index.php?acao=admin',303,$form);
    $html=request('/admin?evento=1&revisar=1',200);
    check(str_contains($html,'CONFIRMO A RESTAURAÇÃO') && str_contains($html,'value="restaurar_backup" disabled'),'restauração bloqueada por padrão');
    if (!preg_match('/name="chave_restauro" value="([a-f0-9]+)"/',$html,$m)) throw new RuntimeException('Sem prévia de restauração');
    return $m[1];
}
$live=new PDO("sqlite:$tmp/lago.sqlite");
$original=$live->query('SELECT nome FROM competicoes WHERE id=1')->fetchColumn();
$live->exec("UPDATE competicoes SET nome='Versão mais recente' WHERE id=1");
$nomeAtual=fn()=>$live->query('SELECT nome FROM competicoes WHERE id=1')->fetchColumn();
$ok=['acao'=>'restaurar_backup','frase'=>$frase,'senha_backup'=>$password]+$backupForm;
request($endpoint,422,$ok);
$key=revisarCopia($comparar);
request($endpoint,403,['csrf'=>'','chave_restauro'=>$key]+$ok);
request($endpoint,422,['frase'=>$frase.' ','chave_restauro'=>$key]+$ok);
request($endpoint,422,['chave_restauro'=>$key]+$ok);
request($endpoint,422,['chave_restauro'=>revisarCopia($comparar),'senha_backup'=>'senha errada']+$ok);
$key=revisarCopia($comparar);
request($endpoint,303,['acao'=>'cancelar_restauro']+$backupForm);
request($endpoint,422,['chave_restauro'=>$key]+$ok);
$key=revisarCopia($comparar);
$live->exec("UPDATE competicoes SET nome='Inscrição posterior' WHERE id=1");
request($endpoint,422,['chave_restauro'=>$key]+$ok);
check($nomeAtual()==='Inscrição posterior','mudança após prévia bloqueia restauração');
$key=revisarCopia($comparar);
request($endpoint,303,['chave_restauro'=>$key]+$ok);
check($nomeAtual()===$original,'restauração dos torneios');
$page=request('/admin',200);
check(str_contains($page,'Restauração concluída') && str_contains($page,'Recuperar estado anterior'),'recuperação oferecida');
request($endpoint,403,['chave_restauro'=>$key]+$ok);
$log=$live->query("SELECT acao FROM auditoria WHERE acao LIKE 'restauracao concluida %' ORDER BY id DESC LIMIT 1")->fetchColumn();
$anterior=explode(' ',$log)[3];
check(is_file("$tmp/backups/$anterior"),'backup preventivo antes da troca');
$csrfNovo=token($page);
$key=revisarCopia(['csrf'=>$csrfNovo,'copia'=>$anterior]+$comparar);
request($endpoint,303,['csrf'=>$csrfNovo,'chave_restauro'=>$key]+$ok);
check($nomeAtual()==='Inscrição posterior','retorno ao estado anterior');
Database::verify($live);
// Interrompe a gravação no banco descartável depois da remoção das linhas antigas.
$_SESSION=['uid'=>1];
$_SERVER['REMOTE_ADDR']='127.0.0.1';
$previewFalha=(new Restauracao(new Database()))->previa($arquivo,1,1);
$bancoFalha=new Database(false,true);
$bancoFalha->pdo->exec("CREATE TEMP TRIGGER interromper AFTER INSERT ON main.inscricoes BEGIN SELECT RAISE(ABORT,'falha_simulada'); END");
$antesFalha=$live->query("SELECT count(*) FROM partidas")->fetchColumn();
try {
    (new Restauracao($bancoFalha))->confirmar($previewFalha,1,1,$previewFalha['nonce'],$frase,'teste',$password);
    throw new RuntimeException('O teste deveria abortar');
} catch (PDOException $falha) {
    check(str_contains($falha->getMessage(),'falha_simulada'),'falha durante a cópia');
}
unset($falha,$bancoFalha,$_SESSION,$_SERVER['REMOTE_ADDR']);
check($nomeAtual()==='Inscrição posterior' && $antesFalha===$live->query('SELECT count(*) FROM partidas')->fetchColumn(),'falha reverte a restauração inteira');
Database::verify($live);
check($live->query("SELECT count(*) FROM auditoria WHERE acao LIKE 'restauracao concluida %'")->fetchColumn()===2,'histórico de restaurações preservado');
$page=request('/admin',200);
unset($nomeAtual,$live);