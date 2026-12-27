import Alpine from 'alpinejs';
import tabs from './components/tabs';

window.Alpine = Alpine;

Alpine.data('tabs', tabs);

Alpine.start();
