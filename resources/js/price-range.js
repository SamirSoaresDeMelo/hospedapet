/**
 * The price filter of the search (Figma "Filter buttons", Preço): two thumbs on one track and the
 * minimum and maximum typed with the R$ mask, all kept in sync. Amounts are in cents.
 *
 * A bound left at the end of the track is not a filter, so its input is sent without a name.
 */
const format = (cents) => (cents / 100).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

const unmask = (text) => Number(String(text).replace(/\D/g, '').slice(0, 9) || 0);

export default ({ min = null, max = null, ceiling, step = 500 }) => ({
    ceiling,
    step,
    low: Math.min(min ?? 0, ceiling),
    high: Math.min(max ?? ceiling, ceiling),

    get lowText() {
        return format(this.low);
    },

    get highText() {
        return format(this.high);
    },

    get lowPercent() {
        return (this.low / this.ceiling) * 100;
    },

    get highPercent() {
        return (this.high / this.ceiling) * 100;
    },

    get filtersLow() {
        return this.low > 0;
    },

    get filtersHigh() {
        return this.high < this.ceiling;
    },

    slideLow(value) {
        this.low = Math.min(Number(value), this.high);
    },

    slideHigh(value) {
        this.high = Math.max(Number(value), this.low);
    },

    // The mask: only digits, read as cents, shown as 1.234,56.
    typeLow(event) {
        this.low = Math.min(unmask(event.target.value), this.high);
        event.target.value = this.lowText;
    },

    typeHigh(event) {
        this.high = Math.min(Math.max(unmask(event.target.value), this.low), this.ceiling);
        event.target.value = this.highText;
    },

    reset() {
        this.low = 0;
        this.high = this.ceiling;
    },
});
