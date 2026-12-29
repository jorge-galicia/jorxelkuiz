/**
 * Efectos y música de los temas de la partida (ver app/Support/Temas.php).
 *
 * Efectos: se dibujan en un canvas fijo detrás del juego y respetan "reducir movimiento".
 *   nieve     Navidad: copos que caen.
 *   magia     Mundo mágico: velas flotando y chispas doradas que suben.
 *   estrellas Cuento de hadas: estrellas que titilan y estrellas fugaces con polvo de hada.
 *   galaxia   Galaxia: viaje entre estrellas.
 *   heroes    Superhéroes: chispas de energía y rayos suaves.
 *   jungla    Dinosaurios: luciérnagas y ceniza de un volcán.
 *
 * Música: el navegador la toca nota por nota con Web Audio; no se descarga ninguna grabación.
 *   Navidad: "Jingle Bells" (James Lord Pierpont, 1857, dominio público).
 *   Los otros tres: melodías originales hechas para Kuiz. No copian temas de películas,
 *   que sí tienen derechos de autor.
 */

const azar = (min, max) => min + Math.random() * (max - min);

const EFECTOS = {
    nieve: {
        crear: (n) => Array.from({ length: n }, () => copo(false)),
        cuadro(ctx, copos, dt, w, h) {
            ctx.fillStyle = 'rgba(255, 255, 255, 0.85)';
            for (const c of copos) {
                c.y += c.v * dt * 0.0012;
                c.fase += 0.02 * dt;
                c.x += Math.sin(c.fase) * c.deriva * dt * 0.0006;
                if (c.y > 1.02) Object.assign(c, copo(true));
                ctx.beginPath();
                ctx.arc(c.x * w, c.y * h, c.r, 0, Math.PI * 2);
                ctx.fill();
            }
        },
    },

    magia: {
        crear(n) {
            const total = Math.max(6, Math.round(n / 7));
            return {
                velas: Array.from({ length: total }, (_, i) => ({
                    x: (i + 0.5) / total + azar(-0.03, 0.03),
                    y: azar(0.06, 0.4),
                    escala: azar(0.7, 1.25),
                    fase: azar(0, Math.PI * 2),
                })),
                chispas: Array.from({ length: n }, () => chispa(false)),
            };
        },
        cuadro(ctx, { velas, chispas }, dt, w, h, t) {
            for (const c of chispas) {
                c.y -= c.v * dt * 0.0007;
                c.x += Math.sin(t / 900 + c.fase) * 0.0003 * dt;
                if (c.y < -0.02) Object.assign(c, chispa(true));
                const brillo = 0.35 + 0.65 * Math.abs(Math.sin(t / 400 + c.fase));
                ctx.fillStyle = `rgba(255, 214, 107, ${brillo})`;
                ctx.beginPath();
                ctx.arc(c.x * w, c.y * h, c.r, 0, Math.PI * 2);
                ctx.fill();
            }
            for (const v of velas) {
                const x = v.x * w;
                const y = v.y * h + Math.sin(t / 1400 + v.fase) * 8;
                const s = v.escala;
                // Halo
                const halo = ctx.createRadialGradient(x, y - 4 * s, 0, x, y - 4 * s, 34 * s);
                halo.addColorStop(0, 'rgba(255, 200, 90, 0.35)');
                halo.addColorStop(1, 'rgba(255, 200, 90, 0)');
                ctx.fillStyle = halo;
                ctx.fillRect(x - 34 * s, y - 38 * s, 68 * s, 68 * s);
                // Cuerpo
                ctx.fillStyle = '#f3e9d2';
                ctx.fillRect(x - 3.5 * s, y, 7 * s, 26 * s);
                // Flama que tiembla
                const alto = (9 + Math.sin(t / 90 + v.fase * 5) * 1.5) * s;
                ctx.fillStyle = '#ffcf5a';
                ctx.beginPath();
                ctx.ellipse(x, y - alto / 2, 2.8 * s, alto / 2, 0, 0, Math.PI * 2);
                ctx.fill();
                ctx.fillStyle = '#fff6d8';
                ctx.beginPath();
                ctx.ellipse(x, y - alto / 3, 1.2 * s, alto / 4, 0, 0, Math.PI * 2);
                ctx.fill();
            }
        },
    },

    estrellas: {
        crear: (n) => ({
            fijas: Array.from({ length: Math.round(n * 1.6) }, () => ({
                x: Math.random(), y: Math.random() * 0.85, r: azar(0.5, 2), fase: azar(0, Math.PI * 2),
                color: ['255,255,255', '255,214,240', '200,225,255'][Math.floor(Math.random() * 3)],
            })),
            fugaz: null,
            espera: 1500,
            polvo: [],
        }),
        cuadro(ctx, e, dt, w, h, t) {
            for (const s of e.fijas) {
                const a = 0.3 + 0.7 * Math.abs(Math.sin(t / 700 + s.fase));
                ctx.fillStyle = `rgba(${s.color}, ${a})`;
                ctx.beginPath();
                ctx.arc(s.x * w, s.y * h, s.r, 0, Math.PI * 2);
                ctx.fill();
                if (s.r > 1.6) destello(ctx, s.x * w, s.y * h, s.r * 4 * a, `rgba(${s.color}, ${a * 0.8})`);
            }
            // Una estrella fugaz cada 2.5 a 6 segundos, dejando polvo de hada de colores.
            e.espera -= dt * 16.7;
            if (!e.fugaz && e.espera <= 0) {
                e.fugaz = { x: azar(-0.1, 0.6), y: azar(0, 0.35), vx: azar(0.006, 0.009), vy: azar(0.002, 0.004), vida: 1 };
                e.espera = azar(2500, 6000);
            }
            if (e.fugaz) {
                const f = e.fugaz;
                f.x += f.vx * dt;
                f.y += f.vy * dt;
                f.vida -= 0.008 * dt;
                const cola = ctx.createLinearGradient(f.x * w, f.y * h, (f.x - f.vx * 22) * w, (f.y - f.vy * 22) * h);
                cola.addColorStop(0, `rgba(255,255,255,${f.vida})`);
                cola.addColorStop(1, 'rgba(255,255,255,0)');
                ctx.strokeStyle = cola;
                ctx.lineWidth = 2.5;
                ctx.beginPath();
                ctx.moveTo(f.x * w, f.y * h);
                ctx.lineTo((f.x - f.vx * 22) * w, (f.y - f.vy * 22) * h);
                ctx.stroke();
                destello(ctx, f.x * w, f.y * h, 7, `rgba(255,255,255,${f.vida})`);
                if (Math.random() < 0.7) {
                    e.polvo.push({ x: f.x, y: f.y, vida: 1, color: ['255,182,230', '182,220,255', '255,236,150'][Math.floor(Math.random() * 3)] });
                }
                if (f.vida <= 0 || f.x > 1.1) e.fugaz = null;
            }
            e.polvo = e.polvo.filter((p) => (p.vida -= 0.012 * dt) > 0);
            for (const p of e.polvo) {
                p.y += 0.0009 * dt;
                ctx.fillStyle = `rgba(${p.color}, ${p.vida})`;
                ctx.beginPath();
                ctx.arc(p.x * w, p.y * h, 1.6, 0, Math.PI * 2);
                ctx.fill();
            }
        },
    },

    galaxia: {
        crear: (n) => Array.from({ length: Math.round(n * 2.5) }, () => estrellaLejana(true)),
        cuadro(ctx, estrellas, dt, w, h) {
            const cx = w / 2;
            const cy = h / 2;
            const foco = Math.max(w, h) * 0.5;
            ctx.lineCap = 'round';
            for (const s of estrellas) {
                const zAntes = s.z;
                s.z -= 0.0045 * dt;
                if (s.z <= 0.03) {
                    Object.assign(s, estrellaLejana(false));
                    continue;
                }
                const x1 = cx + (s.x / zAntes) * foco;
                const y1 = cy + (s.y / zAntes) * foco;
                const x2 = cx + (s.x / s.z) * foco;
                const y2 = cy + (s.y / s.z) * foco;
                if (x2 < -20 || x2 > w + 20 || y2 < -20 || y2 > h + 20) {
                    Object.assign(s, estrellaLejana(false));
                    continue;
                }
                const cerca = 1 - s.z;
                ctx.strokeStyle = `rgba(${s.azul ? '170,205,255' : '255,255,255'}, ${0.25 + cerca * 0.75})`;
                ctx.lineWidth = 0.5 + cerca * 2.2;
                ctx.beginPath();
                ctx.moveTo(x1, y1);
                ctx.lineTo(x2, y2);
                ctx.stroke();
            }
        },
    },

    // Superhéroes: chispas de energía que suben y, cada 4 a 9 segundos, un rayo con un destello suave.
    // El destello es tenue (10 % de opacidad) y dura medio segundo: nunca parpadea rápido.
    heroes: {
        crear: (n) => ({
            chispas: Array.from({ length: n }, () => chispaHeroe(false)),
            rayo: null,
            espera: 2500,
            destello: 0,
        }),
        cuadro(ctx, e, dt, w, h, t) {
            if (e.destello > 0) {
                ctx.fillStyle = `rgba(150, 190, 255, ${e.destello * 0.1})`;
                ctx.fillRect(0, 0, w, h);
                e.destello -= 0.03 * dt;
            }
            for (const c of e.chispas) {
                c.y -= c.v * dt * 0.0009;
                c.x += Math.sin(t / 700 + c.fase) * 0.0003 * dt;
                if (c.y < -0.02) Object.assign(c, chispaHeroe(true));
                const brillo = 0.4 + 0.6 * Math.abs(Math.sin(t / 350 + c.fase));
                ctx.fillStyle = `rgba(${c.color}, ${brillo})`;
                ctx.beginPath();
                ctx.arc(c.x * w, c.y * h, c.r, 0, Math.PI * 2);
                ctx.fill();
            }
            e.espera -= dt * 16.7;
            if (!e.rayo && e.espera <= 0) {
                e.rayo = { puntos: rayoZigzag(w, h), vida: 1 };
                e.espera = azar(4000, 9000);
                e.destello = 1;
            }
            if (e.rayo) {
                const r = e.rayo;
                ctx.lineJoin = 'round';
                for (const [ancho, color] of [[9, `rgba(90, 150, 255, ${r.vida * 0.25})`], [3, `rgba(220, 235, 255, ${r.vida})`]]) {
                    ctx.strokeStyle = color;
                    ctx.lineWidth = ancho;
                    ctx.beginPath();
                    r.puntos.forEach(([x, y], i) => (i ? ctx.lineTo(x, y) : ctx.moveTo(x, y)));
                    ctx.stroke();
                }
                r.vida -= 0.05 * dt;
                if (r.vida <= 0) e.rayo = null;
            }
        },
    },

    // Dinosaurios: luciérnagas entre la selva y ceniza y brasas que caen de un volcán lejano.
    jungla: {
        crear: (n) => ({
            luciernagas: Array.from({ length: Math.max(10, Math.round(n * 0.5)) }, () => luciernaga()),
            ceniza: Array.from({ length: n }, () => cenizaVolcan(false)),
        }),
        cuadro(ctx, e, dt, w, h, t) {
            for (const c of e.ceniza) {
                c.y += c.v * dt * 0.0006;
                c.x += Math.sin(t / 1300 + c.fase) * 0.0002 * dt;
                if (c.y > 1.02) Object.assign(c, cenizaVolcan(true));
                ctx.fillStyle = `rgba(${c.color}, ${c.alpha})`;
                ctx.beginPath();
                ctx.arc(c.x * w, c.y * h, c.r, 0, Math.PI * 2);
                ctx.fill();
            }
            for (const l of e.luciernagas) {
                l.x += Math.sin(t / 1700 + l.fase) * 0.0004 * dt * l.v;
                l.y += Math.cos(t / 2100 + l.fase) * 0.0003 * dt * l.v;
                l.x = (l.x + 1.02) % 1.04 - 0.02;
                l.y = Math.min(0.97, Math.max(0.3, l.y));
                const brillo = Math.max(0, Math.sin(t / 650 + l.fase * 3));
                if (brillo < 0.05) continue;
                const px = l.x * w;
                const py = l.y * h;
                const halo = ctx.createRadialGradient(px, py, 0, px, py, 14);
                halo.addColorStop(0, `rgba(210, 255, 120, ${brillo * 0.55})`);
                halo.addColorStop(1, 'rgba(210, 255, 120, 0)');
                ctx.fillStyle = halo;
                ctx.fillRect(px - 14, py - 14, 28, 28);
                ctx.fillStyle = `rgba(245, 255, 190, ${brillo})`;
                ctx.beginPath();
                ctx.arc(px, py, 1.7, 0, Math.PI * 2);
                ctx.fill();
            }
        },
    },
};

function chispaHeroe(abajo) {
    const colores = ['255,214,107', '255,96,76', '130,190,255'];
    return {
        x: Math.random(), y: abajo ? 1.02 : Math.random(), r: azar(0.7, 2.2), v: azar(0.4, 1.6),
        fase: azar(0, Math.PI * 2), color: colores[Math.floor(Math.random() * colores.length)],
    };
}

/** Rayo en zigzag de arriba hacia el centro de la pantalla. */
function rayoZigzag(w, h) {
    let x = azar(0.1, 0.9) * w;
    let y = 0;
    const puntos = [[x, y]];
    const tramos = 9;
    for (let i = 0; i < tramos; i++) {
        x += azar(-60, 60);
        y += (h * 0.62) / tramos;
        puntos.push([x, y]);
    }
    return puntos;
}

function luciernaga() {
    return { x: Math.random(), y: azar(0.35, 0.95), fase: azar(0, Math.PI * 2), v: azar(0.4, 1.2) };
}

function cenizaVolcan(arriba) {
    const brasa = Math.random() < 0.35;
    return {
        x: Math.random(), y: arriba ? -0.02 : Math.random(), r: brasa ? azar(1, 2.4) : azar(0.8, 2),
        v: azar(0.4, 1.3), fase: azar(0, Math.PI * 2), color: brasa ? '255,150,60' : '200,195,185', alpha: brasa ? 0.85 : 0.4,
    };
}

function copo(arriba) {
    return { x: Math.random(), y: arriba ? -0.02 : Math.random(), r: azar(1, 4), v: azar(0.4, 1.5), fase: azar(0, Math.PI * 2), deriva: azar(0.3, 1) };
}

function chispa(abajo) {
    return { x: Math.random(), y: abajo ? 1.02 : Math.random(), r: azar(0.6, 2), v: azar(0.3, 1.2), fase: azar(0, Math.PI * 2) };
}

function estrellaLejana(cualquierZ) {
    return { x: azar(-1, 1), y: azar(-1, 1), z: cualquierZ ? azar(0.1, 1) : 1, azul: Math.random() < 0.3 };
}

/** Estrella de 4 puntas. */
function destello(ctx, x, y, largo, color) {
    ctx.strokeStyle = color;
    ctx.lineWidth = 1;
    ctx.beginPath();
    ctx.moveTo(x - largo, y);
    ctx.lineTo(x + largo, y);
    ctx.moveTo(x, y - largo);
    ctx.lineTo(x, y + largo);
    ctx.stroke();
}

/** Arranca el efecto del tema en el canvas. Devuelve { activar(sí/no) }. */
export function iniciarEfecto(canvas, tipo, cantidad) {
    const efecto = EFECTOS[tipo];
    if (!efecto || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        canvas.remove();
        return { activar() {} };
    }
    const ctx = canvas.getContext('2d');
    const estado = efecto.crear(cantidad);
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
    medir();
    window.addEventListener('resize', medir);

    let ultimo = performance.now();
    function cuadro(ahora) {
        const dt = Math.min(50, ahora - ultimo) / 16.7;
        ultimo = ahora;
        ctx.clearRect(0, 0, ancho, alto);
        if (activo) efecto.cuadro(ctx, estado, dt, ancho, alto, ahora);
        requestAnimationFrame(cuadro);
    }
    requestAnimationFrame(cuadro);

    return {
        activar(valor) {
            activo = valor;
        },
    };
}

// ---------------------------------------------------------------- Música

/** Frecuencia de una nota como "C5", "F#4" o "Bb3" (La 4 = 440 Hz). */
function frecuencia(nota) {
    const [, letra, alteracion, octava] = nota.match(/^([A-G])(#|b)?(\d)$/);
    const semitono = { C: -9, D: -7, E: -5, F: -4, G: -2, A: 0, B: 2 }[letra] + (alteracion === '#' ? 1 : alteracion === 'b' ? -1 : 0);
    return 440 * 2 ** ((Number(octava) - 4) + semitono / 12);
}

// Jingle Bells, coro completo: 16 compases de 4 tiempos.
const JINGLE = [
    ['E5', 1], ['E5', 1], ['E5', 2], ['E5', 1], ['E5', 1], ['E5', 2],
    ['E5', 1], ['G5', 1], ['C5', 1.5], ['D5', 0.5], ['E5', 4],
    ['F5', 1], ['F5', 1], ['F5', 1.5], ['F5', 0.5], ['F5', 1], ['E5', 1], ['E5', 1], ['E5', 0.5], ['E5', 0.5],
];

/**
 * Cada pista: tempo, tiempos por compás, timbre de la melodía y del bajo, melodía [nota, tiempos]
 * y una nota de bajo por compás.
 */
const PISTAS = {
    navidad: {
        tempo: 132, compas: 4, voz: 'campana', bajoVoz: 'suave',
        melodia: [
            ...JINGLE, ['E5', 1], ['D5', 1], ['D5', 1], ['E5', 1], ['D5', 2], ['G5', 2],
            ...JINGLE, ['G5', 1], ['G5', 1], ['F5', 1], ['D5', 1], ['C5', 4],
        ],
        bajo: ['C3', 'C3', 'C3', 'C3', 'F3', 'C3', 'G3', 'G3', 'C3', 'C3', 'C3', 'C3', 'F3', 'C3', 'G3', 'C3'],
    },
    // Vals misterioso en mi menor, con timbre de celesta.
    magia: {
        tempo: 96, compas: 3, voz: 'celesta', bajoVoz: 'suave',
        melodia: [
            ['E5', 1], ['G5', 1], ['B5', 1], ['A5', 2], ['G5', 1], ['F#5', 1], ['G5', 1], ['A5', 1], ['B5', 3],
            ['C5', 1], ['E5', 1], ['A5', 1], ['G5', 2], ['F#5', 1], ['E5', 1], ['D#5', 1], ['E5', 1], ['F#5', 3],
            ['G5', 1], ['F#5', 1], ['E5', 1], ['D5', 2], ['C5', 1], ['B4', 1], ['C5', 1], ['D5', 1], ['E5', 3],
            ['A5', 1], ['G5', 1], ['F#5', 1], ['E5', 1], ['D#5', 1], ['B4', 1], ['C5', 1], ['D#5', 1], ['F#5', 1], ['E5', 3],
        ],
        bajo: ['E3', 'C3', 'D3', 'B2', 'A2', 'E3', 'B2', 'B2', 'E3', 'B2', 'G2', 'C3', 'A2', 'B2', 'B2', 'E3'],
    },
    // Vals de caja de música en do mayor.
    fantasia: {
        tempo: 120, compas: 3, voz: 'caja', bajoVoz: 'suave',
        melodia: [
            ['C5', 1], ['E5', 1], ['G5', 1], ['C6', 2], ['B5', 1], ['A5', 1], ['G5', 1], ['F5', 1], ['E5', 3],
            ['F5', 1], ['A5', 1], ['C6', 1], ['B5', 2], ['A5', 1], ['G5', 1], ['F5', 1], ['D5', 1], ['G5', 3],
            ['C5', 1], ['E5', 1], ['G5', 1], ['E6', 2], ['D6', 1], ['C6', 1], ['B5', 1], ['A5', 1], ['G5', 3],
            ['F5', 1], ['E5', 1], ['D5', 1], ['G5', 1], ['F5', 1], ['D5', 1], ['E5', 1], ['D5', 1], ['B4', 1], ['C5', 3],
        ],
        bajo: ['C3', 'C3', 'F3', 'C3', 'F3', 'F3', 'G3', 'G3', 'C3', 'A2', 'F3', 'C3', 'F3', 'G3', 'G3', 'C3'],
    },
    // Marcha épica en do menor, con metales y timbales.
    galaxia: {
        tempo: 104, compas: 4, voz: 'metal', bajoVoz: 'timbal',
        melodia: [
            ['C4', 1], ['Eb4', 1], ['G4', 1], ['C5', 1], ['Bb4', 1.5], ['Ab4', 0.5], ['G4', 2],
            ['Ab4', 1.5], ['Bb4', 0.5], ['C5', 1], ['Eb5', 1], ['D5', 4],
            ['Eb5', 1.5], ['D5', 0.5], ['C5', 2], ['Bb4', 1], ['C5', 1], ['G4', 2],
            ['Ab4', 1], ['G4', 1], ['F4', 1], ['Ab4', 1], ['G4', 4],
            ['C5', 1.5], ['D5', 0.5], ['Eb5', 2], ['F5', 1], ['Eb5', 1], ['D5', 2],
            ['Eb5', 1], ['D5', 1], ['C5', 1], ['Bb4', 1], ['C5', 4],
        ],
        bajo: ['C3', 'Ab2', 'F2', 'G2', 'C3', 'Eb3', 'F2', 'G2', 'Ab2', 'Bb2', 'G2', 'C3'],
    },
    // Marcha heroica en sol mayor, con metales y timbales. Melodía original: no es la de ninguna película.
    heroes: {
        tempo: 120, compas: 4, voz: 'metal', bajoVoz: 'timbal',
        melodia: [
            ['G4', 1], ['D5', 1], ['G5', 2], ['F#5', 1], ['E5', 1], ['D5', 2],
            ['E4', 1], ['B4', 1], ['E5', 2], ['D5', 1], ['C5', 1], ['B4', 2],
            ['C5', 1], ['G5', 1], ['E5', 2], ['D5', 1], ['B4', 1], ['G4', 2],
            ['A4', 1], ['C5', 1], ['E5', 1], ['F#5', 1], ['G5', 2], ['D5', 1], ['B4', 1],
            ['B4', 1], ['D5', 1], ['G5', 1], ['B5', 1], ['A5', 2], ['F#5', 2],
            ['G5', 1], ['E5', 1], ['C5', 1], ['E5', 1], ['D5', 3], ['B4', 1],
            ['E5', 1], ['G5', 1], ['B5', 1], ['G5', 1], ['A5', 1], ['F#5', 1], ['D5', 2],
            ['G5', 1], ['F#5', 1], ['E5', 1], ['D5', 1], ['G5', 4],
        ],
        bajo: ['G2', 'G2', 'E2', 'G2', 'C2', 'G2', 'A2', 'D2', 'G2', 'D2', 'C2', 'G2', 'E2', 'D2', 'D2', 'G2'],
    },
    // Percusión de tambores y marimba en la menor pentatónica. Melodía original.
    jungla: {
        tempo: 100, compas: 4, voz: 'marimba', bajoVoz: 'timbal',
        melodia: [
            ['A3', 1], ['C4', 0.5], ['D4', 0.5], ['E4', 1], ['D4', 1], ['C4', 1], ['A3', 1], ['E3', 2],
            ['A3', 1], ['C4', 0.5], ['D4', 0.5], ['E4', 1], ['G4', 1], ['E4', 2], ['D4', 1], ['C4', 1],
            ['D4', 1], ['E4', 0.5], ['G4', 0.5], ['A4', 1], ['G4', 1], ['E4', 1], ['D4', 1], ['C4', 2],
            ['A3', 0.5], ['C4', 0.5], ['E4', 1], ['D4', 1], ['C4', 1], ['A3', 4],
            ['A4', 1], ['C5', 0.5], ['D5', 0.5], ['E5', 1], ['D5', 1], ['C5', 1], ['A4', 1], ['E4', 2],
            ['A4', 1], ['C5', 0.5], ['D5', 0.5], ['E5', 1], ['G5', 1], ['E5', 2], ['D5', 1], ['C5', 1],
            ['D5', 1], ['E5', 0.5], ['G5', 0.5], ['A5', 1], ['G5', 1], ['E5', 1], ['D5', 1], ['C5', 2],
            ['A4', 0.5], ['C5', 0.5], ['E5', 1], ['D5', 1], ['C5', 1], ['A4', 4],
        ],
        bajo: ['A2', 'A2', 'A2', 'E2', 'D2', 'D2', 'E2', 'A2', 'A2', 'A2', 'C3', 'E2', 'D2', 'D2', 'E2', 'A2'],
    },
};

const VOLUMEN = 0.12;

/** Música de fondo del tema, en bucle. Solo puede empezar tras un clic: los navegadores bloquean el audio automático. */
export class Musica {
    static tiene(tema) {
        return tema in PISTAS;
    }

    constructor(tema) {
        this.pista = PISTAS[tema] ?? null;
        this.ctx = null;
        this.salida = null;
        this.temporizador = null;
        this.volumenActual = VOLUMEN;
    }

    activar() {
        const Contexto = window.AudioContext || window.webkitAudioContext;
        if (!Contexto || !this.pista) return;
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
        const { tempo, compas, voz, bajoVoz, melodia, bajo } = this.pista;
        const tiempo = 60 / tempo;
        let t = inicio;
        for (const [nota, tiempos] of melodia) {
            this.tocar(voz, frecuencia(nota), t, tiempos * tiempo, salida);
            t += tiempos * tiempo;
        }
        bajo.forEach((nota, i) => this.tocar(bajoVoz, frecuencia(nota), inicio + i * compas * tiempo, compas * tiempo, salida));
        // Siguiente vuelta, con 2 tiempos de silencio; se programa un segundo antes de que termine esta.
        const siguiente = t + 2 * tiempo;
        this.temporizador = setTimeout(() => {
            if (this.salida === salida) this.programar(siguiente, salida);
        }, Math.max(0, (siguiente - this.ctx.currentTime - 1) * 1000));
    }

    tocar(voz, f, t, duracion, salida) {
        switch (voz) {
            case 'campana': return this.parciales(f, t, Math.max(0.5, duracion), [[1, 0.5], [2, 0.15], [3, 0.05]], salida);
            case 'celesta': return this.parciales(f, t, Math.max(1.3, duracion), [[1, 0.45], [4, 0.07], [6, 0.02]], salida);
            case 'caja': return this.parciales(f, t, Math.max(0.9, duracion), [[1, 0.4], [3, 0.09], [6, 0.03]], salida);
            case 'marimba': return this.parciales(f, t, Math.max(0.4, Math.min(duracion, 0.9)), [[1, 0.55], [4, 0.14]], salida);
            case 'metal': return this.metal(f, t, duracion, salida);
            case 'timbal': return this.timbal(f, t, salida);
            default: return this.suave(f, t, duracion, salida);
        }
    }

    /** Sonido de campana: senos con caída rápida. */
    parciales(f, t, largo, parciales, salida) {
        for (const [multiplo, vol] of parciales) {
            const osc = this.ctx.createOscillator();
            const env = this.ctx.createGain();
            osc.type = 'sine';
            osc.frequency.value = f * multiplo;
            env.gain.setValueAtTime(0, t);
            env.gain.linearRampToValueAtTime(vol, t + 0.01);
            env.gain.exponentialRampToValueAtTime(0.001, t + largo);
            osc.connect(env).connect(salida);
            osc.start(t);
            osc.stop(t + largo + 0.05);
        }
    }

    /** Metales: dos dientes de sierra un poco desafinados y un filtro que suaviza. */
    metal(f, t, duracion, salida) {
        const filtro = this.ctx.createBiquadFilter();
        filtro.type = 'lowpass';
        filtro.frequency.value = 1500;
        const env = this.ctx.createGain();
        const fin = t + duracion * 0.92;
        env.gain.setValueAtTime(0, t);
        env.gain.linearRampToValueAtTime(0.16, t + 0.05);
        env.gain.setValueAtTime(0.13, fin - 0.06);
        env.gain.linearRampToValueAtTime(0, fin + 0.1);
        filtro.connect(env).connect(salida);
        for (const cents of [-6, 6]) {
            const osc = this.ctx.createOscillator();
            osc.type = 'sawtooth';
            osc.frequency.value = f;
            osc.detune.value = cents;
            osc.connect(filtro);
            osc.start(t);
            osc.stop(fin + 0.15);
        }
    }

    /** Timbal: golpe grave que baja de tono y se apaga. */
    timbal(f, t, salida) {
        const osc = this.ctx.createOscillator();
        const env = this.ctx.createGain();
        osc.type = 'sine';
        osc.frequency.setValueAtTime(f * 1.5, t);
        osc.frequency.exponentialRampToValueAtTime(f, t + 0.12);
        env.gain.setValueAtTime(0, t);
        env.gain.linearRampToValueAtTime(0.5, t + 0.005);
        env.gain.exponentialRampToValueAtTime(0.001, t + 0.9);
        osc.connect(env).connect(salida);
        osc.start(t);
        osc.stop(t + 1);
    }

    /** Bajo suave sostenido todo el compás. */
    suave(f, t, duracion, salida) {
        const osc = this.ctx.createOscillator();
        const env = this.ctx.createGain();
        osc.type = 'triangle';
        osc.frequency.value = f;
        env.gain.setValueAtTime(0, t);
        env.gain.linearRampToValueAtTime(0.25, t + 0.02);
        env.gain.exponentialRampToValueAtTime(0.001, t + duracion);
        osc.connect(env).connect(salida);
        osc.start(t);
        osc.stop(t + duracion + 0.05);
    }
}
