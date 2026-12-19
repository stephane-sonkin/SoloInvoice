/**
 * Logic of the light / dark button (registered with Alpine.data, used by <x-theme-toggle />).
 *
 * The displayed state (this.dark, label, localStorage, event) changes right away on click.
 * Only the `dark` class on <html> is set inside the View Transition callback: if the button is clicked
 * several times very quickly, the callback reads the latest value, so everything stays consistent.
 */
const root = document.documentElement;
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

// Number of running transitions: the `theme-switching` class (colours without fading) stays as long as one is running.
let runningTransitions = 0;

function finishTransition() {
    runningTransitions = Math.max(0, runningTransitions - 1);

    if (runningTransitions === 0) {
        root.classList.remove('theme-switching');
    }
}

export default () => ({
    dark: root.classList.contains('dark'),

    get label() {
        return this.dark ? 'Switch to light mode' : 'Switch to dark mode';
    },

    toggle() {
        this.dark = !this.dark;

        try {
            localStorage.setItem('theme', this.dark ? 'dark' : 'light');
        } catch (e) {
            // Storage unavailable (private browsing, for example): the theme still changes.
        }

        this.$dispatch('theme-changed', { dark: this.dark });

        const apply = () => root.classList.toggle('dark', this.dark);

        if (typeof document.startViewTransition !== 'function' || reducedMotion.matches) {
            apply();

            return;
        }

        // Centre of the button (not clientX/clientY, which are 0 when the button is activated with the keyboard).
        const rect = this.$el.getBoundingClientRect();
        const x = rect.left + rect.width / 2;
        const y = rect.top + rect.height / 2;
        const radius = Math.hypot(Math.max(x, window.innerWidth - x), Math.max(y, window.innerHeight - y));

        root.style.setProperty('--theme-x', `${x}px`);
        root.style.setProperty('--theme-y', `${y}px`);
        root.style.setProperty('--theme-radius', `${Math.ceil(radius)}px`);

        runningTransitions++;
        root.classList.add('theme-switching');

        try {
            const transition = document.startViewTransition(apply);

            // An interrupted transition rejects `ready` / `updateCallbackDone`: that is not an error.
            transition.ready.catch(() => {});
            transition.updateCallbackDone.catch(() => {});
            transition.finished.catch(() => {}).finally(finishTransition);
        } catch (e) {
            apply();
            finishTransition();
        }
    },
});
