// Public websites: Alpine only, for small interactions such as the vCard theme's tabs,
// the carousels, the gallery lightbox, the portfolio filter, the form sections, the
// WhatsApp click counter, the hero slider and the language switcher.
import Alpine from 'alpinejs';
import carousel from './site/carousel';
import categoryFilter from './site/category-filter';
import siteForm, { listenForServiceRequests } from './site/form';
import openingHours from './site/hours';
import { keepPlaceOnLanguageSwitch } from './site/language';
import lightbox from './site/lightbox';
import { listenForEditorPreview } from './site/preview';
import slider from './site/slider';
import { listenForWhatsAppClicks } from './site/whatsapp';

window.Alpine = Alpine;

Alpine.data('siteCarousel', carousel);
Alpine.data('siteLightbox', lightbox);
Alpine.data('siteCategoryFilter', categoryFilter);
Alpine.data('siteForm', siteForm);
Alpine.data('siteSlider', slider);
Alpine.data('siteOpeningHours', openingHours);

listenForServiceRequests();
listenForWhatsAppClicks();
listenForEditorPreview();
keepPlaceOnLanguageSwitch();

Alpine.start();
