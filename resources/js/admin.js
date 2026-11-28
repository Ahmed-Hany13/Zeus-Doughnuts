import './bootstrap';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

// Admin global helpers if needed
document.addEventListener('alpine:init', () => {
    // any admin-specific alpine store or directive can be registered here
});

Alpine.start();
