<#
.SYNOPSIS
    Descarga los avatares de JorxelKuiz desde Noto Emoji de Google (licencia Apache 2.0).
    Se guardan en public/avatares para que todos los celulares vean el mismo dibujo sin depender de internet externo.
    La clave de cada avatar debe coincidir con PartidaService::AVATARES.
#>
$ErrorActionPreference = 'Stop'
$ProgressPreference = 'SilentlyContinue'
Set-Location (Split-Path -Parent $PSScriptRoot)

# clave => código Unicode del emoji en el repositorio de Noto
$avatares = [ordered]@{
    reno = '1f98c'; santa = '1f385'; mama_noel = '1f936'; arbol = '1f384'; muneco = '26c4'
    estrella = '2b50'; regalo = '1f381'; campana = '1f514'; galleta = '1f36a'; pinguino = '1f427'
    angel = '1f47c'; copo = '2744'; vela = '1f56f'; pinata = '1fa85'; tamal = '1fad4'
    chocolate = '2615'; oso_polar = '1f43b_200d_2744'; calcetin = '1f9e6'; dulce = '1f36c'; bufanda = '1f9e3'
    fuegos = '1f386'; confeti = '1f38a'; mono = '1f380'; pastel = '1f382'; paloma = '1f54a'
}

New-Item -ItemType Directory -Force public/avatares | Out-Null
$fallas = 0

foreach ($clave in $avatares.Keys) {
    $url = "https://raw.githubusercontent.com/googlefonts/noto-emoji/main/2D/svg/emoji_u$($avatares[$clave]).svg"
    $destino = "public/avatares/$clave.svg"
    try {
        Invoke-WebRequest -Uri $url -UseBasicParsing -OutFile $destino -TimeoutSec 30
        $contenido = Get-Content $destino -Raw
        # Un SVG puede llevar código; estos no deben traer nada ejecutable ni enlaces externos.
        if ($contenido -notmatch '<svg' -or $contenido -match '<script|javascript:|\son\w+=|<foreignObject') {
            Remove-Item $destino
            throw 'contenido no permitido'
        }
        Write-Host ("{0,-10} OK {1,6} bytes" -f $clave, (Get-Item $destino).Length)
    } catch {
        $fallas++
        Write-Host ("{0,-10} FALLA {1}" -f $clave, $_.Exception.Message) -ForegroundColor Red
    }
}

$total = (Get-ChildItem public/avatares/*.svg | Measure-Object Length -Sum).Sum
Write-Host ("Total: {0} archivos, {1:N0} KB" -f (Get-ChildItem public/avatares/*.svg).Count, ($total / 1KB))
exit $fallas
