import './bootstrap';
import Alpine from 'alpinejs';
import { anfitrion, jugador } from './juego';
import { iniciarNieve } from './navidad';

// La nieve se arranca antes que Alpine para que la pantalla grande pueda prenderla o apagarla.
const lienzo = document.getElementById('nieve');
if (lienzo) window.kuizNieve = iniciarNieve(lienzo, Number(lienzo.dataset.copos) || 50);

window.Alpine = Alpine;
Alpine.data('anfitrion', anfitrion);
Alpine.data('jugador', jugador);
Alpine.start();
