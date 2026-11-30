/**
 * A photo field that takes a dragged or chosen image and crops it to a square (1:1). The image
 * covers a square frame; it is moved by dragging and zoomed with the slider or the wheel. When the
 * form is sent, the visible square replaces the original file in the input.
 */
const OUTPUT_SIZE = 800;
const TYPES = ['image/jpeg', 'image/png', 'image/webp'];

export default ({ maxKilobytes, messages }) => ({
    src: null,
    error: '',
    over: false,
    width: 0,
    height: 0,
    frame: 0,
    zoom: 1,
    x: 0,
    y: 0,
    dragging: null,
    removed: false,

    init() {
        this.$el.closest('form')?.addEventListener('submit', (event) => this.submit(event));
        window.addEventListener('resize', () => this.measure());
    },

    get scale() {
        return this.width ? Math.max(this.frame / this.width, this.frame / this.height) * this.zoom : 1;
    },

    get imageStyle() {
        return `width: ${this.width * this.scale}px; height: ${this.height * this.scale}px; transform: translate(${this.x}px, ${this.y}px);`;
    },

    choose(event) {
        this.load(event.target.files[0]);
    },

    drop(event) {
        this.over = false;
        this.load(event.dataTransfer.files[0]);
    },

    load(file) {
        this.error = '';

        if (!file) {
            return;
        }

        if (!TYPES.includes(file.type)) {
            this.error = messages.type;

            return;
        }

        if (file.size > maxKilobytes * 1024) {
            this.error = messages.size;

            return;
        }

        if (this.src) {
            URL.revokeObjectURL(this.src);
        }

        const image = new Image();
        image.onload = () => {
            this.width = image.naturalWidth;
            this.height = image.naturalHeight;
            this.zoom = 1;
            this.removed = false;
            this.$nextTick(() => {
                this.measure();
                this.center();
            });
        };
        this.src = URL.createObjectURL(file);
        image.src = this.src;
    },

    discard() {
        if (this.src) {
            URL.revokeObjectURL(this.src);
        }

        this.src = null;
        this.$refs.input.value = '';
    },

    measure() {
        if (this.$refs.frame) {
            this.frame = this.$refs.frame.clientWidth;
            this.clamp();
        }
    },

    center() {
        this.x = (this.frame - this.width * this.scale) / 2;
        this.y = (this.frame - this.height * this.scale) / 2;
    },

    // The image always covers the whole frame.
    clamp() {
        this.x = Math.min(0, Math.max(this.frame - this.width * this.scale, this.x));
        this.y = Math.min(0, Math.max(this.frame - this.height * this.scale, this.y));
    },

    setZoom(value) {
        const before = this.scale;
        const middle = this.frame / 2;
        this.zoom = Math.min(3, Math.max(1, Number(value)));

        // Zooms around the center of the frame.
        this.x = middle - ((middle - this.x) * this.scale) / before;
        this.y = middle - ((middle - this.y) * this.scale) / before;
        this.clamp();
    },

    wheel(event) {
        this.setZoom(this.zoom - event.deltaY * 0.002);
    },

    start(event) {
        this.dragging = { pointer: event.pointerId, x: event.clientX - this.x, y: event.clientY - this.y };
        event.target.setPointerCapture(event.pointerId);
    },

    move(event) {
        if (this.dragging?.pointer === event.pointerId) {
            this.x = event.clientX - this.dragging.x;
            this.y = event.clientY - this.dragging.y;
            this.clamp();
        }
    },

    stop() {
        this.dragging = null;
    },

    // The visible square, drawn at a fixed size, takes the place of the chosen file.
    async submit(event) {
        if (!this.src || event.defaultPrevented || this.$refs.input.dataset.cropped === '1') {
            return;
        }

        event.preventDefault();

        const form = event.target;
        const image = new Image();
        image.src = this.src;
        await image.decode();

        const canvas = document.createElement('canvas');
        canvas.width = OUTPUT_SIZE;
        canvas.height = OUTPUT_SIZE;
        const side = this.frame / this.scale;
        canvas.getContext('2d').drawImage(image, -this.x / this.scale, -this.y / this.scale, side, side, 0, 0, OUTPUT_SIZE, OUTPUT_SIZE);

        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.9));
        const files = new DataTransfer();
        files.items.add(new File([blob], 'foto.jpg', { type: 'image/jpeg' }));
        this.$refs.input.files = files.files;
        this.$refs.input.dataset.cropped = '1';

        form.requestSubmit ? form.requestSubmit(event.submitter) : form.submit();
    },
});
