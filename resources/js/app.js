import Alpine from 'alpinejs';
import './single-submit';
import themeToggle from './theme-toggle';

window.Alpine = Alpine;

Alpine.data('themeToggle', themeToggle);

Alpine.start();
