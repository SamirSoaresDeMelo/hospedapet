/**
 * Date and time typed as dd/mm/aaaa hh:mm in any browser (RNF-13). The native picker, which
 * follows the browser language, only fills the field. The server validates the value.
 */
export default function dateTimeField(initial = '') {
    return {
        value: initial,

        mask(text) {
            const digits = text.replace(/\D/g, '').slice(0, 12);
            const separators = { 2: '/', 4: '/', 8: ' ', 10: ':' };

            return [...digits].map((digit, index) => (separators[index] ?? '') + digit).join('');
        },

        openPicker() {
            this.$refs.picker.showPicker();
        },

        pick(isoValue) {
            const match = isoValue.match(/^(\d{4})-(\d{2})-(\d{2})T(\d{2}:\d{2})/);

            if (match) {
                const [, year, month, day, time] = match;

                this.value = `${day}/${month}/${year} ${time}`;
            }
        },
    };
}
