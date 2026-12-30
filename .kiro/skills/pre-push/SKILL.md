---
name: pre-push
description: Revisión obligatoria de JorxelKuiz antes de subir cambios. Úsala SIEMPRE que el usuario diga "push", "sube", "súbelo", "subir a git" o pida publicar cambios en GitHub. Corre prueba de humo, prueba de seguridad, regresión, actualización del manual de usuario y prueba de fuerza controlada, en ese orden, y solo después hace el push.
---

# Revisión antes del push

Cuando el usuario pida push o subir, no hagas el push directo. Sigue estas etapas en orden. Si una falla, detente, corrige la causa y vuelve a empezar desde la etapa 1. Nunca te saltes una etapa ni bajes un umbral para que pase sin avisar al usuario.

Todo se puede correr de una vez:

```
powershell -ExecutionPolicy Bypass -File scripts/pre-push.ps1
```

Requisitos: Apache y MySQL de XAMPP encendidos; el sitio responde en `http://localhost/jorxelkuiz/public` (otra URL con `-BaseUrl`).

Corre el script en segundo plano con la salida a un archivo de `storage/logs/` y luego lee ese archivo; la salida larga directa puede cortarse. Borra el archivo al terminar.

## 1. Prueba de humo

- `php artisan test --testsuite=Humo` (pruebas en `tests/Humo`).
- `/up` y `/login` responden 200 en el Apache local real.
- Objetivo: la app arranca, la base responde y las pantallas principales cargan.
- Si agregas una pantalla principal nueva (por ejemplo la partida en vivo), agrega su caso a `tests/Humo/HumoTest.php`.

## 2. Prueba de seguridad

- `php artisan test --testsuite=Seguridad` (pruebas en `tests/Seguridad`): toda ruta no pública exige sesión, autorización por dueño, freno de fuerza bruta en el login, asignación masiva, subida de archivos, datos secretos ocultos y escape de HTML.
- El `.env` no está en git, y los valores reales de `KUIZ_HOST_PASSWORD`, `APP_KEY` y `DB_PASSWORD` no aparecen en archivos versionados ni preparados. El script compara sin imprimir los valores; tú tampoco los muestres.
- `composer audit` y `npm audit --audit-level=high` sin vulnerabilidades.
- Si agregas una ruta pública a propósito (por ejemplo unirse con PIN), agrégala a `RUTAS_PUBLICAS` en `SeguridadTest` y escribe pruebas de su abuso (PIN por fuerza bruta, apodos, JSON público sin `es_correcta`).

## 3. Regresión: que no se rompa nada

- `php artisan test` (todas las suites), `npm run test:js` (barajado del modo difícil) y `npm run build` pasan.
- Si una prueba existente falla, arregla el código. Solo cambia la prueba si el comportamiento cambió a propósito, y dilo en el reporte.

## 4. Manual de usuario

- Revisa los cambios desde el último push: `git diff --name-only @{u}` (o desde el primer commit si no hay upstream) más los archivos nuevos.
- Si cambió algo visible para el usuario (`app/Http`, `routes`, `resources/views`, `lang`, `database/seeders`), actualiza:
  - `docs/manual/guia-rapida.md`: pasos cortos para lo más común.
  - `docs/manual/manual-completo.md`: todas las pantallas, campos, reglas, mensajes de error, problemas comunes y comandos del administrador.
- Escribe para el anfitrión, en español de México, sin jerga técnica. Quita la marca "en construcción" de lo que ya funcione.
- El script falla si hay cambios visibles sin cambios en `docs/manual/`.
- Las guías tienen capturas de pantalla, HTML y PDF en `public/guias/` (se suben a git y al servidor):
  - `guia-rapida.md` es para **jugadores**: la abre el botón **¿Cómo se juega?** al escribir el PIN y al elegir avatar (pop-up con `public/guias/guia-rapida.html` y su PDF).
  - `manual-completo.md` es para **anfitriones**: botón **Guía** en la barra (`/guia`) con **Descargar PDF**.
  - `administrador.md` es para quien mantiene el servidor; no se publica.
- **Si cambió una pantalla (`resources/views`, `resources/css`, `resources/js`) o el texto de la guía rápida o del manual, reconstruye las guías con `npm run guias`** y revisa las capturas antes de subir. Si agregas o cambias una pantalla que sale en una guía, agrega o ajusta su captura en `scripts/generar-guias.mjs` y su imagen en el `.md`.
- `npm run guias` usa una base SQLite temporal y Chrome; no toca MySQL. Necesita `npm run build` hecho.
- El script falla si cambiaron pantallas o guías y no cambiaron los PDF de `public/guias/`, y `GuiasTest` falla si los HTML no coinciden con el Markdown.

## 5. Prueba de fuerza controlada

- Sondeo: `scripts/carga.php` con 60 jugadores cada 500 ms contra un JSON del tamaño real de la sala de espera (`public/kuiz/_carga.json`, se crea y se borra en la etapa). p95 ≤ 500 ms, errores ≤ 1 %.
- Partida: `scripts/simular-partida.php` crea una partida, 60 jugadores entran por HTTP (página, CSRF, unirse), responden 3 preguntas con retraso al azar y se verifica que cada pregunta se cierre sola, que el JSON cambie de fase y que se llegue al podio. p95 de responder ≤ 1500 ms y cero errores. Borra la partida al terminar.
- Solo contra localhost. `carga.php` rechaza otros hosts salvo con `--permitir-remoto` y `simular-partida.php` no los acepta. No los uses contra otro servidor sin que el usuario lo pida y confirme que es suyo. Contra el cPanel real (prueba del 22 dic) pide confirmación explícita antes.
## 6. Commit y push

1. Muestra al usuario el resumen de las cinco etapas (OK o FALLA, y los números de la carga).
2. Haz commit de lo pendiente con un mensaje claro en español. El correo del repo es el local (`git config user.email`).
3. `git push`. Si falla por credenciales (403 o petición de login), no intentes otras cuentas ni pidas tokens en el chat: indica al usuario que corra `git push` en su terminal e inicie sesión con `jorge-galicia`.
4. Reporta el commit subido o el error exacto.
