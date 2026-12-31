# Manual del anfitrión

Este manual describe lo que Kuiz hace hoy. También lo encuentras dentro de la app en **Guía**, arriba a la derecha, con un botón para descargarlo en PDF.

## 1. Qué es Kuiz

Kuiz es un juego de trivia en vivo. El **anfitrión** crea los quizzes y proyecta la partida en una TV o laptop. Los **jugadores** responden desde su celular, sin instalar nada. Gana quien acierta más y más rápido.

| Papel | Qué hace | Necesita cuenta |
|---|---|---|
| Anfitrión | Crea quizzes y controla la partida | Sí, usuario o correo y contraseña |
| Jugador | Responde desde su celular | No, solo un apodo |

Los jugadores tienen su propia guía corta: el botón **¿Cómo se juega?** en la pantalla del PIN y en la de elegir avatar. También la puedes imprimir desde **Guía → Guía para jugadores (PDF)**.

## 2. Qué necesitas

- **Anfitrión:** un navegador actualizado (Chrome, Edge, Safari o Firefox) en celular o laptop.
- **Pantalla grande (para jugar):** una TV conectada a la laptop o con Chromecast.
- **Jugadores:** un celular con navegador e internet (WiFi o datos móviles).

El editor funciona desde el celular. Las pantallas se adaptan al tamaño del dispositivo.

## 3. Entrar y salir

### Entrar

1. Abre `https://kuiz.jorxel.com`.
2. En **Usuario o correo** escribe tu usuario o tu correo. Los dos funcionan.
3. Escribe tu **contraseña**.
4. Marca **Recordarme** si no quieres volver a escribirla en ese dispositivo. No lo marques en equipos prestados.
5. Toca **Entrar**.

![Pantalla de entrada](../../public/guias/img/login.webp)

Si escribes mal los datos verás "Usuario, correo o contraseña incorrectos." Después de **5 intentos fallidos en un minuto** el sistema te hace esperar un momento antes de volver a intentar. Esto protege tu cuenta.

### La barra de arriba

| Botón | Qué hace |
|---|---|
| **JorxelKuiz** | Te regresa a **Mis quizzes** |
| **Guía** | Abre este manual y su PDF |
| **Anfitriones** | Solo lo ve el super admin (sección 8) |
| **Salir** | Cierra tu sesión |

## 4. Mis quizzes

Es la pantalla principal. Muestra tus quizzes con su número de preguntas y su tema. Cada anfitrión ve solo sus propios quizzes.

![Mis quizzes](../../public/guias/img/mis-quizzes.webp)

### Crear un quiz

1. Toca **+ Nuevo**.
2. Llena los campos:

| Campo | Qué es | Reglas |
|---|---|---|
| Título | El nombre del quiz | Obligatorio, máximo 150 caracteres |
| Tema | La apariencia del juego: fondo, efecto animado, música y avatares | **Navidad**, **Mundo mágico**, **Cuento de hadas**, **Galaxia** o **Normal** (sin efecto ni música). Ver la sección 7, "Temas" |
| Mezclar el orden de las preguntas | Cada partida nueva baraja las preguntas, para que si lo juegan otra vez no salgan en la misma secuencia | Viene marcada en los quizzes nuevos. Desmárcala si tus preguntas deben ir en un orden fijo, por ejemplo cuando una explica a la anterior |
| Público | Si otros anfitriones podrán usarlo | Opcional |

3. Toca **Crear quiz**. Pasarás directo a la pantalla del quiz para agregar preguntas.

![Nuevo quiz](../../public/guias/img/nuevo-quiz.webp)

### Editar los datos de un quiz

1. En **Mis quizzes**, toca el quiz.
2. Toca su título (arriba) para desplegar el formulario.
3. Cambia lo que necesites y toca **Guardar datos del quiz**.

### Borrar un quiz

1. Abre el quiz.
2. Al final de la página toca **Borrar quiz** y confirma.

Se borran también todas sus preguntas. **No se puede deshacer.**

## 5. Preguntas

### Agregar una pregunta

1. Abre el quiz y toca **+ Pregunta**.
2. Escribe la **pregunta** (máximo 300 caracteres).
3. Elige el **tipo**:
   - **Opción múltiple:** de 2 a 4 opciones. Las opciones 3 y 4 son opcionales.
   - **Verdadero/falso:** las opciones "Verdadero" y "Falso" se crean solas.
4. Elige el **tiempo** que tendrán los jugadores: 5, 10, 20, 30, 60, 90 o 120 segundos.
5. Marca la **respuesta correcta**:
   - En opción múltiple, toca el círculo ✓ a la izquierda de la opción.
   - En verdadero/falso, toca el botón de la respuesta correcta; queda resaltado en verde.
6. Si quieres, sube una **imagen** (JPG, PNG, GIF o WebP, máximo 2 MB). Se verá en la pantalla grande.
7. Toca:
   - **Guardar y agregar otra** para seguir capturando preguntas, o
   - **Guardar** para volver al quiz.

![Nueva pregunta](../../public/guias/img/pregunta.webp)

### Colores de las opciones

Cada opción tiene un color fijo, que es el que verán los jugadores en su celular:

| Posición | Color |
|---|---|
| Opción 1 | Rojo ▲ |
| Opción 2 | Azul ◆ |
| Opción 3 | Amarillo ● |
| Opción 4 | Verde ■ |

En verdadero/falso, **Verdadero** es azul y **Falso** es rojo.

Consejo: cambia la posición de la respuesta correcta entre preguntas para que nadie adivine por el color.

### Errores comunes al guardar

| Mensaje | Qué hacer |
|---|---|
| "Escribe al menos 2 opciones." | Llena por lo menos las opciones 1 y 2 |
| "La respuesta correcta debe ser una opción con texto." | Marcaste como correcta una opción vacía; marca otra o escríbele texto |
| "El archivo imagen debe ser una imagen." | Sube un archivo de imagen, no PDF ni otro tipo |
| "...no puede pesar más de 2048 KB." | Reduce la imagen o toma una captura más chica |

### Importar preguntas desde Excel
Si ya tienes tus preguntas en una hoja de cálculo, no las escribas una por una. En la pantalla del quiz toca **Importar de Excel**.

![Importar preguntas de Excel](../../public/guias/img/importar.webp)

1. Toca **plantilla-preguntas-kuiz.xlsx** para descargar la plantilla. Trae tres hojas: **Instrucciones**, **Ejemplo** (ya llena, para que veas cómo) y **Preguntas** (vacía, la que se importa).
2. Llena la hoja **Preguntas**, una pregunta por fila desde la fila 2. No cambies los encabezados.
3. Guarda el archivo como `.xlsx` (máximo 2 MB y 200 preguntas), elígelo y toca **Importar preguntas**.

| Columna | Qué escribir |
| --- | --- |
| Pregunta | Hasta 300 caracteres. |
| Tipo | **Opción múltiple** o **Verdadero/Falso**. Si lo dejas vacío, se toma Verdadero/Falso cuando no hay opciones. |
| Opción 1 a Opción 4 | Hasta 150 caracteres cada una. Mínimo 2, sin huecos entre ellas. En Verdadero/Falso se dejan vacías. |
| Correcta | En opción múltiple: el número de la opción (1 a 4), su letra (A a D) o el texto exacto. En Verdadero/Falso: Verdadero o Falso. |
| Tiempo | 5, 10, 20, 30, 60, 90 o 120 segundos. Vacío: 20 en opción múltiple y 10 en Verdadero/Falso. |

- **Agregar al final** conserva las preguntas que ya tiene el quiz. **Reemplazarlas** las borra antes (y sus imágenes), por eso pide que marques una casilla de confirmación. No se puede deshacer.
- Si una fila tiene un error, **no se importa nada** y la pantalla te dice qué fila corregir. Arregla el archivo y súbelo de nuevo.
- Las imágenes no se importan. Agrégalas después desde el editor de cada pregunta.

### Editar, ordenar y borrar

En la pantalla del quiz cada pregunta muestra sus opciones, con la correcta en verde y marcada con ✓.

![Pantalla del quiz](../../public/guias/img/editar-quiz.webp)

- **Editar:** cambia lo necesario y toca **Guardar**. Para quitar la imagen, marca **Quitar imagen** antes de guardar. Si dejas vacía una opción que antes tenía texto, esa opción se elimina.
- **↑ y ↓:** suben o bajan la pregunta. El número de la izquierda es su lugar en el editor. Si el quiz tiene marcada la opción **Mezclar el orden de las preguntas**, en cada partida salen en otro orden; el de aquí es solo el orden base.
- **Borrar:** confirma y las demás se renumeran solas. **No se puede deshacer.**

## 6. Quizzes listos para jugar

Kuiz incluye seis quizzes completos. Salen en **Mis quizzes** del super admin y son públicos.

| Quiz | Preguntas | Tema | De qué trata |
|---|---|---|---|
| **Navidad mexicana** | 15 (12 de opción múltiple y 3 de verdadero/falso) | Navidad | Posadas, piñatas, ponche, Reyes Magos, Año Nuevo y otras tradiciones |
| **Hogwarts: ¿eres un mago de verdad?** | 20 (16 y 4) | Mundo mágico | Personajes, hechizos, casas, Quidditch y objetos de Harry Potter |
| **Disney: la magia de los clásicos** | 20 (16 y 4) | Cuento de hadas | Princesas, Pixar, canciones y personajes de Disney |
| **Star Wars: que la Fuerza te acompañe** | 20 (16 y 4) | Galaxia | Jedi, Sith, naves, planetas y droides de la saga |
| **Marvel: de Iron Man a Doctor Doom** | 24 (20 y 4) | Superhéroes | De *Iron Man* (2008) a *Avengers: Doomsday* (2026): Vengadores, Piedras del Infinito, Los 4 Fantásticos y Doctor Doom |
| **Dinosaurios: expedición al Mesozoico** | 24 (20 y 4) | Dinosaurios | T. rex, Triceratops, Velociraptor, el asteroide de Yucatán, un dinosaurio de Coahuila y más |

- Las preguntas de opción múltiple duran 20 segundos y las de verdadero/falso 10.
- La respuesta correcta va cambiando de color para que nadie gane adivinando, y cada partida las baraja en otro orden.
- Puedes editarlos como cualquier otro quiz. Si el administrador vuelve a cargar un pack, **se reemplazan sus preguntas** y se pierden tus cambios. Si quieres conservar una versión propia, crea un quiz nuevo con otro título.

## 7. Partida en vivo

### Antes de empezar

- Conecta la laptop a la TV (cable HDMI o Chromecast) y pon el navegador en pantalla completa (tecla F11).
- Todos los celulares deben tener internet. Pueden usar el WiFi de la casa o sus datos móviles. Usa un WiFi estable: el juego consulta al servidor varias veces por segundo, y un WiFi que se corta hace que los celulares se queden trabados.
- Cada partida aguanta hasta 80 jugadores o equipos.
- Si el quiz mezcla el orden, la TV avisa en cada pregunta su número (**Pregunta 3 de 20**) como siempre, pero no será la tercera del editor. El orden se decide al iniciar la partida y no cambia mientras se juega; con 2 o más preguntas, una partida nueva nunca repite el orden de la anterior.

### Iniciar la partida

1. Abre el quiz desde **Mis quizzes**.
2. En el recuadro verde **¿Listos para jugar?** elige el modo:
   - **Individual:** cada persona juega con su celular.
   - **Equipos (un celular por equipo):** cada celular es un equipo. Útil cuando hay niños pequeños o abuelos sin celular.
3. Si quieres que nadie pueda copiar, marca **Modo difícil** (ver abajo).
4. Toca **Iniciar partida**.

El recuadro solo aparece si el quiz tiene al menos una pregunta.

### Modo difícil (anti copia)

Es un interruptor que eliges al iniciar cada partida. Sirve cuando los jugadores están juntos, por ejemplo en un salón, y no quieres que se copien con un "es la azul" o mirando el celular del vecino.

- **En la TV:** salen la pregunta y los cuadros de respuesta en colores pastel, sin formas. Son los mismos para todos.
- **En cada celular:** las mismas respuestas aparecen en **otro orden y con otros colores pastel**, también sin formas. A cada jugador le toca un arreglo distinto, y cambia en cada pregunta.
- **El tiempo no cambia.** Es lo que lo hace difícil: hay que leer el texto de la respuesta, no buscar un color.

![Modo difícil en la TV](../../public/guias/img/dificil-tv.webp)

Así ven la misma pregunta dos jugadores distintos:

![Celular de Ana](../../public/guias/img/dificil-ana.webp)

![Celular de Beto](../../public/guias/img/dificil-beto.webp)

Qué logra y qué no:

- Nadie puede decir "la azul" o "la de arriba a la derecha" y que le sirva a otro, ni copiar el toque de quien tiene al lado.
- Sí pueden decir la respuesta en voz alta ("Capitán América"). Eso no se puede evitar.
- Es una medida contra la copia casual, no una seguridad técnica: quien manipule su propio navegador podría saltársela.
- Los jugadores tienen que saber leer, así que no es buena idea con niños pequeños.

### Sala de espera

La pantalla grande muestra el **PIN de 6 dígitos**, el **código QR** con el escudo de Kuiz al centro y la dirección para entrar. A la derecha aparece cada jugador con su avatar en cuanto entra.

![Sala de espera en la TV](../../public/guias/img/tv-espera.webp)

Cuando estén todos, toca **Empezar**. El botón sale gris mientras no haya ningún jugador.

### Durante cada pregunta

La TV muestra la pregunta, la imagen (si tiene), las opciones con su color y forma, el reloj y cuántos ya respondieron. Los celulares no muestran la pregunta: solo las opciones, en botones de color con su forma y el texto de cada respuesta en letra chica (más grande en tabletas). Así nadie tiene que buscar el color en la TV y la pregunta se sigue leyendo en la pantalla grande.

![Pregunta en la TV](../../public/guias/img/tv-pregunta.webp)

- Cada jugador toca el color de la respuesta que cree correcta. **Solo se puede responder una vez.**
- La pregunta se cierra sola cuando se acaba el tiempo o cuando respondieron todos.
- Puedes cerrarla antes con **Cerrar pregunta**.

### Después de cada pregunta

La TV marca la respuesta correcta con ✓ y muestra cuántos eligieron cada opción. Cada celular dice **¡Correcto!** con los puntos ganados, **Incorrecto** o **No respondiste**, y el lugar que lleva el jugador.

![Resultado en la TV](../../public/guias/img/tv-resultado.webp)

Tú eliges qué sigue:

- **Siguiente pregunta:** pasa directo a la próxima.
- **Ver top 5:** muestra a los 5 primeros con su avatar y sus puntos. Desde ahí toca **Siguiente pregunta**.

![Top 5](../../public/guias/img/tv-top5.webp)

### Puntaje

Una respuesta correcta vale entre **500 y 1000 puntos** según la rapidez: contestar al instante da 1000 y en el último segundo da 500. Una respuesta incorrecta o sin contestar da 0. El servidor mide el tiempo, así que nadie puede hacer trampa con el reloj de su celular.

### Final

Después de la última pregunta toca **Ver podio**. La TV muestra a los 3 primeros en el podio con confeti y, debajo, los lugares 4 y 5. Cada celular muestra su lugar final y sus puntos.

![Podio](../../public/guias/img/tv-podio.webp)

Para acabar antes de tiempo, toca **Terminar partida** abajo a la derecha. El juego pasa directo al podio.

### Otros productos de Jorxel

Al final del juego, en el celular de cada jugador y abajo del podio en la TV (hay que bajar la pantalla), sale **Conoce nuestros otros productos** con dos tarjetas con su logo: **Invitaciones** (https://jorxel.com/invitaciones) y **Q•Smart** (https://jorxel.com/qsmart). También aparecen al final de las dos guías en PDF. Se abren en una pestaña nueva, así que el jugador no pierde su lugar en la partida. En el celular se ven uno debajo del otro, y en pantallas más anchas, lado a lado.

### Temas: efecto, música y avatares

Cada tema cambia el fondo, pone un efecto animado detrás del juego (en la TV y en los celulares), trae su propia música y ofrece a los jugadores avatares de su mundo. El primer avatar es el logo, y es el que usa quien no elige: en Navidad, el logo de Jorxel con gorro de Santa; en los demás temas, el logo de Kuiz.

| Tema | Efecto | Música | Avatares |
|---|---|---|---|
| **Navidad 🎄** | Nieve cayendo | *Jingle Bells* con campanitas | Reno, Santa, piñata, tamal, pingüino y 20 más |
| **Mundo mágico 🧙** | Velas flotando y chispas doradas | Vals misterioso con celesta | Mago, lechuza, varita, dragón, castillo y 10 más |
| **Cuento de hadas 🏰** | Estrellas que titilan y estrellas fugaces con polvo de hada | Vals de caja de música | Princesa, hada, sirena, unicornio, genio y 10 más |
| **Galaxia 🚀** | Viaje entre las estrellas | Marcha con metales y timbales | Astronauta, cohete, alien, robot, ovni y 10 más |
| **Superhéroes 🦸** | Chispas de energía y, de vez en cuando, un rayo suave | Marcha heroica con metales y timbales | Escudo, martillo, telaraña, pantera, gema y 10 más |
| **Dinosaurios 🦖** | Luciérnagas entre la selva y ceniza de un volcán | Tambores y marimba | Tiranosaurio, huevo, hueso, volcán, helecho y 10 más |
| **Normal** | Ninguno | Ninguna | Los de Navidad, con el logo de Kuiz en lugar del de Jorxel |

![Tema Mundo mágico en la TV](../../public/guias/img/tema-magia.webp)

![Tema Cuento de hadas en la TV](../../public/guias/img/tema-fantasia.webp)

![Tema Galaxia en la TV](../../public/guias/img/tema-galaxia.webp)

![Tema Superhéroes en la TV](../../public/guias/img/tema-heroes.webp)

![Tema Dinosaurios en la TV](../../public/guias/img/tema-dinos.webp)

Así ve cada jugador los avatares del tema Galaxia en su celular:

![Avatares del tema Galaxia](../../public/guias/img/tema-galaxia-avatares.webp)

Arriba de la pantalla grande hay dos botones:

| Botón | Qué hace |
|---|---|
| **🔇 Música: no / 🎵 Música: sí** | Prende o apaga la música del tema. Empieza apagada: el navegador solo deja sonar audio después de un clic. Baja de volumen mientras hay una pregunta abierta |
| **Efecto: sí / no** (❄️ Nieve, 🕯️ Velas, ✨ Estrellas, 🌌 Estrellas, ⚡ Energía o 🌋 Jungla) | Prende o apaga el efecto en la TV. Se recuerda para la siguiente partida en esa computadora |

- La música suena solo en la TV, no en los celulares. Sube el volumen de la TV o de la laptop.
- El navegador toca la música nota por nota, sin grabaciones. *Jingle Bells* (1857) es de dominio público. Las melodías de Mundo mágico, Cuento de hadas, Galaxia, Superhéroes y Dinosaurios son originales de Kuiz: no son las de las películas, que tienen derechos de autor.
- Si el celular de un jugador tiene activado "Reducir movimiento", no le sale el efecto.
- En el tema Superhéroes, el rayo sale solo cada 4 a 9 segundos y con un destello muy tenue, para que no moleste a nadie.

### Si alguien llega tarde

- Puede entrar con el mismo PIN o QR en cualquier momento antes del podio.
- La pantalla grande muestra unos segundos un aviso arriba a la derecha, por ejemplo "Ana se unió", con su avatar.
- Si entra durante una pregunta, puede contestarla con el tiempo que quede, pero gana menos aunque acierte.
- Las preguntas que ya pasaron le cuentan 0 puntos.

### Si se cae el internet

- **Jugador:** vuelve a abrir la página o espera a que regrese la señal. El celular recuerda quién es y regresa con sus puntos. Si le tocó una pregunta mientras estaba fuera, esa cuenta como no respondida.
- **Pantalla grande:** aparece un aviso amarillo "Sin conexión con el servidor. Reintentando…". El juego sigue en cuanto vuelve la red. Si recargas la página, la partida continúa donde iba.
- Si un jugador borra los datos del navegador o cambia de celular, debe entrar con un apodo nuevo y empieza en 0.

### Apodos con groserías

Al entrar, Kuiz rechaza los apodos y nombres de equipo con groserías fuertes y le pide al jugador que escriba otro ("Ese apodo no está permitido. Elige otro."). El mensaje no repite la palabra.

- Solo frena las groserías. Los modismos suaves se aceptan: "El más chingón" es un apodo válido.
- También detecta los disfraces más comunes, como letras repetidas, números en lugar de letras ("p3nd3j0") o letras separadas.
- No es infalible. Si alguien logra entrar con un apodo que no debía, la pantalla grande lo muestra y puedes pedirle que cambie de apodo; por ahora no hay botón para sacar a un jugador.

### Instalar Kuiz como app

Puedes dejar Kuiz como un ícono en la pantalla de inicio de tu celular o en el escritorio de tu laptop. Se abre sin la barra del navegador. Los jugadores no necesitan instalar nada.

| Dispositivo | Cómo |
|---|---|
| Android (Chrome) | Abre la página, toca los tres puntos y elige **Instalar aplicación** |
| iPhone (Safari) | Toca **Compartir** y elige **Añadir a pantalla de inicio** |
| Laptop (Chrome o Edge) | Toca el ícono de instalar a la derecha de la barra de direcciones |

## 8. Anfitriones (solo super admin)

El super admin es la cuenta principal de Kuiz. Es el único que ve el botón **Anfitriones** en la barra de arriba. Ahí ve a todos los anfitriones con su usuario, su correo y cuántos quizzes tienen.

![Lista de anfitriones](../../public/guias/img/anfitriones.webp)

### Dar de alta a un anfitrión

1. Toca **Anfitriones** y luego **+ Nuevo**.
2. Escribe su **nombre**, su **usuario** (solo letras, números, punto, guion y guion bajo) y su **correo**.
3. Escribe una **contraseña** de al menos 10 caracteres y repítela.
4. Toca **Crear anfitrión** y pásale sus datos por un medio privado.

El nuevo anfitrión entra con su usuario o su correo, crea sus propios quizzes y juega igual que tú. No ve los quizzes de los demás ni puede crear anfitriones.

| Mensaje | Qué hacer |
|---|---|
| "El valor del campo usuario ya está en uso." | Ese usuario ya existe; elige otro |
| "El valor del campo correo ya está en uso." | Ese correo ya tiene cuenta |
| "La confirmación de contraseña no coincide." | Escribe la misma contraseña en los dos campos |

## 9. Privacidad

- Los jugadores solo dan un **apodo** y un **avatar**. No se pide correo, teléfono ni nombre real.
- Los datos de jugadores y respuestas se borran a los **30 días**.
- Las contraseñas se guardan cifradas; nadie puede leerlas, ni siquiera el administrador.

## 10. Problemas comunes

| Problema | Solución |
|---|---|
| No puedo entrar y mis datos son correctos | Revisa mayúsculas y minúsculas de la contraseña. Si fallaste 5 veces, espera un minuto |
| Me saca a la pantalla de entrar | Tu sesión expiró. Vuelve a entrar; marca "Recordarme" en tu propio dispositivo |
| La página se ve sin colores ni estilos | Avisa al administrador |
| La imagen de una pregunta no aparece | Avisa al administrador |
| "403 Forbidden" al abrir un quiz | Ese quiz es de otro anfitrión; solo su dueño puede editarlo |
| "No hay ninguna partida abierta con ese PIN" | Revisa los 6 dígitos en la TV. Si la partida ya terminó, inicia otra |
| "Ese nombre ya está en uso" | Otro jugador ya tiene ese apodo; que elija uno distinto |
| "Ese apodo no está permitido" | El apodo tiene una grosería; que escriba otro |
| "La partida está llena" | Ya hay 80 jugadores o equipos |
| "Demasiados PIN equivocados" | Desde esa red se escribieron más de 30 PIN incorrectos en un minuto. Esperen un minuto. Quien escribe el PIN correcto nunca se bloquea |
| No sale la opción **Instalar** | La página debe abrir con `https://` |
| El botón **Empezar** está gris | Todavía no entra ningún jugador |
| Los celulares tardan en ver la siguiente pregunta | Es normal un retraso de hasta 1 segundo. Si es mayor, revisa la señal del WiFi |
| A varios jugadores se les traba el celular | Casi siempre es un WiFi intermitente, no el juego. Pídeles que usen sus datos móviles, o cambia a otra red; al volver a abrir la página regresan con sus puntos. En una prueba con 10 celulares, el juego funcionó bien en cuanto se cambió a una red estable |
