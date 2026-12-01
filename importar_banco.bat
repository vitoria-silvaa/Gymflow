@echo off
chcp 65001 >nul
echo ========================================
echo   GymFlow - Importacao do Banco de Dados
echo ========================================
echo.

set MYSQL=C:\xampp\mysql\bin\mysql.exe
set USER=root
set PASS=
set DB=gymcore_db

if not exist "%MYSQL%" (
    echo [ERRO] MySQL nao encontrado em %MYSQL%
    echo Verifique se o XAMPP esta instalado no caminho padrao.
    pause
    exit /b 1
)

echo Criando banco de dados "%DB%"...
"%MYSQL%" -u %USER% -e "CREATE DATABASE IF NOT EXISTS %DB% CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
if errorlevel 1 (
    echo [ERRO] Falha ao criar o banco de dados.
    pause
    exit /b 1
)
echo [OK] Banco de dados criado.
echo.

echo Importando banco.sql...
"%MYSQL%" -u %USER% %DB% < "%~dp0database\banco.sql"
if errorlevel 1 (
    echo [ERRO] Falha ao importar banco.sql
    pause
    exit /b 1
)
echo [OK] banco.sql importado.
echo.

echo Importando migration_caixa_fisico.sql...
"%MYSQL%" -u %USER% %DB% < "%~dp0database\migration_caixa_fisico.sql"
if errorlevel 1 (
    echo [AVISO] Falha ao importar migration_caixa_fisico.sql (pode ja ter sido aplicada)
) else (
    echo [OK] migration_caixa_fisico.sql importado.
)
echo.

echo Importando migration_matricula_unificada.sql...
"%MYSQL%" -u %USER% %DB% < "%~dp0database\migration_matricula_unificada.sql"
if errorlevel 1 (
    echo [AVISO] Falha ao importar migration_matricula_unificada.sql (pode ja ter sido aplicada)
) else (
    echo [OK] migration_matricula_unificada.sql importado.
)
echo.

echo Importando migration_pagamentos.sql...
"%MYSQL%" -u %USER% %DB% < "%~dp0database\migration_pagamentos.sql"
if errorlevel 1 (
    echo [AVISO] Falha ao importar migration_pagamentos.sql (pode ja ter sido aplicada)
) else (
    echo [OK] migration_pagamentos.sql importado.
)
echo.

echo Importando seed.sql...
"%MYSQL%" -u %USER% %DB% < "%~dp0database\seed.sql"
if errorlevel 1 (
    echo [AVISO] Falha ao importar seed.sql (dados podem ja existir)
) else (
    echo [OK] seed.sql importado.
)
echo.

echo ========================================
echo   Importacao concluida com sucesso!
echo ========================================
echo.
pause