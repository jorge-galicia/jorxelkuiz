import './bootstrap';
import Alpine from 'alpinejs';
import { anfitrion, jugador } from './juego';
import { iniciarEfecto } from './temas';

// El efecto del tema (nieve, velas, estrellas) se arranca antes que Alpine para que la pantalla grande pueda prenderlo o apagarlo.
const lienzo = document.getElementById('efectos');
if (lienzo) {
    // Un efecto es decoración: si falla, el juego debe seguir funcionando sin él.
    try {
        window.kuizEfecto = iniciarEfecto(lienzo, lienzo.dataset.efecto, Number(lienzo.dataset.cantidad) || 50);
    } catch (err) {
        console.error('Efecto del tema', err);
        lienzo.remove();
    }
}

// App instalable: el service worker solo guarda archivos estáticos (ver public/sw.js).
// Los navegadores lo permiten solo con HTTPS (o localhost); en http por IP simplemente no se registra.
const swUrl = document.querySelector('meta[name="sw-url"]')?.content;
if (swUrl && 'serviceWorker' in navigator) {
    window.addEventListener('load', () => navigator.serviceWorker.register(swUrl).catch(() => {}));
}

window.Alpine = Alpine;
Alpine.data('anfitrion', anfitrion);
Alpine.data('jugador', jugador);
Alpine.start();
