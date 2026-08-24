rem ====================================================================
rem restart_apache.bat – reinicia Apache usando XAMPP
rem ====================================================================

@echo off

rem Ruta al directorio XAMPP (ajusta si es diferente)
set XAMPP_DIR=C:\\xampp

rem Detener Apache
%XAMPP_DIR%\\xampp_stop.exe

rem Iniciar Apache
%XAMPP_DIR%\\xampp_start.exe

rem Alternativamente, usar los servicios de Windows si están instalados
rem net stop Apache2.4
rem net start Apache2.4

echo Apache reiniciado.
pause
