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

Requisitos: Apache y MySQL de XAMPP encendidos; el sitio responde en `http://localhost/jorxelQuiz/public` (otra URL con `-BaseUrl`).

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

- `php artisan test` (todas las suites) y `npm run build` pasan.
- Si una prueba existente falla, arregla el código. Solo cambia la prueba si el comportamiento cambió a propósito, y dilo en el reporte.

## 4. Manual de usuario

- Revisa los cambios desde el último push: `git diff --name-only @{u}` (o desde el primer commit si no hay upstream) más los archivos nuevos.
- Si cambió algo visible para el usuario (`app/Http`, `routes`, `resources/views`, `lang`, `database/seeders`), actualiza:
  - `docs/manual/guia-rapida.md`: pasos cortos para lo más común.
  - `docs/manual/manual-completo.md`: todas las pantallas, campos, reglas, mensajes de error, problemas comunes y comandos del administrador.
- Escribe para el anfitrión, en español de México, sin jerga técnica. Quita la marca "en construcción" de lo que ya funcione.
- El script falla si hay cambios visibles sin cambios en `docs/manual/`.

## 5. Prueba de fuerza controlada

- `scripts/carga.php` simula jugadores haciendo polling:
  - Estático: 60 jugadores cada 500 ms contra `build/manifest.json` (simula el JSON de la partida), p95 ≤ 500 ms.
  - PHP: 10 clientes cada 1000 ms contra `/up` (simula el envío de respuestas), p95 ≤ 1500 ms.
  - Errores ≤ 1 % en ambos.
- Solo contra localhost. El script rechaza otros hosts salvo con `--permitir-remoto`; no lo uses sin que el usuario lo pida y confirme que el servidor es suyo. Contra el cPanel real (prueba del 22 dic) pide confirmación explícita antes.
- Cuando exista el JSON real de la partida, cambia la carga estática para apuntar a él.

## 6. Commit y push

1. Muestra al usuario el resumen de las cinco etapas (OK o FALLA, y los números de la carga).
2. Haz commit de lo pendiente con un mensaje claro en español. El correo del repo es el local (`git config user.email`).
3. `git push`. Si falla por credenciales (403 o petición de login), no intentes otras cuentas ni pidas tokens en el chat: indica al usuario que corra `git push` en su terminal e inicie sesión con `jorge-galicia`.
4. Reporta el commit subido o el error exacto.
