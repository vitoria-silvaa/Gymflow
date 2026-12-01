
@echo off
setlocal
chcp 65001 >nul
title GymFlow - Instalador do Banco de Dados

set "LARAGON=C:\laragon"
set "MYSQL="
set "DB=gymcore_db"
set "SQL=%~dp0database\banco.sql"
set "TEMP_CHECK=%TEMP%\gymflow-%RANDOM%-%RANDOM%.tmp"

echo ==========================================
echo    GYMFLOW - INSTALACAO DO BANCO
echo    Ambiente: Laragon
echo ==========================================
echo.

if exist "%LARAGON%\bin\mysql\" (
    for /r "%LARAGON%\bin\mysql" %%F in (mysql.exe) do (
        if exist "%%F" if not defined MYSQL set "MYSQL=%%F"
    )
)

if not defined MYSQL (
    echo [ERRO] MySQL do Laragon nao encontrado.
    goto erro
)

echo [OK] MySQL encontrado:
echo %MYSQL%
echo.

if not exist "%SQL%" (
    echo [ERRO] Arquivo banco.sql nao encontrado.
    goto erro
)

echo [OK] Arquivo SQL encontrado.

echo Verificando conexao com o MySQL...

"%MYSQL%" --no-defaults -h 127.0.0.1 -P 3306 -u root --password= -e "SELECT 1;" >nul 2>&1

if errorlevel 1 (
    echo [ERRO] Nao foi possivel conectar ao MySQL.
    echo Inicie o Laragon pelo botao Start All.
    goto erro
)

echo [OK] Conexao estabelecida.

echo Verificando se o banco ja existe...

"%MYSQL%" --no-defaults -h 127.0.0.1 -P 3306 -u root --password= -N -B -e "SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='gymcore_db';" > "%TEMP_CHECK%"

if errorlevel 1 goto erro

set "EXISTE="
set /p EXISTE=<"%TEMP_CHECK%"
del "%TEMP_CHECK%" 2>nul

if not "%EXISTE%"=="0" (
    echo.
    echo [AVISO] O banco pode ja existir.
    echo Nenhum dado foi alterado.
    echo A importacao foi interrompida por seguranca.
    pause
    exit /b 1
)

echo.
echo Importando banco de dados completo...

"%MYSQL%" --no-defaults -h 127.0.0.1 -P 3306 -u root --password= --default-character-set=utf8mb4 < "%SQL%"

if errorlevel 1 (
    echo [ERRO] Falha durante a importacao.
    goto erro
)

echo.
echo Conferindo tabelas instaladas...

"%MYSQL%" --no-defaults -h 127.0.0.1 -P 3306 -u root --password= -e "SELECT COUNT(*) AS Total_de_tabelas FROM information_schema.TABLES WHERE TABLE_SCHEMA='gymcore_db';"

if errorlevel 1 goto erro

echo.
echo ==========================================
echo    BANCO IMPORTADO COM SUCESSO!
echo ==========================================
echo.
echo Acesse: http://localhost/Gymflow/
echo.
pause
exit /b 0

:erro
if exist "%TEMP_CHECK%" del "%TEMP_CHECK%"
echo.
echo Instalacao interrompida.
pause
exit /b 1
