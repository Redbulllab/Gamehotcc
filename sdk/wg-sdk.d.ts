// Khai báo kiểu cho WG SDK v1 – copy file này vào dự án game TypeScript (Phaser/Three.js)

export interface WGUser {
    id: number;
    name: string;
    username: string;
    avatar: string;
    level: number;
    xp: number;
}

export interface WGInitResult {
    user: WGUser | null;
    locale: string;
    mode: 'host' | 'local';
}

export interface WGScoreResult {
    accepted: boolean;
    best: number | null;
    is_best: boolean;
    /** 'login_required' khi người chơi là khách */
    reason?: string;
}

export interface WGAchievementResult {
    unlocked: boolean;
    already: boolean;
    achievement?: { key: string; name: string; description: string | null; xp: number };
    reason?: string;
}

export type WGEvent = 'pause' | 'resume' | 'mute' | 'unmute';

export interface WGError extends Error {
    code: string;
    data?: unknown;
}

export interface WGSDK {
    readonly version: string;
    readonly mode: 'host' | 'local' | null;
    readonly user: WGUser | null;
    readonly locale: string;
    readonly isLoggedIn: boolean;

    init(options?: { debug?: boolean; timeout?: number }): Promise<WGInitResult>;
    gameplayStart(): Promise<void>;
    gameplayStop(): Promise<void>;
    submitScore(score: number, meta?: Record<string, unknown>): Promise<WGScoreResult>;
    unlockAchievement(key: string): Promise<WGAchievementResult>;
    hasAchievement(key: string): boolean;
    saveProgress(data: unknown, options?: { slot?: string }): Promise<{ revision: number | null }>;
    loadProgress<T = unknown>(options?: { slot?: string }): Promise<T | null>;
    requestAd(type?: 'interstitial'): Promise<{ shown: boolean; reason?: string }>;
    /** Chỉ trao thưởng khi rewarded === true. reason: 'declined' | 'dismissed' | 'unavailable' | 'disabled' */
    requestRewardedAd(options?: { label?: string }): Promise<{ rewarded: boolean; reason?: string }>;
    /** Vé vào server realtime (chơi online). Khách: ticket null, reason 'login_required'. */
    getMultiplayerTicket(): Promise<{ ticket: string | null; url: string | null; reason?: string }>;
    on(event: WGEvent, callback: (data?: unknown) => void): () => void;
}

declare global {
    interface Window {
        WG: WGSDK;
    }
    const WG: WGSDK;
}
