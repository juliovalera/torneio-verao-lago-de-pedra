<?php
declare(strict_types=1);

final class Instalador
{
    // O caminho é derivado do código no disco, nunca de um campo enviado pelo navegador.
    public static function cpanel(): ?string
    {
        if (getenv('LAGO_DATA')!==false && getenv('LAGO_DATA')!=='') return null;
        $project=dirname(__DIR__,2);
        $dir=$project;
        while (basename($dir)!=='public_html' && dirname($dir)!==$dir) {
            $dir=dirname($dir);
        }
        if (basename($dir)!=='public_html') {
            // Domínio adicional diretamente na pasta inicial da conta.
            $dir=dirname($project,2);
            if (basename($dir)!=='projetos.tec.br' || basename(dirname($project))!=='projetos'
                || basename($project)!=='lagodepedra') return null;
        }
        $path=dirname($dir).DIRECTORY_SEPARATOR.'lagodepedra-private';
        $root=$_SERVER['DOCUMENT_ROOT']??'';
        if ($root!=='') {
            $real=realpath($root);
            if ($real===false || str_starts_with(strtolower($path.DIRECTORY_SEPARATOR),
                strtolower(rtrim($real,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR))) return null;
        }
        return is_link($path) ? null : $path;
    }

    public static function existente(string $dir): bool
    {
        clearstatcache();
        return file_exists($dir.'/lago.sqlite') || is_link($dir.'/lago.sqlite') || file_exists($dir.'/instalado.lock');
    }

    public static function diagnostico(string $evento): void
    {
        $dir=CPANEL_DATA;
        if ($dir===null || !is_dir($dir) || is_link($dir) || self::existente($dir)) return;
        $file=$dir.'/diagnostico-instalacao.log';
        if (is_link($file) || (file_exists($file) && (!is_file($file) || filesize($file)>=32768))) return;
        // Apenas eventos internos e códigos HTTP. Nunca registrar a URL ou campos enviados.
        $status=(int)($_SERVER['REDIRECT_STATUS']??0);
        $method=($_SERVER['REQUEST_METHOD']??'')==='POST' ? 'POST' : 'outro';
        @file_put_contents($file,date('Y-m-d H:i:s')." $method $evento status_interno=$status\n",FILE_APPEND|LOCK_EX);
    }

    public static function preparar(string $dir): void
    {
        if (!extension_loaded('pdo_sqlite')) throw new DomainException('Ative a extensão pdo_sqlite no PHP da hospedagem.');
        if (version_compare((new PDO('sqlite::memory:'))->query('SELECT sqlite_version()')->fetchColumn(),'3.27','<')) {
            throw new DomainException('A instalação requer SQLite 3.27 ou superior.');
        }
        if ((!is_dir($dir) && !@mkdir($dir,0700) && !is_dir($dir)) || !is_writable($dir) || is_link($dir)) {
            throw new DomainException('Sem acesso à pasta privada. Verifique se o PHP pode gravar em lagodepedra-private fora da pasta do domínio.');
        }
        if (self::existente($dir)) throw new DomainException('Instalação bloqueada. Verifique o banco existente.');
        $file=$dir.'/codigo-instalacao.txt';
        if (!file_exists($file)) {
            $h=@fopen($file,'xb');
            if ($h) {
                try {
                    if (fwrite($h,bin2hex(random_bytes(16)))!==32) throw new RuntimeException('Falha ao gravar código.');
                } finally { fclose($h); }
            }
        }
        if (is_link($file) || !is_readable($file) || filesize($file)!==32) {
            throw new DomainException('Não foi possível preparar o código de instalação na pasta privada.');
        }
    }

    public static function criar(string $dir,string $codigo,string $login,string $senha,string $confirmacao): void
    {
        $lock=fopen($dir.'/maintenance.lock','c');
        if (!$lock || !flock($lock,LOCK_EX)) throw new RuntimeException('Falha no bloqueio de instalação.');
        try {
            if (self::existente($dir)) throw new DomainException('Já existe uma instalação. Nenhum dado foi alterado.');
            $file=$dir.'/codigo-instalacao.txt';
            $esperado=file_get_contents($file);
            if (!is_string($esperado) || strlen($esperado)!==32 || !hash_equals($esperado,trim($codigo))) {
                throw new DomainException('Código de instalação inválido.');
            }
            if ($senha!==$confirmacao) throw new DomainException('As senhas não coincidem.');
            $stage=$dir.'/nova-'.bin2hex(random_bytes(12));
            if (!mkdir($stage,0700)) throw new RuntimeException('Não foi possível preparar a instalação.');
            try {
                $db=new Database(true,true,$stage);
                $db->migrate(dirname(__DIR__,2).'/database/migrations',true);
                (new Auth($db->pdo))->create(trim($login),$senha);
                Database::verify($db->pdo);
                unset($db);
                if (self::existente($dir) || !rename($stage.'/lago.sqlite',$dir.'/lago.sqlite')) {
                    throw new RuntimeException('Não foi possível concluir a instalação.');
                }
                if (!rename($file,$dir.'/instalado.lock')) error_log('Verifique o bloqueio adicional do instalador.');
            } finally {
                unset($db);
                foreach (['lago.sqlite','maintenance.lock'] as $name) {
                    if (is_file($stage.'/'.$name)) unlink($stage.'/'.$name);
                }
                @rmdir($stage);
            }
        } finally {
            flock($lock,LOCK_UN);
            fclose($lock);
        }
    }
}