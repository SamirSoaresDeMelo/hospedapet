/**
 * RF-14: the summary of the booking request follows the form as it is filled. Each change asks
 * the server for the amounts (the same rules as sending), a moment after the last one. The pet
 * shop is informative and has no amount (RN-10), so it is left out until the request is sent.
 */
export default ({ url, failed, html = '' }) => ({
    // idle: dates or pets missing; loading; ready: the summary is current; error: a rule fails.
    state: html ? 'ready' : 'idle',
    html,
    message: '',
    timer: null,
    controller: null,

    init() {
        this.$nextTick(() => this.refresh());
    },

    schedule() {
        clearTimeout(this.timer);
        this.timer = setTimeout(() => this.refresh(), 350);
    },

    async refresh() {
        const data = new FormData(this.$refs.form);

        if (!data.get('starts_at') || !data.get('ends_at') || data.getAll('pets[]').length === 0) {
            this.controller?.abort();
            this.state = 'idle';

            return;
        }

        data.set('has_pet_shop', '0');
        this.controller?.abort();
        this.controller = new AbortController();
        this.state = 'loading';

        try {
            const response = await fetch(url, {
                method: 'POST',
                body: data,
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: this.controller.signal,
            });
            const body = await response.json();

            if (response.ok) {
                this.html = body.html;
                this.state = 'ready';
            } else if (response.status === 422) {
                this.message = Object.values(body.errors ?? {}).flat()[0] ?? body.message;
                this.state = 'error';
            } else {
                throw new Error(body.message);
            }
        } catch (error) {
            if (error.name === 'AbortError') {
                return;
            }

            this.message = failed;
            this.state = 'error';
        }
    },
});
