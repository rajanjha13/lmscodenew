'use strict';

// ═══════════════════════════════════════════════════════════════════════════════
//  NEX EDU STUDENT APP - CONFIGURATION
//  Edit this file to match your server URL and branding before building.
// ═══════════════════════════════════════════════════════════════════════════════

module.exports = {

    // ── LMS SERVER URL ─────────────────────────────────────────────────────────
    // The base URL of your LMS (no trailing slash)
    BASE_URL: 'https://app.nexedu.org',

    // Where the student login page is located
    // In this LMS, the valid login route is /login (mapped in routes.php).
    STUDENT_LOGIN_URL: 'https://app.nexedu.org/login',

    // ── ALLOWED HOSTS ─────────────────────────────────────────────────────────
    // Navigation is blocked to any host NOT listed here.
    // Add Jitsi / Zoom hosts if you use those services.
    ALLOWED_HOSTS: [
        'app.nexedu.org',
        'nexedu.org',

        // YouTube + Google (required for embedded video playback)
        'youtube.com',
        'www.youtube.com',
        'youtu.be',
        'youtube-nocookie.com',
        'www.youtube-nocookie.com',
        'ytimg.com',
        'i.ytimg.com',
        'yt3.ggpht.com',
        'googleapis.com',
        'googlevideo.com',
        'accounts.google.com',   // Google sign-in if your LMS uses it
        'play.google.com',

        // Jitsi / LiveKit live class domains
        'easyconect.in',
        'meet.easyconect.in',
        'meet.jit.si',
        'live.classbackupapp.in',

        // Payment gateways you use (Razorpay, CCAvenue, etc.):
        // 'razorpay.com',
        // 'api.razorpay.com',
    ],

    // ── APP BRANDING & COLORS ─────────────────────────────────────────────────
    APP_TITLE:        'NEX EDU Student',
    APP_SUBTITLE:     'Secure Learning Platform',
    PRIMARY_COLOR:    '#1e3a8a',
    ACCENT_COLOR:     '#2563eb',
    BACKGROUND_COLOR: '#0a1628',   // dark blue – shown while page loads
    THEME_COLOR:      '#1a73e8',   // accent color used in splash

    // ── WINDOW SETTINGS ───────────────────────────────────────────────────────
    START_MAXIMIZED: true,
    MIN_WIDTH:       1024,
    MIN_HEIGHT:      600,

    // Production screenshot & screen-recording protection ON
    ALLOW_SCREENSHOT_FOR_TESTING: false,
};
