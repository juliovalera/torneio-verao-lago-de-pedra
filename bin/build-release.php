<?php
declare(strict_types=1);

if (PHP_SAPI!=='cli') exit;
chdir(dirname(__DIR__));
$version=$argv[1]??'';
if (!preg_match('/^\d+\.\d+\.\d+$/D',$version) || !str_contains(file_get_contents('CHANGELOG.md'),"## $version — ")) {
    throw new RuntimeException('Informe uma versão registrada no CHANGELOG.');
}
$archive="lagodepedra-v$version.zip";
require_once 'config/app.php';
if ($version!==APP_VERSION) throw new RuntimeException('Versão diferente da exibida no sistema.');
$files=[];
foreach (file('deploy/manifesto.txt',FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $source) {
    if (!preg_match('~^(?:deploy/(?:index\.php|\.htaccess)|CHANGELOG\.md|bin/console\.php|logo/escudo2\.png|app/(?:Core|Services|Views)/[a-zA-Z0-9_-]+\.php|config/app\.php|database/migrations/[0-9]{3}_[a-z_]+\.sql|public/(?:index\.php|style\.css|urna\.js|contador\.js|relogio\.js|relatorio\.js|letras\.js|voz\.js))$~D',$source)
        || !is_file($source) || is_link($source) || !str_starts_with(realpath($source),getcwd().DIRECTORY_SEPARATOR)) {
        throw new RuntimeException("Origem inválida: $source");
    }
    $path=preg_replace('~^deploy/~','',$source);
    if (isset($files[$path])) throw new RuntimeException('Destino repetido.');
    $data=file_get_contents($source);
    if ($data==='' || preg_match('/sk-[a-zA-Z0-9_-]{20,}|-----BEGIN [A-Z ]*PRIVATE KEY-----|SQLite format 3\x00/',$data)) {
        throw new RuntimeException("Revise $source antes de empacotar.");
    }
    $files[$path]=$data;
}
foreach (['.htaccess','index.php','CHANGELOG.md','config/app.php','public/index.php','bin/console.php'] as $item) {
    if (!isset($files[$item])) throw new RuntimeException("Ausente: $item");
}
$zip=new ZipArchive();
if ($zip->open($archive,ZipArchive::CREATE | ZipArchive::EXCL)!==true) throw new RuntimeException('Destino existente ou inacessível.');
foreach ($files as $name=>$bytes) {
    if (!$zip->addFromString($name,$bytes)) throw new RuntimeException("Falha ao inserir $name");
}
if (!$zip->close()) throw new RuntimeException('Falha ao fechar ZIP.');
echo $archive.' · '.count($files).' arquivos · '.filesize($archive)." bytes\n";
echo hash_file('sha256',$archive).PHP_EOL;