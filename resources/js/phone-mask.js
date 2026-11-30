/**
 * x-phone-mask: formats a Brazilian phone while it is typed, as (38) 9999-9999 or (38) 99999-9999.
 * The server keeps only the digits.
 */
export const maskPhone = (text) => {
    const digits = String(text).replace(/\D/g, '').slice(0, 11);

    if (digits.length <= 2) {
        return digits.length ? `(${digits}` : '';
    }

    const area = digits.slice(0, 2);
    const number = digits.slice(2);
    const split = number.length > 8 ? 5 : 4;

    return number.length > split ? `(${area}) ${number.slice(0, split)}-${number.slice(split)}` : `(${area}) ${number}`;
};

export default (el) => {
    const apply = () => {
        el.value = maskPhone(el.value);
    };

    apply();
    el.addEventListener('input', apply);
};
