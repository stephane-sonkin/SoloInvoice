import Alpine from 'alpinejs';
import './single-submit';
import invoiceDraft from './invoice-draft';
import themeToggle from './theme-toggle';

window.Alpine = Alpine;

Alpine.data('themeToggle', themeToggle);
Alpine.data('invoiceDraft', invoiceDraft);

Alpine.start();
