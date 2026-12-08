import Alpine from 'alpinejs';
import registerComponents from './components';
import { adsConfig, loadAdsense } from './ads';
import { initPreviewVideos } from './preview-video';

// Đã đồng ý cookie từ trước => nạp AdSense ngay
loadAdsense(adsConfig());

registerComponents(Alpine);
if ('serviceWorker' in navigator && window.isSecureContext) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {});
    });
}
window.Alpine = Alpine;
Alpine.start();
initPreviewVideos();
