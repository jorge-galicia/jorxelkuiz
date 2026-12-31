# Kuiz · Guía del administrador

Esta guía es para quien instala y mantiene Kuiz. No se publica en la app: los anfitriones ven el manual del anfitrión y los jugadores la guía rápida.

## Comandos

Desde la carpeta del proyecto:

| Tarea | Comando |
|---|---|
| Crear o actualizar las tablas | `php artisan migrate` |
| Crear o actualizar al super admin (lee `KUIZ_HOST_*` del `.env`) | `php artisan db:seed --class=AnfitrionSeeder` |
| Cargar o recargar los 6 quizzes listos (también crea al super admin) | `php artisan db:seed` |
| Cargar o recargar un solo quiz | `php artisan db:seed --class=NavidadMexicanaSeeder` (o `HarryPotterSeeder`, `DisneySeeder`, `StarWarsSeeder`, `MarvelSeeder`, `DinosauriosSeeder`) |
| Compilar estilos y scripts | `npm run build` |
| Habilitar imágenes subidas | `php artisan storage:link` |
| Revisión completa antes de subir cambios | `powershell -File scripts/pre-push.ps1` |
| Probar el barajado del modo difícil (JavaScript) | `npm run test:js` |
| Volver a generar capturas, HTML y PDF de las guías (usa Chrome) | `npm run guias` |
| Volver a generar los iconos de la app (usa Chrome) | `powershell -File scripts/generar-iconos.ps1` |
| Volver a descargar los avatares | `powershell -File scripts/descargar-avatares.ps1` |
| Simular una partida con 60 jugadores (solo local; agrega `--dificil` para probar el modo difícil) | `php scripts/simular-partida.php --jugadores=60 --preguntas=3` |
| Borrar jugadores de más de 30 días y cerrar partidas abandonadas | `php artisan kuiz:limpiar` |
| Meter jugadores de prueba a una partida que tú inicias (local o `kuiz.jorxel.com`) | `php scripts/jugadores-remotos.php --url=https://kuiz.jorxel.com --pin=123456 --jugadores=60` |

## Super admin y anfitriones

El super admin es el usuario de `KUIZ_HOST_USERNAME` en el `.env`. No se guarda en la base de datos: para pasar el cargo a otra cuenta basta con cambiar esa línea y correr `php artisan config:clear` (o `config:cache` en producción). Desde la pantalla **Anfitriones** da de alta a los demás.

## Guías

La fuente de las guías es el Markdown de `docs/manual`:

| Archivo | Para quién | Dónde se ve |
|---|---|---|
| `guia-rapida.md` | Jugadores | Botón **¿Cómo se juega?** al escribir el PIN y al elegir avatar; `public/guias/guia-rapida.pdf` |
| `manual-completo.md` | Anfitriones | Botón **Guía** en la barra de arriba (`/guia`); `public/guias/manual-anfitrion.pdf` |
| `administrador.md` | Administrador | Solo en el repositorio |

`npm run guias` levanta una copia temporal de Kuiz con su propia base SQLite (no toca MySQL), juega una partida de muestra con Chrome, guarda las capturas en `public/guias/img`, escribe los HTML con `php artisan kuiz:guias` e imprime los PDF. Todo eso se sube a git. Córrelo cada vez que cambie una pantalla o el texto de una guía; la revisión antes del push falla si cambió una guía y no sus PDF.

## Probar la carga en producción

`scripts/jugadores-remotos.php` simula celulares reales (una conexión por jugador, consulta cada 500 ms, responde con retraso al azar) contra una partida que ya existe. No necesita contraseña: el anfitrión eres tú.

1. En el sitio crea un quiz de prueba (por ejemplo "Prueba de carga" con 3 preguntas) e inicia una partida con él. Nunca uses un quiz de verdad: los jugadores de prueba quedan guardados en esa partida.
2. Corre `php scripts/jugadores-remotos.php --url=https://kuiz.jorxel.com --pin=<PIN> --jugadores=60`. Con `--entrada-seg=20` reparte la entrada como si la gente escaneara el QR poco a poco; con `--solo-sala` solo prueba la entrada y la sala de espera.
3. Cuando diga que entraron, toca **Empezar** y avanza hasta el podio. Al final imprime las latencias y un OK o un FALLA.
4. Borra el quiz de prueba: se borran con él su partida, sus jugadores y sus respuestas.

Solo apunta a `localhost`, `127.0.0.1` y `kuiz.jorxel.com`; para otro servidor propio agrega `--permitir-remoto`.

## Producción (cPanel)

- La carpeta del dominio debe apuntar a `public/`.
- `public/.htaccess` manda las cabeceras de seguridad `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN` y, solo con HTTPS, `Strict-Transport-Security` de un año. Necesita `mod_headers` (activo en cPanel y en XAMPP). No cambies `SAMEORIGIN` por `DENY`: rompería el pop-up "¿Cómo se juega?". Con HSTS, el navegador ya no deja abrir el sitio por http durante un año; si algún día el dominio se queda sin SSL, los visitantes que ya entraron no podrán abrirlo hasta renovarlo.
- Las credenciales de MySQL se leen de `jwd_secrets/jwd-kuiz.php` (ruta en `JWD_SECRETOS` del `.env`). El `.env` no lleva `DB_PASSWORD`.
- `public/build` no está en git: compila con `npm run build` y súbelo, o compila en el servidor si tiene Node.
- La importación de preguntas desde Excel usa `openspout/openspout` 4.33.2, que exige PHP 8.3 o superior (el servidor tiene 8.3; XAMPP local se actualizó a 8.3). Necesita las extensiones `zip`, `xmlreader`, `dom`, `libxml` y `fileinfo`: revisa con `php -m`. No bajes de la 4.33.2: las anteriores tienen avisos de seguridad (agotan la memoria con archivos manipulados). El código está en `app/Services/ImportadorPreguntas.php`, que además genera la plantilla.
- Después de cada `git pull`: `composer install --no-dev -o`, `php artisan migrate --force` (el orden alterno de preguntas agrega dos columnas: `quizzes.orden_aleatorio` y `partidas.orden_preguntas`; los quizzes que ya existían quedan con el orden mezclado activado), `php artisan config:cache && php artisan route:cache && php artisan view:cache`.

### Tareas programadas

En el cPanel agrega un cron que corra cada minuto:

```
* * * * * cd /ruta/al/proyecto && php artisan schedule:run >> /dev/null 2>&1
```

Con eso, `kuiz:limpiar` corre solo todos los días a las 4:00. Borra los jugadores y respuestas de más de 30 días, cierra las partidas abiertas sin actividad por más de un día y borra sus archivos de estado.

## Temas

Cada tema está en `app/Support/Temas.php` (nombre, fondo, efecto, botón y grupo de avatares) y su efecto y su música en `resources/js/temas.js`, con la misma clave. Los avatares de cada grupo están en `PartidaService::AVATARES_POR_TEMA`; el jugador solo puede elegir los de su tema. Para agregar un tema: su entrada en los dos archivos, sus avatares en `scripts/descargar-avatares.ps1` y `npm run build`.

## Avatares

Son 98 imágenes en `public/avatares`, unas 15 a 25 por tema. `jorxel.svg` es el logo de Jorxel Web & Design con gorro de Santa: es el avatar por defecto del tema Navidad. `kuiz.svg` es una copia de `public/marca/kuiz.svg` y es el avatar por defecto de los demás temas (campo `logo` en `app/Support/Temas.php`); si cambias el logo de Kuiz, cópialo también ahí. Las otras 25 son de **Noto Emoji** de Google (licencia Apache 2.0), con su licencia en `public/avatares/LICENSE.txt`.

## App instalable

La app solo guarda estilos, imágenes y avatares. Si cambias el logo o los avatares, cambia `CACHE` en `public/sw.js` (por ejemplo a `kuiz-estaticos-v2`) para que los navegadores bajen los nuevos.

## Modo difícil

Lo elige el anfitrión al iniciar la partida (`partidas.modo_dificil`, se publica como `dificil` en el JSON de estado). Cada celular baraja por su cuenta el orden y los colores pastel de las opciones, con una semilla que sale de su token y del número de pregunta (`resources/js/dificil.js`); lo que envía al servidor es siempre la clave original de la opción, así que el servidor y el puntaje no cambian. La migración agrega solo esa columna. Las pruebas del barajado están en `tests/js` y corren dentro de la revisión previa al push.

## Filtro de apodos

Las listas están en `config/groserias.php`: `bloqueadas` (expresiones de palabras completas), `compuestas` (frases pegadas como "hijodeputa") y `permitidas` (palabras que nunca se bloquean, como "chingón" y "cabrón"). Para bloquear o permitir otra palabra, edita ese archivo y despliega; con `config:cache` activo corre `php artisan config:cache` después. Las palabras se escriben sin acentos y con las letras repetidas reducidas a una ("shitty" se escribe `shity`), porque así se comparan. La política es bloquear solo groserías fuertes; los modismos suaves se dejan pasar a propósito. Las pruebas están en `tests/Feature/ApodosTest.php`: agrega ahí un caso por cada palabra que cambies.

## Archivos de estado

Cada partida escribe su estado en `public/kuiz/<código>.json`. Apache sirve ese archivo directo a los celulares, sin pasar por PHP, y por eso el juego aguanta 60 jugadores en el cPanel. La carpeta debe tener permiso de escritura para PHP. Esos archivos no se suben a git.

En el `.env` de producción deja `CACHE_STORE=file`: así el contador de PIN equivocados no carga la base de datos. PHP necesita **OPcache** activo.
