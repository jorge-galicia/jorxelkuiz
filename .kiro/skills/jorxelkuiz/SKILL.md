---
name: JorxelKuiz
description: Contexto y reglas de implementación de JorxelKuiz (trivia en vivo con Laravel, Alpine, Tailwind y MySQL en cPanel con polling a JSON estático). Úsala al construir, modificar o revisar cualquier parte del juego: partidas, PIN/QR, puntaje, modo equipos, reconexión, editor de quizzes, modelo de datos o despliegue.
---

# JorxelKuiz

Fuente de verdad del producto: `docs/prd.md`. Léelo antes de decidir alcance. Si algo aquí contradice el PRD, gana el PRD y se avisa al usuario.

## Arquitectura vigente del MVP

- Hosting: solo cPanel actual (PHP 8.3, sin Node, 25 procesos, 100 archivos abiertos por proceso). No hay VPS ni WebSockets en el MVP.
- Tiempo real: los celulares y la TV hacen polling cada 500 ms a un archivo `.json` estático que Apache sirve sin PHP. PHP solo atiende acciones (unirse, responder, avanzar pregunta).
- Stack: Laravel, Blade, Alpine.js, Tailwind, MySQL. QR generado en el navegador. PWA opcional para el anfitrión.
- Reverb y Redis son solo para la fase escuela (más de 60 jugadores o respuesta instantánea). No los introduzcas en el MVP.

## Reglas que no se rompen

1. El JSON de estado es público. Nunca incluyas `es_correcta`, la opción correcta ni datos de otros jugadores hasta que termine la pregunta. Mantén cada JSON entre 1 y 1.5 KB.
2. El servidor mide el tiempo de respuesta y calcula el puntaje. No confíes en el tiempo ni en el puntaje que envía el cliente.
3. Puntaje correcto: `round(1000 * (1 - t / (2T)))`; incorrecto o sin respuesta = 0. Instantáneo = 1000, último segundo = 500.
4. Escrituras del archivo de estado atómicas (escribir a temporal y `rename`) con un solo escritor lógico, para que nadie lea un JSON a medias.
5. Un jugador no puede responder dos veces la misma pregunta; valida en el servidor.
6. Sin datos personales: solo apodo y avatar. Sin email ni teléfono. Reconexión por `token_reconexion` guardado en el navegador.
7. Jugadores y respuestas se borran a los 30 días (comando de Laravel programado con cron del cPanel).
8. Los PHP que atienden respuestas deben ser cortos y baratos: pocas consultas, sin trabajo pesado, por el límite de 25 procesos.

## Modelo de datos

Tablas: `quizzes`, `preguntas`, `opciones`, `partidas`, `jugadores`, `respuestas` (campos en el PRD). El estado vivo (pregunta actual, cronómetro, quién respondió) va en el JSON o caché; solo el resultado final se guarda en MySQL. El modo equipos usa un campo `equipo` en `jugadores` (cada celular es un equipo; `equipo` = apodo).

Partida en vivo (ya construida): toda la lógica está en `app/Services/PartidaService.php`. El estado vivo está en columnas de `partidas` y se publica con `publicar()` a `public/kuiz/<canal>.json` bajo bloqueo de fila. Fases: espera → pregunta → resultado → ranking → … → podio. `avanzar($desde)` solo actúa si la fase actual es `$desde`. Los jugadores se identifican con el encabezado `X-Kuiz-Token`. Cualquier cambio al juego debe mantener verdes `tests/Feature/PartidaTest.php` y `scripts/simular-partida.php`.

Base de datos: base MySQL propia `jorxelkuiz`, creada primero en local (XAMPP) con migraciones y seeders. Se sube al cPanel al terminar el MVP con `php artisan migrate --force`; no se copia la base local. Plan B si cPanel no permite otra base: prefijo `kuiz_` en las tablas.

Credenciales: nunca en código, docs ni git. El usuario anfitrión se crea con un seeder que lee su usuario, correo y contraseña del `.env`; el login acepta usuario o correo. Contraseñas con hash.

## Alcance por fase

- MVP (hasta 24 dic 2026): editor de quizzes, partida con PIN de 6 dígitos y QR, puntaje, verdadero/falso, tema decembrino, pack "Navidad mexicana" (15 preguntas), modo equipos, reconexión.
- Fase escuela (enero 2027): expulsar jugador, filtro de apodos, importar CSV/Excel, cuentas de maestro, prueba con 100 jugadores.
- Después: rachas con bonus, historial y reportes.

No implementes funciones de fases posteriores sin que el usuario lo pida.

## Flujo de partida

1. Anfitrión inicia: PIN de 6 dígitos y QR en la pantalla grande.
2. Jugadores entran con apodo y avatar navideño; aparecen en la sala de espera.
3. Pregunta con 4 opciones de color en la TV; en el celular solo 4 botones de color.
4. Fin de tiempo o todos respondieron: respuesta correcta y conteo por opción.
5. Top 5; cada celular ve sus puntos y lugar.
6. Podio de 3 y confeti.

## Metas de prueba

- 22 dic: prueba de carga con 60 jugadores simulados contra el cPanel real, más prueba con 10–15 celulares reales.
- Unirse en menos de 30 segundos; crear un quiz de 10 preguntas en menos de 10 minutos.

## Estilo

Interfaz en español de México, pensada para celular primero. Código y nombres de tablas como en el PRD (español). Antes de dar algo por terminado, ejecuta las pruebas disponibles.

App instalable (PWA): public/sw.js solo guarda /build/, /avatares/ y /marca/. Nunca debe interceptar /kuiz/*.json, páginas ni POST (una prueba de seguridad lo vigila). Si cambian el logo o los avatares, sube la versión de CACHE. El manifiesto es la ruta manifest (ManifestController); los iconos salen de scripts/generar-iconos.ps1. Marca en public/marca/ (kuiz.svg, kuiz-icono.svg).

Guías de uso: la fuente es `docs/manual/guia-rapida.md` (jugadores, pop-up "¿Cómo se juega?" en `/j` y al elegir avatar), `docs/manual/manual-completo.md` (anfitriones, `/guia`) y `docs/manual/administrador.md` (servidor, no se publica). `npm run guias` (scripts/generar-guias.mjs) juega una partida de muestra en una base SQLite temporal, guarda capturas en `public/guias/img`, escribe los HTML con `php artisan kuiz:guias` e imprime los PDF; todo se sube a git. **Cada vez que un cambio afecte una pantalla o el texto de una guía, reconstruye las guías con `npm run guias` y revisa las capturas.** Los HTML de las guías no usan public/build (estilos dentro del archivo), así funcionan aunque cambie el CSS compilado. El pop-up carga un archivo estático: no agrega PHP al camino de los 60 celulares.

Super admin: el usuario de `KUIZ_HOST_USERNAME` (config `kuiz.superadmin`, Gate `administrar-anfitriones`). Es el único que da de alta anfitriones en `/anfitriones`. No hay columna de rol en la base.

Colores de marca (Tailwind `@theme` en resources/css/app.css): `kuiz-morado` #6b23a8 para la barra y botones principales, `kuiz-naranja` #f47a20 para botones de agregar y la línea bajo la barra. Los colores de las respuestas (rojo, azul, amarillo, verde) no cambian.