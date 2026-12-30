<#
.SYNOPSIS
    Revisión obligatoria de JorxelKuiz antes de hacer push.

.DESCRIPTION
    Corre en orden y se detiene en la primera falla:
      1. Prueba de humo
      2. Prueba de seguridad
      3. Regresión (todas las pruebas y compilación del front)
      4. Manual de usuario al día
      5. Prueba de fuerza controlada (solo contra localhost)

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File scripts/pre-push.ps1
    powershell -ExecutionPolicy Bypass -File scripts/pre-push.ps1 -BaseUrl http://localhost/jorxelkuiz/public
#>
param(
    [string]$BaseUrl = 'http://localhost/jorxelkuiz/public',
    [int]$Jugadores = 60,
    [int]$Segundos = 15
)

$ErrorActionPreference = 'Stop'
Set-Location (Split-Path -Parent $PSScriptRoot)
[Console]::OutputEncoding = [Text.Encoding]::UTF8

$resultados = [ordered]@{}

function Etapa([string]$nombre, [scriptblock]$accion) {
    Write-Host ''
    Write-Host "=== $nombre ===" -ForegroundColor Cyan
    try {
        & $accion
        $resultados[$nombre] = 'OK'
        Write-Host "OK: $nombre" -ForegroundColor Green
    } catch {
        $resultados[$nombre] = "FALLA: $($_.Exception.Message)"
        Write-Host "FALLA: $nombre -> $($_.Exception.Message)" -ForegroundColor Red
        Resumen
        exit 1
    }
}

function Resumen {
    Write-Host ''
    Write-Host '=== Resumen ===' -ForegroundColor Cyan
    foreach ($k in $resultados.Keys) { Write-Host ("{0,-28} {1}" -f $k, $resultados[$k]) }
}

function Ejecutar([string]$descripcion, [scriptblock]$comando) {
    & $comando
    if ($LASTEXITCODE -ne 0) { throw "$descripcion terminó con código $LASTEXITCODE" }
}

function UrlResponde([string]$url) {
    try {
        $r = Invoke-WebRequest -Uri $url -UseBasicParsing -TimeoutSec 10
        return $r.StatusCode
    } catch {
        if ($_.Exception.Response) { return [int]$_.Exception.Response.StatusCode }
        return 0
    }
}

# --- 1. Humo ---------------------------------------------------------------
Etapa '1. Prueba de humo' {
    Ejecutar 'Pruebas de humo' { php artisan test --testsuite=Humo }

    foreach ($ruta in '/up', '/login') {
        $codigo = UrlResponde "$BaseUrl$ruta"
        if ($codigo -ne 200) { throw "$BaseUrl$ruta respondió $codigo (¿Apache y MySQL de XAMPP encendidos?)" }
        Write-Host "  $ruta -> 200"
    }
}

# --- 2. Seguridad ----------------------------------------------------------
Etapa '2. Prueba de seguridad' {
    Ejecutar 'Pruebas de seguridad' { php artisan test --testsuite=Seguridad }

    # El .env nunca debe estar en git.
    $envEnGit = git ls-files .env '.env.*' | Where-Object { $_ -ne '.env.example' }
    if ($envEnGit) { throw "Archivos de entorno en git: $envEnGit" }

    # La contraseña real del anfitrión y la APP_KEY no deben aparecer en archivos versionados ni en el próximo commit.
    $envLocal = Get-Content .env -ErrorAction SilentlyContinue
    foreach ($clave in 'KUIZ_HOST_PASSWORD', 'APP_KEY', 'DB_PASSWORD') {
        $linea = $envLocal | Where-Object { $_ -match "^$clave=" } | Select-Object -First 1
        if (-not $linea) { continue }
        $valor = ($linea -replace "^$clave=", '').Trim().Trim("'").Trim('"')
        if ($valor.Length -lt 6) { continue }
        git grep -q -F -e $valor -- .
        if ($LASTEXITCODE -eq 0) { throw "El valor de $clave aparece en un archivo versionado" }
        git grep -q --cached -F -e $valor -- .
        if ($LASTEXITCODE -eq 0) { throw "El valor de $clave aparece en el área de preparación" }
    }
    Write-Host '  Sin secretos en git'

    # Cabeceras de seguridad de public/.htaccess, tal como las manda el Apache local (HSTS solo va con https).
    $cabeceras = (curl.exe -s -o NUL -D - --max-time 10 "$BaseUrl/login") -join "`n"
    if ($cabeceras -notmatch '(?im)^x-content-type-options:\s*nosniff') { throw 'Apache no manda X-Content-Type-Options: nosniff (¿mod_headers activo?)' }
    if ($cabeceras -notmatch '(?im)^x-frame-options:\s*SAMEORIGIN') { throw 'Apache no manda X-Frame-Options: SAMEORIGIN' }
    Write-Host '  Cabeceras de seguridad OK'
    $exampleDebug = Select-String -Path .env.example -Pattern '^KUIZ_HOST_PASSWORD=.+' -Quiet
    if ($exampleDebug) { throw '.env.example contiene una contraseña de anfitrión' }

    Ejecutar 'composer audit' { composer audit --no-interaction }
    Ejecutar 'npm audit' { npm audit --audit-level=high }
}

# --- 3. Regresión ----------------------------------------------------------
Etapa '3. Regresión' {
    Ejecutar 'Todas las pruebas' { php artisan test }
    Ejecutar 'Pruebas de JavaScript (modo dificil)' { npm run test:js }
    Ejecutar 'Compilación del front' { npm run build }
}

# --- 4. Manual -------------------------------------------------------------
Etapa '4. Manual de usuario' {
    foreach ($f in 'docs/manual/guia-rapida.md', 'docs/manual/manual-completo.md') {
        if (-not (Test-Path $f)) { throw "Falta $f" }
    }

    # Sin upstream (primer push) se compara contra el primer commit.
    $rama = git rev-parse --abbrev-ref HEAD
    $remoto = git config --get "branch.$rama.remote"
    $base = if ($remoto) { "$remoto/$rama" } else { git rev-list --max-parents=0 HEAD | Select-Object -First 1 }

    # Cambios visibles para el usuario desde el último push (incluye lo no confirmado).
    $cambios = @(git diff --name-only $base) + @(git ls-files --others --exclude-standard)
    $visibles = $cambios | Where-Object { $_ -match '^(app/Http/|routes/|resources/views/|lang/|database/seeders/)' }
    $manual = $cambios | Where-Object { $_ -like 'docs/manual/*' }

    if ($visibles -and -not $manual) {
        throw "Hay cambios visibles para el usuario sin actualizar docs/manual: $($visibles -join ', ')"
    }
    # Guías con capturas: si cambió una pantalla, los estilos o el texto de una guía, hay que
    # volver a generar capturas, HTML y PDF (npm run guias). GuiasTest ya revisa que los HTML
    # coincidan con el Markdown; aquí se revisa que las capturas y los PDF se hayan rehecho.
    $pantallas = $cambios | Where-Object { $_ -match '^(resources/views/|resources/css/|resources/js/|docs/manual/(guia-rapida|manual-completo)\.md)' }
    $guias = $cambios | Where-Object { $_ -match '^public/guias/.+\.pdf$' }
    if ($pantallas -and -not $guias) {
        throw "Cambiaron pantallas o guías sin regenerar public/guias. Corre: npm run guias. Archivos: $($pantallas -join ', ')"
    }
    Write-Host "  Base de comparación: $base"
}

# --- 5. Fuerza controlada --------------------------------------------------
Etapa '5. Prueba de fuerza controlada' {
    # JSON del tamaño real de una sala de espera llena (~1.7 KB), como el que consultan los celulares.
    $lobby = 1..60 | ForEach-Object { @{ a = "Jugador $_"; v = 'reno' } }
    $muestra = @{ v = 1; fase = 'espera'; modo = 'individual'; titulo = 'Carga'; tema = 'navidad'; total = 15; jugadores = 60; lobby = $lobby } | ConvertTo-Json -Compress
    New-Item -ItemType Directory -Force public/kuiz | Out-Null
    [IO.File]::WriteAllText("$PWD/public/kuiz/_carga.json", $muestra)
    try {
        Ejecutar 'Sondeo al JSON' { php scripts/carga.php "--url=$BaseUrl/kuiz/_carga.json" "--usuarios=$Jugadores" "--segundos=$Segundos" --intervalo=500 --max-p95=500 }
    } finally {
        Remove-Item public/kuiz/_carga.json -ErrorAction SilentlyContinue
    }
    # Partida completa: unirse, responder y cierre automático, con $Jugadores jugadores reales por HTTP.
    Ejecutar 'Partida simulada' { php scripts/simular-partida.php "--url=$BaseUrl" "--jugadores=$Jugadores" --preguntas=3 --max-p95=1500 }
}

Resumen
Write-Host ''
Write-Host 'Todo en orden. Puedes hacer push.' -ForegroundColor Green
exit 0
