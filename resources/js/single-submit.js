/**
 * Stops every form of the site from being sent twice (double click, repeated Enter key).
 *
 * The browser fires `submit` only once its own checks (required, min...) have passed,
 * so a form that is still invalid is never locked. Without JavaScript, forms work as usual.
 *
 * The button is marked with `aria-disabled`, not `disabled`: it keeps the focus and the data sent does not change.
 */
const submitButtons = (form) => Array.from(form.elements).filter((element) => element.type === 'submit');

// Listens on `window`, the last stop of the event: any other script has had the chance to cancel the submit.
window.addEventListener('submit', (event) => {
    if (event.defaultPrevented) {
        return;
    }

    const form = event.target;

    if (form.hasAttribute('data-submitting')) {
        event.preventDefault();

        return;
    }

    form.setAttribute('data-submitting', '');
    submitButtons(form).forEach((button) => button.setAttribute('aria-disabled', 'true'));
});

// "Back" can restore the page exactly as it was left: its forms must work again.
window.addEventListener('pageshow', (event) => {
    if (!event.persisted) {
        return;
    }

    document.querySelectorAll('form[data-submitting]').forEach((form) => {
        form.removeAttribute('data-submitting');
        submitButtons(form).forEach((button) => button.removeAttribute('aria-disabled'));
    });
});
