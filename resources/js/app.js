import Alpine from 'alpinejs';
import dateRangePicker from './date-range-picker';

window.Alpine = Alpine;

Alpine.data('dateRangePicker', dateRangePicker);

Alpine.start();
