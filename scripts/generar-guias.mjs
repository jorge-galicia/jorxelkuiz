/**
 * Regenera las guías de Kuiz: capturas de pantalla, HTML estáticos y PDF.
 *
 *   npm run guias
 *
 * 1. Levanta una copia temporal de Kuiz (php -S) con su propia base SQLite. No toca MySQL ni el .env.
 * 2. Con Chrome sin ventana entra como anfitrión, crea un quiz, inicia una partida del pack
 *    "Navidad mexicana", la juega con un celular simulado y 7 jugadores de muestra, y guarda
 *    las capturas en public/guias/img.
 * 3. Escribe public/guias/*.html (php artisan kuiz:guias) y los imprime a PDF.
 *
 * Requisitos: PHP con pdo_sqlite, Chrome o Edge instalado y `npm run build` hecho.
 */
import { spawn, spawnSync } from 'node:child_process';
import { randomBytes } from 'node:crypto';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import puppeteer from 'puppeteer-core';

const raiz = path.resolve(import.meta.dirname, '..');
const dirGuias = path.join(raiz, 'public', 'guias');
const dirImg = path.join(dirGuias, 'img');
const dirEstado = path.join(raiz, 'public', 'kuiz');
const puerto = 8199;
const base = `http://127.0.0.1:${puerto}`;
const db = path.join(os.tmpdir(), `kuiz-guias-${Date.now()}.sqlite`);
const clave = randomBytes(12).toString('hex');
const DOMINIO = 'kuiz.jorxel.com';

const CELULAR = { width: 390, height: 844, deviceScaleFactor: 2, isMobile: true, hasTouch: true };
const TV = { width: 1280, height: 720, deviceScaleFactor: 1 };

// Variables de la copia temporal. Laravel no las pisa con el .env (repositorio inmutable).
const env = {
    ...process.env,
    APP_ENV: 'local',
    APP_DEBUG: 'false',
    APP_URL: base,
    DB_CONNECTION: 'sqlite',
    DB_DATABASE: db,
    JWD_SECRETOS: path.join(os.tmpdir(), 'kuiz-guias-sin-secretos.php'),
    SESSION_DRIVER: 'file',
    CACHE_STORE: 'array',
    QUEUE_CONNECTION: 'sync',
    KUIZ_HOST_USERNAME: 'jorxel',
    KUIZ_HOST_EMAIL: 'jorxel@example.com',
    KUIZ_HOST_PASSWORD: clave,
};

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

function php(args, { salida = false } = {}) {
    const r = spawnSync('php', args, { cwd: raiz, env, encoding: 'utf8' });
    if (r.status !== 0) throw new Error(`php ${args.join(' ')}\n${r.stderr || r.stdout}`);
    return salida ? r.stdout.trim() : undefined;
}

const bots = (accion, extra = {}) =>
    php(['scripts/guias-bots.php', `--accion=${accion}`, ...Object.entries(extra).map(([k, v]) => `--${k}=${v}`)], { salida: true });

function buscarChrome() {
    const opciones = [
        process.env.CHROME_PATH,
        `${process.env.ProgramFiles}\\Google\\Chrome\\Application\\chrome.exe`,
        `${process.env['ProgramFiles(x86)']}\\Google\\Chrome\\Application\\chrome.exe`,
        `${process.env['ProgramFiles(x86)']}\\Microsoft\\Edge\\Application\\msedge.exe`,
        `${process.env.ProgramFiles}\\Microsoft\\Edge\\Application\\msedge.exe`,
        '/usr/bin/google-chrome',
        '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
    ];
    const ruta = opciones.find((p) => p && fs.existsSync(p));
    if (!ruta) throw new Error('Hace falta Chrome o Edge (o CHROME_PATH).');
    return ruta;
}

async function esperarServidor() {
    for (let i = 0; i < 40; i++) {
        try {
            if ((await fetch(`${base}/up`)).ok) return;
        } catch {}
        await sleep(250);
    }
    throw new Error('El servidor temporal no respondió');
}

async function foto(page, nombre, espera = 500) {
    await sleep(espera);
    await page.screenshot({ path: path.join(dirImg, `${nombre}.webp`), type: 'webp', quality: 82 });
    console.log(`  img/${nombre}.webp`);
}

const esperarTexto = (page, texto, timeout = 10000) =>
    page.waitForFunction((t) => document.body.innerText.includes(t), { timeout }, texto);

/** Toca el botón o enlace visible cuyo texto es exactamente `texto`. */
async function pulsar(page, texto) {
    const h = await page.evaluateHandle(
        (t) => [...document.querySelectorAll('button, a')].find((e) => e.textContent.trim() === t && e.getClientRects().length > 0),
        texto,
    );
    const el = h.asElement();
    if (!el) throw new Error(`No encontré el botón "${texto}" en ${page.url()}`);
    await el.click();
}

const pulsarYNavegar = (page, texto) => Promise.all([page.waitForNavigation(), pulsar(page, texto)]);

async function urlDeQuiz(page, titulo) {
    await page.goto(`${base}/quizzes`);
    return page.evaluate((t) => [...document.querySelectorAll('a')].find((a) => a.textContent.includes(t))?.href, titulo);
}

async function capturas(browser) {
    fs.mkdirSync(dirImg, { recursive: true });

    // --- Anfitrión en el celular ---
    const anfitrion = await browser.createBrowserContext();
    const cel = await anfitrion.newPage();
    await cel.setViewport(CELULAR);

    await cel.goto(`${base}/login`);
    await cel.type('#login', 'jorxel');
    await cel.type('#password', clave);
    await foto(cel, 'login');
    await pulsarYNavegar(cel, 'Entrar');

    await cel.goto(`${base}/quizzes/create`);
    await cel.type('#titulo', 'Posada de la oficina');
    await cel.select('#tema', 'navidad');
    await foto(cel, 'nuevo-quiz');
    await pulsarYNavegar(cel, 'Crear quiz');

    await pulsarYNavegar(cel, '+ Pregunta');
    await cel.type('#texto', '¿Qué se rompe en las posadas?');
    for (const [i, texto] of ['La piñata', 'El ponche', 'Los villancicos', 'Las luces'].entries()) {
        await cel.type(`input[name="opciones[${i}]"]`, texto);
    }
    await foto(cel, 'pregunta');
    await pulsarYNavegar(cel, 'Guardar');

    await cel.goto(`${base}/quizzes`);
    await foto(cel, 'mis-quizzes');

    const navidad = await urlDeQuiz(cel, 'Navidad mexicana');
    await cel.goto(navidad);
    await foto(cel, 'editar-quiz');
    await cel.goto(navidad.replace(/\/edit$/, '/importar'));
    await foto(cel, 'importar');
    await cel.goto(navidad);

    bots('anfitrion');
    await cel.goto(`${base}/anfitriones`);
    await foto(cel, 'anfitriones');

    // --- Pantalla grande ---
    const tv = await anfitrion.newPage();
    await tv.setViewport(TV);
    tv.on('dialog', (d) => d.accept());
    await tv.goto(navidad);
    await pulsarYNavegar(tv, 'Iniciar partida');
    const pin = (await tv.title()).match(/\d{6}/)?.[0];
    if (!pin) throw new Error('No encontré el PIN de la partida');

    // --- Jugador en su celular ---
    const jugadorCtx = await browser.createBrowserContext();
    const jug = await jugadorCtx.newPage();
    await jug.setViewport(CELULAR);
    await jug.goto(`${base}/j`);
    await jug.type('#pin', pin);
    await foto(jug, 'jugador-pin');
    await pulsarYNavegar(jug, 'Entrar');

    bots('unir', { pin });
    await jug.waitForSelector('#apodo', { visible: true });
    await jug.type('#apodo', 'Ana');
    await jug.click('button[aria-label="Muñeco de nieve"]');
    await foto(jug, 'jugador-avatar');
    await pulsar(jug, '¡Entrar!');
    await esperarTexto(jug, '¡Ya estás dentro!');
    await foto(jug, 'jugador-espera');

    await esperarTexto(tv, 'Ana');
    // La copia temporal vive en 127.0.0.1; en la guía se muestra la dirección real.
    await tv.evaluate((dominio) => {
        for (const p of document.querySelectorAll('p')) if (p.textContent.includes('127.0.0.1')) p.textContent = `${dominio}/j`;
    }, DOMINIO);
    await foto(tv, 'tv-espera', 1200);

    // Pregunta 1: los 7 de muestra responden primero; Ana, al final, cierra la pregunta.
    await pulsar(tv, 'Empezar');
    await esperarTexto(tv, 'Pregunta 1 de');
    await jug.waitForFunction(() => document.querySelectorAll('button[aria-label]').length >= 2 && document.body.innerText.includes(' s'));
    await foto(jug, 'jugador-botones', 900);
    bots('responder', { pin, n: 1 });
    await foto(tv, 'tv-pregunta', 900);

    const correcta = bots('correcta', { pin, n: 1 });
    await jug.click(`button[aria-label="${correcta.replace(/"/g, '\\"')}"]`);
    await esperarTexto(jug, '¡Correcto!');
    await esperarTexto(tv, 'Siguiente pregunta');
    await foto(tv, 'tv-resultado', 800);
    await foto(jug, 'jugador-correcto', 1500);

    await pulsar(tv, 'Ver top 5');
    await esperarTexto(tv, 'Top 5');
    await foto(tv, 'tv-top5', 800);

    await pulsar(tv, 'Terminar partida');
    await esperarTexto(tv, '¡Podio!');
    await foto(tv, 'tv-podio', 1500);
    await esperarTexto(jug, '¡Terminó la partida!');
    await foto(jug, 'jugador-podio', 2000);

    // Temas: una pregunta en la TV y los avatares en el celular de cada pack.
    for (const [titulo, tema] of [['Hogwarts', 'magia'], ['Disney', 'fantasia'], ['Star Wars', 'galaxia'], ['Marvel', 'heroes'], ['Dinosaurios', 'dinos']]) {
        const url = await urlDeQuiz(cel, titulo);
        if (!url) throw new Error(`No encontré el quiz "${titulo}"`);
        await tv.goto(url);
        await pulsarYNavegar(tv, 'Iniciar partida');
        const pinTema = (await tv.title()).match(/\d{6}/)?.[0];
        bots('unir', { pin: pinTema });

        await jug.goto(`${base}/j/${pinTema}`);
        await jug.waitForSelector('#apodo', { visible: true }).catch(async (err) => {
            throw new Error(`${err.message}\n${jug.url()}\n${(await jug.evaluate(() => document.body.innerText)).slice(0, 500)}`);
        });
        await foto(jug, `tema-${tema}-avatares`, 1500);

        await esperarTexto(tv, 'Abuela Lupe');
        await pulsar(tv, 'Empezar');
        await esperarTexto(tv, 'Pregunta 1 de');
        await foto(tv, `tema-${tema}`, 2500);
        await pulsar(tv, 'Terminar partida');
        await esperarTexto(tv, '¡Podio!');
    }

    // Modo difícil: la TV con pasteles fijos y sin formas, y dos celulares que ven las mismas respuestas
    // en otro orden y con otros colores.
    {
        await tv.goto(navidad);
        await tv.evaluate(() => document.querySelector('input[name="dificil"]').click());
        await pulsarYNavegar(tv, 'Iniciar partida');
        const pinDificil = (await tv.title()).match(/\d{6}/)?.[0];
        bots('unir', { pin: pinDificil });

        const betoCtx = await browser.createBrowserContext();
        const beto = await betoCtx.newPage();
        await beto.setViewport(CELULAR);
        for (const [pagina, apodo] of [[jug, 'Ana'], [beto, 'Beto']]) {
            await pagina.goto(`${base}/j/${pinDificil}`);
            await pagina.waitForSelector('#apodo', { visible: true });
            await pagina.type('#apodo', apodo);
            await pulsar(pagina, '¡Entrar!');
            await esperarTexto(pagina, '¡Ya estás dentro!');
        }
        await pulsar(tv, 'Empezar');
        await esperarTexto(tv, 'Pregunta 1 de');
        const arreglo = (pagina) =>
            pagina.evaluate(() => [...document.querySelectorAll('[x-show="puedeResponder()"] button[aria-label]')].map((b) => `${b.getAttribute('aria-label')}|${b.className.match(/bg-\w+-200/)?.[0]}`).join(','));
        await jug.waitForFunction(() => document.querySelectorAll('[x-show="puedeResponder()"] button[aria-label]').length >= 2);
        await beto.waitForFunction(() => document.querySelectorAll('[x-show="puedeResponder()"] button[aria-label]').length >= 2);
        if ((await arreglo(jug)) === (await arreglo(beto))) {
            const datos = (pagina) => pagina.evaluate(() => ({ dificil: window.Alpine.$data(document.querySelector('[x-data]')).e?.dificil, token: Object.entries(localStorage).filter(([k]) => k.startsWith('kuiz:')).map(([k, v]) => `${k}=${String(v).slice(0, 8)}`) }));
            throw new Error(`Ana y Beto recibieron el mismo arreglo.\nAna: ${await arreglo(jug)} ${JSON.stringify(await datos(jug))}\nBeto: ${await arreglo(beto)} ${JSON.stringify(await datos(beto))}`);
        }
        await foto(tv, 'dificil-tv', 900);
        await foto(jug, 'dificil-ana', 300);
        await foto(beto, 'dificil-beto', 300);
        await pulsar(tv, 'Terminar partida');
        await esperarTexto(tv, '¡Podio!');
        await betoCtx.close();
    }
    await anfitrion.close();
    await jugadorCtx.close();
}

async function pdfs(browser) {
    const titulos = { 'guia-rapida': 'Cómo jugar Kuiz', 'manual-anfitrion': 'Manual del anfitrión' };
    const page = await browser.newPage();
    for (const [doc, titulo] of Object.entries(titulos)) {
        await page.goto(`${base}/guias/${doc}.html`, { waitUntil: 'networkidle0' });
        await page.pdf({
            path: path.join(dirGuias, `${doc}.pdf`),
            format: 'Letter',
            printBackground: true,
            displayHeaderFooter: true,
            headerTemplate: '<span></span>',
            footerTemplate: `<div style="width:100%;font:8px sans-serif;color:#6b23a8;text-align:center">Kuiz · ${titulo} · <span class="pageNumber"></span> / <span class="totalPages"></span></div>`,
            margin: { top: '14mm', bottom: '16mm', left: '14mm', right: '14mm' },
        });
        console.log(`  ${doc}.pdf`);
    }
    await page.close();
}

const estadoAntes = new Set(fs.existsSync(dirEstado) ? fs.readdirSync(dirEstado) : []);
let servidor;
let browser;
try {
    console.log('Base temporal…');
    fs.writeFileSync(db, '');
    php(['artisan', 'migrate', '--force']);
    php(['artisan', 'db:seed', '--force']);

    servidor = spawn('php', ['-d', 'variables_order=EGPCS', '-S', `127.0.0.1:${puerto}`, '../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'], {
        cwd: path.join(raiz, 'public'),
        env,
        stdio: 'ignore',
    });
    await esperarServidor();

    browser = await puppeteer.launch({ executablePath: buscarChrome(), headless: true, args: ['--no-first-run', '--hide-scrollbars', '--lang=es-MX'] });

    console.log('Capturas…');
    await capturas(browser);

    console.log('HTML…');
    php(['artisan', 'kuiz:guias']);

    console.log('PDF…');
    await pdfs(browser);
    console.log('Listo.');
} finally {
    await browser?.close();
    servidor?.kill();
    await sleep(300);
    // Borra los JSON de estado que dejó la partida de muestra.
    for (const f of fs.existsSync(dirEstado) ? fs.readdirSync(dirEstado) : []) {
        if (!estadoAntes.has(f)) fs.rmSync(path.join(dirEstado, f), { force: true });
    }
    fs.rmSync(db, { force: true });
}
