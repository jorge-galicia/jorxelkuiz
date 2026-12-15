/**
 * Tema decembrino: nieve en un canvas de fondo y música de campanitas generada con Web Audio.
 * La música es "Jingle Bells" (James Lord Pierpont, 1857, dominio público) tocada por el navegador:
 * no hay grabación descargada, así que no hay derechos de autor de por medio.
 */

/** Nieve sobre un canvas fijo. Respeta "reducir movimiento" del sistema. */
export function iniciarNieve(canvas, cantidad) {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        canvas.remove();
        return { activar() {} };
    }

    const ctx = canvas.getContext('2d');
    const copos = [];
    let activo = true;
    let ancho = 0;
    let alto = 0;

    function medir() {
        const ratio = window.devicePixelRatio || 1;
        ancho = window.innerWidth;
        alto = window.innerHeight;
        canvas.width = ancho * ratio;
        canvas.height = alto * ratio;
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
    }

    function nuevo(arriba) {
        return {
            x: Math.random() * ancho,
            y: arriba ? -10 : Math.random() * alto,
            r: 1 + Math.random() * 3,
            v: 0.4 + Math.random() * 1.1,
            fase: Math.random() * Math.PI * 2,
            deriva: 0.3 + Math.random() * 0.7,
        };
    }

    medir();
    window.addEventListener('resize', medir);
    for (let i = 0; i < cantidad; i++) copos.push(nuevo(false));

    let ultimo = performance.now();
    function cuadro(ahora) {
        const dt = Math.min(50, ahora - ultimo) / 16.7;
        ultimo = ahora;
        ctx.clearRect(0, 0, ancho, alto);
        if (activo) {
            ctx.fillStyle = 'rgba(255, 255, 255, 0.85)';
            for (const c of copos) {
                c.y += c.v * dt;
                c.fase += 0.02 * dt;
                c.x += Math.sin(c.fase) * c.deriva * dt;
                if (c.y > alto + 5) Object.assign(c, nuevo(true));
                ctx.beginPath();
                ctx.arc(c.x, c.y, c.r, 0, Math.PI * 2);
                ctx.fill();
            }
        }
        requestAnimationFrame(cuadro);
    }
    requestAnimationFrame(cuadro);

    return {
        activar(valor) {
            activo = valor;
        },
    };
}

const NOTAS = {
    C3: 130.81, F3: 174.61, G3: 196.0,
    C5: 523.25, D5: 587.33, E5: 659.25, F5: 698.46, G5: 783.99,
};

// [nota, tiempos]. Coro completo: 16 compases de 4 tiempos.
const MITAD = [
    ['E5', 1], ['E5', 1], ['E5', 2], ['E5', 1], ['E5', 1], ['E5', 2],
    ['E5', 1], ['G5', 1], ['C5', 1.5], ['D5', 0.5], ['E5', 4],
    ['F5', 1], ['F5', 1], ['F5', 1.5], ['F5', 0.5], ['F5', 1], ['E5', 1], ['E5', 1], ['E5', 0.5], ['E5', 0.5],
];
const MELODIA = [
    ...MITAD, ['E5', 1], ['D5', 1], ['D5', 1], ['E5', 1], ['D5', 2], ['G5', 2],
    ...MITAD, ['G5', 1], ['G5', 1], ['F5', 1], ['D5', 1], ['C5', 4],
];
// Una nota grave por compás.
const BAJO = ['C3', 'C3', 'C3', 'C3', 'F3', 'C3', 'G3', 'G3', 'C3', 'C3', 'C3', 'C3', 'F3', 'C3', 'G3', 'C3'];

const TIEMPO = 60 / 132; // segundos por tiempo
const VOLUMEN = 0.12;

/** Música de fondo en bucle. Solo puede empezar tras un clic: los navegadores bloquean el audio automático. */
export class Musica {
    constructor() {
        this.ctx = null;
        this.salida = null;
        this.temporizador = null;
        this.volumenActual = VOLUMEN;
    }

    activar() {
        const Contexto = window.AudioContext || window.webkitAudioContext;
        if (!Contexto) return;
        this.ctx ??= new Contexto();
        this.ctx.resume();
        this.salida = this.ctx.createGain();
        this.salida.gain.value = this.volumenActual;
        this.salida.connect(this.ctx.destination);
        this.programar(this.ctx.currentTime + 0.1, this.salida);
    }

    desactivar() {
        clearTimeout(this.temporizador);
        if (this.salida) {
            // Las notas ya programadas siguen conectadas a esta salida: al silenciarla se callan todas.
            this.salida.gain.setTargetAtTime(0, this.ctx.currentTime, 0.05);
            this.salida = null;
        }
    }

    /** Más bajo durante las preguntas para no distraer. */
    volumen(valor) {
        this.volumenActual = valor;
        if (this.salida) this.salida.gain.setTargetAtTime(valor, this.ctx.currentTime, 0.3);
    }

    programar(inicio, salida) {
        let t = inicio;
        for (const [nota, tiempos] of MELODIA) {
            this.campana(NOTAS[nota], t, tiempos * TIEMPO, salida);
            t += tiempos * TIEMPO;
        }
        BAJO.forEach((nota, i) => this.grave(NOTAS[nota], inicio + i * 4 * TIEMPO, 4 * TIEMPO, salida));

        // Siguiente vuelta, con 2 tiempos de silencio; se programa un segundo antes de que termine esta.
        const siguiente = t + 2 * TIEMPO;
        this.temporizador = setTimeout(() => {
            if (this.salida === salida) this.programar(siguiente, salida);
        }, Math.max(0, (siguiente - this.ctx.currentTime - 1) * 1000));
    }

    campana(frecuencia, t, duracion, salida) {
        const largo = Math.max(0.5, duracion);
        for (const [multiplo, vol] of [[1, 0.5], [2, 0.15], [3, 0.05]]) {
            const osc = this.ctx.createOscillator();
            const env = this.ctx.createGain();
            osc.type = 'sine';
            osc.frequency.value = frecuencia * multiplo;
            env.gain.setValueAtTime(0, t);
            env.gain.linearRampToValueAtTime(vol, t + 0.01);
            env.gain.exponentialRampToValueAtTime(0.001, t + largo);
            osc.connect(env).connect(salida);
            osc.start(t);
            osc.stop(t + largo + 0.05);
        }
    }

    grave(frecuencia, t, duracion, salida) {
        const osc = this.ctx.createOscillator();
        const env = this.ctx.createGain();
        osc.type = 'triangle';
        osc.frequency.value = frecuencia;
        env.gain.setValueAtTime(0, t);
        env.gain.linearRampToValueAtTime(0.25, t + 0.02);
        env.gain.exponentialRampToValueAtTime(0.001, t + duracion);
        osc.connect(env).connect(salida);
        osc.start(t);
        osc.stop(t + duracion + 0.05);
    }
}
