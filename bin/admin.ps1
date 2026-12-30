param([Parameter(Mandatory=$true)][string]$Login)
$secret = Read-Host 'Senha (12 a 72 bytes)' -AsSecureString
$OutputEncoding = [Text.UTF8Encoding]::new($false)
[System.Net.NetworkCredential]::new('', $secret).Password | & "$PSScriptRoot/dev.ps1" bin/console.php admin $Login
exit $LASTEXITCODE