import axios from 'axios';
import QRCode from 'qrcode';
import confetti from 'canvas-confetti';
import { opcionesDificil, PASTEL_TV } from './dificil';
import { Musica } from './temas';

// Fuera de Alpine: el AudioContext no debe quedar envuelto en un proxy reactivo.
let musica = null;

// Color y forma de cada opción. La forma ayuda a quien no distingue bien los colores.
export const COLORES = {
    rojo: { fondo: 'bg-red-600', forma: '▲' },
    azul: { fondo: 'bg-blue-600', forma: '◆' },
    amarillo: { fondo: 'bg-yellow-500', forma: '●' },
    verde: { fondo: 'bg-green-600', forma: '■' },
};

const ERROR_RED = 'No se pudo conectar. Revisa tu internet e intenta de nuevo.';

/**
 * Consulta el JSON estático de la partida cada 500 ms (2 s si la pestaña está oculta)
 * y avisa solo cuando cambia la versión.
 */
function crearSondeo(url, alCambiar, alPerderConexion) {
    let version = -1;
    let fallos = 0;
    let activo = true;
    let temporizador;

    async function ciclo() {
        if (!activo) return;
        try {
            const r = await fetch(`${url}?t=${Date.now()}`, { cache: 'no-store' });
            if (!r.ok) throw new Error(`HTTP ${r.status}`);
            const estado = await r.json();
            fallos = 0;
            alPerderConexion(false);
            if (estado.v !== version) {
                version = estado.v;
                alCambiar(estado);
            }
        } catch {
            fallos++;
            if (fallos >= 3) alPerderConexion(true);
        }
        temporizador = setTimeout(ciclo, document.hidden ? 2000 : 500);
    }

    ciclo();

    return {
        // Aplica un estado que llegó en la respuesta de una acción, sin esperar al siguiente sondeo.
        forzar(estado) {
            if (estado.v >= version) {
                version = estado.v;
                alCambiar(estado);
            }
        },
        parar() {
            activo = false;
            clearTimeout(temporizador);
        },
    };
}

// Azul del logo de Jorxel. Contraste 7.7:1 sobre blanco: las cámaras lo leen como si fuera negro.
const COLOR_QR = '#25509F';

/**
 * Dibuja el QR con módulos en forma de punto, las 3 esquinas redondeadas y el escudo de Kuiz al centro.
 * Usa corrección de errores H (tolera ~30 % del código tapado); el logo cubre ~6 %.
 */
function dibujarQr(canvas, texto, logoUrl, tam = 230) {
    const qr = QRCode.create(texto, { errorCorrectionLevel: 'H' });
    const n = qr.modules.size;
    const datos = qr.modules.data;
    const margen = 2; // borde blanco, en módulos
    const celda = tam / (n + margen * 2);
    const ratio = window.devicePixelRatio || 1;

    canvas.width = tam * ratio;
    canvas.height = tam * ratio;
    canvas.style.width = `${tam}px`;
    canvas.style.height = `${tam}px`;
    const ctx = canvas.getContext('2d');
    ctx.scale(ratio, ratio);
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, tam, tam);

    const x = (c) => (margen + c) * celda;
    const esEsquina = (f, c) => (f < 7 && c < 7) || (f < 7 && c >= n - 7) || (f >= n - 7 && c < 7);

    // Hueco del logo: cuadro impar centrado de ~25 % del lado.
    let hueco = Math.round(n * 0.25);
    if (hueco % 2 === 0) hueco++;
    const ini = (n - hueco) / 2;
    const enHueco = (f, c) => f >= ini && f < ini + hueco && c >= ini && c < ini + hueco;

    ctx.fillStyle = COLOR_QR;
    for (let f = 0; f < n; f++) {
        for (let c = 0; c < n; c++) {
            if (!datos[f * n + c] || esEsquina(f, c) || (logoUrl && enHueco(f, c))) continue;
            ctx.beginPath();
            ctx.arc(x(c) + celda / 2, x(f) + celda / 2, celda * 0.43, 0, Math.PI * 2);
            ctx.fill();
        }
    }

    const cuadro = (cx, cy, lado, radio, color) => {
        ctx.fillStyle = color;
        ctx.beginPath();
        ctx.moveTo(cx + radio, cy);
        ctx.arcTo(cx + lado, cy, cx + lado, cy + lado, radio);
        ctx.arcTo(cx + lado, cy + lado, cx, cy + lado, radio);
        ctx.arcTo(cx, cy + lado, cx, cy, radio);
        ctx.arcTo(cx, cy, cx + lado, cy, radio);
        ctx.closePath();
        ctx.fill();
    };

    // Esquinas de posición: sólidas para que la cámara las encuentre.
    for (const [f, c] of [[0, 0], [0, n - 7], [n - 7, 0]]) {
        cuadro(x(c), x(f), 7 * celda, 2 * celda, COLOR_QR);
        cuadro(x(c + 1), x(f + 1), 5 * celda, 1.4 * celda, '#ffffff');
        cuadro(x(c + 2), x(f + 2), 3 * celda, 0.9 * celda, COLOR_QR);
    }

    if (!logoUrl) return;
    const logo = new Image();
    logo.onload = () => {
        const lado = hueco * celda;
        const pad = celda * 0.4;
        const escala = Math.min((lado - pad * 2) / logo.naturalWidth, (lado - pad * 2) / logo.naturalHeight);
        const w = logo.naturalWidth * escala;
        const h = logo.naturalHeight * escala;
        ctx.drawImage(logo, x(ini) + (lado - w) / 2, x(ini) + (lado - h) / 2, w, h);
    };
    logo.src = logoUrl;
}

function lanzarConfeti() {
    const fin = Date.now() + 3000;
    (function cuadro() {
        confetti({ particleCount: 6, angle: 60, spread: 70, origin: { x: 0 } });
        confetti({ particleCount: 6, angle: 120, spread: 70, origin: { x: 1 } });
        if (Date.now() < fin) requestAnimationFrame(cuadro);
    })();
}

function mensajeDeError(err) {
    return err.response?.data?.mensaje ?? ERROR_RED;
}

/**
 * Pantalla grande del anfitrión.
 */
export function anfitrion(cfg) {
    return {
        e: cfg.estado,
        colores: COLORES,
        // Modo difícil: la TV usa pasteles fijos y sin formas; cada celular baraja los suyos.
        pastel: PASTEL_TV,
        offset: cfg.ahora - Date.now(),
        restante: 0,
        enviando: false,
        error: '',
        sinConexion: false,
        cerrada: null,
        avisos: [],
        // Texto del botón del efecto ("❄️ Nieve", "🕯️ Velas"...); null si el tema no tiene efecto ni música.
        botonEfecto: cfg.botonEfecto,
        musica: false,
        // Misma clave que cuando solo había nieve, para respetar lo que ya eligió el anfitrión.
        efecto: localStorage.getItem('kuiz:nieve') !== 'no',
        // Los que ya estaban al abrir la pantalla no generan aviso.
        ultimoVisto: Math.max(0, ...(cfg.estado.ultimos ?? []).map((j) => j.id)),

        init() {
            dibujarQr(this.$refs.qr, cfg.unirseUrl, cfg.marca?.icono);
            musica = new Musica(cfg.tema);
            window.kuizEfecto?.activar(this.efecto);
            this.sondeo = crearSondeo(cfg.estadoUrl, (e) => this.aplicar(e), (sin) => (this.sinConexion = sin));
            this.tic();
            setInterval(() => this.tic(), 200);
        },

        aplicar(e) {
            const antes = this.e.fase;
            this.e = e;
            if (e.fase === 'podio' && antes !== 'podio') lanzarConfeti();
            this.avisarLlegadas(e);
            musica?.volumen(e.fase === 'pregunta' ? 0.05 : 0.12);
        },

        alternarMusica() {
            this.musica = !this.musica;
            if (this.musica) musica.activar();
            else musica.desactivar();
        },

        // Se recuerda en este navegador para la siguiente partida.
        alternarEfecto() {
            this.efecto = !this.efecto;
            localStorage.setItem('kuiz:nieve', this.efecto ? 'si' : 'no');
            window.kuizEfecto?.activar(this.efecto);
        },

        // En la sala de espera ya se ve la lista; a media partida se avisa con un globo unos segundos.
        avisarLlegadas(e) {
            const nuevos = (e.ultimos ?? []).filter((j) => j.id > this.ultimoVisto).sort((a, b) => a.id - b.id);
            if (!nuevos.length) return;
            this.ultimoVisto = nuevos[nuevos.length - 1].id;
            if (e.fase === 'espera') return;
            for (const j of nuevos) {
                this.avisos.push(j);
                setTimeout(() => (this.avisos = this.avisos.filter((a) => a.id !== j.id)), 4000);
            }
        },

        tic() {
            if (this.e.fase !== 'pregunta' || !this.e.pregunta) return;
            const ms = this.e.pregunta.fin - (Date.now() + this.offset);
            this.restante = Math.max(0, Math.ceil(ms / 1000));
            // Al acabar el tiempo la pantalla grande pide cerrar la pregunta, una sola vez.
            if (ms <= 0 && this.cerrada !== this.e.pregunta.n) {
                this.cerrada = this.e.pregunta.n;
                this.avanzar('pregunta');
            }
        },

        avatar(clave) {
            return cfg.avatares[clave]?.url ?? '';
        },

        async avanzar(desde, saltarRanking = false) {
            if (this.enviando) return;
            this.enviando = true;
            this.error = '';
            try {
                const { data } = await axios.post(cfg.avanzarUrl, { desde, saltar_ranking: saltarRanking });
                this.offset = data.ahora - Date.now();
                this.sondeo.forzar(data.estado);
            } catch (err) {
                this.error = mensajeDeError(err);
            } finally {
                this.enviando = false;
            }
        },

        async terminar() {
            if (!confirm('¿Terminar la partida ahora y mostrar el podio?')) return;
            try {
                const { data } = await axios.post(cfg.terminarUrl);
                this.sondeo.forzar(data.estado);
            } catch (err) {
                this.error = mensajeDeError(err);
            }
        },

        maxConteo() {
            return Math.max(1, ...Object.values(this.e.resultado?.conteo ?? {}));
        },
    };
}

/**
 * Celular del jugador.
 */
export function jugador(cfg) {
    const clave = `kuiz:${cfg.pin}`;
    // Fuera del objeto reactivo a propósito: se escribe mientras la pantalla se dibuja y no debe volver a dibujarla.
    let vistaCache = null;

    return {
        paso: 'cargando',
        e: null,
        yo: null,
        apodo: '',
        // Si el jugador no elige, juega con el logo del tema (Jorxel en Navidad, Kuiz en los demás).
        avatar: cfg.avatarDefecto ?? 'jorxel',
        avatares: cfg.avatares,
        colores: COLORES,
        errores: {},
        error: '',
        aviso: '',
        enviando: false,
        respondida: 0,
        offset: cfg.ahora - Date.now(),
        restante: 0,
        sinConexion: false,

        async init() {
            // Reconexión: si el navegador guarda un token de esta partida, se retoma sin perder puntos.
            if (localStorage.getItem(clave)) {
                try {
                    const { data } = await this.api('post', cfg.urls.reconectar);
                    this.empezar(data);
                    return;
                } catch (err) {
                    if (err.response?.status === 401) localStorage.removeItem(clave);
                }
            }
            this.paso = 'unirse';
        },

        api(method, url, data) {
            return axios({ method, url, data, headers: { 'X-Kuiz-Token': localStorage.getItem(clave) ?? '' } });
        },

        async unirse() {
            this.enviando = true;
            this.errores = {};
            this.error = '';
            try {
                const { data } = await axios.post(cfg.urls.unirse, { apodo: this.apodo, avatar: this.avatar });
                localStorage.setItem(clave, data.token);
                this.empezar(data);
            } catch (err) {
                if (err.response?.status === 422 && err.response.data.errors) {
                    this.errores = err.response.data.errors;
                } else {
                    this.error = mensajeDeError(err);
                }
            } finally {
                this.enviando = false;
            }
        },

        empezar(data) {
            this.offset = data.ahora - Date.now();
            this.yo = data.yo;
            if (data.yo.ultima?.respondio) this.respondida = data.yo.ultima.n;
            this.paso = 'juego';
            this.sondeo = crearSondeo(cfg.estadoUrl, (e) => this.aplicar(e), (sin) => (this.sinConexion = sin));
            setInterval(() => this.tic(), 250);
        },

        aplicar(e) {
            const cambio = !this.e || this.e.fase !== e.fase || this.e.pregunta?.n !== e.pregunta?.n;
            this.e = e;
            if (!cambio) return;
            this.aviso = '';
            if (['resultado', 'ranking', 'podio'].includes(e.fase)) this.pedirYo();
        },

        async pedirYo() {
            // Se reparte en 1.2 s para que 60 celulares no pidan su puntaje en el mismo instante.
            await new Promise((r) => setTimeout(r, Math.random() * 1200));
            try {
                const { data } = await this.api('get', cfg.urls.yo);
                this.yo = data.yo;
                if (this.e?.fase === 'podio' && data.yo.lugar <= 3) lanzarConfeti();
            } catch (err) {
                this.revisarSesion(err);
            }
        },

        tic() {
            if (this.e?.fase !== 'pregunta' || !this.e.pregunta) return;
            this.restante = Math.max(0, Math.ceil((this.e.pregunta.fin - (Date.now() + this.offset)) / 1000));
        },

        /**
         * Opciones tal como se pintan en este celular. Normal: las de la TV, con su color y forma.
         * Difícil: en otro orden y con pasteles propios de este jugador (ver dificil.js); se calculan
         * una vez por pregunta para que no se muevan si la pantalla se redibuja.
         */
        vistaOpciones() {
            const opciones = this.e?.opciones ?? [];
            if (!this.e?.dificil) return opciones.map((o) => ({ ...o, fondo: COLORES[o.c].fondo, forma: COLORES[o.c].forma }));
            const n = this.e.pregunta?.n;
            if (vistaCache?.n !== n) vistaCache = { n, opciones: opcionesDificil(opciones, `${localStorage.getItem(clave)}:${n}`) };
            return vistaCache.opciones;
        },
        puedeResponder() {
            return this.e?.fase === 'pregunta' && this.respondida !== this.e.pregunta?.n && this.restante > 0;
        },

        async responder(color) {
            const n = this.e.pregunta.n;
            if (this.respondida === n || this.enviando) return;
            this.enviando = true;
            this.aviso = '';
            try {
                await this.api('post', cfg.urls.responder, { n, color });
                this.respondida = n;
                navigator.vibrate?.(60);
            } catch (err) {
                const status = err.response?.status;
                if (status === 409) {
                    this.respondida = n;
                    this.aviso = mensajeDeError(err);
                } else if (status === 401) {
                    this.revisarSesion(err);
                } else {
                    this.aviso = 'No se pudo enviar. Toca otra vez.';
                }
            } finally {
                this.enviando = false;
            }
        },

        revisarSesion(err) {
            if (err.response?.status !== 401) return;
            localStorage.removeItem(clave);
            this.sondeo?.parar();
            this.e = null;
            this.paso = 'unirse';
            this.error = mensajeDeError(err);
        },
    };
}
