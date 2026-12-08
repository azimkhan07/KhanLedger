import './bootstrap';

const loader = () => document.getElementById('app-loader');
let pendingRequests = 0;

const syncLoader = () => {
    const element = loader();
    if (!element) {
        return;
    }

    element.classList.toggle('is-visible', pendingRequests > 0);
};

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
if (csrfToken) {
    window.axios.defaults.headers.common['X-CSRF-TOKEN'] = csrfToken;
}
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
window.axios.defaults.withCredentials = true;

window.axios.interceptors.request.use((config) => {
    pendingRequests += 1;
    syncLoader();
    return config;
});

window.axios.interceptors.response.use(
    (response) => {
        pendingRequests = Math.max(0, pendingRequests - 1);
        syncLoader();
        return response;
    },
    (error) => {
        pendingRequests = Math.max(0, pendingRequests - 1);
        syncLoader();
        return Promise.reject(error);
    }
);

window.api = window.axios;

window.notify = (type, message) => {
    if (window.toastr && typeof window.toastr[type] === 'function') {
        window.toastr.options = {
            closeButton: true,
            progressBar: true,
            newestOnTop: true,
            preventDuplicates: true,
            positionClass: 'toast-top-right',
            timeOut: 4000,
        };
        window.toastr[type](message);
        return;
    }

    if (type === 'error') {
        console.error(message);
    }
};

window.formErrorMessage = (error) => {
    const response = error?.response;
    const errors = response?.data?.errors;

    if (errors) {
        const first = Object.values(errors)[0];
        if (Array.isArray(first) && first.length) {
            return first[0];
        }
    }

    return response?.data?.message || error?.message || 'Something went wrong. Please try again.';
};

document.addEventListener('submit', async (event) => {
    const form = event.target.closest('form[data-ajax-form]');
    if (!form) {
        return;
    }

    event.preventDefault();

    const submitButton = form.querySelector('[type="submit"]');
    if (submitButton) {
        submitButton.disabled = true;
    }

    try {
        const method = (form.dataset.method || form.method || 'post').toUpperCase();
        const url = form.dataset.apiUrl || form.action;
        const response = await window.axios.request({
            url,
            method,
            data: new FormData(form),
        });

        window.notify('success', response.data?.message || 'Saved successfully.');
        if (form.dataset.reset === 'true') {
            form.reset();
        }

        form.dispatchEvent(new CustomEvent('ajax-success', {
            detail: response.data,
            bubbles: true,
        }));

        if (response.data?.redirect && form.dataset.redirect !== 'false') {
            window.location.href = response.data.redirect;
        }
    } catch (error) {
        window.notify('error', window.formErrorMessage(error));
    } finally {
        if (submitButton) {
            submitButton.disabled = false;
        }
    }
});

window.formatMoney = (value) => {
    const number = Number.parseFloat(String(value ?? '').replace(/,/g, '')) || 0;

    return number.toLocaleString(undefined, {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
};

window.escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#039;',
}[char]));
