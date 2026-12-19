param([string]$LaragonRoot='C:\laragon')

$ErrorActionPreference='Stop'

. "$PSScriptRoot\..\local-setup\Initialize-LocalEnvironment.ps1" -LaragonRoot $LaragonRoot

& $HlsPhp $HlsCli "--path=$HlsRoot" core is-installed
if ($LASTEXITCODE -ne 0) { throw 'WordPress unavailable.' }

& $HlsPhp $HlsCli "--path=$HlsRoot" db query 'SELECT 1 AS connectivity_test;'
if ($LASTEXITCODE -ne 0) { throw 'Database unavailable.' }

$base = & $HlsPhp $HlsCli "--path=$HlsRoot" option get home
if ($LASTEXITCODE -ne 0 -or !$base) { throw 'Cannot read site URL.' }
$base = "$base".Trim().TrimEnd('/')

$links = @(& $HlsPhp $HlsCli "--path=$HlsRoot" post list --post_type=post --post_status=publish --field=url)
if ($LASTEXITCODE -ne 0) { throw 'Post lookup failed.' }

$link = $links | Where-Object { $_ -match '^https?://' } | Select-Object -First 1
if (!$link) { throw 'No published post URL returned.' }

foreach ($url in @("$base/","$base/wp-login.php",$link)) {
    $r = Invoke-WebRequest -Uri $url -UseBasicParsing -TimeoutSec 20
    if ($r.StatusCode -ne 200) { throw "HTTP failure: $url" }
    Write-Host "HTTP 200: $url"
}

& $HlsPhp $HlsCli "--path=$HlsRoot" eval '$r=wp_remote_get(''https://api.wordpress.org/core/version-check/1.7/''); exit(!is_wp_error($r) && wp_remote_retrieve_response_code($r)===200 ? 0 : 1);'
if ($LASTEXITCODE -ne 0) { throw 'WordPress API connectivity failed.' }

Write-Host '[PASS] WordPress outbound HTTPS'

& $HlsPhp $HlsCli "--path=$HlsRoot" core verify-checksums
if ($LASTEXITCODE -ne 0) { throw 'Core integrity failed.' }

Write-Host '[PASS] WordPress environment acceptance'
