# Envoltorio confiable del auto-reparador.
# - Mata cualquier reparador que lleve mas de 90 segundos colgado.
# - Ejecuta reparar_tablas_auto.php con tiempo maximo duro de 150 segundos.
# - Limpia lock/pid si tiene que matar el proceso.
$ErrorActionPreference = 'SilentlyContinue'
$root   = 'C:\xampp\htdocs\sevencorp'
$php    = 'C:\xampp\php\php.exe'
$script = Join-Path $root 'reparar_tablas_auto.php'
$log    = Join-Path $root 'modules\auto_reparacion_wrapper.log'
$lock   = Join-Path $root 'modules\auto_reparacion.lock'
$pidFile = Join-Path $root 'modules\auto_reparacion.pid'

function WLog([string]$msg) {
    try {
        if ((Test-Path $log) -and ((Get-Item $log).Length -gt 1MB)) {
            Move-Item $log ($log + '.1') -Force
        }
        $line = (Get-Date -Format 'yyyy-MM-dd HH:mm:ss') + ' ' + $msg + [Environment]::NewLine
        [System.IO.File]::AppendAllText($log, $line, [System.Text.Encoding]::UTF8)
    } catch {}
}

# 1) Matar procesos viejos/colgados del reparador (mas de 90 s).
$ahora = Get-Date
$viejos = Get-CimInstance Win32_Process -Filter "Name='php.exe'" | Where-Object {
    $_.CommandLine -like '*reparar_tablas_auto.php*' -and $_.CreationDate -and (($ahora - $_.CreationDate).TotalSeconds -gt 90)
}
foreach ($p in @($viejos)) {
    if ($p -and $p.ProcessId) {
        & taskkill /F /T /PID $p.ProcessId 2>$null | Out-Null
        WLog ("Proceso colgado " + $p.ProcessId + " detenido (>90s).")
        Remove-Item $lock, $pidFile -Force -ErrorAction SilentlyContinue
    }
}

if (-not (Test-Path $php) -or -not (Test-Path $script)) {
    WLog 'ERROR: no se encontro php.exe o reparar_tablas_auto.php.'
    exit 1
}

# 2) Ejecutar el reparador con limite duro de 150 s.
$proc = Start-Process -FilePath $php -ArgumentList @('"' + $script + '"') -WorkingDirectory $root -PassThru -WindowStyle Hidden
if (-not $proc) {
    WLog 'ERROR: no se pudo iniciar el reparador.'
    exit 1
}

$termino = $proc.WaitForExit(150000)
if (-not $termino) {
    & taskkill /F /T /PID $proc.Id 2>$null | Out-Null
    Remove-Item $lock, $pidFile -Force -ErrorAction SilentlyContinue
    WLog ("Timeout 150s: reparador " + $proc.Id + " detenido y candado liberado.")
    exit 1
}

if ($proc.ExitCode -ne 0) {
    WLog ("Reparador termino con codigo " + $proc.ExitCode + ".")
}
exit $proc.ExitCode
