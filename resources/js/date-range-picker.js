const DAY_IN_MS = 86_400_000;

const toUtc = (iso) => {
    const [year, month, day] = iso.split('-').map(Number);

    return Date.UTC(year, month - 1, day);
};

const toIso = (timestamp) => new Date(timestamp).toISOString().slice(0, 10);

const capitalize = (text) => text.charAt(0).toUpperCase() + text.slice(1);

const monthName = (timestamp, style) =>
    capitalize(
        new Intl.DateTimeFormat('pt-BR', { month: style, timeZone: 'UTC' })
            .format(timestamp)
            .replace('.', ''),
    );

/**
 * A calendar of two months. In range mode it picks a check in and a check out; with single: true
 * it picks one day, kept in checkIn.
 */
export default function dateRangePicker({ month, checkIn = null, checkOut = null, minDate, labels = {}, single = false }) {
    const [initialYear, initialMonth] = month.split('-').map(Number);

    return {
        viewYear: initialYear,
        viewMonth: initialMonth - 1,
        checkIn,
        checkOut,
        minDate,
        labels,
        single,

        // RN-05 counts nights of up to 24 hours; between two days at the same hour they are whole.
        get nights() {
            return this.checkIn && this.checkOut ? (toUtc(this.checkOut) - toUtc(this.checkIn)) / DAY_IN_MS : 0;
        },

        get months() {
            return [0, 1].map((offset) => this.buildMonth(this.viewYear, this.viewMonth + offset));
        },

        get title() {
            if (this.checkIn && this.checkOut) {
                const template = this.nights === 1 ? this.labels.nightsOne : this.labels.nightsMany;

                return template.replace(':count', this.nights);
            }

            return this.checkIn ? this.labels.selectCheckOut : this.labels.selectCheckIn;
        },

        get subtitle() {
            if (this.checkIn && this.checkOut) {
                return `${this.formatDate(this.checkIn)} - ${this.formatDate(this.checkOut)}`;
            }

            return this.labels.addDatesHint;
        },

        buildMonth(year, monthIndex) {
            const firstDay = Date.UTC(year, monthIndex, 1);
            const lastDay = Date.UTC(year, monthIndex + 1, 0);
            const firstCell = firstDay - new Date(firstDay).getUTCDay() * DAY_IN_MS;
            const lastCell = lastDay + (6 - new Date(lastDay).getUTCDay()) * DAY_IN_MS;
            const days = [];

            for (let cell = firstCell; cell <= lastCell; cell += DAY_IN_MS) {
                days.push({
                    iso: toIso(cell),
                    day: new Date(cell).getUTCDate(),
                    inMonth: cell >= firstDay && cell <= lastDay,
                });
            }

            return {
                key: toIso(firstDay),
                title: `${monthName(firstDay, 'long')} ${new Date(firstDay).getUTCFullYear()}`,
                days,
            };
        },

        // "2026-12-05" and "14:00" become "2026-12-05T14:00", the format the forms send.
        moment(iso, time = '12:00') {
            return iso ? `${iso}T${time}` : '';
        },

        formatDate(iso) {
            const [year, month, day] = iso.split('-');

            return `${day}/${month}/${year}`;
        },

        isPast(day) {
            return day.iso < this.minDate;
        },

        isSelectable(day) {
            return day.inMonth && !this.isPast(day);
        },

        isEdge(day) {
            return day.inMonth && (day.iso === this.checkIn || day.iso === this.checkOut);
        },

        isBetween(day) {
            return day.inMonth && this.checkIn && this.checkOut && day.iso > this.checkIn && day.iso < this.checkOut;
        },

        select(day) {
            if (!this.isSelectable(day)) {
                return;
            }

            if (this.single) {
                this.checkIn = day.iso;

                return;
            }

            if (!this.checkIn || this.checkOut || day.iso <= this.checkIn) {
                this.checkIn = day.iso;
                this.checkOut = null;

                return;
            }

            this.checkOut = day.iso;
        },

        clear() {
            this.checkIn = null;
            this.checkOut = null;
        },

        previousMonth() {
            this.shiftMonth(-1);
        },

        nextMonth() {
            this.shiftMonth(1);
        },

        shiftMonth(step) {
            const target = new Date(Date.UTC(this.viewYear, this.viewMonth + step, 1));

            this.viewYear = target.getUTCFullYear();
            this.viewMonth = target.getUTCMonth();
        },
    };
}
