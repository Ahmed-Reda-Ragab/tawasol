// Public websites: Alpine only, for small interactions such as the vCard theme's tabs,
// the carousels, the gallery lightbox and the portfolio filter.
import Alpine from 'alpinejs';
import carousel from './site/carousel';
import categoryFilter from './site/category-filter';
import lightbox from './site/lightbox';

window.Alpine = Alpine;

Alpine.data('siteCarousel', carousel);
Alpine.data('siteLightbox', lightbox);
Alpine.data('siteCategoryFilter', categoryFilter);

Alpine.start();
