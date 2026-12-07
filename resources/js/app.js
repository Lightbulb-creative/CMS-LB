import Alpine from 'alpinejs';
import wcagToolbar from './wcag-toolbar';

window.Alpine = Alpine;
window.wcagToolbar = wcagToolbar;

Alpine.data('wcagToolbar', wcagToolbar);
Alpine.start();
