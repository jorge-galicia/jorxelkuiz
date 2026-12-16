import './bootstrap';
import Alpine from 'alpinejs';
import { anfitrion, jugador } from './juego';
import { iniciarNieve } from './navidad';

// La nieve se arranca antes que Alpine para que la pantalla grande pueda prenderla o apagarla.
const lienzo = document.getElementById('nieve');
if (lienzo) window.kuizNieve = iniciarNieve(lienzo, Number(lienzo.dataset.copos) || 50);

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
