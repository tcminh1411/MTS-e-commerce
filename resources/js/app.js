// Khởi tạo Alpine.js cho các tương tác giao diện.
import Alpine from 'alpinejs';
import './form-feedback';
import productCard from './product-card';

window.Alpine = Alpine;

Alpine.data('mtsCard', productCard);

if (document.querySelector('[data-image-preview-target], [data-image-preview-url-target]')) {
    import('./image-preview');
}

Alpine.start();
