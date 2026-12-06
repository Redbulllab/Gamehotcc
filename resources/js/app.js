import './bootstrap';
import Alpine from 'alpinejs';
import intersect from '@alpinejs/intersect';
import registerComponents from './components';
import { adsConfig, loadAdsense } from './ads';
import { initPreviewVideos } from './preview-video';
import registerInstallApp, { registerServiceWorker } from './install-app';

// Đã đồng ý cookie từ trước => nạp AdSense ngay
loadAdsense(adsConfig());

Alpine.plugin(intersect);
registerComponents(Alpine);
registerInstallApp(Alpine);
registerServiceWorker();
window.Alpine = Alpine;
Alpine.start();
initPreviewVideos();
