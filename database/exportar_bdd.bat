@echo off
REM ==============================================================
REM  Hardware Solutions - EXPORTAR la BDD al repositorio
REM  Usar cuando cambies la BDD (tablas o datos), ANTES de
REM  hacer commit y push. Sobrescribe
REM  database\proyecto.sql
REM  Laragon (MySQL) debe estar iniciado.
REM
REM  Seguridad: primero exporta a un archivo temporal. Solo si
REM  la exportacion termina completa reemplaza proyecto.sql;
REM  si algo falla, proyecto.sql queda intacto.
REM ==============================================================
set DUMP=C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqldump.exe
set SQL=%~dp0proyecto.sql
set TMP_SQL=%~dp0proyecto.sql.tmp

if exist "%TMP_SQL%" del "%TMP_SQL%"

"%DUMP%" -u root --default-character-set=utf8mb4 --routines --skip-dump-date proyecto > "%TMP_SQL%" || goto error

REM mysqldump escribe "-- Dump completed" al final solo si termino bien.
findstr /C:"-- Dump completed" "%TMP_SQL%" >nul || goto error

move /Y "%TMP_SQL%" "%SQL%" >nul || goto error

echo.
echo BDD exportada a proyecto.sql. Ahora haz commit y push.
pause
exit /b

:error
if exist "%TMP_SQL%" del "%TMP_SQL%"
echo.
echo ERROR: no se pudo exportar. proyecto.sql NO fue modificado.
echo Revisa que Laragon este iniciado (MySQL encendido) y vuelve a intentarlo.
pause
exit /b 1
