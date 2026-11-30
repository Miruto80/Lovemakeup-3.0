@echo off
setlocal

set "PROJECT_ROOT=%~dp0.."
for %%I in ("%PROJECT_ROOT%") do set "PROJECT_ROOT=%%~fI"

set "PHP_CLI=%~dp0..\..\..\..\php\php.exe"
if not exist "%PHP_CLI%" set "PHP_CLI=php"

"%PHP_CLI%" "%PROJECT_ROOT%\scripts\run_database_backups.php"
exit /b %ERRORLEVEL%
