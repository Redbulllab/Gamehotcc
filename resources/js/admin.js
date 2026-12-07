// Chỉ khu quản trị: axios cho tải ZIP có thanh tiến trình (fetch không báo tiến độ upload)
import axios from 'axios';

window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
