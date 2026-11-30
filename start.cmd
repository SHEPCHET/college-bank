@echo off
setlocal
set "PHP_EXE="
if exist "%~dp0php\php.exe" set "PHP_EXE=%~dp0php\php.exe"
if not defined PHP_EXE for /f "delims=" %%I in ('where php.exe 2^>nul') do if not defined PHP_EXE set "PHP_EXE=%%I"
if not defined PHP_EXE if exist "%USERPROFILE%\Downloads\.practice1-runtime\php.exe" set "PHP_EXE=%USERPROFILE%\Downloads\.practice1-runtime\php.exe"
if not defined PHP_EXE (
    echo PHP was not found. See README.md.
    pause
    exit /b 1
)
"%PHP_EXE%" -r "exit(extension_loaded('pdo_sqlite') && extension_loaded('mbstring') ? 0 : 1);"
if not errorlevel 1 (
    "%PHP_EXE%" -S 127.0.0.1:8138 -t "%~dp0public"
) else (
    for %%I in ("%PHP_EXE%") do "%PHP_EXE%" -n -d "extension_dir=%%~dpIext" -d extension=pdo_sqlite -d extension=mbstring -S 127.0.0.1:8138 -t "%~dp0public"
)
if errorlevel 1 pause
