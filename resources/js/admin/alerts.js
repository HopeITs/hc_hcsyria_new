/*
 * The toasts (components/admin/alerts) and the "are you sure" window
 * (components/admin/confirm). Pages never draw either: the server sends an
 * `admin-alert` event (SendsAlerts), or flashes one for the next page, and a
 * button asks for a confirmation with $store.confirm.ask({...}).
 */
let next = 0;

// The clocks of the toasts that go by themselves, kept outside Alpine's reactive items.
const clocks = new Map();

export default (flash = null) => ({
    items: [],

    init() {
        if (flash) this.add(flash);
    },

    add({ type = 'success', message, undo = null }) {
        const item = { id: ++next, type, message, undo };
        this.items.push(item);
        // An error stays until read; the rest go by themselves, but wait while the pointer or the keyboard is on them.
        if (type !== 'error') {
            clocks.set(item.id, { left: undo ? 8000 : 5000, timer: null, since: 0 });
            this.resume(item);
        }
    },

    pause(item) {
        const clock = clocks.get(item.id);
        if (! clock || clock.timer === null) return;
        clearTimeout(clock.timer);
        clock.timer = null;
        clock.left -= Date.now() - clock.since;
    },

    resume(item) {
        const clock = clocks.get(item.id);
        if (! clock || clock.timer !== null) return;
        clock.since = Date.now();
        clock.timer = setTimeout(() => this.remove(item.id), Math.max(clock.left, 1500));
    },

    remove(id) {
        const clock = clocks.get(id);
        if (clock?.timer) clearTimeout(clock.timer);
        clocks.delete(id);
        this.items = this.items.filter((item) => item.id !== id);
    },

    undo(item) {
        const [method, ...args] = item.undo.call;
        window.Livewire.find(item.undo.component)?.$wire[method](...args);
        this.remove(item.id);
    },
});

export const confirmStore = () => ({
    open: false,
    title: '',
    body: '',
    action: 'Confirm',
    cancel: 'Cancel',
    run: null,

    ask({ title, body = '', action = 'Confirm', cancel = 'Cancel', run }) {
        Object.assign(this, { open: true, title, body, action, cancel, run });
    },

    close() {
        this.open = false;
    },

    // The window traps the keyboard (x-trap in components/admin/confirm) and hands it back to the button that opened it.
    accept() {
        const run = this.run;
        this.open = false;
        run?.();
    },
});
