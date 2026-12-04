# Starts only the isolated database created for this workspace. Does not initialize or delete data.
$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot
$dataPath = Join-Path $projectRoot 'storage/mysql-host'
$serverPath = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe'
if (-not (Test-Path -LiteralPath (Join-Path $dataPath 'ibdata1'))) { throw 'Isolated database missing. Configure your own MySQL using README.md.' }
if (-not (Test-Path -LiteralPath $serverPath)) { throw 'Update the serverPath for your local MySQL installation.' }
if (Get-NetTCPConnection -LocalPort 3308 -State Listen -ErrorAction SilentlyContinue) { Write-Output 'Port 3308 already has a listener. Verify it belongs to this project.'; exit }
$serverArgs = @('--no-defaults','--basedir=C:/laragon/bin/mysql/mysql-8.4.3-winx64',('"--datadir=' + $dataPath + '"'),'--port=3308','--bind-address=127.0.0.1','--mysqlx=OFF','--console')
Start-Process -FilePath $serverPath -ArgumentList $serverArgs -WindowStyle Hidden -RedirectStandardOutput (Join-Path $dataPath 'stdout.log') -RedirectStandardError (Join-Path $dataPath 'stderr.log')
Write-Output 'Started local MySQL on 127.0.0.1:3308. Credentials remain in ignored .env.'
