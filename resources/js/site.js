// Public websites: Alpine only, for small interactions such as the vCard theme's tabs,
// the carousels, the gallery lightbox, the portfolio filter, the form sections and the
// WhatsApp click counter.
import Alpine from 'alpinejs';
import carousel from './site/carousel';
import categoryFilter from './site/category-filter';
import siteForm, { listenForServiceRequests } from './site/form';
import lightbox from './site/lightbox';
import { listenForEditorPreview } from './site/preview';
import { listenForWhatsAppClicks } from './site/whatsapp';

window.Alpine = Alpine;

Alpine.data('siteCarousel', carousel);
Alpine.data('siteLightbox', lightbox);
Alpine.data('siteCategoryFilter', categoryFilter);
Alpine.data('siteForm', siteForm);

listenForServiceRequests();
listenForWhatsAppClicks();
listenForEditorPreview();

Alpine.start();
