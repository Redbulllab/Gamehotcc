// Điểm vào cho bản build IIFE: gắn SDK vào window.WG
import sdk, { WGError } from './wg-sdk.js';

sdk.WGError = WGError;
window.WG = sdk;

export default sdk;
