import Alpine from 'alpinejs';

// Bundled instead of loaded from a CDN: one fewer third-party round trip on every page load
// and every time the browser has to restore a discarded tab.
window.Alpine = Alpine;
Alpine.start();
