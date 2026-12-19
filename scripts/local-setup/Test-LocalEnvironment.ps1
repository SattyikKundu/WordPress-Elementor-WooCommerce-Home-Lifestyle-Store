param([string]$LaragonRoot='C:\laragon')
$ErrorActionPreference='Stop'
. "$PSScriptRoot\Initialize-LocalEnvironment.ps1" -LaragonRoot $LaragonRoot
& $HlsPhp -r "exit(class_exists('ZipArchive') && extension_loaded('mysqli') && extension_loaded('curl') ? 0 : 1);"
if($LASTEXITCODE -ne 0){throw 'Required PHP extensions missing.'}
if(!(Test-NetConnection 127.0.0.1 -Port 3306 -InformationLevel Quiet)){throw 'MySQL unavailable.'}
wp --info
if($LASTEXITCODE -ne 0){throw 'WP-CLI unavailable.'}
