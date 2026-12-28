import Alpine from 'alpinejs';
import tabs from './components/tabs';
import { registerEditor } from './editor';
import { stylePanel } from './style-panel';

window.Alpine = Alpine;

Alpine.data('tabs', tabs);
registerEditor(Alpine);
Alpine.data('stylePanel', stylePanel);

Alpine.start();
