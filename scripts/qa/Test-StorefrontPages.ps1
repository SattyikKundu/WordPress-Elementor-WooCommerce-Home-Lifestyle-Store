$ErrorActionPreference = 'Stop'
. "$PSScriptRoot\..\local-setup\Initialize-LocalEnvironment.ps1"
function Invoke-HlsWP {
    $output = & $HlsPhp $HlsCli "--path=$HlsRoot" @args
    if ($LASTEXITCODE -ne 0) { throw "WP-CLI failed: $args" }
    return (($output -join "`n").Trim())
}
# Resolve page identities and homepage options in the same WordPress runtime.
$code = @'
$slugs = array('home','home-decor','workspace-essentials','stationery','home-organization');
$result = array('environment'=>wp_get_environment_type(),'front'=>(int)get_option('page_on_front'),'mode'=>get_option('show_on_front'),'pages'=>array());
foreach ($slugs as $slug) {
    $p = get_page_by_path($slug, OBJECT, 'page');
    if (!$p || $p->post_status !== 'publish') { WP_CLI::error('Missing published page: '.$slug); }
    $result['pages'][] = array('slug'=>$slug,'id'=>(int)$p->ID,'url'=>get_permalink($p),'editor'=>get_post_meta($p->ID,'_elementor_edit_mode',true));
}
echo wp_json_encode($result);
'@
# Base64 avoids Windows PowerShell native-command quote handling.
$encoded = [Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes($code))
$expression = "eval(base64_decode('$encoded'));"
$raw = Invoke-HlsWP eval $expression
$data = ConvertFrom-Json -InputObject $raw
if ($data.environment -ne 'local') { throw 'Expected local environment.' }
$homePage = @($data.pages | Where-Object { $_.slug -eq 'home' })
if ($homePage.Count -ne 1) { throw 'Expected exactly one homepage.' }
Write-Host "Homepage ID: $($homePage[0].id); assigned ID: $($data.front); mode: $($data.mode)"
if ($data.mode -ne 'page' -or [int]$data.front -ne [int]$homePage[0].id) { throw 'Incorrect static homepage assignment.' }
foreach ($page in $data.pages) {
    $id = [string]$page.id
    if ($page.editor -ne 'builder') { throw "Elementor edit mode missing: $($page.slug)" }
    $uri = [uri]$page.url
    if ($uri.Host -ne 'home-lifestyle-store.test') { throw "Unexpected local URL: $uri" }
    $response = Invoke-WebRequest -Uri $uri -UseBasicParsing -TimeoutSec 30
    if ($response.StatusCode -ne 200) { throw "HTTP failure: $($page.slug)" }
    $pattern = 'data-elementor-id\s*=\s*["'']' + [regex]::Escape($id) + '["'']'
    if ($response.Content -notmatch $pattern) { throw "Elementor page markup missing: $($page.slug) (ID $id)" }
    Write-Host "[PASS] $($page.slug) (ID $id): HTTP 200, Elementor markup"
}
Write-Host '[PASS] Static homepage and five storefront pages verified.'
