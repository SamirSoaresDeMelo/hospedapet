import Alpine from 'alpinejs';
import bookingQuote from './booking-quote';
import dateRangePicker from './date-range-picker';
import dateTimeField from './date-time-field';
import listingEditor from './listing-editor';
import pageScroll from './page-scroll';
import phoneMask from './phone-mask';
import photoGallery from './photo-gallery';
import photoCropper from './photo-cropper';
import priceRange from './price-range';
import searchBar from './search-bar';

window.Alpine = Alpine;
window.pageScroll = pageScroll;

Alpine.directive('phone-mask', phoneMask);

Alpine.data('bookingQuote', bookingQuote);
Alpine.data('dateRangePicker', dateRangePicker);
Alpine.data('dateTimeField', dateTimeField);
Alpine.data('listingEditor', listingEditor);
Alpine.data('photoCropper', photoCropper);
Alpine.data('photoGallery', photoGallery);
Alpine.data('priceRange', priceRange);
Alpine.data('searchBar', searchBar);

Alpine.start();
