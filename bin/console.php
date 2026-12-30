<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__) . '/config/app.php';
$command = $argv[1] ?? '';
try {
    if ($command==='avisos') {
        $db=new Database();
        $ok=true;
        foreach ((new Inscricoes($db->pdo))->competicoes() as $evento) {
            if (!(new Avisos($db,$evento['id']))->processar()) $ok=false;
        }
        echo $ok?"Avisos processados.\n":"Verifique os avisos no painel.\n";
        exit($ok?0:1);
    }
    if ($command === 'check') {
        $db = new PDO('sqlite::memory:');
        $version = $db->query('SELECT sqlite_version()')->fetchColumn();
        echo PHP_VERSION . " / SQLite $version / " . date_default_timezone_get() . PHP_EOL;
        exit((int)(PHP_VERSION_ID < 80100 || version_compare($version, '3.27', '<')));
    }
    if (!in_array($command, ['install','migrate','backup','admin'], true)) {
        throw new InvalidArgumentException('Use check, install, migrate, backup, avisos ou admin LOGIN.');
    }
    $initial = $command === 'install';
    if ($command === 'admin') {
        if (stream_isatty(STDIN)) throw new RuntimeException('Forneça a senha pela entrada padrão redirecionada.');
        $password = rtrim(stream_get_contents(STDIN), "\r\n");
    }
    $db = new Database($initial, true);
    if ($command === 'admin') {
        (new Auth($db->pdo))->create($argv[2] ?? '', $password);
        echo "Administrador criado.\n";
    } elseif ($command === 'backup') {
        echo $db->backup() . PHP_EOL;
    } else {
        echo $db->migrate(dirname(__DIR__) . '/database/migrations', $initial) . " migração(ões) aplicada(s).\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}