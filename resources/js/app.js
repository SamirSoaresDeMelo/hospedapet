import Alpine from 'alpinejs';
import dateRangePicker from './date-range-picker';
import dateTimeField from './date-time-field';
import moneyField from './money-field';
import priceRange from './price-range';
import searchBar from './search-bar';

window.Alpine = Alpine;

Alpine.data('dateRangePicker', dateRangePicker);
Alpine.data('dateTimeField', dateTimeField);
Alpine.data('moneyField', moneyField);
Alpine.data('priceRange', priceRange);
Alpine.data('searchBar', searchBar);

Alpine.start();
