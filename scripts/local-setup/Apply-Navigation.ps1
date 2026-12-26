$ErrorActionPreference = 'Stop'
. "$PSScriptRoot\Initialize-LocalEnvironment.ps1"
$repo = (Resolve-Path "$PSScriptRoot\..\..").Path
function Invoke-WP {
    $out = & $HlsPhp $HlsCli "--path=$HlsRoot" @args
    if ($LASTEXITCODE -ne 0) { throw "WP-CLI failed: $args" }
    return (($out -join "`n").Trim())
}
if ((git branch --show-current) -ne 'feature/navigation-accessibility') { throw 'Wrong branch' }
if ((Invoke-WP eval 'echo wp_get_environment_type();') -ne 'local') { throw 'Local only' }
if ((Invoke-WP option get home) -ne 'http://home-lifestyle-store.test') { throw 'Wrong site' }
$config = Get-Content "$repo\exports\navigation\menu-configuration.json" -Raw | ConvertFrom-Json
# Resolve exact page paths through WordPress, not WP-CLI list filters.
function Get-HlsPage([string]$slug) {
    if ($slug -notmatch '^[a-z0-9_-]+$') { throw "Invalid page slug: $slug" }
    $php = ' $p = get_page_by_path("' + $slug + '", OBJECT, "page"); if (!$p) { WP_CLI::error("Page not found"); } echo wp_json_encode(array("ID"=>(int)$p->ID,"post_name"=>$p->post_name,"post_status"=>$p->post_status));'
    $encoded = [Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes($php))
    $page = Invoke-WP eval "eval(base64_decode('$encoded'));" | ConvertFrom-Json
    if (!$page.ID -or $page.post_name -ne $slug) { throw "Page resolution failed: $slug" }
    return $page
}
$ids = @{}
foreach ($slug in @($config.primary + $config.footer | ForEach-Object { $_[0] } | Select-Object -Unique)) {
    $p = Get-HlsPage $slug
    $ids[$slug] = $p.ID
    Write-Host "[PASS] Resolved $slug (ID $($p.ID))"
}
# Query menu objects and actual item counts in WordPress, including draft items.
$php = @'
$result = array();
foreach (array('HLS Primary', 'HLS Footer') as $name) {
    $menu = wp_get_nav_menu_object($name);
    if (!$menu || is_wp_error($menu)) { WP_CLI::error('Missing menu: '.$name); }
    $items = get_objects_in_term((int)$menu->term_id, 'nav_menu');
    if (is_wp_error($items)) { WP_CLI::error('Cannot inspect menu: '.$name); }
    $result[] = array('name'=>$name, 'id'=>(int)$menu->term_id, 'item_count'=>count($items));
}
echo wp_json_encode($result);
'@
$encoded = [Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes($php))
$menus = Invoke-WP eval "eval(base64_decode('$encoded'));" | ConvertFrom-Json
foreach ($name in @('HLS Primary', 'HLS Footer')) {
    $m = @($menus | Where-Object { $_.name -eq $name })
    if ($m.Count -ne 1 -or $null -eq $m[0].item_count -or [int]$m[0].item_count -ne 0) {
        throw "Expected empty menu: $name. Do not rerun after partial application."
    }
    Write-Host "[PASS] Empty menu: $name (ID $($m[0].id))"
}
# Check all content files before making database changes.
foreach ($entry in $config.footer) {
    # Map the terms page to its alternative repository filename.
    $filename = if ($entry[0] -eq 'terms-and-conditions') {
        'store-terms.html'
    }
    else {
        "$($entry[0]).html"
    }
    $path = Join-Path $repo "content\pages\$filename"
    if (!(Test-Path -LiteralPath $path -PathType Leaf)) { throw "Missing content: $path" }
}
$primaryId = ($menus | Where-Object { $_.name -eq 'HLS Primary' }).id
$footerId = ($menus | Where-Object { $_.name -eq 'HLS Footer' }).id
$backup = Join-Path $repo ('.local\navigation-' + (Get-Date -Format yyyyMMdd-HHmmss))
New-Item $backup -ItemType Directory | Out-Null
Invoke-WP db export (Join-Path $backup 'before.sql') | Write-Host
foreach ($entry in $config.footer) {
    $slug = $entry[0]
    # Use the same filename mapping when publishing page content.
    $filename = if ($slug -eq 'terms-and-conditions') {
        'store-terms.html'
    }
    else {
        "$slug.html"
    }
    $path = Join-Path $repo "content\pages\$filename"
    # Pass content as encoded data, not a native-command positional file argument.
    $content = [IO.File]::ReadAllText($path)
    if ([string]::IsNullOrWhiteSpace($content)) { throw "Empty content: $slug" }
    $payload = @{id = [int]$ids[$slug]; content = $content } | ConvertTo-Json -Compress
    $data64 = [Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes($payload))
    $php = '$d=json_decode(base64_decode("' + $data64 + '"),true); $r=wp_update_post(wp_slash(array("ID"=>$d["id"],"post_content"=>$d["content"],"post_status"=>"publish")),true); if(is_wp_error($r)||!$r){WP_CLI::error("Update failed");} $p=get_post($r); if($p->post_status!=="publish"||$p->post_content!==$d["content"]){WP_CLI::error("Readback mismatch");} echo "HLS_PAGE_OK:".$r;'
    $encoded = [Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes($php))
    $result = Invoke-WP eval "eval(base64_decode('$encoded'));"
    if ($result -ne "HLS_PAGE_OK:$($ids[$slug])") { throw "Page update not confirmed: $slug ($result)" }
    Write-Host "[PASS] Published and verified $slug (ID $($ids[$slug]))"
}
foreach ($slug in $ids.Keys) {
    $page = Get-HlsPage $slug
    if ($page.post_status -ne 'publish') { throw "Not published: $slug" }
}
$itemIds = @{}
foreach ($entry in $config.primary) {
    $slug = $entry[0]
    $arguments = @('menu', 'item', 'add-post', $primaryId, $ids[$slug], "--title=$($entry[1])", '--porcelain')
    $parent = $config.parents.PSObject.Properties[$slug]
    if ($parent) { $arguments += "--parent-id=$($itemIds[$parent.Value])" }
    $itemIds[$slug] = Invoke-WP @arguments
    if ($itemIds[$slug] -notmatch '^\d+$') { throw "Menu item creation failed: $slug" }
}
foreach ($entry in $config.footer) {
    Invoke-WP menu item add-post $footerId $ids[$entry[0]] "--title=$($entry[1])" | Write-Host
}
Invoke-WP menu location assign $primaryId primary | Write-Host
Invoke-WP menu location assign $primaryId mobile_menu | Write-Host
Invoke-WP menu location assign $footerId footer_menu | Write-Host
$php = ' $l=get_nav_menu_locations(); $a=get_objects_in_term(' + $primaryId + ',"nav_menu"); $b=get_objects_in_term(' + $footerId + ',"nav_menu"); if(is_wp_error($a)||is_wp_error($b)){WP_CLI::error("Menu readback failed");} echo wp_json_encode(array("primary"=>$l["primary"]??0,"mobile"=>$l["mobile_menu"]??0,"footer"=>$l["footer_menu"]??0,"primaryCount"=>count($a),"footerCount"=>count($b)));'
$encoded = [Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes($php))
$check = Invoke-WP eval "eval(base64_decode('$encoded'));" | ConvertFrom-Json
if ($check.primary -ne $primaryId -or $check.mobile -ne $primaryId -or $check.footer -ne $footerId -or $check.primaryCount -ne $config.primary.Count -or $check.footerCount -ne $config.footer.Count) { throw 'Menu readback failed. Do not rerun.' }
Write-Host "[PASS] Pages and menus applied. Backup: $backup"
