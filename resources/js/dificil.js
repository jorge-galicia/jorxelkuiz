/**
 * Modo difícil (anti copia).
 *
 * Cada celular baraja por su cuenta el orden de las opciones y sus colores pastel (sin formas), con una
 * semilla que sale del token del jugador y del número de la pregunta. Así:
 *   - Para un mismo jugador el orden no cambia mientras dura la pregunta (aunque la pantalla se redibuje).
 *   - Entre jugadores casi siempre es distinto, así que "es el azul" o copiar el toque del vecino no sirve.
 *   - Cada opción conserva su clave original `c`: eso es lo que se envía al servidor, que no cambia.
 *
 * No es una protección técnica (quien manipule su navegador puede ver las claves): frena la copia casual.
 */

/** Pasteles del celular. Con letra oscura encima; las clases van completas para que Tailwind las compile. */
export const PASTELES = ['bg-rose-200', 'bg-sky-200', 'bg-amber-200', 'bg-emerald-200'];

/** Pasteles de la pantalla grande: fijos por opción, iguales para todos (el celular no los respeta, a propósito). */
export const PASTEL_TV = {
    rojo: 'bg-rose-200',
    azul: 'bg-sky-200',
    amarillo: 'bg-amber-200',
    verde: 'bg-emerald-200',
};

/** Convierte un texto en un número de 32 bits (xmur3). */
function hash(texto) {
    let h = 1779033703 ^ texto.length;
    for (let i = 0; i < texto.length; i++) {
        h = Math.imul(h ^ texto.charCodeAt(i), 3432918353);
        h = (h << 13) | (h >>> 19);
    }
    h = Math.imul(h ^ (h >>> 16), 2246822507);
    h = Math.imul(h ^ (h >>> 13), 3266489909);

    return (h ^ (h >>> 16)) >>> 0;
}

/** Generador de números al azar con semilla (mulberry32): mismo texto, misma secuencia. */
function azar(semilla) {
    let a = hash(semilla);

    return () => {
        a = (a + 0x6d2b79f5) | 0;
        let t = Math.imul(a ^ (a >>> 15), 1 | a);
        t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;

        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
}

/** Fisher-Yates con el generador dado; no toca la lista original. */
function mezclar(lista, rnd) {
    const copia = [...lista];
    for (let i = copia.length - 1; i > 0; i--) {
        const j = Math.floor(rnd() * (i + 1));
        [copia[i], copia[j]] = [copia[j], copia[i]];
    }

    return copia;
}

/**
 * Opciones tal como las ve un jugador en modo difícil: en otro orden y con un pastel distinto cada una.
 *
 * @param {{c: string, t: string}[]} opciones  las del estado público (c = clave original, t = texto)
 * @param {string} semilla  por ejemplo `${token}:${numeroDePregunta}`
 * @returns {{c: string, t: string, fondo: string}[]}
 */
export function opcionesDificil(opciones, semilla) {
    const rnd = azar(semilla);
    const orden = mezclar(opciones, rnd);
    const colores = mezclar(PASTELES, rnd);

    return orden.map((o, i) => ({ ...o, fondo: colores[i % colores.length] }));
}
