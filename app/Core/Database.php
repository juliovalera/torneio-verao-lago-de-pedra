<?php
declare(strict_types=1);

final class Database
{
    public readonly PDO $pdo;
    private readonly string $dir;
    private $lock;
    private bool $exclusive;

    public function __construct(bool $install = false, bool $exclusive = false, ?string $stage = null)
    {
        $this->exclusive=$exclusive;
        $path = $stage ?? CPANEL_DATA ?? getenv('LAGO_DATA');
        if (!$path || !preg_match('~^(?:/|[A-Za-z]:[\\\\/])~', $path)) {
            throw new RuntimeException('Configure LAGO_DATA com um caminho absoluto privado.');
        }
        if ($install && !is_dir($path) && !mkdir($path, 0700, true)) {
            throw new RuntimeException('Falha ao criar diretório privado.');
        }
        $this->dir = realpath($path) ?: throw new RuntimeException('Diretório privado ausente.');
        $roots = [dirname(__DIR__, 2), $_SERVER['DOCUMENT_ROOT'] ?? ''];
        foreach ($roots as $root) {
            if ($root !== '' && realpath($root) !== false &&
                str_starts_with(strtolower($this->dir . DIRECTORY_SEPARATOR), strtolower(realpath($root) . DIRECTORY_SEPARATOR))) {
                throw new RuntimeException('Dados devem ficar fora do projeto e da raiz pública.');
            }
        }
        $this->lock = fopen($this->dir . '/maintenance.lock', 'c');
        if (!flock($this->lock, $exclusive ? LOCK_EX : LOCK_SH)) {
            throw new RuntimeException('Falha no bloqueio.');
        }
        $file = $this->dir . '/lago.sqlite';
        if (is_link($file)) throw new RuntimeException('Use um arquivo SQLite local no diretório privado.');
        if ($install === is_file($file)) {
            throw new RuntimeException($install ? 'Banco já existe.' : 'Banco ausente. Execute install explicitamente.');
        }
        $this->pdo = new PDO('sqlite:' . $file, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READWRITE | ($install ? PDO::SQLITE_OPEN_CREATE : 0),
        ]);
        $this->pdo->exec('PRAGMA foreign_keys=ON; PRAGMA busy_timeout=5000');
    }

    public function arquivoAvisos(int $evento): string
    {
        return $this->dir.'/avisos-'.$evento.'.json';
    }

    public function arquivoRecuperacao(int $uid): string
    {
        if (!$this->exclusive) throw new RuntimeException('Recuperação exige acesso exclusivo.');
        return $this->dir.'/recuperacao-'.$uid.'.txt';
    }

    public function sessoes(): string
    {
        $dir=$this->dir.'/sessoes';
        if (!is_dir($dir) && !@mkdir($dir,0700) && !is_dir($dir)) {
            throw new RuntimeException('Não foi possível criar o diretório de sessões.');
        }
        if (is_link($dir) || !is_writable($dir)) throw new RuntimeException('Diretório de sessões inválido.');
        return $dir;
    }

    public static function verify(PDO $pdo): void
    {
        if ($pdo->query('PRAGMA integrity_check')->fetchColumn() !== 'ok'
            || $pdo->query('PRAGMA foreign_key_check')->fetch()) {
            throw new RuntimeException('Banco inconsistente.');
        }
    }

    public function backup(): string
    {
        $path = $this->dir . '/backups';
        if (!is_dir($path) && !@mkdir($path, 0700) && !is_dir($path)) {
            throw new RuntimeException('Diretório de backup indisponível.');
        }
        if (is_link($path)) throw new RuntimeException('Use um diretório local para backups.');
        $file = $path . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(6)) . '.sqlite';
        // A lista só exibe cópias finalizadas e verificadas.
        $temp = $file.'.parcial';
        try {
            $this->pdo->prepare('VACUUM INTO ?')->execute([$temp]);
            self::verificarCopia($temp);
            if (!rename($temp,$file)) throw new RuntimeException('Falha ao finalizar backup.');
        } finally {
            if (is_file($temp) && !is_link($temp)) @unlink($temp);
        }
        return $file;
    }

    private static function verificarCopia(string $arquivo): void
    {
        $copia = new PDO('sqlite:'.$arquivo,null,null,[
            PDO::SQLITE_ATTR_OPEN_FLAGS=>PDO::SQLITE_OPEN_READONLY,
            PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        ]);
        self::verify($copia);
        $copia->query('SELECT 1 FROM migrations LIMIT 1');
    }

    public function exclusiva(): bool { return $this->exclusive; }

    public function backupsRecentes(?string $anterior=null): array
    {
        $dir=$this->dir.'/backups';
        if (is_link($dir)) throw new RuntimeException('Pasta de backup inválida.');
        if (!is_dir($dir)) return [];
        $lista=[];
        foreach (new DirectoryIterator($dir) as $item) {
            $nome=$item->getFilename();
            if (!preg_match('/^[0-9]{8}-[0-9]{6}-[a-f0-9]{12}\.sqlite$/D',$nome)
                || $item->isLink() || !$item->isFile() || !$item->isReadable()) continue;
            $lista[$nome]=['data'=>$item->getMTime(),'bytes'=>$item->getSize()];
        }
        uasort($lista,fn($a,$b)=>$b['data']<=>$a['data']);
        $recentes=array_slice($lista,0,10,true);
        if ($anterior && isset($lista[$anterior])) $recentes[$anterior]=$lista[$anterior];
        return $recentes;
    }

    public function caminhoBackup(string $nome, ?string $anterior=null): string
    {
        if (!isset($this->backupsRecentes($anterior)[$nome])) {
            throw new DomainException('Cópia indisponível. Atualize a lista e tente novamente.');
        }
        $arquivo=$this->dir.'/backups/'.$nome;
        self::verificarCopia($arquivo);
        return $arquivo;
    }

    public function abrirBackup(string $nome, ?string $anterior=null)
    {
        $arquivo=$this->caminhoBackup($nome,$anterior);
        $stream=fopen($arquivo,'rb');
        if (!$stream) throw new RuntimeException('Falha ao abrir backup.');
        return $stream;
    }

    public function migrate(string $directory, bool $initial = false): int
    {
        $db = $this->pdo;
        $applied = $initial ? [] : $db->query('SELECT version, checksum FROM migrations')->fetchAll(PDO::FETCH_KEY_PAIR);
        $pending = [];
        foreach (glob($directory . '/*.sql') as $file) {
            $version = basename($file);
            $sql = file_get_contents($file);
            if (isset($applied[$version])) {
                if ($applied[$version] !== hash('sha256', $sql)) {
                    throw new RuntimeException("Migração modificada: $version");
                }
                unset($applied[$version]);
            } else {
                $pending[$version] = $sql;
            }
        }
        if ($applied || ($initial && !$pending)) {
            throw new RuntimeException('Migrações ausentes.');
        }
        if (!$pending) {
            return 0;
        }
        self::verify($db);
        if (!$initial) {
            echo 'Backup: ' . $this->backup() . PHP_EOL;
        }
        $db->beginTransaction();
        try {
            if ($initial) {
                $db->exec('CREATE TABLE migrations(version TEXT PRIMARY KEY, checksum TEXT NOT NULL, applied_at TEXT DEFAULT CURRENT_TIMESTAMP)');
            }
            $record = $db->prepare('INSERT INTO migrations(version,checksum) VALUES(?,?)');
            foreach ($pending as $version => $sql) {
                $db->exec($sql);
                $record->execute([$version, hash('sha256', $sql)]);
            }
            self::verify($db);
            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }
        return count($pending);
    }
}
