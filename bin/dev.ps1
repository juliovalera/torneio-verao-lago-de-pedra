$ErrorActionPreference = 'Stop'
Set-Location (Split-Path $PSScriptRoot)
$php = (Get-Command php.exe).Source
$ext = Join-Path (Split-Path $php) ext
$env:LAGO_ENV = 'local'
$env:LAGO_DATA = Join-Path $env:LOCALAPPDATA 'LagoDePedra\dev'
$env:LAGO_BASE = '/projetos/lagodepedra'
$options = @('-n','-d',"extension_dir=$ext",'-d','extension=pdo_sqlite','-d','date.timezone=America/Sao_Paulo')
if ($env:OPENAI_API_KEY -and (Test-Path (Join-Path $ext 'php_curl.dll'))) {
    $options += @('-d','extension=curl')
}
if ($args[0] -eq 'serve') {
    & $php @options -S 127.0.0.1:8080 -t public bin/router.php
} elseif ($args[1] -eq 'admin') {
    $input | & $php @options @args
} else {
    & $php @options @args
}
exit $LASTEXITCODE

