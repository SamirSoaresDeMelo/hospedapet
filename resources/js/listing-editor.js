/**
 * The listing editor: a menu of steps whose contents are loaded on demand and whose forms are sent
 * in the background. A new listing has only its first step until it is saved. The server answers
 * each change with the sections it affects, which are loaded again (now, if open; later, if not).
 *
 * Forms ask to be sent with $dispatch('ajax-submit', { form: $el, submitter }). Errors go to the
 * [data-error-for="field"] element of the form, or to its [data-error-for="*"] one.
 */
const token = () => document.querySelector('meta[name=csrf-token]').content;

export default ({ listing = null, sectionUrl = null, active = 'data', checklist = {}, messages = {} }) => ({
    listing,
    sectionUrl,
    active,
    checklist,
    messages,
    loaded: { [active]: true },
    stale: {},
    loading: false,
    sending: false,

    init() {
        window.addEventListener('popstate', () => {
            const tab = new URL(window.location.href).searchParams.get('tab');

            if (tab) {
                this.open(tab, false);
            }
        });
    },

    isEnabled(section) {
        return section === 'data' || this.listing !== null;
    },

    async open(section, remember = true) {
        if (!this.isEnabled(section) || section === this.active) {
            return;
        }

        this.active = section;

        if (remember) {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', section);
            history.pushState({ section }, '', url);
        }

        if (!this.loaded[section] || this.stale[section]) {
            await this.load(section);
        }
    },

    async load(section) {
        this.loading = true;

        try {
            const response = await fetch(this.sectionUrl.replace('__section__', section), { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            this.$refs[`section-${section}`].innerHTML = await response.text();
            this.loaded[section] = true;
            this.stale[section] = false;
        } finally {
            this.loading = false;
        }
    },

    async send({ form, submitter = null }) {
        if (this.sending) {
            return;
        }

        form.querySelectorAll('[data-error-for]').forEach((element) => (element.textContent = ''));
        this.sending = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form, submitter ?? undefined),
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': token() },
            });
            const data = await response.json().catch(() => ({}));

            if (response.status === 422) {
                this.showErrors(form, data.errors ?? {});

                return;
            }

            if (!response.ok) {
                this.$dispatch('toast', { message: this.messages.failed, error: true });

                return;
            }

            await this.applied(data, form.dataset.dialog);
        } finally {
            this.sending = false;
        }
    },

    // Photos are sent one by one, each as a form of its own.
    async upload(files, url) {
        const errors = [];

        for (const file of Array.from(files ?? [])) {
            const body = new FormData();
            body.append('photo', file);

            const response = await fetch(url, {
                method: 'POST',
                body,
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': token() },
            });
            const data = await response.json().catch(() => ({}));

            if (response.ok) {
                await this.applied(data);
            } else {
                errors.push(`${file.name}: ${Object.values(data.errors ?? {}).flat()[0] ?? this.messages.failed}`);
            }
        }

        if (errors.length) {
            this.$dispatch('toast', { message: errors.join(' '), error: true });
        }
    },

    async applied(data, dialog = null) {
        if (data.redirect) {
            window.location = data.redirect;

            return;
        }

        if (dialog) {
            window.dispatchEvent(new CustomEvent('close-dialog', { detail: dialog }));
        }

        if (data.edit_url) {
            this.sectionUrl = data.section_url;
            history.replaceState({ section: this.active }, '', data.edit_url);
        }

        if (data.listing) {
            this.listing = data.listing;
            this.checklist = data.listing.checklist ?? this.checklist;
        }

        if (data.message) {
            this.$dispatch('toast', { message: data.message });
        }

        for (const section of data.reload ?? []) {
            if (section === this.active) {
                await this.load(section);
            } else {
                this.stale[section] = true;
            }
        }
    },

    showErrors(form, errors) {
        const general = form.querySelector('[data-error-for="*"]');
        const unplaced = [];

        for (const [field, messages] of Object.entries(errors)) {
            const target = form.querySelector(`[data-error-for="${CSS.escape(field)}"]`);

            if (target) {
                target.textContent = messages[0];
            } else {
                unplaced.push(messages[0]);
            }
        }

        if (unplaced.length) {
            if (general) {
                general.textContent = unplaced.join(' ');
            } else {
                this.$dispatch('toast', { message: unplaced.join(' '), error: true });
            }
        }
    },
});
