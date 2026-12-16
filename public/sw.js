/*
 * Service worker de JorxelKuiz. Su único trabajo es hacer la app instalable y cargar más rápido
 * los archivos que nunca cambian (estilos, scripts, avatares, logo).
 *
 * REGLA: nunca toca nada más. El JSON de la partida (/kuiz/), las páginas, el login y todas
 * las peticiones POST pasan directo a la red. Si se guardara el JSON, los celulares verían
 * preguntas viejas. Hay una prueba automática que revisa esto.
 */
const CACHE = 'kuiz-estaticos-v1';
const ESTATICOS = ['/build/', '/avatares/', '/marca/'];

self.addEventListener('install', () => self.skipWaiting());

self.addEventListener('activate', (evento) => {
    evento.waitUntil(
        caches.keys()
            .then((nombres) => Promise.all(nombres.filter((n) => n !== CACHE).map((n) => caches.delete(n))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (evento) => {
    const { request } = evento;
    const url = new URL(request.url);

    // Solo GET del mismo sitio y solo carpetas de archivos estáticos; lo demás no se intercepta.
    if (request.method !== 'GET' || url.origin !== self.location.origin) return;
    if (!ESTATICOS.some((carpeta) => url.pathname.includes(carpeta))) return;

    evento.respondWith(
        caches.open(CACHE).then(async (cache) => {
            const guardado = await cache.match(request);
            if (guardado) return guardado;
            const respuesta = await fetch(request);
            if (respuesta.ok) cache.put(request, respuesta.clone());
            return respuesta;
        }),
    );
});
