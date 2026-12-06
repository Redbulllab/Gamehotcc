/**
 * Video xem trước khi rê chuột vào thẻ game (trang chủ, danh mục, tìm kiếm…).
 * - Chỉ máy có chuột (điện thoại không có "hover"), bỏ qua khi bật "giảm chuyển động" hoặc tiết kiệm dữ liệu.
 * - Chỉ tải video khi rê chuột vào (preload="none" + gán src lúc cần) => không làm chậm trang.
 * - Chờ 150 ms trước khi phát để lướt chuột qua lưới game không bật hàng loạt video.
 */
export function initPreviewVideos() {
    const canHover = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!canHover || reduced || navigator.connection?.saveData) return;

    let active = null; // { card, video }
    let timer = null;

    const stop = () => {
        clearTimeout(timer);
        if (!active) return;
        const v = active.video;
        v.pause();
        v.style.opacity = '0';
        try {
            v.currentTime = 0;
        } catch (_) { /* chưa tải xong */ }
        active = null;
    };

    document.addEventListener('pointerover', (e) => {
        const card = e.target.closest?.('a');
        const video = card?.querySelector('video[data-preview-src]');
        if (!video || active?.card === card) return;
        stop();
        active = { card, video };
        timer = setTimeout(() => {
            if (!video.src) video.src = video.dataset.previewSrc;
            video.play().then(() => {
                if (active?.video === video) video.style.opacity = '1';
                else video.pause();
            }).catch(() => { /* trình duyệt chặn / lỗi tải: giữ ảnh bìa */ });
        }, 150);
    });

    document.addEventListener('pointerout', (e) => {
        if (active && !active.card.contains(e.relatedTarget)) stop();
    });
}
