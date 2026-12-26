$ErrorActionPreference = 'Stop'
. "$PSScriptRoot\..\local-setup\Initialize-LocalEnvironment.ps1"
function Invoke-WP {
    $out = & $HlsPhp $HlsCli "--path=$HlsRoot" @args
    if ($LASTEXITCODE -ne 0) { throw "WP-CLI failed: $args" }
    return (($out -join "`n").Trim())
}
if ((Invoke-WP option get home) -ne 'http://home-lifestyle-store.test') { throw 'Wrong site' }
$config = Get-Content "$PSScriptRoot\..\..\exports\navigation\menu-configuration.json" -Raw | ConvertFrom-Json
# Resolve exact page paths through WordPress, not WP-CLI list filters.
function Get-HlsPage([string]$slug) {
    if ($slug -notmatch '^[a-z0-9_-]+$') { throw "Invalid page slug: $slug" }
    $php = ' $p = get_page_by_path("' + $slug + '", OBJECT, "page"); if (!$p) { WP_CLI::error("Page not found"); } echo wp_json_encode(array("ID"=>(int)$p->ID,"post_name"=>$p->post_name,"post_status"=>$p->post_status,"url"=>get_permalink($p)));'
    $encoded = [Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes($php))
    $page = Invoke-WP eval "eval(base64_decode('$encoded'));" | ConvertFrom-Json
    if (!$page.ID -or $page.post_name -ne $slug) { throw "Page resolution failed: $slug" }
    return $page
}
foreach ($slug in @($config.primary + $config.footer | ForEach-Object { $_[0] } | Select-Object -Unique)) {
    $p = Get-HlsPage $slug
    if ($p.post_status -ne 'publish') { throw "Missing published page: $slug" }
    $url = [uri]$p.url
    if ($url.Host -ne 'home-lifestyle-store.test') { throw "Unexpected URL: $url" }
    $r = Invoke-WebRequest $url -UseBasicParsing -TimeoutSec 30
    if ($r.StatusCode -ne 200) { throw "HTTP failure: $slug" }
    Write-Host "[PASS] $slug HTTP 200"
}
Invoke-WP menu list | Write-Host
Invoke-WP menu item list 'HLS Primary' | Write-Host
Invoke-WP menu item list 'HLS Footer' | Write-Host
Write-Host 'Review menu assignments, rendered links, keyboard and touch manually.'
