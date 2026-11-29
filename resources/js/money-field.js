/**
 * Shows, while the host types, the price a pet owner will see with the service fee (RF-08).
 * Mirrors App\Support\Money; the server recalculates everything that is saved.
 */
export function toCents(text) {
    let value = String(text ?? '').replace(/R\$|\s/g, '');

    if (value.includes(',')) {
        value = value.replace(/\./g, '').replace(',', '.');
    }

    const parts = value.match(/^(\d{1,7})(?:\.(\d{1,2}))?$/);

    return parts ? Number(parts[1]) * 100 + Number((parts[2] ?? '').padEnd(2, '0')) : null;
}

export function formatCents(cents) {
    return 'R$ ' + (cents / 100).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

export default (initial, feePercent) => ({
    value: initial,

    get priceWithFee() {
        const cents = toCents(this.value);

        return cents ? formatCents(Math.floor((cents * (100 + feePercent) + 50) / 100)) : null;
    },
});
