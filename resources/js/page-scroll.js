/**
 * Stops the page from scrolling while a modal is open. The scroll bar is hidden and its width is
 * given back as padding, so the modal covers the whole window and the page does not move.
 * Each modal holds the lock with its own key, so one closing does not unlock another.
 */
const holders = new Set();
let locked = false;

const apply = () => {
    const root = document.documentElement;

    if (holders.size > 0 && !locked) {
        const scrollBarWidth = window.innerWidth - root.clientWidth;

        root.style.overflow = 'hidden';
        document.body.style.paddingRight = scrollBarWidth > 0 ? `${scrollBarWidth}px` : '';
        locked = true;
    } else if (holders.size === 0 && locked) {
        root.style.overflow = '';
        document.body.style.paddingRight = '';
        locked = false;
    }
};

export default {
    set(key, shouldLock) {
        if (shouldLock) {
            holders.add(key);
        } else {
            holders.delete(key);
        }

        apply();
    },
};
