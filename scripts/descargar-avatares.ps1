<#
.SYNOPSIS
    Descarga los avatares de JorxelKuiz desde Noto Emoji de Google (licencia Apache 2.0).
    Se guardan en public/avatares para que todos los celulares vean el mismo dibujo sin depender de internet externo.
    La clave de cada avatar debe coincidir con PartidaService::AVATARES y con su tema en PartidaService::AVATARES_POR_TEMA.
.PARAMETER Todos
    Vuelve a descargar todos. Sin este parametro solo baja los que faltan.
#>
param([switch]$Todos)
$ErrorActionPreference = 'Stop'
$ProgressPreference = 'SilentlyContinue'
Set-Location (Split-Path -Parent $PSScriptRoot)

# clave => codigo Unicode del emoji en el repositorio de Noto
$avatares = [ordered]@{
    # Navidad
    reno = '1f98c'; santa = '1f385'; mama_noel = '1f936'; arbol = '1f384'; muneco = '26c4'
    estrella = '2b50'; regalo = '1f381'; campana = '1f514'; galleta = '1f36a'; pinguino = '1f427'
    angel = '1f47c'; copo = '2744'; vela = '1f56f'; pinata = '1fa85'; tamal = '1fad4'
    chocolate = '2615'; oso_polar = '1f43b_200d_2744'; calcetin = '1f9e6'; dulce = '1f36c'; bufanda = '1f9e3'
    fuegos = '1f386'; confeti = '1f38a'; mono = '1f380'; pastel = '1f382'; paloma = '1f54a'
    # Mundo magico
    mago = '1f9d9'; lechuza = '1f989'; varita = '1fa84'; escoba = '1f9f9'; castillo = '1f3f0'
    dragon = '1f409'; gato_negro = '1f408_200d_2b1b'; bola_cristal = '1f52e'; pocion = '1f9ea'; libro = '1f4d6'
    serpiente = '1f40d'; leon = '1f981'; tejon = '1f9a1'; aguila = '1f985'; rayo = '26a1'
    # Cuento de hadas
    princesa = '1f478'; principe = '1f934'; hada = '1f9da'; sirena = '1f9dc_200d_2640'; genio = '1f9de'
    unicornio = '1f984'; corona = '1f451'; zapatilla = '1f460'; manzana = '1f34e'; rosa = '1f339'
    raton = '1f42d'; pez = '1f420'; calabaza = '1f383'; estrella_fugaz = '1f320'
    # Galaxia
    astronauta = '1f9d1_200d_1f680'; cohete = '1f680'; alien = '1f47d'; robot = '1f916'; ovni = '1f6f8'
    planeta = '1fa90'; luna = '1f319'; cometa = '2604'; satelite = '1f6f0'; estrella_brillante = '1f31f'
    telescopio = '1f52d'; invasor = '1f47e'; ninja = '1f977'; linterna = '1f526'; tierra = '1f30e'
    # Superheroes (iconos genericos: Noto no incluye personajes con marca registrada). Tambien usa: rayo, robot.
    superheroe = '1f9b8'; escudo = '1f6e1'; martillo = '1f528'; arana = '1f577'; pantera = '1f406'
    hormiga = '1f41c'; arco = '1f3f9'; mapache = '1f99d'; arbol_viviente = '1f333'; gema = '1f48e'
    guantelete = '1f9e4'; biceps = '1f4aa'; fuego = '1f525'
    # Dinosaurios. Tambien usa: cometa.
    trex = '1f996'; saurio = '1f995'; huevo = '1f95a'; hueso = '1f9b4'; volcan = '1f30b'
    palmera = '1f334'; helecho = '1f33f'; cocodrilo = '1f40a'; tortuga = '1f422'; roca = '1faa8'
    diente = '1f9b7'; pluma = '1fab6'; lupa = '1f50d'; ave = '1f426'
}

New-Item -ItemType Directory -Force public/avatares | Out-Null
$fallas = 0
foreach ($clave in $avatares.Keys) {
    $destino = "public/avatares/$clave.svg"
    if (-not $Todos -and (Test-Path $destino)) { continue }
    $url = "https://raw.githubusercontent.com/googlefonts/noto-emoji/main/2D/svg/emoji_u$($avatares[$clave]).svg"
    try {
        Invoke-WebRequest -Uri $url -UseBasicParsing -OutFile $destino -TimeoutSec 30
        $contenido = Get-Content $destino -Raw
        # Un SVG puede llevar codigo; estos no deben traer nada ejecutable ni enlaces externos.
        if ($contenido -notmatch '<svg' -or $contenido -match '<script|javascript:|\son\w+=|<foreignObject|xlink:href="http') {
            Remove-Item $destino
            throw 'contenido no permitido'
        }
        Write-Host ("{0,-20} OK {1,7} bytes" -f $clave, (Get-Item $destino).Length)
    } catch {
        $fallas++
        Write-Host ("{0,-20} FALLA {1}" -f $clave, $_.Exception.Message) -ForegroundColor Red
    }
}
$total = (Get-ChildItem public/avatares/*.svg | Measure-Object Length -Sum).Sum
Write-Host ("Total: {0} archivos, {1:N0} KB" -f (Get-ChildItem public/avatares/*.svg).Count, ($total / 1KB))
exit $fallas
