import Alpine from 'alpinejs';
import tabs from './components/tabs';
import { registerEditor } from './editor';

window.Alpine = Alpine;

Alpine.data('tabs', tabs);
registerEditor(Alpine);

Alpine.start();
