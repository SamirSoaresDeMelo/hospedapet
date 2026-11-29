import Alpine from 'alpinejs';
import dateRangePicker from './date-range-picker';
import dateTimeField from './date-time-field';
import moneyField from './money-field';

window.Alpine = Alpine;

Alpine.data('dateRangePicker', dateRangePicker);
Alpine.data('dateTimeField', dateTimeField);
Alpine.data('moneyField', moneyField);

Alpine.start();
