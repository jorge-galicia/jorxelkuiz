import './bootstrap';
import Alpine from 'alpinejs';
import { anfitrion, jugador } from './juego';

window.Alpine = Alpine;
Alpine.data('anfitrion', anfitrion);
Alpine.data('jugador', jugador);
Alpine.start();
