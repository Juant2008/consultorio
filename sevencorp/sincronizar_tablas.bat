@echo off
chcp 65001 >nul
title Sincronizacion de tablas (local - remoto)
set "PHP=C:\xampp\php\php.exe"
set "SCRIPT=%~dp0sincronizar_tablas_remotas.php"
set "LOG=%~dp0sync_log_%RANDOM%.txt"

if not exist "%PHP%" (
    echo No se encontro PHP en "%PHP%". Revisa la ruta de XAMPP.
    pause
    exit /b 1
)
if not exist "%SCRIPT%" (
    echo No se encontro "%SCRIPT%".
    pause
    exit /b 1
)

:menu
cls
echo ============================================================
echo   SINCRONIZACION LOCAL - REMOTO (5 tablas)
echo   La BD LOCAL es la fuente correcta.
echo ============================================================
echo.
echo   1) Verificar (solo lectura, NO modifica nada)
echo   2) Sincronizar ahora (baja notificaciones + backup + copia local a remoto)
echo   3) Bajar SOLO whatsapp_notificado del remoto a la local (SI gana)
echo   4) Ver facturas pagadas que deberian estar notificadas (dry run)
echo   5) Marcarlas en remoto y bajar el SI a la local
echo   6) Salir
echo.
choice /C 123456 /N /M "Elige una opcion (1-6): "
if errorlevel 6 goto salir
if errorlevel 5 goto marcar
if errorlevel 4 goto dryrun
if errorlevel 3 goto notificaciones
if errorlevel 2 goto sincronizar
if errorlevel 1 goto verificar
goto menu

:verificar
echo.
echo --- Verificando (no se modifica nada) ---
"%PHP%" "%SCRIPT%" verificar > "%LOG%" 2>&1
type "%LOG%"
echo.
echo Log guardado en: "%LOG%"
pause
goto menu

:sincronizar
echo.
echo --- Sincronizando local -^> remoto ---
echo Se bajara el SI de notificacion del remoto, se creara backup y se copiara la local.
"%PHP%" "%SCRIPT%" sincronizar --backup > "%LOG%" 2>&1
type "%LOG%"
echo.
echo Log guardado en: "%LOG%"
pause
goto menu

:notificaciones
echo.
echo --- Bajando whatsapp_notificado (remoto -^> local, solo SI) ---
"%PHP%" "%SCRIPT%" notificaciones > "%LOG%" 2>&1
type "%LOG%"
echo.
echo Log guardado en: "%LOG%"
pause
goto menu

:dryrun
echo.
echo --- Facturas pagadas que deberian estar notificadas (solo previsualizacion) ---
"%PHP%" "%SCRIPT%" marcar_notificadas --dry-run > "%LOG%" 2>&1
type "%LOG%"
echo.
echo Log guardado en: "%LOG%"
pause
goto menu

:marcar
echo.
echo ATENCION: esto marca en REMOTO las facturas pagadas no anuladas que sigan en NO.
echo.
choice /C SN /N /M "Confirmas que se marquen en remoto? (S/N): "
if errorlevel 2 (
    echo Cancelado.
    timeout /t 2 >nul
    goto menu
)
"%PHP%" "%SCRIPT%" marcar_notificadas > "%LOG%" 2>&1
type "%LOG%"
echo.
echo Log guardado en: "%LOG%"
pause
goto menu

:salir
exit /b 0
