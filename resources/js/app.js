import Alpine from 'alpinejs';
import tabs from './components/tabs';
import { sectionEditor } from './editor';
import { stylePanel } from './style-panel';

window.Alpine = Alpine;

Alpine.data('tabs', tabs);
Alpine.data('sectionEditor', sectionEditor);
Alpine.data('stylePanel', stylePanel);

Alpine.start();
