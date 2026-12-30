// Pruebas del modo difícil. Se corren con: npm run test:js  (usa node:test, sin dependencias nuevas).
import assert from 'node:assert/strict';
import test from 'node:test';
import { opcionesDificil, PASTEL_TV, PASTELES } from '../../resources/js/dificil.js';

const CUATRO = [
    { c: 'rojo', t: 'Hydra' },
    { c: 'azul', t: 'A.I.M.' },
    { c: 'amarillo', t: 'Los Skrulls' },
    { c: 'verde', t: 'Los Diez Anillos' },
];
const DOS = [
    { c: 'azul', t: 'Verdadero' },
    { c: 'rojo', t: 'Falso' },
];
const firma = (lista) => lista.map((o) => `${o.c}:${o.fondo}`).join('|');

test('cada opción aparece exactamente una vez, con su clave y su texto originales', () => {
    for (let i = 0; i < 200; i++) {
        const vista = opcionesDificil(CUATRO, `token-${i}:3`);
        assert.equal(vista.length, 4);
        assert.deepEqual(vista.map((o) => o.c).sort(), ['amarillo', 'azul', 'rojo', 'verde']);
        for (const o of vista) assert.equal(o.t, CUATRO.find((x) => x.c === o.c).t, 'el texto debe seguir a su clave');
    }
});

test('no modifica las opciones originales', () => {
    const copia = JSON.stringify(CUATRO);
    opcionesDificil(CUATRO, 'x:1');
    assert.equal(JSON.stringify(CUATRO), copia);
    assert.ok(CUATRO.every((o) => !('fondo' in o)));
});

test('para el mismo jugador y la misma pregunta siempre sale igual', () => {
    const a = firma(opcionesDificil(CUATRO, 'abc123:5'));
    for (let i = 0; i < 50; i++) assert.equal(firma(opcionesDificil(CUATRO, 'abc123:5')), a);
});

test('los colores dentro de una pregunta no se repiten y son pasteles', () => {
    for (let i = 0; i < 200; i++) {
        const fondos = opcionesDificil(CUATRO, `t${i}:1`).map((o) => o.fondo);
        assert.equal(new Set(fondos).size, 4);
        for (const f of fondos) assert.ok(PASTELES.includes(f), f);
    }
});

test('60 jugadores reciben muchos arreglos distintos: nadie puede decir "el azul" y valer para todos', () => {
    const arreglos = new Set();
    const enPrimerLugar = {};
    const colorDeLaCorrecta = {};
    for (let i = 0; i < 60; i++) {
        const vista = opcionesDificil(CUATRO, `jugador-${i}:7`);
        arreglos.add(firma(vista));
        enPrimerLugar[vista[0].c] = (enPrimerLugar[vista[0].c] ?? 0) + 1;
        const fondo = vista.find((o) => o.c === 'azul').fondo;
        colorDeLaCorrecta[fondo] = (colorDeLaCorrecta[fondo] ?? 0) + 1;
    }
    assert.ok(arreglos.size >= 40, `solo ${arreglos.size} arreglos distintos entre 60 jugadores`);
    assert.ok(Object.keys(enPrimerLugar).length === 4, 'las cuatro opciones deben caer en el primer lugar');
    assert.ok(Math.max(...Object.values(enPrimerLugar)) <= 30, 'ninguna opción debe dominar el primer lugar');
    assert.ok(Object.keys(colorDeLaCorrecta).length === 4, 'una misma opción debe verse en los cuatro colores');
    assert.ok(Math.max(...Object.values(colorDeLaCorrecta)) <= 30, 'ningún color debe dominar a una misma opción');
});

test('una misma opción cambia de lugar y de color entre preguntas del mismo jugador', () => {
    const arreglos = new Set();
    for (let n = 1; n <= 20; n++) arreglos.add(firma(opcionesDificil(CUATRO, `jugador-fijo:${n}`)));
    assert.ok(arreglos.size >= 12, `solo ${arreglos.size} arreglos en 20 preguntas`);
});

test('verdadero/falso con dos opciones también se baraja', () => {
    const lugares = new Set();
    for (let i = 0; i < 60; i++) {
        const vista = opcionesDificil(DOS, `j${i}:2`);
        assert.deepEqual(vista.map((o) => o.c).sort(), ['azul', 'rojo']);
        assert.notEqual(vista[0].fondo, vista[1].fondo);
        lugares.add(vista[0].c);
    }
    assert.equal(lugares.size, 2, 'Verdadero debe caer a veces primero y a veces segundo');
});

test('una sola opción o una lista vacía no rompen nada', () => {
    assert.deepEqual(opcionesDificil([], 'a:1'), []);
    assert.equal(opcionesDificil([DOS[0]], 'a:1').length, 1);
});

test('la pantalla grande usa pasteles fijos por opción', () => {
    assert.deepEqual(Object.keys(PASTEL_TV).sort(), ['amarillo', 'azul', 'rojo', 'verde']);
    assert.equal(new Set(Object.values(PASTEL_TV)).size, 4);
    for (const f of Object.values(PASTEL_TV)) assert.ok(PASTELES.includes(f), f);
});
