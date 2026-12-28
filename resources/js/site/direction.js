/**
 * Whether the element is laid out right to left: its computed direction follows
 * the closest dir attribute, so a section inside <html dir="rtl"> answers true.
 */
export const isRtl = (element) => getComputedStyle(element).direction === 'rtl';

/**
 * Smooth scrolling, unless the visitor asked the system for reduced motion.
 */
export const scrollBehavior = () => (window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth');
