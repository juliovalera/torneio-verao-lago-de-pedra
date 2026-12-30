<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit;
chdir(dirname(__DIR__));
$tmp = sys_get_temp_dir() . '/lago-test-' . bin2hex(random_bytes(8));
mkdir($tmp, 0700);
putenv("LAGO_DATA=$tmp");
putenv('LAGO_ENV=test');
putenv('OPENAI_API_KEY');
putenv('LAGO_BASE=/projetos/lagodepedra');
require 'config/app.php';

function check(bool $ok, string $name): void {
    if (!$ok) throw new RuntimeException("Falha: $name");
    echo "OK $name\n";
}

$php = [PHP_BINARY];
if (!php_ini_loaded_file()) {
    array_push($php, '-n', '-d', 'extension_dir='.ini_get('extension_dir'), '-d','extension=pdo_sqlite');
}
function console(array $args, string $input = '', bool $success = true): void {
    global $php;
    $process = proc_open([...$php,'bin/console.php',...$args], [['pipe','r'],['pipe','w'],['pipe','w']],$pipes);
    fwrite($pipes[0], $input);
    fclose($pipes[0]);
    $out = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $status = proc_close($process);
    check(($status === 0) === $success, implode(' ', $args) . " ($status) $out");
}
console(['migrate'],'',false);
console(['install']);
console(['install'],'',false);
console(['migrate']);
$password = bin2hex(random_bytes(16));
console(['admin','teste'], 'curta', false);
console(['admin','teste'], $password);
console(['backup']);
$db = new Database(false,true);
$dir = "$tmp/sql";
mkdir($dir);
foreach (glob('database/migrations/*.sql') as $migration) copy($migration,$dir.'/'.basename($migration));
file_put_contents("$dir/990.sql",'CREATE TABLE exemplo(id INTEGER);');
check($db->migrate($dir) === 1, 'atualização');
file_put_contents("$dir/991.sql",'DELETE FROM usuarios; INVALID SQL;');
try {
    $db->migrate($dir);
    throw new RuntimeException('Falha esperada');
} catch (PDOException $e) {
    check($db->pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn() === 1, 'rollback preservou usuário');
}
$copies = glob("$tmp/backups/*.sqlite");
check(count($copies) === 3, 'backup antes de cada atualização');
foreach ($copies as $file) {
    $copy = new PDO('sqlite:' . $file);
    check(password_verify($password, $copy->query('SELECT senha_hash FROM usuarios')->fetchColumn()), 'backup legível com hash');
    unset($copy);
}
$db->pdo->exec("UPDATE competicoes SET prazo='2099-12-31T23:59'");
unset($db);
$socket = stream_socket_server('tcp://127.0.0.1:0');
$addr = stream_socket_get_name($socket,false);
fclose($socket);
$server = proc_open([...$php,'-d',"session.save_path=$tmp",'-S',$addr,'-t','public','bin/router.php'],
    [['pipe','r'],['file',"$tmp/server.log",'a'],['file',"$tmp/server.log",'a']],$pipes);
$cookie = '';
function request(string $route, int $expected, ?array $post = null): string {
    global $cookie, $addr;
    $ctx = stream_context_create(['http'=>[
        'method'=>$post === null ? 'GET':'POST', 'timeout'=>4, 'ignore_errors'=>true, 'follow_location'=>0,
        'header'=>"Cookie: $cookie\r\nContent-Type: application/x-www-form-urlencoded",
        'content'=>http_build_query($post ?? [])
    ]]);
    $body = file_get_contents("http://$addr" . BASE_PATH . $route, false, $ctx);
    $headers = implode("\n",$http_response_header);
    check(str_contains($http_response_header[0], " $expected "), "$route HTTP $expected");
    if (preg_match('/Set-Cookie: (LAGOADMIN=[^;]*)/', $headers,$m)) $cookie = $m[1];
    return $body;
}
function token(string $html): string {
    if (!preg_match('/name="csrf" value="([a-f0-9]+)"/',$html,$m)) throw new RuntimeException('Sem CSRF');
    return $m[1];
}
try {
    for ($i=0;$i<60;$i++) {
        if ($ready = @stream_socket_client("tcp://$addr", $errno, $errstr, 0.2)) {
            fclose($ready);
            break;
        }
        usleep(50000);
    }
    check(str_contains(request('/',200),TITLE),'título');
    request('/style.css',200);
    check(request('/escudo.png?v=2',200) === file_get_contents('logo/escudo2.png'), 'escudo oficial');
    request('/logout',405);
    request('/config/app.php',404);
    $home = request('/',200);
    if (getenv('LAGO_PRINT_TEST')) file_put_contents(getenv('LAGO_PRINT_TEST').'/inicio.html',str_replace([BASE_PATH.'/',token($home)],['./',''],$home));
    foreach (['torneio','inscricoes','regulamento'] as $section) {
        check(str_contains($home, 'id="'.$section.'"') && str_contains($home, BASE_PATH.'/#'.$section), $section);
    }
    foreach (['/lago.sqlite','/backups/db.sqlite','/config/app.php','/../AGENTS.md'] as $path) request($path,404);
    request('/admin',303);
    $loginView=request('/login',200);
    $csrf = token($loginView);
    if (getenv('LAGO_PRINT_TEST')) file_put_contents(getenv('LAGO_PRINT_TEST').'/login.html',str_replace([BASE_PATH.'/',$csrf],['./',''],$loginView));
    check(is_dir("$tmp/sessoes"),'sessões em armazenamento privado');
    $old = $cookie;
    request('/login',403,[]);
    request('/login',401,['csrf'=>$csrf,'login'=>'teste','password'=>'incorreta']);
    request('/login',303,['csrf'=>$csrf,'login'=>'teste','password'=>$password]);
    check($old !== $cookie,'renovação da sessão');
    $page = request('/admin',200);
    check(str_contains($page,'<strong>teste</strong>'),'painel protegido');
    require __DIR__.'/inscricoes.php';
    require __DIR__.'/duplicidades.php';
    require __DIR__.'/urna.php';
    require __DIR__.'/enquete.php';
    $panelBackup=request('/admin?evento=1',200);
    $backupForm=['csrf'=>token($panelBackup),'evento'=>'1','acao'=>'criar_backup'];
    $endpoint='/index.php?acao=admin';
    request($endpoint,403,['csrf'=>'incorreto']+$backupForm);
    request('/',422,$backupForm);
    request($endpoint,303,$backupForm);
    $list=request('/admin?evento=1',200);
    check((bool)preg_match('/<option value="([0-9]{8}-[0-9]{6}-[a-f0-9]{12}\.sqlite)" selected/',$list,$found),'cópia selecionada no painel');
    $download=['acao'=>'baixar_backup','copia'=>$found[1],'senha_backup'=>$password]+$backupForm;
    request($endpoint,422,['senha_backup'=>'errada']+$download);
    request($endpoint,422,['copia'=>'../lago.sqlite']+$download);
    request($endpoint,403,['csrf'=>'']+$download);
    $raw=request($endpoint,200,$download);
    check($raw===file_get_contents("$tmp/backups/".$found[1]),'download íntegro');
    file_put_contents("$tmp/verificacao.sqlite",$raw);
    $verified=new PDO("sqlite:$tmp/verificacao.sqlite");
    Database::verify($verified);
    check($verified->query('SELECT COUNT(*) FROM competicoes')->fetchColumn()>=2 && $verified->query('SELECT COUNT(*) FROM partidas')->fetchColumn()>0,'backup completo com competições e jogos');
    unset($verified);
    $bad='20991231-235959-abcdefffffff.sqlite';
    file_put_contents("$tmp/backups/$bad",'arquivo de teste inválido');
    request($endpoint,422,['copia'=>$bad]+$download);
    check(!str_contains(request('/',200),'senha_backup'),'backup ausente na página pública');
    require __DIR__.'/restauracao.php';
    request('/logout',403,['csrf'=>$csrf]);
    request('/logout',303,['csrf'=>token($page)]);
    request('/admin?evento=1&relatorio=historico&formato=csv',303);
    request('/admin',303);
    $csrf = token(request('/login',200));
    request($endpoint,303,['csrf'=>$csrf]+$download);

    check((new Database())->pdo->query("SELECT COUNT(*) FROM auditoria WHERE competicao_id IS NULL AND acao NOT LIKE 'restauracao %'")->fetchColumn() === 5, 'auditoria de entrada e saída');
    require __DIR__.'/conta.php';
} catch (Throwable $e) {
    echo file_get_contents("$tmp/server.log");
    throw $e;
} finally {
    fclose($pipes[0]);
    proc_terminate($server);
    proc_close($server);
}
foreach (['/sql','/backups','/sessoes',''] as $sub) {
    foreach (glob($tmp.$sub.'/*') as $file) if (is_file($file)) unlink($file);
    rmdir($tmp.$sub);
}
echo "Testes concluídos.\n";