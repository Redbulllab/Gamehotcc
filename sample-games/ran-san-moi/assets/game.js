// Game mẫu "Rắn săn mồi" – canvas thuần, tích hợp WG SDK.
// Xem docs/SDK.md để biết chi tiết từng hàm.
(() => {
    const VERSION = 'v3';
    const CELLS = 20;

    const canvas = document.getElementById('board');
    const ctx = canvas.getContext('2d');
    const scoreEl = document.getElementById('score');
    const bestEl = document.getElementById('best');
    const overlay = document.getElementById('overlay');
    const startBtn = document.getElementById('start');
    const reviveBtn = document.getElementById('revive');
    const userEl = document.getElementById('user');
    document.getElementById('ver').textContent = VERSION;

    let cell, snake, dir, nextDir, food, score, timer;
    let running = false;
    let paused = false;
    let revived = false; // mỗi ván chỉ hồi sinh 1 lần
    // Tiến trình lưu qua SDK (theo tài khoản, hoặc trên trình duyệt nếu là khách)
    let progress = { best: 0, games: 0 };

    // ------------------------------------------------------------ WG SDK
    const sdkReady = WG.init({ debug: true }).then(async ({ user }) => {
        userEl.textContent = user ? `👤 ${user.name} · Lv ${user.level}` : '👤 Khách';
        progress = { ...progress, ...(await WG.loadProgress()) };
        showBest();
    });

    // Website yêu cầu tạm dừng (chuyển tab, đang chiếu quảng cáo)
    WG.on('pause', () => { paused = true; });
    WG.on('resume', () => { paused = false; });

    function showBest() {
        bestEl.textContent = progress.best ? `Kỷ lục: ${progress.best}` : '';
    }

    // ------------------------------------------------------------ Game
    function resize() {
        const size = Math.min(window.innerWidth, window.innerHeight - 40);
        cell = Math.floor(size / CELLS);
        canvas.width = canvas.height = cell * CELLS;
        canvas.style.marginTop = `${Math.max(36, (window.innerHeight - canvas.height) / 2)}px`;
        draw();
    }

    function placeFood() {
        do {
            food = { x: Math.floor(Math.random() * CELLS), y: Math.floor(Math.random() * CELLS) };
        } while (snake.some((s) => s.x === food.x && s.y === food.y));
    }

    async function start() {
        await sdkReady;
        // Quảng cáo xen giữa trước ván mới (website tự quyết định có hiện hay không)
        if (progress.games > 0) await WG.requestAd();

        score = 0;
        scoreEl.textContent = '0';
        revived = false;
        resume();
    }

    /** Đặt rắn về giữa và chạy tiếp (dùng cho ván mới và hồi sinh) */
    function resume() {
        snake = [{ x: 10, y: 10 }, { x: 9, y: 10 }, { x: 8, y: 10 }];
        dir = nextDir = { x: 1, y: 0 };
        placeFood();
        overlay.classList.add('hidden');
        reviveBtn.classList.add('hidden');
        running = true;
        paused = false;
        clearInterval(timer);
        timer = setInterval(tick, 110);
        WG.gameplayStart(); // bắt đầu tính thời gian chơi
    }

    async function gameOver() {
        clearInterval(timer);
        running = false;
        WG.gameplayStop();

        progress.games += 1;
        if (score > progress.best) progress.best = score;
        showBest();

        overlay.querySelector('h1').textContent = `Thua rồi! ${score} điểm`;
        startBtn.textContent = 'Chơi lại';
        reviveBtn.classList.toggle('hidden', revived || score === 0);
        overlay.classList.remove('hidden');

        // Gửi điểm, mở thành tích, lưu tiến trình – song song, không chặn giao diện
        const tasks = [
            WG.submitScore(score, { length: snake.length }),
            WG.unlockAchievement('first_play'),
            WG.saveProgress(progress),
        ];
        if (score >= 100) tasks.push(WG.unlockAchievement('pro'));
        if (score >= 300) tasks.push(WG.unlockAchievement('secret'));
        const results = await Promise.allSettled(tasks);
        results.filter((r) => r.status === 'rejected').forEach((r) => console.warn('[snake] SDK lỗi', r.reason));
    }

    function tick() {
        if (paused) return;
        dir = nextDir;
        const head = { x: snake[0].x + dir.x, y: snake[0].y + dir.y };
        const hitWall = head.x < 0 || head.y < 0 || head.x >= CELLS || head.y >= CELLS;
        if (hitWall || snake.some((s) => s.x === head.x && s.y === head.y)) {
            gameOver();
            return;
        }
        snake.unshift(head);
        if (head.x === food.x && head.y === food.y) {
            score += 10;
            scoreEl.textContent = String(score);
            placeFood();
        } else {
            snake.pop();
        }
        draw();
    }

    function draw() {
        if (!snake) return;
        ctx.fillStyle = '#111833';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.fillStyle = '#f43f5e';
        ctx.fillRect(food.x * cell + 2, food.y * cell + 2, cell - 4, cell - 4);
        snake.forEach((s, i) => {
            ctx.fillStyle = i === 0 ? '#a3e635' : '#4ade80';
            ctx.fillRect(s.x * cell + 1, s.y * cell + 1, cell - 2, cell - 2);
        });
        if (paused && running) {
            ctx.fillStyle = 'rgba(0,0,0,.5)';
            ctx.fillRect(0, 0, canvas.width, canvas.height);
        }
    }

    function turn(x, y) {
        if (!running || (x === -dir.x && y === -dir.y)) return; // không quay đầu 180°
        nextDir = { x, y };
    }

    const KEYS = {
        ArrowUp: [0, -1], KeyW: [0, -1], ArrowDown: [0, 1], KeyS: [0, 1],
        ArrowLeft: [-1, 0], KeyA: [-1, 0], ArrowRight: [1, 0], KeyD: [1, 0],
    };
    window.addEventListener('keydown', (e) => {
        if (KEYS[e.code]) {
            e.preventDefault();
            turn(...KEYS[e.code]);
        }
    });

    let touchStart = null;
    window.addEventListener('touchstart', (e) => { touchStart = e.touches[0]; }, { passive: true });
    window.addEventListener('touchend', (e) => {
        if (!touchStart) return;
        const t = e.changedTouches[0];
        const dx = t.clientX - touchStart.clientX;
        const dy = t.clientY - touchStart.clientY;
        if (Math.max(Math.abs(dx), Math.abs(dy)) > 24) {
            Math.abs(dx) > Math.abs(dy) ? turn(Math.sign(dx), 0) : turn(0, Math.sign(dy));
        }
        touchStart = null;
    });

    startBtn.addEventListener('click', start);

    // Quảng cáo có thưởng: CHỈ hồi sinh khi rewarded === true
    reviveBtn.addEventListener('click', async () => {
        reviveBtn.disabled = true;
        const { rewarded, reason } = await WG.requestRewardedAd({ label: `Hồi sinh và giữ ${score} điểm` });
        reviveBtn.disabled = false;
        if (rewarded) {
            revived = true;
            resume();
        } else if (reason === 'unavailable' || reason === 'disabled') {
            reviveBtn.textContent = 'Chưa có quảng cáo, thử lại sau';
        }
    });
    window.addEventListener('resize', resize);
    resize();
})();
