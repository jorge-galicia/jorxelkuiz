# PRD JorxelKuiz – juego de trivia familiar

14 dic 2026 · @jorxel

## Resumen

JorxelKuiz es un juego de trivia en vivo de Jorxel Web & Design. El anfitrión proyecta las preguntas en una TV o laptop y cada jugador responde desde su celular, sin instalar nada, entrando con un PIN o un QR. Gana quien acierta más y más rápido.

La primera versión se usa en las reuniones familiares de diciembre (posadas, Nochebuena, Año Nuevo). La segunda etapa la lleva a la escuela del niño para juegos en el salón.

Nombre final: JorxelKuiz. Dominio sugerido: kuiz.jorxel.com.

## Objetivos y no-objetivos

### Objetivos

- Jugar una partida completa en Nochebuena 2026 con toda la familia conectada desde sus celulares.
- Unirse en menos de 30 segundos: escanear QR, escribir apodo, listo. Sin cuentas ni descargas.
- Que el anfitrión cree un quiz de 10 preguntas en menos de 10 minutos desde el celular o la laptop.
- Soportar un salón de clases completo (hasta 60 jugadores) en la segunda etapa.

### No-objetivos (por ahora)

- Publicar en App Store o Google Play.
- Cobrar, tener planes o registro abierto al público.
- Calificaciones oficiales o integración con plataformas escolares.
- Guardar datos personales de los jugadores; solo apodos.

## Usuarios y escenarios

Hay dos papeles: el anfitrión, que crea el quiz y controla la partida desde la pantalla grande, y los jugadores, que solo responden desde su celular.

| Escenario | Jugadores por partida | Pantalla principal | Necesidad clave |
|---|---|---|---|
| Posada o Nochebuena familiar | 8 a 30 | TV con laptop o Chromecast | Modo equipos para abuelos y niños pequeños sin celular |
| Año Nuevo con amigos | 10 a 25 | TV o laptop | Preguntas de cultura general y del año |
| Salón de clases | 25 a 45 | Proyector del maestro | Unión rápida, apodos moderados, sin datos de los alumnos |

En la escuela muchos niños no tienen celular: el modo equipos (un dispositivo por equipo) cubre ese caso.

## Plataforma recomendada: web app (PWA), no app nativa

JorxelKuiz debe ser una aplicación web que se abre en el navegador. Los jugadores escanean un QR y juegan al instante; el anfitrión puede "instalarla" en su celular como PWA si quiere un ícono en la pantalla de inicio.

| Criterio | Web app / PWA | App nativa (iOS + Android) |
|---|---|---|
| Entrar a jugar | Escanear QR, 10 segundos | Descargar e instalar, varios minutos |
| Funciona en cualquier celular | Sí, solo con navegador | Solo si cada persona la instala |
| Costo de publicar | Un subdominio de jorxel.com | Cuenta de desarrollador de Apple (anual) y de Google, revisión de tiendas |
| Tiempo para tenerla en Navidad | Alcanzable en 8 días | No alcanza por las revisiones |
| Encaja con tu stack | Laravel, Alpine, Tailwind | Requiere Flutter o React Native |

Una app nativa solo valdría la pena si después se vende como producto. Para familia y escuela, la web gana en todo.

## Capacidad: cuántos jugadores al mismo tiempo

La meta de diseño es 60 jugadores por partida y 5 partidas simultáneas (300 conexiones). Eso cubre la familia más grande y un salón completo con margen. Lo que decide la capacidad no es el código del juego sino dónde corre el servidor en tiempo real.

| Dónde se aloja | Jugadores por partida (aprox.) | Por qué |
|---|---|---|
| cPanel actual con polling a un JSON estático | 50 a 60 | Los celulares leen un archivo .json que sirve Apache sin pasar por PHP; PHP solo atiende el envío de respuestas, unas pocas por segundo, muy por debajo del límite de 25 procesos |
| cPanel actual con polling a PHP/Laravel | 15 a 25 | Cada consulta levanta PHP y se topa con el límite de 25 procesos de la cuenta |
| cPanel actual con WebSockets | No viable | No hay Node, el límite de 100 archivos abiertos por proceso deja menos de 100 conexiones y no hay forma de abrir un puerto propio |
| VPS chico (1 vCPU, 1–2 GB) con Laravel Reverb | Cientos | Una conexión abierta por celular y mensajes de pocos bytes |

**Recomendación:** arrancar en el cPanel actual con polling a un JSON estático cada 500 ms, sin costo extra. Medido el 14 de diciembre, la cuenta tiene PHP 8.3, sin Node, 25 procesos y 100 archivos abiertos por proceso (CPU y RAM de 16 núcleos y 47 GB son del servidor completo, no de la cuenta). Si en la escuela se necesitan más de 60 jugadores o respuesta instantánea, se migra a un VPS con Reverb.

La reunión más grande espera 50 a 60 personas, justo en el tope estimado: el 22 de diciembre se hace una prueba de carga con 60 jugadores simulados contra el cPanel real. En la escuela los alumnos usarán datos móviles porque el WiFi es lento; cada celular consume unos 10 MB por hora de juego (un JSON de 1 a 1.5 KB dos veces por segundo).

Otro límite a vigilar en casa: el router. Con 30 celulares en el mismo WiFi conviene que el módem aguante esa cantidad de dispositivos; los datos del juego pesan muy poco.

## Funcionalidades del MVP y flujo de juego

Una partida sigue siempre el mismo recorrido:

1. El anfitrión elige un quiz y pulsa "Iniciar partida"; la pantalla grande muestra un PIN de 6 dígitos y un QR.
2. Cada jugador escanea, escribe su apodo y elige un avatar navideño; su nombre aparece en la sala de espera.
3. El anfitrión arranca: la pregunta y 4 opciones de colores salen en la TV; en el celular solo aparecen los 4 botones de color.
4. Al acabar el tiempo o responder todos, la TV muestra la respuesta correcta y cuántos eligieron cada opción.
5. Se muestra el top 5 y cada celular ve sus puntos y lugar.
6. Tras la última pregunta, podio con los 3 primeros y animación de confeti.

| Función | Prioridad | Nota |
|---|---|---|
| Editor de quizzes (pregunta, 4 opciones, tiempo, imagen opcional) | MVP | Usable desde celular |
| Partida en vivo con PIN y QR | MVP | |
| Puntaje por acierto y rapidez | MVP | Fórmula abajo |
| Pregunta verdadero/falso | MVP | |
| Tema decembrino (colores, nieve, música de fondo propia o libre de derechos) | MVP | Activable por el anfitrión |
| Pack precargado "Navidad mexicana" de 15 preguntas | MVP | Posadas, piñatas, comida de temporada |
| Modo equipos (un celular por equipo) | MVP | Para niños pequeños y abuelos |
| Reconexión si se cae el WiFi sin perder puntos | MVP | Por token en el navegador |
| Expulsar jugador y filtro de apodos groseros | Fase escuela | |
| Importar preguntas desde Excel/CSV | Fase escuela | Para maestros |
| Racha de aciertos con bonus | Después | |
| Historial y reporte por partida | Después | |

Puntaje de una respuesta correcta, donde `t` es el tiempo que tardó el jugador y `T` el tiempo total de la pregunta (respuesta incorrecta = 0):

```
puntos = round(1000 * (1 - t / (2T)))
```

Así, contestar al instante da 1000 y contestar en el último segundo da 500.

## Arquitectura técnica y stack

Todo corre en el stack de siempre (Laravel, Alpine, Tailwind, MySQL) más Laravel Reverb para el tiempo real, en un solo VPS chico.

> Nota: esta sección describe la arquitectura objetivo con VPS. La decisión vigente (ver "Decisiones tomadas") es arrancar solo en cPanel con polling a JSON; el VPS con Reverb queda para la fase escuela si hace falta.

La TV y los celulares cargan las vistas por HTTP y luego mantienen abierta una conexión WebSocket con Reverb; Laravel publica cada evento (nueva pregunta, fin de tiempo, ranking) y Reverb lo reparte a todos en milisegundos.

- **Front:** Blade + Alpine.js + Tailwind; QR generado en el navegador.
- **Tiempo real:** Laravel Reverb + Laravel Echo en el cliente.
- **Estado de la partida:** Redis (o caché de Laravel en archivo para el MVP).
- **Servidor:** VPS Ubuntu con Nginx, Supervisor para Reverb y las colas, SSL con Let's Encrypt.
- **Respaldo cPanel:** el MVP corre en el cPanel actual: el anfitrión escribe el estado de la partida en un archivo JSON y los celulares lo consultan cada 500 ms; el VPS con Reverb queda para la fase escuela si hace falta.

## Modelo de datos

Seis tablas en MySQL. El estado vivo de la partida (pregunta actual, cronómetro, quién ya respondió) vive en memoria o Redis y solo el resultado final se guarda.

| Tabla | Campos principales | Notas |
|---|---|---|
| quizzes | id, user_id, titulo, tema, publico, created_at | user_id = anfitrión |
| preguntas | id, quiz_id, orden, texto, tipo, tiempo_seg, imagen_url | tipo: opcion_multiple, verdadero_falso |
| opciones | id, pregunta_id, texto, es_correcta, color | 2 a 4 por pregunta |
| partidas | id, quiz_id, pin, estado, modo, iniciada_at, terminada_at | estado: espera, jugando, terminada; modo: individual, equipos |
| jugadores | id, partida_id, apodo, avatar, equipo, token_reconexion, puntos | Sin email ni teléfono. `equipo` es opcional y solo se usa en modo equipos |
| respuestas | id, jugador_id, pregunta_id, opcion_id, ms_respuesta, puntos | Para el podio y estadísticas |

Los jugadores y sus respuestas se borran a los 30 días; en la escuela eso evita guardar información de menores.

Además de las seis tablas, Laravel crea las suyas (`users`, `migrations`, `sessions`, `cache`, `jobs`).

### Base de datos y entornos

- **Base propia:** JorxelKuiz usa una base de datos MySQL nueva y separada, con su propio usuario de MySQL con permisos solo sobre esa base. No comparte base ni usuarios con otros proyectos de Jorxel.
- **Desarrollo local:** la base `jorxelkuiz` y todas las tablas se crean primero en el MySQL de XAMPP, con migraciones y seeders de Laravel. El pack "Navidad mexicana" se carga con un seeder.
- **Subida al cPanel:** al terminar el MVP se crea la base y su usuario en cPanel ("Bases de datos MySQL"), se sube el proyecto, se configura el `.env` de producción y se corre `php artisan migrate --force`. No se copia la base local.
- **Plan B:** si el cPanel no permite otra base, se usa la base existente con el prefijo `kuiz_` en todas las tablas.
- **Secretos:** las credenciales del anfitrión y de la base de datos viven solo en el `.env`, que no se sube a git. Las contraseñas se guardan con hash.

### Cuentas

- **Anfitrión:** login con usuario o correo y contraseña. El primer usuario (anfitrión) lo crea un seeder que lee sus datos del `.env`.
- **Jugadores:** entran solo con apodo, sin cuenta.
- **Registro opcional de jugadores (después del MVP):** permite acumular records entre partidas mediante un `user_id` opcional en `jugadores`. Pide correo, así que no se ofrece en el modo escuela. Este registro y las tablas de records quedan fuera del MVP.

## Plan de entrega y preguntas abiertas

El MVP familiar cabe en 8 días si se recorta a lo marcado como MVP; lo de la escuela va en enero.

1. 15–17 dic: VPS, Laravel + Reverb, modelo de datos, editor de quizzes.
2. 18–20 dic: partida en vivo (PIN, QR, sala de espera, preguntas, puntaje, podio).
3. 21 dic: tema decembrino, pack "Navidad mexicana", modo equipos.
4. 22 dic: prueba real con 10–15 celulares de la familia y corrección de errores.
5. 24 dic: juego en Nochebuena.
6. Enero 2027: fase escuela (moderación de apodos, importar CSV, prueba de carga con 100 jugadores).

## Decisiones tomadas

| Tema | Decisión |
|---|---|
| Nombre | JorxelKuiz |
| Reunión más grande | 50 a 60 personas |
| Hosting | Solo el cPanel actual, sin VPS |
| Conexión en la escuela | Datos móviles; el WiFi es lento |
| Quién crea quizzes en la escuela | Jorxel y los maestros: cuentas de maestro en la fase escuela |
| Dominio | kuiz.jorxel.com |
| Base de datos | Base nueva y propia, creada primero en local (XAMPP) y subida al cPanel al terminar |
| Modo equipos | Campo `equipo` en la tabla `jugadores` |
| Login del anfitrión | Usuario o correo; credenciales solo en `.env`, contraseña con hash |
| Acceso de jugadores | Solo con apodo; registro opcional después del MVP, no disponible en modo escuela |
| Estado vivo de la partida | En columnas de `partidas` (`fase`, `pregunta_orden`, `pregunta_inicio_ms`, `version`, `canal`) y publicado a `public/kuiz/<canal>.json` en cada cambio. Sin Redis porque el cPanel no lo tiene |
| Quién cierra cada pregunta | El servidor, cuando responden todos; o la pantalla grande al acabar el tiempo, y el servidor rechaza respuestas fuera de tiempo (margen de 1.5 s por la red) |
| Tope por partida | 80 jugadores o equipos |
