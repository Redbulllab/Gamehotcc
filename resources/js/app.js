import Alpine from 'alpinejs';
import registerComponents from './components';
import { adsConfig, loadAdsense } from './ads';
import { initPreviewVideos } from './preview-video';
import registerInstallApp, { registerServiceWorker } from './install-app';

// Đã đồng ý cookie từ trước => nạp AdSense ngay
loadAdsense(adsConfig());

registerComponents(Alpine);
registerInstallApp(Alpine);
registerServiceWorker();
window.Alpine = Alpine;
Alpine.start();
initPreviewVideos();
