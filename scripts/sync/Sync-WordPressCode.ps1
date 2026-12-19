[CmdletBinding(SupportsShouldProcess)]
param([string]$LaragonRoot='C:\laragon',[Parameter(Mandatory)][ValidateSet('plugin','theme')][string]$Type,[Parameter(Mandatory)][ValidatePattern('^hls-[a-z0-9-]+$|^home-lifestyle-[a-z0-9-]+$')][string]$Slug)
$ErrorActionPreference='Stop'
$repo=(Resolve-Path "$PSScriptRoot\..\..").Path
$root=Join-Path $LaragonRoot 'www\home-lifestyle-store'
if(!(Test-Path "$root\wp-config.php")){throw 'Local WordPress configuration missing.'}
if($Type -eq 'plugin'){$source=Join-Path $repo "wordpress\custom-plugins\$Slug";$dest=Join-Path $root "wp-content\plugins\$Slug"}else{$source=Join-Path $repo "wordpress\child-theme\$Slug";$dest=Join-Path $root "wp-content\themes\$Slug"}
if(!(Test-Path $source -PathType Container)){throw 'Source package missing.'}
# First deployment only: never overwrite an existing runtime package.
if(Test-Path $dest){throw 'Destination exists. Review changes before updating manually.'}
$files=@(Get-ChildItem $source -Recurse -Force -File | Where-Object {$_.Name -ne '.gitkeep'})
if(!$files.Count){throw 'Source package is empty.'}
if($PSCmdlet.ShouldProcess($dest,'Copy repository-owned package')){foreach($file in $files){$target=Join-Path $dest ($file.FullName.Substring($source.Length+1));New-Item -ItemType Directory -Force (Split-Path $target)|Out-Null;Copy-Item -LiteralPath $file.FullName -Destination $target}}
