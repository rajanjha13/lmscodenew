'use strict';

const {
    app,
    BrowserWindow,
    session,
    globalShortcut,
    Menu,
    ipcMain,
    dialog,
    protocol,
    safeStorage,
    net,
} = require('electron');
const path = require('path');
const fs   = require('fs');
const http = require('http');
const crypto = require('crypto');

const cfg = require('./config');
const { OfflineVault } = require('./offline-vault');
const APP_PARTITION = 'persist:nexedu-student';
let vault = null;
let localStreamServer = null;
let localStreamPort = 0;
const localStreamSecret = crypto.randomBytes(24).toString('hex');

// Register custom encrypted offline video protocol before app is ready
protocol.registerSchemesAsPrivileged([
    {
        scheme: 'nexedu-offline',
        privileges: {
            standard: true,
            secure: true,
            supportFetchAPI: true,
            stream: true,
            corsEnabled: true,
        },
    },
]);

// Disable DirectComposition hardware video overlays so Windows setContentProtection never blanks YouTube/video to black, while keeping GPU compositing fast
app.commandLine.appendSwitch('disable-direct-composition-video-overlays');
// Let Chromium select the decoder. DirectComposition overlays stay disabled.
app.commandLine.appendSwitch('disable-features', 'HardwareMediaKeyHandling,DirectCompositionVideoOverlays,PictureInPicture,DocumentPictureInPictureAPI');

// Persist session cookies across app restarts so students stay logged in.
app.commandLine.appendSwitch('persist-session-cookies');

// ─── Prevent second instance ─────────────────────────────────────────────────
const gotLock = app.requestSingleInstanceLock();
if (!gotLock) {
    app.quit();
    process.exit(0);
}

// ─── State ────────────────────────────────────────────────────────────────────
let mainWindow   = null;
let splashWindow = null;
let examProctorActive = false;
let examProctorGraceUntil = 0;
let lastProctorVioAt = {};

function notifyExamProctorViolation(type, msg) {
    if (!examProctorActive || !mainWindow || mainWindow.isDestroyed()) return;
    if (Date.now() < examProctorGraceUntil) return;
    const now = Date.now();
    if (lastProctorVioAt[type] && (now - lastProctorVioAt[type] < 1800)) return;
    lastProctorVioAt[type] = now;
    try {
        mainWindow.webContents.send('exam:proctor-violation', { type, msg });
    } catch (_) {}
}

// ═════════════════════════════════════════════════════════════════════════════
//  SPLASH WINDOW
// ═════════════════════════════════════════════════════════════════════════════
function createSplash() {
    splashWindow = new BrowserWindow({
        width:           480,
        height:          300,
        resizable:       false,
        frame:           false,
        transparent:     true,
        alwaysOnTop:     true,
        skipTaskbar:     true,
        icon:            path.join(__dirname, 'Assets', 'icon.ico'),
        backgroundColor: '#00000000',
        webPreferences:  { nodeIntegration: false, contextIsolation: true },
    });

    splashWindow.setContentProtection(!cfg.ALLOW_SCREENSHOT_FOR_TESTING);
    splashWindow.setMenu(null);
    splashWindow.loadFile(path.join(__dirname, 'splash.html'));
}

// ═════════════════════════════════════════════════════════════════════════════
//  MAIN WINDOW
// ═════════════════════════════════════════════════════════════════════════════
function createMainWindow() {
    const iconPath = path.join(__dirname, 'assets', 'icon.ico');

    const winOptions = {
        width:           1366,
        height:          768,
        minWidth:        cfg.MIN_WIDTH,
        minHeight:       cfg.MIN_HEIGHT,
        title:           cfg.APP_TITLE,
        backgroundColor: cfg.BACKGROUND_COLOR,
        show:            false,   // shown after splash
        autoHideMenuBar: true,
        webPreferences: {
            preload:                    path.join(__dirname, 'preload.js'),
            partition:                  APP_PARTITION,
            nodeIntegration:            false,
            contextIsolation:           true,
            devTools:                   false,        // no DevTools in production
            webSecurity:                true,
            allowRunningInsecureContent:false,
            plugins:                    true,         // required for video/audio
            autoplayPolicy:            'no-user-gesture-required',
            spellcheck:                 false,
        },
    };

    // Add icon only if file exists (graceful fallback to Electron default)
    if (fs.existsSync(iconPath)) {
        winOptions.icon = iconPath;
    }

    mainWindow = new BrowserWindow(winOptions);

    // ── ANTI-SCREEN-CAPTURE (Windows: WDA_EXCLUDEFROMCAPTURE) ────────────────
    // This is the single most important security call.
    // The window will appear solid black in any screenshot tool, OBS,
    // Game Bar, ShareX, Windows Snipping Tool, and other recording software.
    mainWindow.setContentProtection(!cfg.ALLOW_SCREENSHOT_FOR_TESTING);

    // ── REMOVE ALL MENUS ──────────────────────────────────────────────────────
    mainWindow.setMenu(null);
    Menu.setApplicationMenu(null);

    // ── WINDOW EVENTS ─────────────────────────────────────────────────────────
    mainWindow.once('ready-to-show', () => {
        // Close splash and reveal main window
        if (splashWindow && !splashWindow.isDestroyed()) {
            splashWindow.close();
            splashWindow = null;
        }
        if (cfg.START_MAXIMIZED) {
            mainWindow.maximize();
        }
        mainWindow.show();
    });

    mainWindow.on('close', (e) => {
        if (examProctorActive) {
            e.preventDefault();
            notifyExamProctorViolation('CLOSE_ATTEMPT', 'Closing the exam window is blocked while a test is active.');
            if (mainWindow && !mainWindow.isDestroyed()) {
                if (mainWindow.isMinimized()) mainWindow.restore();
                mainWindow.setFullScreen(true);
                mainWindow.focus();
            }
        }
    });

    mainWindow.on('blur', () => {
        if (examProctorActive && mainWindow && !mainWindow.isDestroyed()) {
            notifyExamProctorViolation('WINDOW_SWITCH', 'Switched away from exam window (Alt+Tab / Focus Lost).');
        }
    });

    mainWindow.on('minimize', () => {
        if (examProctorActive && mainWindow && !mainWindow.isDestroyed()) {
            setTimeout(() => {
                if (examProctorActive && mainWindow && !mainWindow.isDestroyed()) {
                    mainWindow.restore();
                    mainWindow.setFullScreen(true);
                    mainWindow.focus();
                }
            }, 80);
            notifyExamProctorViolation('MINIMIZE_ATTEMPT', 'Minimizing the window is blocked during proctored exam.');
        }
    });

    mainWindow.on('leave-full-screen', () => {
        if (examProctorActive && Date.now() > examProctorGraceUntil && mainWindow && !mainWindow.isDestroyed()) {
            notifyExamProctorViolation('EXIT_FULLSCREEN', 'Exiting fullscreen is blocked during proctored exam.');
            setTimeout(() => {
                if (examProctorActive && mainWindow && !mainWindow.isDestroyed()) {
                    mainWindow.setFullScreen(true);
                }
            }, 80);
        }
    });

    mainWindow.on('closed', () => {
        examProctorActive = false;
        mainWindow = null;
    });

    // ── NAVIGATION GUARD ──────────────────────────────────────────────────────
    mainWindow.webContents.on('will-navigate', (event, url) => {
        if (!isAllowedUrl(url)) {
            event.preventDefault();
            // Silently block — do NOT open in external browser
        }
    });

    mainWindow.webContents.on('will-redirect', (event, url) => {
        if (!isAllowedUrl(url)) {
            event.preventDefault();
        }
    });

    // Electron 28+ new-window handler
    mainWindow.webContents.setWindowOpenHandler(({ url }) => {
        if (/youtube(?:-nocookie)?\.com|youtu\.be|vimeo\.com/i.test(url)) {
            return { action: 'deny' };
        }
        if (isAllowedUrl(url)) {
            // Allow Jitsi meet popups to open inside the app
            return {
                action: 'allow',
                overrideBrowserWindowOptions: {
                    autoHideMenuBar: true,
                    webPreferences: {
                        preload:          path.join(__dirname, 'preload.js'),
                        partition:        APP_PARTITION,
                        nodeIntegration:  false,
                        contextIsolation: true,
                        devTools:         false,
                    },
                },
            };
        }
        // Block ALL external navigation
        return { action: 'deny' };
    });

    // ── BLOCK CONTEXT MENU (right-click) ──────────────────────────────────────
    mainWindow.webContents.on('context-menu', (event) => {
        event.preventDefault();
    });

    // ── BLOCK DEVTOOLS ────────────────────────────────────────────────────────
    mainWindow.webContents.on('devtools-opened', () => {
        mainWindow.webContents.closeDevTools();
    });

    // ── BLOCK keyboard shortcuts IN RENDERER ─────────────────────────────────
    // before-input-event fires before the renderer JS sees the keypress.
    mainWindow.webContents.on('before-input-event', (event, input) => {
        const k = input.key.toLowerCase();

        // DevTools shortcuts
        if (k === 'f12') { event.preventDefault(); return; }
        if (input.control && input.shift && ['i','j','c'].includes(k)) {
            event.preventDefault(); return;
        }

        // Exam Proctor Mode locks down escape, fullscreen toggle, clipboard & navigation keys
        if (examProctorActive) {
            if (k === 'escape' || k === 'f11' || k === 'f5' || k === 'printscreen') {
                event.preventDefault();
                if (k === 'printscreen') notifyExamProctorViolation('SCREENSHOT_KEY', 'PrintScreen is blocked during exam.');
                return;
            }
            if (input.alt && (k === 'tab' || k === 'f4' || k === 'escape')) {
                event.preventDefault();
                notifyExamProctorViolation('SHORTCUT_BLOCKED', 'System shortcut blocked during proctored exam.');
                return;
            }
            if (input.meta) {
                event.preventDefault();
                return;
            }
            if (input.control && ['c', 'v', 'x', 'w', 'r', 'n', 't'].includes(k)) {
                event.preventDefault();
                return;
            }
        }

        // PrintScreen / Snapshot shortcuts (allowed while ALLOW_SCREENSHOT_FOR_TESTING is true)
        if (!cfg.ALLOW_SCREENSHOT_FOR_TESTING) {
            if (k === 'printscreen') { event.preventDefault(); return; }
            if (input.meta  && k === 'printscreen') { event.preventDefault(); return; }
            if (input.alt   && k === 'printscreen') { event.preventDefault(); return; }
        }

        // View source / save / print
        if (input.control && k === 'u') { event.preventDefault(); return; } // view-source
        if (input.control && k === 's') { event.preventDefault(); return; } // save page
        if (input.control && k === 'p') { event.preventDefault(); return; } // print

        // Reload shortcuts – allow Ctrl+R for normal use, but block hard reset
        if (input.control && input.shift && k === 'r') { event.preventDefault(); return; }
    });

    // ── CERTIFICATE ERRORS ────────────────────────────────────────────────────
    // Hard-fail on SSL errors – do not allow bypassing
    mainWindow.webContents.on('certificate-error', (event, url, error, cert, callback) => {
        // Reject invalid certificates
        callback(false);
    });

    // ── PERMISSION HANDLER ────────────────────────────────────────────────────
    session.defaultSession.setPermissionRequestHandler((webContents, permission, callback) => {
        const allowed = ['media', 'notifications', 'fullscreen', 'clipboard-read'];
        callback(allowed.includes(permission));
    });

    // ── LOAD THE LMS ──────────────────────────────────────────────────────────
    mainWindow.webContents.on('did-navigate', (_, navUrl) => {
        if (!vault) return;
        if (/\/logout(\?|$|#)/i.test(navUrl)) {
            vault.clearAll();
        } else if (/\/student\/(dashboard|video-lecture|homework)/i.test(navUrl)) {
            vault.refreshAllLeases();
        }
    });

    const loadAppShell = () => {
        if (localStreamPort > 0) {
            mainWindow.loadURL(`http://127.0.0.1:${localStreamPort}/app.html`);
        } else {
            mainWindow.loadFile(path.join(__dirname, 'app.html'));
        }
    };

    mainWindow.webContents.on('did-fail-load', (_, errorCode, __, validatedURL, isMainFrame) => {
        if (!isMainFrame || errorCode === -3) return; // ignore subframe or intentional abort
        if (validatedURL && validatedURL.startsWith('http') && !validatedURL.startsWith('http://127.0.0.1:')) {
            loadAppShell();
        }
    });

    loadAppShell();
}

// ─── URL whitelist check ──────────────────────────────────────────────────────
function isAllowedUrl(url) {
    try {
        const { hostname, protocol } = new URL(url);
        // Allow local file:// (splash), 127.0.0.1 app shell, about:blank, and encrypted offline vault
        if (protocol === 'file:' || protocol === 'about:' || protocol === 'nexedu-offline:' || hostname === '127.0.0.1') return true;
        return cfg.ALLOWED_HOSTS.some(
            (host) => hostname === host || hostname.endsWith('.' + host)
        );
    } catch (_) {
        return false;
    }
}

// ═════════════════════════════════════════════════════════════════════════════
//  APP LIFECYCLE
// ═════════════════════════════════════════════════════════════════════════════
// Keep the version marker separate from student-cache.json (login and progress).
// Never clear cookies, site storage, saved credentials or offline_lectures here.
async function refreshBrowserCaches(userData, version, sessions) {
    const marker = path.join(userData, 'browser-cache-version.txt');
    try {
        const previous = await fs.promises.readFile(marker, 'utf8').catch(err => {
            if (err.code !== 'ENOENT') throw err;
            return '';
        });
        if (previous.trim() === version) return;

        await Promise.all(sessions.map(async ses => {
            await ses.clearCache();
            await ses.clearCodeCaches({ urls: [] });
        }));
        await fs.promises.writeFile(marker, version, 'utf8');
    } catch (err) {
        // Keep the app usable offline and retry on the next launch.
        console.warn('Browser cache refresh failed:', err.message);
    }
}

app.whenReady().then(async () => {
    const appSession = session.fromPartition(APP_PARTITION);
    vault = new OfflineVault(app.getPath('userData'));

    // Register encrypted offline video stream handler
    appSession.protocol.handle('nexedu-offline', (req) => vault.handleProtocolRequest(req));

    // Start local 127.0.0.1 HTTP/1.1 server for app shell (required by YouTube/Plyr iframe_api) & native <video> seeking
    const staticMime = {
        '.html': 'text/html; charset=utf-8',
        '.js': 'application/javascript; charset=utf-8',
        '.css': 'text/css; charset=utf-8',
        '.json': 'application/json; charset=utf-8',
        '.png': 'image/png',
        '.jpg': 'image/jpeg',
        '.jpeg': 'image/jpeg',
        '.svg': 'image/svg+xml',
        '.ico': 'image/x-icon',
        '.woff2': 'font/woff2',
    };
    localStreamServer = http.createServer((req, res) => {
        const reqPath = (req.url || '/').split('?')[0];
        if (reqPath.startsWith('/' + localStreamSecret + '/')) {
            if (!vault) { res.writeHead(503); res.end(); return; }
            vault.handleHttpRequest(req, res, localStreamSecret);
            return;
        }
        const safeRel = path.normalize(decodeURIComponent(reqPath)).replace(/^([/\\])+/, '');
        if (!safeRel || safeRel.includes('..')) { res.writeHead(404); res.end(); return; }
        const fullPath = path.join(__dirname, safeRel);
        if (!fullPath.startsWith(__dirname) || !fs.existsSync(fullPath) || fs.statSync(fullPath).isDirectory()) {
            res.writeHead(404); res.end(); return; }
        const ext = path.extname(fullPath).toLowerCase();
        res.writeHead(200, { 'Content-Type': staticMime[ext] || 'application/octet-stream', 'Cache-Control': 'no-cache' });
        fs.createReadStream(fullPath).pipe(res);
    });
    localStreamServer.listen(0, '127.0.0.1', () => {
        const addr = localStreamServer.address();
        localStreamPort = addr && typeof addr === 'object' ? addr.port : 0;
    });

    // IPC handlers for encrypted offline vault
    ipcMain.handle('offline:list', () => vault.listDownloaded());
    ipcMain.handle('offline:active-downloads', () => Object.fromEntries(vault.activeDownloads));
    ipcMain.handle('offline:lease-status', () => vault.getLeaseStatus());
    ipcMain.handle('offline:is-allowed', (_, videoId) => vault.isPlayAllowed(videoId));
    ipcMain.handle('offline:get-stream-url', (_, videoId, kind) => {
        const safe = vault.sanitizeId(videoId);
        if (!vault.isPlayAllowed(safe)) return '';
        const k = kind === 'material' ? 'material' : 'lecture';
        if (localStreamPort > 0) {
            return `http://127.0.0.1:${localStreamPort}/${localStreamSecret}/${k}/${encodeURIComponent(safe)}`;
        }
        return `nexedu-offline://${k}/${encodeURIComponent(safe)}`;
    });
    ipcMain.handle('offline:delete', (_, videoId) => vault.deleteLecture(videoId));
    ipcMain.handle('offline:clear', () => { vault.clearAll(); return true; });
    ipcMain.handle('offline:try-online', () => {
        if (mainWindow && !mainWindow.isDestroyed()) {
            if (localStreamPort > 0) mainWindow.loadURL(`http://127.0.0.1:${localStreamPort}/app.html`);
            else mainWindow.loadFile(path.join(__dirname, 'app.html'));
        }
        return true;
    });

    // ── OFFLINE-FIRST LOCAL CACHE & API BRIDGE ───────────────────────────────
    const cacheFilePath = path.join(app.getPath('userData'), 'student-cache.json');
    const readCacheFile = () => {
        try {
            if (!fs.existsSync(cacheFilePath)) return {};
            return JSON.parse(fs.readFileSync(cacheFilePath, 'utf8') || '{}') || {};
        } catch (_) {
            return {};
        }
    };
    const writeCacheFile = (obj) => {
        try {
            fs.writeFileSync(cacheFilePath, JSON.stringify(obj), 'utf8');
            return true;
        } catch (_) {
            return false;
        }
    };
    ipcMain.handle('cache:get', (_, key) => {
        const all = readCacheFile();
        return key ? (all[key] ?? null) : all;
    });
    ipcMain.handle('cache:set', (_, key, value) => {
        const all = readCacheFile();
        if (key) {
            all[key] = value;
            return writeCacheFile(all);
        }
        return false;
    });
    ipcMain.handle('cache:clear', () => {
        try {
            if (fs.existsSync(cacheFilePath)) fs.unlinkSync(cacheFilePath);
        } catch (_) {}
        return true;
    });
    ipcMain.handle('app:get-config', () => ({
        baseUrl: cfg.BASE_URL,
        appTitle: cfg.APP_TITLE,
        appSubtitle: cfg.APP_SUBTITLE || 'Secure Learning Platform',
        primaryColor: cfg.PRIMARY_COLOR || '#1e3a8a',
        accentColor: cfg.ACCENT_COLOR || '#2563eb',
        themeColor: cfg.THEME_COLOR || '#1a73e8',
    }));

    ipcMain.handle('api:get', async (_, relPath) => {
        const cleanEp = String(relPath || '').replace(/^\/+/, '');
        const url = `${cfg.BASE_URL.replace(/\/+$/, '')}/${cleanEp}`;
        try {
            const resp = await net.fetch(url, {
                method: 'GET',
                headers: { 'X-NexEdu-Client': 'electron', 'Accept': 'application/json' },
            });
            const text = await resp.text();
            try {
                return JSON.parse(text);
            } catch (_) {
                return { ok: false, raw: text.slice(0, 200) };
            }
        } catch (err) {
            return { ok: false, offline: true, msg: (err && err.message) || 'Network unavailable' };
        }
    });

    // Persistent device ID + DPAPI-encrypted saved login credentials (kept across logouts)
    const deviceIdPath = path.join(app.getPath('userData'), 'device-id.dat');
    const savedAuthPath = path.join(app.getPath('userData'), 'saved-auth.dat');
    ipcMain.handle('auth:get-device-id', () => {
        try {
            if (fs.existsSync(deviceIdPath)) {
                const existing = fs.readFileSync(deviceIdPath, 'utf8').trim();
                if (existing) return existing;
            }
            const id = 'win_' + crypto.randomBytes(16).toString('hex');
            fs.writeFileSync(deviceIdPath, id, 'utf8');
            return id;
        } catch (_) {
            return 'win_' + crypto.randomBytes(16).toString('hex');
        }
    });
    ipcMain.handle('auth:get-saved', () => {
        try {
            if (!fs.existsSync(savedAuthPath)) return null;
            const raw = fs.readFileSync(savedAuthPath, 'utf8').trim();
            let json = '';
            if (raw.startsWith('dpapi:') && safeStorage && safeStorage.isEncryptionAvailable()) {
                json = safeStorage.decryptString(Buffer.from(raw.slice(6), 'base64'));
            } else if (raw.startsWith('raw:')) {
                json = Buffer.from(raw.slice(4), 'base64').toString('utf8');
            }
            const parsed = json ? JSON.parse(json) : null;
            if (parsed && parsed.username) return parsed;
        } catch (_) {}
        return null;
    });
    ipcMain.handle('auth:save', (_, username, password) => {
        try {
            const payload = JSON.stringify({ username: String(username || ''), password: String(password || '') });
            if (safeStorage && safeStorage.isEncryptionAvailable()) {
                const enc = safeStorage.encryptString(payload).toString('base64');
                fs.writeFileSync(savedAuthPath, `dpapi:${enc}`, 'utf8');
            } else {
                fs.writeFileSync(savedAuthPath, `raw:${Buffer.from(payload, 'utf8').toString('base64')}`, 'utf8');
            }
            return true;
        } catch (_) {
            return false;
        }
    });
    ipcMain.handle('auth:clear', () => {
        try {
            if (fs.existsSync(savedAuthPath)) fs.unlinkSync(savedAuthPath);
        } catch (_) {}
        return true;
    });
    ipcMain.handle('app:open-live-window', (_, targetUrl) => {
        if (!targetUrl || !isAllowedUrl(targetUrl)) return false;
        const liveWin = new BrowserWindow({
            width: 1180,
            height: 760,
            autoHideMenuBar: true,
            icon: path.join(__dirname, 'Assets', 'icon.ico'),
            title: cfg.APP_TITLE + ' — Live Class',
            webPreferences: {
                partition: APP_PARTITION,
                nodeIntegration: false,
                contextIsolation: true,
                devTools: false,
            },
        });
        liveWin.setContentProtection(!cfg.ALLOW_SCREENSHOT_FOR_TESTING);
        liveWin.setMenu(null);
        liveWin.loadURL(targetUrl);
        return true;
    });
    ipcMain.handle('api:post', async (_, endpoint, params) => {
        const cleanEp = String(endpoint || '').replace(/^\/+/, '');
        const url = `${cfg.BASE_URL}/api/android/${cleanEp}`;
        try {
            const body = new URLSearchParams();
            if (params && typeof params === 'object') {
                for (const [k, v] of Object.entries(params)) {
                    if (v !== undefined && v !== null) body.append(k, String(v));
                }
            }
            const resp = await net.fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    'X-NexEdu-Client': 'electron',
                },
                body: body.toString(),
            });
            const text = await resp.text();
            try {
                return JSON.parse(text);
            } catch (_) {
                return { status: 'false', msg: 'Invalid server response', raw: text.slice(0, 300) };
            }
        } catch (err) {
            return { status: 'false', offline: true, msg: (err && err.message) ? err.message : 'Network unavailable' };
        }
    });

    ipcMain.handle('api:post-multipart', async (_, endpoint, fields, fileSpec) => {
        const MAX_BYTES = 100 * 1024 * 1024; // 100 MB ceiling
        const cleanEp = String(endpoint || '').replace(/^\/+/, '');
        const url = `${cfg.BASE_URL}/api/android/${cleanEp}`;
        try {
            const fd = new FormData();
            if (fields && typeof fields === 'object') {
                for (const [k, v] of Object.entries(fields)) {
                    if (v !== undefined && v !== null) fd.append(k, String(v));
                }
            }
            if (fileSpec && fileSpec.bytes) {
                const buf = Buffer.from(fileSpec.bytes);
                if (buf.length > MAX_BYTES) {
                    return { status: 'false', msg: 'Compressed file exceeds 100 MB maximum limit.' };
                }
                const blob = new Blob([buf], { type: fileSpec.mime || 'application/octet-stream' });
                fd.append('attachment', blob, fileSpec.name || 'attachment');
            }
            const resp = await net.fetch(url, {
                method: 'POST',
                headers: {
                    'X-NexEdu-Client': 'electron',
                },
                body: fd,
            });
            const text = await resp.text();
            try {
                return JSON.parse(text);
            } catch (_) {
                return { status: 'false', msg: 'Invalid server response', raw: text.slice(0, 300) };
            }
        } catch (err) {
            return { status: 'false', offline: true, msg: (err && err.message) ? err.message : 'Network unavailable' };
        }
    });
    ipcMain.handle('offline:download', async (event, payload) => {
        return await vault.downloadLecture(payload, appSession, (vid, pct, downloadedBytes) => {
            if (!event.sender.isDestroyed()) {
                event.sender.send('offline:progress', { videoId: vid, percent: pct, downloadedBytes: downloadedBytes || 0 });
            }
        });
    });
    ipcMain.handle('offline:download-and-play', async (event, payload) => {
        const safe = vault.sanitizeId(payload && payload.videoId);
        const buildUrl = () => (localStreamPort > 0)
            ? `http://127.0.0.1:${localStreamPort}/${localStreamSecret}/lecture/${encodeURIComponent(safe)}`
            : `nexedu-offline://lecture/${encodeURIComponent(safe)}`;

        if (vault.isDownloaded(safe) && vault.isPlayAllowed(safe)) {
            return { ready: true, url: buildUrl(), alreadySaved: true };
        }
        if (vault.progressiveState.has(safe)) {
            return { ready: true, url: buildUrl(), alreadySaved: false };
        }
        return await new Promise((resolve, reject) => {
            let settled = false;
            vault.downloadLecture(
                payload,
                appSession,
                (vid, pct, downloadedBytes) => {
                    if (!event.sender.isDestroyed()) {
                        event.sender.send('offline:progress', { videoId: vid, percent: pct, downloadedBytes: downloadedBytes || 0 });
                    }
                },
                () => {
                    if (!settled) {
                        settled = true;
                        resolve({ ready: true, url: buildUrl(), alreadySaved: false });
                    }
                }
            ).then(() => {
                if (!settled) {
                    settled = true;
                    resolve({ ready: true, url: buildUrl(), alreadySaved: false });
                }
            }).catch((err) => {
                if (!settled) {
                    settled = true;
                    reject(err);
                }
            });
        });
    });

    // ── Block PrintScreen at OS level (unless testing) ────────────────────────
    if (!cfg.ALLOW_SCREENSHOT_FOR_TESTING) {
        try { globalShortcut.register('PrintScreen', () => {}); } catch (_) {}
        try { globalShortcut.register('Alt+PrintScreen', () => {}); } catch (_) {}
    }

    ipcMain.handle('exam:proctor-start', async (_, opts) => {
        examProctorActive = true;
        examProctorGraceUntil = Date.now() + 1600;
        lastProctorVioAt = {};
        if (mainWindow && !mainWindow.isDestroyed()) {
            try { mainWindow.setContentProtection(true); } catch (_) {}
            try { if (mainWindow.isMinimized()) mainWindow.restore(); } catch (_) {}
            try { mainWindow.setFullScreen(true); } catch (_) {}
            try { mainWindow.setAlwaysOnTop(true, 'screen-saver'); } catch (_) {}
            try { mainWindow.focus(); } catch (_) {}
        }
        try { globalShortcut.register('PrintScreen', () => notifyExamProctorViolation('SCREENSHOT_KEY', 'PrintScreen blocked during exam.')); } catch (_) {}
        try { globalShortcut.register('Alt+PrintScreen', () => notifyExamProctorViolation('SCREENSHOT_KEY', 'PrintScreen blocked during exam.')); } catch (_) {}
        return { ok: true, lockScreen: !!(opts && opts.strict !== false) };
    });

    ipcMain.handle('exam:proctor-stop', async () => {
        examProctorActive = false;
        lastProctorVioAt = {};
        if (mainWindow && !mainWindow.isDestroyed()) {
            try { mainWindow.setContentProtection(!cfg.ALLOW_SCREENSHOT_FOR_TESTING); } catch (_) {}
            try { mainWindow.setAlwaysOnTop(false); } catch (_) {}
            try {
                if (mainWindow.isFullScreen()) mainWindow.setFullScreen(false);
                if (cfg.START_MAXIMIZED) mainWindow.maximize();
            } catch (_) {}
        }
        if (cfg.ALLOW_SCREENSHOT_FOR_TESTING) {
            try { globalShortcut.unregister('PrintScreen'); } catch (_) {}
            try { globalShortcut.unregister('Alt+PrintScreen'); } catch (_) {}
        }
        return { ok: true };
    });

    // Keep the legacy LMS header local to LMS requests. Media hosts use the engine default.
    const chromeUA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) '
        + 'AppleWebKit/537.36 (KHTML, like Gecko) '
        + 'Chrome/124.0.0.0 Safari/537.36';

    const lmsBaseHost = (() => {
        try { return new URL(cfg.BASE_URL).hostname.toLowerCase(); } catch (_) { return ''; }
    })();
    const lmsRootHost = lmsBaseHost.split('.').slice(-2).join('.');
    const isConfiguredLmsHost = (hostname) => {
        const h = String(hostname || '').toLowerCase();
        if (!h) return false;
        if (lmsBaseHost && (h === lmsBaseHost || h.endsWith('.' + lmsBaseHost))) return true;
        if (lmsRootHost && lmsRootHost.includes('.') && (h === lmsRootHost || h.endsWith('.' + lmsRootHost))) return true;
        return false;
    };

    const attachSessionHooks = (ses) => {
        ses.setPermissionRequestHandler((webContents, permission, callback) => {
            const allowed = ['media', 'notifications', 'fullscreen', 'clipboard-read'];
            callback(allowed.includes(permission));
        });

        ses.webRequest.onHeadersReceived((details, callback) => {
            try {
                const u = new URL(details.url);
                if (isConfiguredLmsHost(u.hostname)) {
                    callback({
                        responseHeaders: {
                            ...details.responseHeaders,
                            'X-Frame-Options':        ['SAMEORIGIN'],
                            'X-Content-Type-Options': ['nosniff'],
                        },
                    });
                    return;
                }
            } catch (_) {}
            callback({});
        });

        ses.webRequest.onBeforeSendHeaders((details, callback) => {
            try {
                const u = new URL(details.url);
                if (isConfiguredLmsHost(u.hostname)) {
                    details.requestHeaders['User-Agent'] = chromeUA;
                    details.requestHeaders['X-NexEdu-Client'] = 'electron';
                } else if (/(^|\.)(youtube\.com|youtube-nocookie\.com)$/i.test(u.hostname)) {
                    delete details.requestHeaders['X-NexEdu-Client'];
                    if (!details.requestHeaders['Referer'] || /^(file:|http:\/\/127\.0\.0\.1)/i.test(details.requestHeaders['Referer'])) {
                        details.requestHeaders['Referer'] = cfg.BASE_URL + '/';
                    }
                }
            } catch (_) {}
            callback({ requestHeaders: details.requestHeaders });
        });
    };

    attachSessionHooks(session.defaultSession);
    attachSessionHooks(appSession);

    createSplash();

    // Render the splash while refreshing both Chromium sessions.
    await Promise.all([
        new Promise(resolve => setTimeout(resolve, 800)),
        refreshBrowserCaches(app.getPath('userData'), app.getVersion(), [session.defaultSession, appSession]),
    ]);
    createMainWindow();

    app.on('second-instance', () => {
        // If user opens a second copy, focus existing window
        if (mainWindow) {
            if (mainWindow.isMinimized()) mainWindow.restore();
            mainWindow.focus();
        }
    });

    app.on('activate', () => {
        if (BrowserWindow.getAllWindows().length === 0) {
            createSplash();
            setTimeout(createMainWindow, 800);
        }
    });
});

app.on('will-quit', () => {
    globalShortcut.unregisterAll();
});

app.on('window-all-closed', () => {
    if (process.platform !== 'darwin') app.quit();
});

// ── Apply content protection to any child windows created (e.g. Jitsi) ───────
app.on('browser-window-created', (_, win) => {
    win.setContentProtection(!cfg.ALLOW_SCREENSHOT_FOR_TESTING);
    win.setMenu(null);

    win.webContents.on('context-menu', (event) => event.preventDefault());
    win.webContents.on('devtools-opened', () => win.webContents.closeDevTools());

    // Enforce Picture-in-Picture lock inside every page/window so videos cannot pop out of setContentProtection
    win.webContents.on('dom-ready', () => {
        win.webContents.executeJavaScript(`
            (function() {
                if (window.__nexeduPipLocked) return;
                window.__nexeduPipLocked = true;
                try {
                    Object.defineProperty(document, 'pictureInPictureEnabled', { get: () => false, configurable: false });
                } catch (_) {}
                try {
                    Object.defineProperty(HTMLVideoElement.prototype, 'requestPictureInPicture', {
                        value: () => Promise.reject(new DOMException('Picture-in-Picture is disabled.', 'NotAllowedError')),
                        configurable: false
                    });
                } catch (_) {}
                try {
                    document.addEventListener('enterpictureinpicture', function(e) {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        try { if (document.pictureInPictureElement) document.exitPictureInPicture(); } catch (_) {}
                    }, true);
                } catch (_) {}
                function lockVideos(root) {
                    const vids = (root || document).querySelectorAll ? (root || document).querySelectorAll('video') : [];
                    vids.forEach((v) => {
                        v.disablePictureInPicture = true;
                        v.disableRemotePlayback = true;
                        v.setAttribute('disablePictureInPicture', '');
                        v.setAttribute('disableRemotePlayback', '');
                        v.setAttribute('controlsList', 'nodownload');
                    });
                }
                lockVideos(document);
                const mo = new MutationObserver(() => lockVideos(document));
                if (document.documentElement) {
                    mo.observe(document.documentElement, { childList: true, subtree: true });
                }
                if (!document.getElementById('__nexedu_pip_css__')) {
                    const st = document.createElement('style');
                    st.id = '__nexedu_pip_css__';
                    st.textContent = 'video::-webkit-media-controls-picture-in-picture-button, .plyr__control[data-plyr="pip"] { display: none !important; }';
                    (document.head || document.documentElement).appendChild(st);
                }
                window.addEventListener('nexedu-play-offline', function(ev) {
                    const d = (ev && ev.detail) || {};
                    if (d.url && typeof window.openVideoPopup === 'function') {
                        window.openVideoPopup(encodeURIComponent(d.url), d.title || 'Lecture', d.videoId || 0, 'video');
                    }
                });
            })();
        `).catch(() => {});
    });

    win.webContents.on('before-input-event', (event, input) => {
        const k = input.key.toLowerCase();
        if (k === 'f12') { event.preventDefault(); return; }
        if (k === 'printscreen') { event.preventDefault(); return; }
        if (input.control && input.shift && ['i','j','c'].includes(k)) {
            event.preventDefault();
        }
    });
});
