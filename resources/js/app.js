import Alpine from 'alpinejs';
import dateRangePicker from './date-range-picker';
import dateTimeField from './date-time-field';

window.Alpine = Alpine;

Alpine.data('dateRangePicker', dateRangePicker);
Alpine.data('dateTimeField', dateTimeField);

Alpine.start();
