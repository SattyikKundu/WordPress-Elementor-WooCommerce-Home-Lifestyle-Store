param([Parameter(Mandatory)][string]$Archive)
$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.IO.Compression.FileSystem
$zip = [IO.Compression.ZipFile]::OpenRead((Resolve-Path $Archive).Path)
try {
 $count = 0
 foreach ($entry in $zip.Entries) {
  $name = $entry.FullName
  if ($name -notmatch '^wordpress/(custom-plugins|child-theme)/' -or $name -match '(^|/)\.\.?(/|$)|\\|:|(^|/)(\.|wp-config|credentials|secrets|node_modules/|vendor/)') { throw "Disallowed entry: $name" }
  if ($name.EndsWith('/')) { continue }
  if ($name -notmatch '\.(php|css|js|json|svg|png|jpg|jpeg|webp|gif|woff2?|txt|md)$') { throw "Disallowed file type: $name" }
  $count++
 }
 if (!$count) { throw 'Empty package' }
 Write-Host "[PASS] Package path and file-type checks: $count files. Manual secret review still required."
} finally { $zip.Dispose() }
