<#
.SYNOPSIS
    Genera los iconos PNG de la app (PWA) a partir de public/marca/kuiz-icono.svg, usando Chrome sin ventana.
    Los navegadores piden PNG de 192 y 512 px para ofrecer "Instalar"; iOS pide uno de 180 px sin transparencia.
#>
$ErrorActionPreference = 'Stop'
Set-Location (Split-Path -Parent $PSScriptRoot)

$chrome = @("$env:ProgramFiles\Google\Chrome\Application\chrome.exe", "${env:ProgramFiles(x86)}\Google\Chrome\Application\chrome.exe", "$env:ProgramFiles\Microsoft\Edge\Application\msedge.exe") |
    Where-Object { Test-Path $_ } | Select-Object -First 1
if (-not $chrome) { throw 'Hace falta Chrome o Edge para generar los iconos.' }

$svg = 'file:///' + ((Resolve-Path public/marca/kuiz-icono.svg).Path -replace '\\', '/')
$tmp = Join-Path $env:TEMP 'kuiz-iconos'
New-Item -ItemType Directory -Force $tmp | Out-Null

# nombre, tamaño, porcentaje del lado que ocupa el escudo
# "maskable": Android recorta el icono en círculo, así que el escudo debe quedar en el 60 % central.
$iconos = @(
    @('icon-192.png', 192, 82),
    @('icon-512.png', 512, 82),
    @('icon-maskable-512.png', 512, 58),
    @('apple-touch-icon.png', 180, 82)
)

foreach ($i in $iconos) {
    $nombre, $lado, $pct = $i
    $html = "<html><body style='margin:0;width:${lado}px;height:${lado}px;background:#fff;display:flex;align-items:center;justify-content:center;overflow:hidden'><img src='$svg' style='width:${pct}%;height:${pct}%'></body></html>"
    $archivo = Join-Path $tmp "$nombre.html"
    [IO.File]::WriteAllText($archivo, $html)
    $destino = Join-Path (Resolve-Path public/marca).Path $nombre
    Remove-Item $destino -ErrorAction SilentlyContinue

    $p = Start-Process $chrome -PassThru -ArgumentList @('--headless=new', '--disable-gpu', '--hide-scrollbars', "--window-size=$lado,$lado", "--screenshot=$destino", ('file:///' + ($archivo -replace '\\', '/')))
    if (-not $p.WaitForExit(30000)) { $p | Stop-Process -Force }
    if (-not (Test-Path $destino)) { throw "No se generó $nombre" }
    Write-Host ("{0,-24} {1}x{1}  {2:N1} KB" -f $nombre, $lado, ((Get-Item $destino).Length / 1KB))
}
Remove-Item $tmp -Recurse -Force -ErrorAction SilentlyContinue
