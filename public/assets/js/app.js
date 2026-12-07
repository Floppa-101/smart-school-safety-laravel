/**
 * Smart School Safety System (ECIMS) - Frontend Dataflow Helper
 * Handles CSRF header injection for AJAX calls and double-submit button guards.
 */
document.addEventListener('DOMContentLoaded', function () {
    const metaCsrf = document.querySelector('meta[name="csrf-token"]');
    const csrfToken = metaCsrf ? metaCsrf.getAttribute('content') : '';

    window.safetyFetch = function (url, options = {}) {
        options.headers = options.headers || {};
        if (csrfToken && !options.headers['X-CSRF-TOKEN']) {
            options.headers['X-CSRF-TOKEN'] = csrfToken;
        }
        if (options.body && typeof options.body === 'object' && !(options.body instanceof FormData)) {
            options.headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(options.body);
        }
        return fetch(url, options).then(res => res.json());
    };

    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!form || e.defaultPrevented) return;
        const submitter = e.submitter || form.querySelector('button[type="submit"], input[type="submit"]');
        if (submitter && !submitter.hasAttribute('data-no-loading')) {
            if (form.dataset.submitting === 'true' || submitter.disabled) {
                e.preventDefault();
                return;
            }
            form.dataset.submitting = 'true';
            submitter.classList.add('btn-loading');
            submitter.setAttribute('aria-busy', 'true');
            if (submitter.tagName === 'BUTTON') {
                const spinner = document.createElement('i');
                spinner.className = 'pi pi-spin pi-spinner';
                spinner.setAttribute('aria-hidden', 'true');
                submitter.insertBefore(spinner, submitter.firstChild);
                setTimeout(function () {
                    submitter.disabled = true;
                }, 0);
            }
        }
    });
});
