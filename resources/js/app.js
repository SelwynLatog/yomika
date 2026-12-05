import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import './shell';
import './components';

// Bundled instead of loaded from a CDN: one fewer third-party round trip on every page load
// and every time the browser has to restore a discarded tab.
Alpine.plugin(focus);

// Filter forms marked data-auto-submit apply as soon as a select or checkbox changes.
document.addEventListener('change', (event) => {
    const form = event.target.closest('form[data-auto-submit]');
    if (form && event.target.matches('select, input[type="checkbox"]')) {
        form.requestSubmit();
    }
});

window.Alpine = Alpine;
Alpine.start();
