/**
 * Numeric PIN keypad bound to a Livewire property.
 * <div x-data="pinPad({ model: 'pin', length: 4, submit: 'login' })">
 */
export default ({ model, length = 4, submit = null }) => ({
    value: '',
    length,
    shaking: false,
    pressed: null,

    init() {
        this.$watch('length', () => this.clear());
    },

    press(digit) {
        if (this.value.length >= this.length) return;
        this.value += String(digit);
        this.pressed = digit;
        setTimeout(() => (this.pressed = null), 140);
        navigator.vibrate?.(8);
        this.sync();
        if (this.value.length === this.length && submit) {
            setTimeout(() => this.$wire.call(submit), 120);
        }
    },

    backspace() {
        this.value = this.value.slice(0, -1);
        this.sync();
    },

    clear() {
        this.value = '';
        this.sync();
    },

    error() {
        this.shaking = true;
        navigator.vibrate?.([30, 40, 30]);
        setTimeout(() => {
            this.shaking = false;
            this.clear();
        }, 450);
    },

    sync() {
        this.$wire.set(model, this.value, false);
    },

    // Physical keyboard support (desktop)
    onKey(e) {
        const map = { '০': 0, '১': 1, '২': 2, '৩': 3, '৪': 4, '৫': 5, '৬': 6, '৭': 7, '৮': 8, '৯': 9 };
        const k = e.key in map ? map[e.key] : e.key;
        if (/^\d$/.test(String(k))) {
            e.preventDefault();
            this.press(k);
        } else if (e.key === 'Backspace') {
            e.preventDefault();
            this.backspace();
        }
    },
});
