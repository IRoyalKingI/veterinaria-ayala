@echo off
:: open_port.bat – Configura firewall y reinicia Apache
:: ------------------------------------------------------------
:: 1) Elimina regla anterior (ignora error si no existe)
netsh advfirewall firewall delete rule name="Allow HTTP" >nul 2>&1

:: 2) Crea regla para permitir tráfico entrante TCP puerto 80
netsh advfirewall firewall add rule name="Allow HTTP" dir=in action=allow protocol=TCP localport=80

:: 3) Reinicia Apache para aplicar cambios de escucha
:: Necesita privilegios de administrador
net stop Apache2.4
net start Apache2.4

echo.
echo [OK] Firewall configurado y Apache reiniciado.
pause
