'use strict';

const fs = require('fs');
const path = require('path');
const crypto = require('crypto');
const { safeStorage, net } = require('electron');

const OFFLINE_MAX_LEASE_MS = 3 * 24 * 60 * 60 * 1000; // Strict 3-day (72h) offline limit
const CHUNK_SIZE = 4 * 1024 * 1024; // 4 MB chunks matching Drive proxy

class OfflineVault {
    constructor(userDataDir) {
        this.vaultDir = path.join(userDataDir, 'offline_lectures');
        this.keyPath = path.join(this.vaultDir, 'vault.key');
        this.leasePath = path.join(this.vaultDir, 'lease.dat');
        this.activeDownloads = new Map();
        this.progressiveState = new Map();
        this.keyCache = new Map();
        if (!fs.existsSync(this.vaultDir)) {
            fs.mkdirSync(this.vaultDir, { recursive: true });
        }
    }

    sanitizeId(videoId) {
        return String(videoId || '').trim().replace(/[^a-zA-Z0-9_-]/g, '_');
    }

    encPath(safeId) {
        return path.join(this.vaultDir, `${safeId}.enc`);
    }

    tmpPath(safeId) {
        return path.join(this.vaultDir, `${safeId}.enc.tmp`);
    }

    metaPath(safeId) {
        return path.join(this.vaultDir, `${safeId}.meta.json`);
    }

    getMasterKey() {
        if (fs.existsSync(this.keyPath)) {
            const raw = fs.readFileSync(this.keyPath, 'utf8').trim();
            if (raw.startsWith('dpapi:')) {
                const buf = Buffer.from(raw.slice(6), 'base64');
                const hex = safeStorage.decryptString(buf);
                return Buffer.from(hex, 'hex');
            }
            if (raw.startsWith('raw:')) {
                return Buffer.from(raw.slice(4), 'hex');
            }
        }
        const key = crypto.randomBytes(32); // 256-bit AES key
        if (safeStorage && safeStorage.isEncryptionAvailable()) {
            const wrapped = safeStorage.encryptString(key.toString('hex')).toString('base64');
            fs.writeFileSync(this.keyPath, `dpapi:${wrapped}`, 'utf8');
        } else {
            fs.writeFileSync(this.keyPath, `raw:${key.toString('hex')}`, 'utf8');
        }
        return key;
    }

    /**
     * Authoritative 3-day online verification timestamp protected via Windows DPAPI.
     * Prevents users from tampering with plain JSON files to extend the 3-day window.
     */
    writeVerifiedLease(tsMs) {
        const payload = JSON.stringify({ lastVerifiedAt: Number(tsMs || Date.now()) });
        if (safeStorage && safeStorage.isEncryptionAvailable()) {
            const enc = safeStorage.encryptString(payload).toString('base64');
            fs.writeFileSync(this.leasePath, `dpapi:${enc}`, 'utf8');
        } else {
            fs.writeFileSync(this.leasePath, `raw:${Buffer.from(payload, 'utf8').toString('base64')}`, 'utf8');
        }
    }

    readVerifiedLeaseTs() {
        if (!fs.existsSync(this.leasePath)) return 0;
        try {
            const raw = fs.readFileSync(this.leasePath, 'utf8').trim();
            let jsonStr = '';
            if (raw.startsWith('dpapi:') && safeStorage && safeStorage.isEncryptionAvailable()) {
                jsonStr = safeStorage.decryptString(Buffer.from(raw.slice(6), 'base64'));
            } else if (raw.startsWith('raw:')) {
                jsonStr = Buffer.from(raw.slice(4), 'base64').toString('utf8');
            }
            const parsed = JSON.parse(jsonStr);
            return Number(parsed.lastVerifiedAt || 0);
        } catch (_) {
            return 0;
        }
    }

    getLeaseStatus() {
        const now = Date.now();
        const verifiedAt = this.readVerifiedLeaseTs();
        if (verifiedAt <= 0) {
            return { valid: false, lastVerifiedAt: 0, remainingMs: 0, reason: 'Online login required to activate offline access.' };
        }
        if (now + 300000 < verifiedAt) {
            return { valid: false, lastVerifiedAt: verifiedAt, remainingMs: 0, reason: 'Device clock mismatch detected. Please connect to the internet.' };
        }
        const elapsed = now - verifiedAt;
        if (elapsed > OFFLINE_MAX_LEASE_MS) {
            return { valid: false, lastVerifiedAt: verifiedAt, remainingMs: 0, reason: '3-day offline limit expired. Please connect to the internet to verify access.' };
        }
        return {
            valid: true,
            lastVerifiedAt: verifiedAt,
            remainingMs: OFFLINE_MAX_LEASE_MS - elapsed,
            reason: '',
        };
    }

    deriveVideoIv(safeId) {
        return crypto.createHash('sha256').update(`nexedu_ctr_${safeId}`).digest().subarray(0, 16);
    }

    wrapExternalKey(decKeyHex, decIvHex) {
        const payload = JSON.stringify({ decKey: String(decKeyHex), decIv: String(decIvHex) });
        if (safeStorage && safeStorage.isEncryptionAvailable()) {
            return 'dpapi:' + safeStorage.encryptString(payload).toString('base64');
        }
        return 'raw:' + Buffer.from(payload, 'utf8').toString('base64');
    }

    unwrapExternalKey(wrappedStr) {
        if (!wrappedStr || typeof wrappedStr !== 'string') return null;
        try {
            let json = '';
            if (wrappedStr.startsWith('dpapi:') && safeStorage && safeStorage.isEncryptionAvailable()) {
                json = safeStorage.decryptString(Buffer.from(wrappedStr.slice(6), 'base64'));
            } else if (wrappedStr.startsWith('raw:')) {
                json = Buffer.from(wrappedStr.slice(4), 'base64').toString('utf8');
            }
            const parsed = json ? JSON.parse(json) : null;
            if (parsed && /^[0-9a-f]{64}$/i.test(parsed.decKey || '') && /^[0-9a-f]{32}$/i.test(parsed.decIv || '')) {
                return {
                    key: Buffer.from(parsed.decKey, 'hex'),
                    baseIv: Buffer.from(parsed.decIv, 'hex'),
                };
            }
        } catch (_) {}
        return null;
    }

    resolveDecryptionKeys(safeId, progState) {
        if (progState && progState.decKeyBuf && progState.decIvBuf) {
            return { key: progState.decKeyBuf, baseIv: progState.decIvBuf };
        }
        if (this.keyCache.has(safeId)) {
            return this.keyCache.get(safeId);
        }
        const meta = this.readMeta(safeId);
        if (meta && meta.wrappedKey) {
            const unwrapped = this.unwrapExternalKey(meta.wrappedKey);
            if (unwrapped) {
                this.keyCache.set(safeId, unwrapped);
                return unwrapped;
            }
        }
        return { key: this.getMasterKey(), baseIv: this.deriveVideoIv(safeId) };
    }

    createCtrCipher(key, baseIv, byteOffset, encrypt) {
        const blockIndex = BigInt(Math.floor(byteOffset / 16));
        const intraSkip = byteOffset % 16;

        const baseBig = BigInt('0x' + baseIv.toString('hex'));
        const counterBig = baseBig + blockIndex;
        const hex = counterBig.toString(16).padStart(32, '0').slice(-32);
        const counterIv = Buffer.from(hex, 'hex');

        const cipher = encrypt
            ? crypto.createCipheriv('aes-256-ctr', key, counterIv)
            : crypto.createDecipheriv('aes-256-ctr', key, counterIv);

        if (intraSkip > 0) {
            cipher.update(Buffer.alloc(intraSkip));
        }
        return cipher;
    }

    readMeta(videoId) {
        const safeId = this.sanitizeId(videoId);
        if (!safeId) return null;
        const mp = this.metaPath(safeId);
        if (!fs.existsSync(mp)) return null;
        try {
            return JSON.parse(fs.readFileSync(mp, 'utf8'));
        } catch (_) {
            return null;
        }
    }

    isDownloaded(videoId) {
        const safeId = this.sanitizeId(videoId);
        if (!safeId) return false;
        const ep = this.encPath(safeId);
        const mp = this.metaPath(safeId);
        return fs.existsSync(ep) && fs.statSync(ep).size > 0 && fs.existsSync(mp);
    }

    isPlayAllowed(videoId) {
        const safeId = this.sanitizeId(videoId);
        if (this.progressiveState.has(safeId)) return true;
        if (!this.isDownloaded(videoId)) return false;
        const lease = this.getLeaseStatus();
        return lease.valid;
    }

    refreshAllLeases() {
        const now = Date.now();
        this.writeVerifiedLease(now);
        if (!fs.existsSync(this.vaultDir)) return;
        for (const f of fs.readdirSync(this.vaultDir)) {
            if (!f.endsWith('.meta.json')) continue;
            const full = path.join(this.vaultDir, f);
            try {
                const meta = JSON.parse(fs.readFileSync(full, 'utf8'));
                meta.lastVerifiedAt = now;
                fs.writeFileSync(full, JSON.stringify(meta), 'utf8');
            } catch (_) {}
        }
    }

    listDownloaded() {
        if (!fs.existsSync(this.vaultDir)) return [];
        const lease = this.getLeaseStatus();
        const items = [];
        for (const f of fs.readdirSync(this.vaultDir)) {
            if (!f.endsWith('.meta.json')) continue;
            try {
                const meta = JSON.parse(fs.readFileSync(path.join(this.vaultDir, f), 'utf8'));
                if (meta && meta.videoId && this.isDownloaded(meta.videoId)) {
                    meta.playAllowed = lease.valid;
                    meta.batchName = meta.batchName || 'General Batch';
                    meta.subjectName = meta.subjectName || 'General Subject';
                    meta.chapterName = meta.chapterName || 'General Chapter';
                    items.push(meta);
                }
            } catch (_) {}
        }
        items.sort((a, b) => Number(b.downloadedAt || 0) - Number(a.downloadedAt || 0));
        return items;
    }

    deleteLecture(videoId) {
        const safeId = this.sanitizeId(videoId);
        if (!safeId) return false;
        for (const p of [this.encPath(safeId), this.tmpPath(safeId), this.metaPath(safeId)]) {
            try {
                if (fs.existsSync(p)) fs.unlinkSync(p);
            } catch (_) {}
        }
        return true;
    }

    clearAll() {
        this.activeDownloads.clear();
        if (!fs.existsSync(this.vaultDir)) return;
        for (const f of fs.readdirSync(this.vaultDir)) {
            if (f === 'vault.key') continue;
            try {
                fs.unlinkSync(path.join(this.vaultDir, f));
            } catch (_) {}
        }
    }

    async downloadLecture({ videoId, title, batchName, subjectName, chapterName, streamUrl, streamHeaders, mimeType, encrypted, decKey, decIv }, partitionSession, onProgress, onFirstChunk) {
        const safeId = this.sanitizeId(videoId);
        if (!safeId || !streamUrl) {
            throw new Error('Invalid lecture stream URL.');
        }
        if (this.activeDownloads.has(safeId)) {
            throw new Error('Download already in progress.');
        }
        this.activeDownloads.set(safeId, 0);

        const isPreEncrypted = Boolean(encrypted && /^[0-9a-f]{64}$/i.test(decKey || '') && /^[0-9a-f]{32}$/i.test(decIv || ''));
        const decKeyBuf = isPreEncrypted ? Buffer.from(decKey, 'hex') : null;
        const decIvBuf = isPreEncrypted ? Buffer.from(decIv, 'hex') : null;
        if (isPreEncrypted) {
            this.keyCache.set(safeId, { key: decKeyBuf, baseIv: decIvBuf });
        }

        const isExternalDirect = /^https?:\/\/[^/]*(?:googleapis\.com|workers\.dev)\//i.test(streamUrl) || Boolean(streamHeaders && Object.keys(streamHeaders).length);
        const buildFetchOpts = (rangeVal) => {
            const hdrs = { 'Range': rangeVal };
            if (streamHeaders && typeof streamHeaders === 'object') {
                Object.assign(hdrs, streamHeaders);
            }
            if (!isExternalDirect) {
                hdrs['X-NexEdu-Client'] = 'electron';
            }
            const opts = { headers: hdrs };
            if (!isExternalDirect) {
                opts.session = partitionSession;
                opts.credentials = 'include';
            }
            return opts;
        };

        const tmp = this.tmpPath(safeId);
        const dest = this.encPath(safeId);
        const metaFile = this.metaPath(safeId);

        const progState = {
            tmpPath: tmp,
            streamUrl,
            buildFetchOpts,
            decKeyBuf,
            decIvBuf,
            downloaded: 0,
            totalBytes: -1,
            mimeType: mimeType || 'video/mp4',
            finished: false,
            error: null,
            waiters: [],
        };
        this.progressiveState.set(safeId, progState);
        const wakeWaiters = () => {
            while (progState.waiters.length) {
                const fn = progState.waiters.shift();
                try { fn(); } catch (_) {}
            }
        };
        let firstChunkSignaled = false;

        let fd = null;
        try {
            if (fs.existsSync(tmp)) fs.unlinkSync(tmp);
            const key = this.getMasterKey();
            const baseIv = this.deriveVideoIv(safeId);

            fd = fs.openSync(tmp, 'w');
            let downloaded = 0;
            let totalBytes = -1;
            let lastPct = -1;

            while (true) {
                const resp = await net.fetch(streamUrl, buildFetchOpts(`bytes=${downloaded}-`));

                if (!resp.ok && resp.status !== 206) {
                    throw new Error(`Server returned HTTP ${resp.status}`);
                }

                if (totalBytes < 0) {
                    const cr = resp.headers.get('content-range');
                    if (cr && cr.includes('/')) {
                        const totalStr = cr.split('/')[1].trim();
                        if (totalStr !== '*' && /^\d+$/.test(totalStr)) {
                            totalBytes = parseInt(totalStr, 10);
                        }
                    }
                    if (totalBytes < 0) {
                        const cl = resp.headers.get('content-length');
                        if (cl && /^\d+$/.test(cl.trim()) && resp.status === 200) {
                            totalBytes = parseInt(cl.trim(), 10);
                        }
                    }
                }

                if (resp.body && resp.body.getReader) {
                    const reader = resp.body.getReader();
                    const streamCipher = isPreEncrypted ? null : this.createCtrCipher(key, baseIv, downloaded, true);
                    let lastEmitAt = 0;
                    while (true) {
                        const { done, value } = await reader.read();
                        if (done) break;
                        const partBuf = Buffer.from(value);
                        if (partBuf.length === 0) continue;

                        const outPart = streamCipher ? streamCipher.update(partBuf) : partBuf;
                        fs.writeSync(fd, outPart, 0, outPart.length, downloaded);

                        downloaded += partBuf.length;
                        progState.downloaded = downloaded;
                        progState.totalBytes = totalBytes;
                        wakeWaiters();

                        if (!firstChunkSignaled && downloaded >= 512 * 1024 && totalBytes > 0) {
                            firstChunkSignaled = true;
                            if (onFirstChunk) {
                                try { onFirstChunk({ videoId, downloaded, totalBytes }); } catch (_) {}
                            }
                        }

                        const nowEmit = Date.now();
                        if (totalBytes > 0) {
                            const pct = Math.min(99, Math.floor((downloaded * 100) / totalBytes));
                            if (pct !== lastPct || (nowEmit - lastEmitAt) > 350) {
                                lastPct = pct;
                                lastEmitAt = nowEmit;
                                this.activeDownloads.set(safeId, pct);
                                if (onProgress) onProgress(videoId, pct, downloaded);
                            }
                        } else if ((nowEmit - lastEmitAt) > 350) {
                            lastEmitAt = nowEmit;
                            if (onProgress) onProgress(videoId, -1, downloaded);
                        }
                    }
                    wakeWaiters();
                    if (!firstChunkSignaled && downloaded > 0 && totalBytes > 0) {
                        firstChunkSignaled = true;
                        if (onFirstChunk) {
                            try { onFirstChunk({ videoId, downloaded, totalBytes }); } catch (_) {}
                        }
                    }
                } else {
                    const arrBuf = await resp.arrayBuffer();
                    const chunkBuf = Buffer.from(arrBuf);
                    if (chunkBuf.length === 0) break;

                    let encChunk = chunkBuf;
                    if (!isPreEncrypted) {
                        const cipher = this.createCtrCipher(key, baseIv, downloaded, true);
                        encChunk = Buffer.concat([cipher.update(chunkBuf), cipher.final()]);
                    }
                    fs.writeSync(fd, encChunk, 0, encChunk.length, downloaded);

                    downloaded += chunkBuf.length;
                    progState.downloaded = downloaded;
                    progState.totalBytes = totalBytes;
                    wakeWaiters();
                    if (!firstChunkSignaled && downloaded > 0 && totalBytes > 0) {
                        firstChunkSignaled = true;
                        if (onFirstChunk) {
                            try { onFirstChunk({ videoId, downloaded, totalBytes }); } catch (_) {}
                        }
                    }
                    if (totalBytes > 0) {
                        const pct = Math.min(99, Math.floor((downloaded * 100) / totalBytes));
                        if (pct !== lastPct) {
                            lastPct = pct;
                            this.activeDownloads.set(safeId, pct);
                            if (onProgress) onProgress(videoId, pct, downloaded);
                        }
                    } else {
                        if (onProgress) onProgress(videoId, -1, downloaded);
                    }
                }

                if (resp.status === 200 || (totalBytes > 0 && downloaded >= totalBytes)) {
                    break;
                }
            }

            fs.closeSync(fd);
            fd = null;

            if (downloaded <= 0 || (totalBytes > 0 && downloaded < totalBytes)) {
                throw new Error('Incomplete video download. Please retry.');
            }
            if (fs.existsSync(dest)) fs.unlinkSync(dest);
            fs.renameSync(tmp, dest);

            const now = Date.now();
            this.writeVerifiedLease(now);
            const meta = {
                videoId: String(videoId),
                title: String(title || 'Offline Lecture'),
                batchName: String(batchName || 'General Batch'),
                subjectName: String(subjectName || 'General Subject'),
                chapterName: String(chapterName || 'General Chapter'),
                mimeType: String(mimeType || 'video/mp4'),
                sizeBytes: downloaded,
                downloadedAt: now,
                lastVerifiedAt: now,
                ...(isPreEncrypted ? { externalEnc: true, wrappedKey: this.wrapExternalKey(decKey, decIv) } : {}),
            };
            fs.writeFileSync(metaFile, JSON.stringify(meta), 'utf8');
            progState.finished = true;
            wakeWaiters();
            this.progressiveState.delete(safeId);
            this.activeDownloads.delete(safeId);
            if (onProgress) onProgress(videoId, 100, downloaded);
            return meta;
        } catch (err) {
            if (fd !== null) {
                try { fs.closeSync(fd); } catch (_) {}
            }
            try { if (fs.existsSync(tmp)) fs.unlinkSync(tmp); } catch (_) {}
            progState.error = (err && err.message) ? err.message : 'Download failed';
            wakeWaiters();
            this.progressiveState.delete(safeId);
            this.activeDownloads.delete(safeId);
            throw err;
        }
    }

    /**
     * Serves `nexedu-offline://lecture/<id>` with HTTP 206 Range decryption in RAM.
     */
    handleProtocolRequest(request) {
        try {
            const urlObj = new URL(request.url);
            const safeId = this.sanitizeId(path.basename(urlObj.pathname));
            if (!this.isPlayAllowed(safeId)) {
                return new Response('Offline access expired or unavailable.', { status: 403 });
            }

            const filePath = this.encPath(safeId);
            const fileSize = fs.statSync(filePath).size;
            const rangeHeader = request.headers.get('range') || '';

            const isPdf = safeId.startsWith('pdf_');
            let start = 0;
            let end = isPdf ? (fileSize - 1) : Math.min(fileSize - 1, CHUNK_SIZE - 1);
            let isPartial = end < (fileSize - 1);

            const m = /^bytes=(\d+)-(\d*)$/i.exec(rangeHeader.trim());
            if (m) {
                isPartial = true;
                start = parseInt(m[1], 10);
                if (m[2] !== '') {
                    end = Math.min(fileSize - 1, parseInt(m[2], 10));
                } else {
                    end = isPdf ? (fileSize - 1) : Math.min(fileSize - 1, start + CHUNK_SIZE - 1);
                }
            }

            if (start >= fileSize || start > end) {
                return new Response(null, {
                    status: 416,
                    headers: { 'Content-Range': `bytes */${fileSize}` },
                });
            }

            let respContentType = 'video/mp4';
            try {
                if (fs.existsSync(this.metaPath(safeId))) {
                    const mObj = JSON.parse(fs.readFileSync(this.metaPath(safeId), 'utf8'));
                    if (mObj && mObj.mimeType) respContentType = String(mObj.mimeType);
                }
            } catch (_) {}
            if (safeId.startsWith('pdf_')) respContentType = 'application/pdf';

            const len = end - start + 1;
            const commonHeaders = {
                'Content-Type': respContentType,
                'Content-Disposition': 'inline',
                'Accept-Ranges': 'bytes',
                'Content-Length': String(len),
                'Access-Control-Allow-Origin': '*',
                'Access-Control-Expose-Headers': 'Content-Range, Accept-Ranges, Content-Length',
                ...(isPartial ? { 'Content-Range': `bytes ${start}-${end}/${fileSize}` } : {}),
            };
            if (String(request.method || 'GET').toUpperCase() === 'HEAD') {
                return new Response(null, {
                    status: isPartial ? 206 : 200,
                    headers: commonHeaders,
                });
            }

            const encBuf = Buffer.alloc(len);
            const fd = fs.openSync(filePath, 'r');
            try {
                fs.readSync(fd, encBuf, 0, len, start);
            } finally {
                fs.closeSync(fd);
            }

            const { key: pKey, baseIv: pIv } = this.resolveDecryptionKeys(safeId, null);
            const decipher = this.createCtrCipher(pKey, pIv, start, false);
            const plainBuf = Buffer.concat([decipher.update(encBuf), decipher.final()]);

            return new Response(plainBuf, {
                status: isPartial ? 206 : 200,
                headers: commonHeaders,
            });
        } catch (err) {
            return new Response('Error reading offline lecture.', { status: 500 });
        }
    }

    /**
     * Node http.Server handler for `http://127.0.0.1:<port>/<secret>/lecture/<id>`
     * Standard HTTP/1.1 206 Range streaming so HTML5 <video> seeking/fast-forward works 100% natively.
     */
    async handleHttpRequest(req, res, secret) {
        try {
            const urlObj = new URL(req.url, 'http://127.0.0.1');
            const parts = urlObj.pathname.split('/').filter(Boolean);
            if (parts.length < 3 || parts[0] !== secret) {
                res.writeHead(403, { 'Content-Type': 'text/plain' });
                res.end('Forbidden');
                return;
            }
            const safeId = this.sanitizeId(parts[2]);
            const prog = this.progressiveState.get(safeId);
            if (!prog && !this.isPlayAllowed(safeId)) {
                res.writeHead(403, { 'Content-Type': 'text/plain' });
                res.end('Offline access expired or unavailable.');
                return;
            }

            const finalPath = this.encPath(safeId);
            const useProg = Boolean(prog && !fs.existsSync(finalPath));
            const filePath = useProg ? prog.tmpPath : finalPath;
            const fileSize = useProg
                ? (prog.totalBytes > 0 ? prog.totalBytes : fs.statSync(filePath).size)
                : fs.statSync(filePath).size;
            const rangeHeader = (req.headers && req.headers.range) ? String(req.headers.range) : '';

            const isPdf = safeId.startsWith('pdf_');
            let start = 0;
            let end = isPdf ? (fileSize - 1) : Math.min(fileSize - 1, CHUNK_SIZE - 1);
            let isPartial = end < (fileSize - 1);

            const m = /^bytes=(\d+)-(\d*)$/i.exec(rangeHeader.trim());
            if (m) {
                isPartial = true;
                start = parseInt(m[1], 10);
                if (m[2] !== '') {
                    end = Math.min(fileSize - 1, parseInt(m[2], 10));
                } else {
                    end = isPdf ? (fileSize - 1) : Math.min(fileSize - 1, start + CHUNK_SIZE - 1);
                }
            }

            if (start >= fileSize || start > end) {
                res.writeHead(416, { 'Content-Range': `bytes */${fileSize}` });
                res.end();
                return;
            }

            // If player seeks ahead (e.g. moov atom at end of non-faststart MP4),
            // serve that small upstream byte range on-demand instead of stalling 25s!
            if (useProg && start >= prog.downloaded && !prog.finished && !prog.error && prog.streamUrl && typeof prog.buildFetchOpts === 'function') {
                const upstreamEnd = Math.min(end, start + CHUNK_SIZE - 1);
                if (String(req.method || 'GET').toUpperCase() === 'HEAD') {
                    const headLen = upstreamEnd - start + 1;
                    res.writeHead(isPartial ? 206 : 200, {
                        'Content-Type': prog.mimeType || 'video/mp4',
                        'Content-Disposition': 'inline',
                        'Accept-Ranges': 'bytes',
                        'Content-Length': String(headLen),
                        'Access-Control-Allow-Origin': '*',
                        'Access-Control-Expose-Headers': 'Content-Range, Accept-Ranges, Content-Length',
                        ...(isPartial ? { 'Content-Range': `bytes ${start}-${upstreamEnd}/${fileSize}` } : {}),
                    });
                    res.end();
                    return;
                }
                const upResp = await net.fetch(prog.streamUrl, prog.buildFetchOpts(`bytes=${start}-${upstreamEnd}`));
                if (upResp.ok || upResp.status === 206) {
                    let buf = Buffer.from(await upResp.arrayBuffer());
                    if (prog.decKeyBuf && prog.decIvBuf && buf.length > 0) {
                        const upDec = this.createCtrCipher(prog.decKeyBuf, prog.decIvBuf, start, false);
                        buf = Buffer.concat([upDec.update(buf), upDec.final()]);
                    }
                    const actualEnd = start + buf.length - 1;
                    res.writeHead(206, {
                        'Content-Type': prog.mimeType || 'video/mp4',
                        'Content-Disposition': 'inline',
                        'Accept-Ranges': 'bytes',
                        'Content-Length': String(buf.length),
                        'Content-Range': `bytes ${start}-${actualEnd}/${fileSize}`,
                        'Access-Control-Allow-Origin': '*',
                        'Access-Control-Expose-Headers': 'Content-Range, Accept-Ranges, Content-Length',
                    });
                    res.end(buf);
                    return;
                }
            }

            // Immediately serve whatever progressive bytes are already on disk instead of blocking 25s!
            if (useProg && prog.downloaded > start && prog.downloaded < (end + 1) && !prog.finished && !fs.existsSync(finalPath)) {
                end = prog.downloaded - 1;
            }
            if (useProg && prog.downloaded < (end + 1) && !prog.finished && !prog.error) {
                const deadline = Date.now() + 25000;
                while (prog.downloaded < (end + 1) && !prog.finished && !prog.error && Date.now() < deadline) {
                    if (fs.existsSync(finalPath)) break;
                    await new Promise((resolve) => {
                        const timer = setTimeout(resolve, 250);
                        prog.waiters.push(() => { clearTimeout(timer); resolve(); });
                    });
                }
                if (prog.error && prog.downloaded <= start && !fs.existsSync(finalPath)) {
                    res.writeHead(502, { 'Content-Type': 'text/plain' });
                    res.end(prog.error);
                    return;
                }
                if (prog.downloaded > start && prog.downloaded < (end + 1) && !fs.existsSync(finalPath)) {
                    end = prog.downloaded - 1;
                }
            }

            const activePath = fs.existsSync(finalPath) ? finalPath : filePath;
            let respContentType = (prog && prog.mimeType) ? prog.mimeType : 'video/mp4';
            try {
                if (fs.existsSync(this.metaPath(safeId))) {
                    const mObj = JSON.parse(fs.readFileSync(this.metaPath(safeId), 'utf8'));
                    if (mObj && mObj.mimeType) respContentType = String(mObj.mimeType);
                }
            } catch (_) {}
            if (safeId.startsWith('pdf_')) respContentType = 'application/pdf';

            const len = end - start + 1;
            const headers = {
                'Content-Type': respContentType,
                'Content-Disposition': 'inline',
                'Accept-Ranges': 'bytes',
                'Content-Length': String(len),
                'Access-Control-Allow-Origin': '*',
                'Access-Control-Expose-Headers': 'Content-Range, Accept-Ranges, Content-Length',
                ...(isPartial ? { 'Content-Range': `bytes ${start}-${end}/${fileSize}` } : {}),
            };

            if (String(req.method || 'GET').toUpperCase() === 'HEAD') {
                res.writeHead(isPartial ? 206 : 200, headers);
                res.end();
                return;
            }

            const encBuf = Buffer.alloc(len);
            const fd = fs.openSync(activePath, 'r');
            try {
                fs.readSync(fd, encBuf, 0, len, start);
            } finally {
                fs.closeSync(fd);
            }

            const { key, baseIv } = this.resolveDecryptionKeys(safeId, prog);
            const decipher = this.createCtrCipher(key, baseIv, start, false);
            const plainBuf = Buffer.concat([decipher.update(encBuf), decipher.final()]);

            res.writeHead(isPartial ? 206 : 200, headers);
            res.end(plainBuf);
        } catch (err) {
            res.writeHead(500, { 'Content-Type': 'text/plain' });
            res.end('Error reading offline lecture.');
        }
    }
}

module.exports = { OfflineVault };
