param([string]$OutputDirectory)
$ErrorActionPreference = 'Stop'
$repo = (Resolve-Path "$PSScriptRoot\..\..").Path
if (!$OutputDirectory) { $OutputDirectory = Join-Path $repo '.local\deployment' }
# Package committed, tracked source only; never copy runtime WordPress files.
$paths = @(git -C $repo ls-tree -r --name-only HEAD -- wordpress/custom-plugins wordpress/child-theme)
if ($LASTEXITCODE -ne 0) { throw 'Cannot enumerate committed source' }
$paths = @($paths | Where-Object { $_ -match '\.(php|css|js|json|svg|png|jpg|jpeg|webp|gif|woff2?|txt|md)$' -and $_ -notmatch '(^|/)(\.|node_modules/|vendor/|wp-config|credentials|secrets)' })
if (!$paths.Count) { Write-Host 'No deployable packages yet; no archive created.'; return }
[IO.Directory]::CreateDirectory($OutputDirectory) | Out-Null
$archive = Join-Path $OutputDirectory ('hls-source-' + (git -C $repo rev-parse --short HEAD) + '.zip')
if (Test-Path $archive) { throw 'Archive already exists' }
& git -C $repo archive --format=zip "--output=$archive" HEAD -- @paths
if ($LASTEXITCODE -ne 0) { throw 'Archive creation failed' }
& "$PSScriptRoot\Test-DeploymentPackage.ps1" -Archive $archive
