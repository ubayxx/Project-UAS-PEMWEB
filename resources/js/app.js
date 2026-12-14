import Alpine from 'alpinejs';

window.Alpine = Alpine;
const openDialogs = new Set();

Alpine.store('theme', {
    dark: document.documentElement.classList.contains('dark'),
    toggle() {
        this.dark = !this.dark;
        document.documentElement.classList.toggle('dark', this.dark);
        try { localStorage.setItem('theme', this.dark ? 'dark' : 'light'); } catch {}
    },
});

Alpine.data('modalDialog', (name, initiallyOpen = false) => ({
    show: initiallyOpen,
    previousFocus: null,
    init() {
        this.$watch('show', (value) => this.sync(value));
        if (this.show) { this.sync(true); }
    },
    sync(value) {
        if (value) {
            this.previousFocus = document.activeElement;
            openDialogs.add(name);
            this.$nextTick(() => (this.focusables()[0] || this.$refs.panel).focus());
        } else {
            openDialogs.delete(name);
            this.previousFocus?.focus();
        }
        document.body.classList.toggle('overflow-y-hidden', openDialogs.size > 0);
    },
    focusables() {
        return [...this.$refs.panel.querySelectorAll('a[href], button, input:not([type="hidden"]), textarea, select, [tabindex]:not([tabindex="-1"])')]
            .filter((element) => !element.disabled && element.getClientRects().length);
    },
    trap(event) {
        if (!this.show) { return; }
        const elements = this.focusables();
        const first = elements[0];
        const last = elements[elements.length - 1];
        if (!first) { event.preventDefault(); this.$refs.panel.focus(); return; }
        if (event.shiftKey && (document.activeElement === first || !this.$refs.panel.contains(document.activeElement))) {
            event.preventDefault(); last.focus();
        } else if (!event.shiftKey && (document.activeElement === last || !this.$refs.panel.contains(document.activeElement))) {
            event.preventDefault(); first.focus();
        }
    },
    destroy() {
        openDialogs.delete(name);
        document.body.classList.toggle('overflow-y-hidden', openDialogs.size > 0);
    },
}));

Alpine.start();
