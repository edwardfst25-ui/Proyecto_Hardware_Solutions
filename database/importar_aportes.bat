@echo off
chcp 65001 >nul
REM ==============================================================
REM  Hardware Solutions - IMPORTAR los aportes del equipo
REM  Lee las plantillas .xlsx de database\aportes\, muestra un
REM  informe y, si no hay errores, pregunta si se guardan.
REM  Antes: git pull. Despues: exportar_bdd.bat + commit.
REM  Laragon (MySQL) debe estar iniciado.
REM ==============================================================
cd /d "%~dp0.."

REM Busca el PHP de Laragon (si hay varias versiones, toma la mas reciente).
set "PHP="
for /d %%D in ("C:\laragon\bin\php\php-*") do if exist "%%D\php.exe" set "PHP=%%D\php.exe"
if not defined PHP (
    where php >nul 2>nul && set "PHP=php"
)
if not defined PHP (
    echo ERROR: no se encontro PHP. Revisa la carpeta C:\laragon\bin\php.
    pause
    exit /b 1
)

"%PHP%" database\importar_aportes.php
if errorlevel 1 (
    echo.
    pause
    exit /b 1
)

echo.
choice /M "Guardar estos cambios en la base de datos"
if errorlevel 2 exit /b

"%PHP%" database\importar_aportes.php --aplicar
echo.
pause
