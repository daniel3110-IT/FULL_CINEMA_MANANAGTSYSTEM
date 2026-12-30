@echo off
rem Launch the CINEHAUS AI Toolbox GUI from any working directory (Windows).
rem Usage: double-click, or:  assets\launch-ai-toolbox.bat
rem From cmd directly:  python3 -m docs.toolbox.ai_toolbox.gui_app
setlocal EnableExtensions
set "SCRIPT_DIR=%~dp0"
for %%I in ("%SCRIPT_DIR%..\..\..\..\") do set "REPO_ROOT=%%~fI"
if not exist "%REPO_ROOT%\docs\toolbox\ai_toolbox\gui_app.py" (
  echo ERROR: repo root not found: "%REPO_ROOT%"
  exit /b 2
)
set "PY="
where python3 >nul 2>nul
if not errorlevel 1 set "PY=python3"
if not defined PY (
  where py >nul 2>nul
  if not errorlevel 1 set "PY=py -3"
)
if not defined PY (
  where python >nul 2>nul
  if not errorlevel 1 set "PY=python"
)
if not defined PY (
  echo ERROR: Python 3 not found (tried: python3, py -3, python).
  echo        Install it from https://www.python.org/
  exit /b 2
)
%PY% -c "import tkinter" >nul 2>nul
if errorlevel 1 (
  echo ERROR: tkinter is missing. Reinstall Python with the "tcl/tk and IDLE" option.
  exit /b 2
)
set "PYTHONPATH=%REPO_ROOT%;%PYTHONPATH%"
cd /d "%REPO_ROOT%"
%PY% -m docs.toolbox.ai_toolbox.gui_app %*
endlocal
