/**
 * The photos of a listing opened in full screen, from the one clicked, with arrows, the keyboard
 * (← → Esc) and swipes to go through them. The page stops scrolling while it is open.
 */
export default (photos) => ({
    photos,
    open: false,
    index: 0,
    // 1 when going forward, -1 back: the photo comes in from that side.
    direction: 1,
    touchStartX: null,

    show(index) {
        this.index = index;
        this.direction = 1;
        this.open = true;
        window.pageScroll.set('photo-gallery', true);
        this.$nextTick(() => this.$refs.viewer?.focus());
    },

    close() {
        this.open = false;
        window.pageScroll.set('photo-gallery', false);
    },

    next() {
        this.go(1);
    },

    previous() {
        this.go(-1);
    },

    go(step) {
        if (this.photos.length < 2) {
            return;
        }

        this.direction = step;
        this.index = (this.index + step + this.photos.length) % this.photos.length;
    },

    keydown(event) {
        const actions = { ArrowRight: () => this.next(), ArrowLeft: () => this.previous(), Escape: () => this.close() };

        if (actions[event.key]) {
            event.preventDefault();
            actions[event.key]();
        }
    },

    touchStart(event) {
        this.touchStartX = event.touches[0].clientX;
    },

    touchEnd(event) {
        if (this.touchStartX === null) {
            return;
        }

        const distance = event.changedTouches[0].clientX - this.touchStartX;
        this.touchStartX = null;

        if (Math.abs(distance) > 50) {
            distance < 0 ? this.next() : this.previous();
        }
    },

    destroy() {
        window.pageScroll.set('photo-gallery', false);
    },
});
