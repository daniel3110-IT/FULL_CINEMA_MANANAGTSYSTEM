# Create Start-Menu + Desktop shortcuts for the AI Toolbox (Windows).
# Run:  powershell -ExecutionPolicy Bypass -File assets\install-windows-shortcut.ps1
# Uses the multi-resolution ai-toolbox.ico (scripts/generate_ai_toolbox_icons.py).
$ErrorActionPreference = 'Stop'

$ScriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$Launcher  = Join-Path $ScriptDir 'launch-ai-toolbox.bat'
$Icon      = Join-Path $ScriptDir 'icons\ai-toolbox.ico'
$RepoRoot  = (Resolve-Path (Join-Path $ScriptDir '..\..\..\..')).Path

if (-not (Test-Path $Launcher)) { throw "Launcher not found: $Launcher" }
if (-not (Test-Path $Icon))     { throw "Icon not found: $Icon (run scripts/generate_ai_toolbox_icons.py)" }

$Wsh = New-Object -ComObject WScript.Shell
$Targets = @(
  (Join-Path ([Environment]::GetFolderPath('Programs')) 'AI Toolbox.lnk'),
  (Join-Path ([Environment]::GetFolderPath('Desktop'))  'AI Toolbox.lnk')
)
foreach ($Lnk in $Targets) {
  $Shortcut = $Wsh.CreateShortcut($Lnk)
  $Shortcut.TargetPath = $Launcher
  $Shortcut.WorkingDirectory = $RepoRoot
  $Shortcut.IconLocation = $Icon
  $Shortcut.Description = 'CINEHAUS AI Media Generation Toolbox'
  $Shortcut.Save()
  Write-Host "Installed: $Lnk"
}
