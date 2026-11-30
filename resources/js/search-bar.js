/**
 * The search bar of the header (Figma "Search Bar"). Compact, it shows what is being searched;
 * clicked, it expands with a panel for each field; when the focus leaves it, it shrinks again.
 *
 * It lives inside a dateRangePicker scope, which keeps the check in and check out of "Quando".
 */
export default ({ city = '', species = '', speciesOptions = {} }) => ({
    expanded: false,
    panel: null,
    city,
    species,
    speciesOptions,

    get cityLabel() {
        return this.city;
    },

    get speciesLabel() {
        return this.species ? this.speciesOptions[this.species] : '';
    },

    get periodLabel() {
        if (!this.checkIn) {
            return '';
        }

        const short = (iso) => this.formatDate(iso).slice(0, 5);

        return this.checkOut ? `${short(this.checkIn)} – ${short(this.checkOut)}` : short(this.checkIn);
    },

    open(panel) {
        this.expanded = true;
        this.panel = panel;
    },

    close() {
        this.expanded = false;
        this.panel = null;
    },

    // Only a focus that moved elsewhere (with the keyboard) closes the bar; clicks use click.outside.
    leave(event) {
        if (event.relatedTarget && !this.$root.contains(event.relatedTarget)) {
            this.close();
        }
    },

    chooseCity(value) {
        this.city = value;
        this.panel = 'when';
    },

    chooseDay(day) {
        this.select(day);

        if (this.checkIn && this.checkOut) {
            this.panel = 'who';
        }
    },

    chooseSpecies(value) {
        this.species = value;
        this.panel = null;
    },

    // The calendar picks days; the search compares moments, so a day starts and ends at noon.
    moment(iso) {
        return iso ? `${iso}T12:00` : '';
    },
});
