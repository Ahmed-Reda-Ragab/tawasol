import Alpine from 'alpinejs';
import tabs from './components/tabs';
import telegramLink from './components/telegram-link';
import { registerEditor } from './editor';
import { stylePanel } from './style-panel';

window.Alpine = Alpine;

Alpine.data('tabs', tabs);
Alpine.data('telegramLink', telegramLink);
registerEditor(Alpine);
Alpine.data('stylePanel', stylePanel);

Alpine.start();
