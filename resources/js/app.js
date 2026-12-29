import Alpine from 'alpinejs';
import leadBoard from './components/lead-board';
import shareKit from './components/share-kit';
import feedbackForm from './components/feedback-form';
import tabs from './components/tabs';
import telegramLink from './components/telegram-link';
import { registerEditor } from './editor';
import { stylePanel } from './style-panel';

window.Alpine = Alpine;

Alpine.data('leadBoard', leadBoard);
Alpine.data('shareKit', shareKit);
Alpine.data('feedbackForm', feedbackForm);
Alpine.data('tabs', tabs);
Alpine.data('telegramLink', telegramLink);
registerEditor(Alpine);
Alpine.data('stylePanel', stylePanel);

Alpine.start();
