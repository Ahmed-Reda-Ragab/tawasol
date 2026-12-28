import Alpine from 'alpinejs';
import tabs from './components/tabs';
import { sectionEditor } from './editor';

window.Alpine = Alpine;

Alpine.data('tabs', tabs);
Alpine.data('sectionEditor', sectionEditor);

Alpine.start();
