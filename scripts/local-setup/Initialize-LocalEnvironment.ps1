param([string]$LaragonRoot='C:\laragon',[string]$PhpDirectory,[string]$MysqlDirectory)
# Dot-source this script to expose wp in the current terminal.
if(!$PhpDirectory){$p=Get-Process php-cgi -ErrorAction SilentlyContinue | Select-Object -First 1;if(!$p){throw 'Start Laragon and open the local site, or supply PhpDirectory.'};$PhpDirectory=Split-Path $p.Path}
if(!$MysqlDirectory){$p=Get-Process mysqld -ErrorAction SilentlyContinue | Select-Object -First 1;if(!$p){throw 'Start MySQL or supply MysqlDirectory.'};$MysqlDirectory=Split-Path $p.Path}
$HlsPhp=Join-Path $PhpDirectory 'php.exe'
$HlsCli=Join-Path $LaragonRoot 'bin\wp-cli\wp-cli.phar'
$HlsRoot=Join-Path $LaragonRoot 'www\home-lifestyle-store'
foreach($f in @($HlsPhp,$HlsCli,(Join-Path $MysqlDirectory 'mysql.exe'),(Join-Path $HlsRoot 'wp-load.php'))){if(!(Test-Path $f)){throw "Missing prerequisite: $f"}}
$env:Path="$PhpDirectory;$MysqlDirectory;$env:Path"
function wp { & $HlsPhp $HlsCli "--path=$HlsRoot" @args }
