(function (w) {
    'use strict';

    var _scriptSrc = (typeof document !== 'undefined' && document.currentScript && document.currentScript.src)
        ? document.currentScript.src
        : '';

    var PRESETS = {
        compact:  { label: 'Compact 480p',  maxHeight: 480,  bitrate: 600000,  fpsCap: 30 },
        standard: { label: 'Standard 720p', maxHeight: 720,  bitrate: 900000,  fpsCap: 30 },
        high:     { label: 'High 1080p',    maxHeight: 1080, bitrate: 1800000, fpsCap: 30 }
    };

    var READ_WINDOW_BYTES = 4 * 1024 * 1024; // 4 MB sequential slice reader

    function sleep(ms) {
        // Inside Dedicated Worker setTimeout is unthrottled; on main window avoid 1000ms background-tab clamp for short backpressure yields
        if (typeof window !== 'undefined' && ms <= 25 && typeof MessageChannel !== 'undefined') {
            return new Promise(function (r) {
                var ch = new MessageChannel();
                ch.port2.onmessage = function () { ch.port2.close(); ch.port1.close(); r(); };
                ch.port1.postMessage(null);
            });
        }
        return new Promise(function (r) { setTimeout(r, ms); });
    }

    function isSupported() {
        return Boolean(
            w.VideoEncoder &&
            w.VideoDecoder &&
            w.EncodedVideoChunk &&
            w.VideoFrame &&
            w.MP4Box &&
            w.Mp4Muxer
        );
    }

    function maxAllowedOutputBytes() {
        var dm = Number(navigator.deviceMemory || 8);
        return dm <= 4 ? (1400 * 1024 * 1024) : (2400 * 1024 * 1024);
    }

    function isMp4Container(file) {
        var name = String((file && file.name) || '').toLowerCase();
        var type = String((file && file.type) || '').toLowerCase();
        return /\.(mp4|m4v|mov)$/i.test(name) || type === 'video/mp4' || type === 'video/quicktime';
    }

    async function readSliceAtOffset(file, start, end, fileStartOffset) {
        var ab = await file.slice(start, end).arrayBuffer();
        ab.fileStart = fileStartOffset;
        return ab;
    }

    /**
     * Walk top-level MP4 boxes (ftyp, free, moov, mdat) using 16-byte header reads,
     * so multi-GB files where `moov` sits after `mdat` are mapped in <2 ms.
     */
    async function scanTopLevelBoxes(file) {
        var boxes = [];
        var pos = 0;
        var steps = 0;
        while (pos + 8 <= file.size && steps++ < 256) {
            var hdr = await file.slice(pos, Math.min(file.size, pos + 16)).arrayBuffer();
            if (hdr.byteLength < 8) break;
            var dv = new DataView(hdr);
            var size32 = dv.getUint32(0, false);
            var type = String.fromCharCode(
                dv.getUint8(4), dv.getUint8(5), dv.getUint8(6), dv.getUint8(7)
            );
            var boxSize = size32;
            if (size32 === 1 && hdr.byteLength >= 16) {
                var hi = dv.getUint32(8, false);
                var lo = dv.getUint32(12, false);
                boxSize = (hi * 4294967296) + lo;
            } else if (size32 === 0) {
                boxSize = file.size - pos;
            }
            if (!boxSize || boxSize < 8 || (pos + boxSize) > file.size) break;
            boxes.push({ type: type, start: pos, size: boxSize, end: pos + boxSize });
            pos += boxSize;
        }
        return boxes;
    }

    /**
     * Feed [ftyp] + [moov] contiguously (no gap bytes) into MP4Box so `onReady`
     * fires synchronously regardless of whether `moov` sat at the end of `file`,
     * while preserving real file byte offsets inside `trak.samples[i].offset`.
     */
    async function parseMoovHeader(file, ftypBox, moovBox) {
        var mp4 = w.MP4Box.createFile();
        var movieInfo = null;
        var parseErr = null;
        mp4.onError = function (err) {
            parseErr = new Error(typeof err === 'string' ? err : 'MP4 parse error');
        };
        mp4.onReady = function (info) {
            movieInfo = info;
        };

        var virtualCursor = 0;
        if (ftypBox) {
            var fStart = ftypBox.start;
            while (fStart < ftypBox.end) {
                var fEnd = Math.min(ftypBox.end, fStart + READ_WINDOW_BYTES);
                mp4.appendBuffer(await readSliceAtOffset(file, fStart, fEnd, virtualCursor));
                virtualCursor += (fEnd - fStart);
                fStart = fEnd;
            }
        }
        var mStart = moovBox.start;
        while (mStart < moovBox.end) {
            var mEnd = Math.min(moovBox.end, mStart + READ_WINDOW_BYTES);
            mp4.appendBuffer(await readSliceAtOffset(file, mStart, mEnd, virtualCursor));
            virtualCursor += (mEnd - mStart);
            mStart = mEnd;
        }
        mp4.flush();

        if (parseErr) throw parseErr;
        return { mp4: mp4, info: movieInfo };
    }

    function getAvcOrHevcDescription(mp4file, trackId) {
        try {
            var trak = mp4file.getTrackById(trackId);
            if (!trak || !trak.mdia || !trak.mdia.minf || !trak.mdia.minf.stbl || !trak.mdia.minf.stbl.stsd) {
                return undefined;
            }
            var entries = trak.mdia.minf.stbl.stsd.entries || [];
            for (var i = 0; i < entries.length; i++) {
                var box = entries[i].avcC || entries[i].hvcC || entries[i].vpcC || entries[i].av1C;
                if (box && typeof w.DataStream !== 'undefined') {
                    var stream = new w.DataStream(undefined, 0, w.DataStream.BIG_ENDIAN);
                    box.write(stream);
                    return new Uint8Array(stream.buffer, 8);
                }
            }
        } catch (_) {}
        return undefined;
    }

    function getAudioSpecificConfig(mp4file, trackId) {
        try {
            var trak = mp4file.getTrackById(trackId);
            if (!trak || !trak.mdia || !trak.mdia.minf || !trak.mdia.minf.stbl || !trak.mdia.minf.stbl.stsd) {
                return undefined;
            }
            var entries = trak.mdia.minf.stbl.stsd.entries || [];
            for (var i = 0; i < entries.length; i++) {
                var e = entries[i];
                if (e.esds && e.esds.esd && e.esds.esd.descs) {
                    var d0 = e.esds.esd.descs[0];
                    if (d0 && d0.descs && d0.descs[0] && d0.descs[0].data) {
                        return new Uint8Array(d0.descs[0].data);
                    }
                }
            }
        } catch (_) {}
        return undefined;
    }

    async function pickVideoEncoderConfig(width, height, bitrate, fps, accelOrder) {
        var pixels = width * height;
        var codecs = pixels > (1280 * 720)
            ? ['avc1.640028', 'avc1.4d0028', 'avc1.420028', 'avc1.4d002a']
            : ['avc1.4d001f', 'avc1.64001f', 'avc1.42001f', 'avc1.4d0028', 'avc1.640028'];
        var accels = accelOrder || ['prefer-hardware', 'no-preference', 'prefer-software'];

        for (var a = 0; a < accels.length; a++) {
            for (var c = 0; c < codecs.length; c++) {
                var cfg = {
                    codec: codecs[c],
                    width: width,
                    height: height,
                    bitrate: bitrate,
                    bitrateMode: 'variable',
                    framerate: fps,
                    hardwareAcceleration: accels[a],
                    avc: { format: 'avc' }
                };
                try {
                    var res = await w.VideoEncoder.isConfigSupported(cfg);
                    if (res && res.supported) {
                        return res.config || cfg;
                    }
                } catch (_) {}
            }
        }
        return null;
    }

    function computeTargetDims(srcW, srcH, maxHeight) {
        if (!srcW || !srcH) return { width: 1280, height: 720 };
        var scale = srcH > maxHeight ? (maxHeight / srcH) : 1;
        var wOut = Math.max(2, Math.floor((srcW * scale) / 2) * 2);
        var hOut = Math.max(2, Math.floor((srcH * scale) / 2) * 2);
        return { width: wOut, height: hOut };
    }

    function makeOutputFilename(origName) {
        var base = String(origName || 'lecture.mp4').replace(/\.[^.]+$/, '');
        return base + '.mp4';
    }

    async function runTranscodePass(opts) {
        var file = opts.file;
        var vSamples = opts.vSamples;
        var aSamples = opts.aSamples;
        var vTrack = opts.vTrack;
        var aTrack = opts.aTrack;
        var vCodecCfg = opts.vCodecCfg;
        var encCfg = opts.encCfg;
        var dims = opts.dims;
        var outFps = opts.outFps;
        var aPassthrough = opts.aPassthrough;
        var aTranscode = opts.aTranscode;
        var aDesc = opts.aDesc;
        var aDecCfg = opts.aDecCfg;
        var aEncCfg = opts.aEncCfg;
        var onProgress = opts.onProgress;

        var muxChunks = [];
        var muxTarget = w.Mp4Muxer.StreamTarget
            ? new w.Mp4Muxer.StreamTarget({
                chunked: true,
                chunkSize: 8 * 1024 * 1024,
                onData: function (data, position) {
                    var sliceCopy = (data.byteLength === data.buffer.byteLength && data.byteOffset === 0)
                        ? data
                        : data.slice();
                    muxChunks.push({ pos: position, data: sliceCopy });
                }
            })
            : new w.Mp4Muxer.ArrayBufferTarget();

        var muxOpts = {
            target: muxTarget,
            video: { codec: 'avc', width: dims.width, height: dims.height },
            fastStart: 'in-memory',
            firstTimestampBehavior: 'cross-track-offset'
        };
        if (aTrack && (aPassthrough || aTranscode)) {
            muxOpts.audio = {
                codec: 'aac',
                numberOfChannels: aPassthrough ? (aTrack.audio.channel_count || 2) : aEncCfg.numberOfChannels,
                sampleRate: aPassthrough ? (aTrack.audio.sample_rate || 44100) : aEncCfg.sampleRate
            };
        }
        var muxer = new w.Mp4Muxer.Muxer(muxOpts);

        var needsScale = (dims.width !== opts.srcW || dims.height !== opts.srcH);
        var canvas = needsScale
            ? (typeof OffscreenCanvas !== 'undefined' ? new OffscreenCanvas(dims.width, dims.height) : document.createElement('canvas'))
            : null;
        if (canvas && !(typeof OffscreenCanvas !== 'undefined' && canvas instanceof OffscreenCanvas)) {
            canvas.width = dims.width;
            canvas.height = dims.height;
        }
        var ctx = canvas ? canvas.getContext('2d', { alpha: false }) : null;

        var fatalErr = null;
        var encodedVideoFrames = 0;
        var minFrameStepUs = Math.floor(1000000 / (outFps + 1));
        var lastKeptFrameTs = -9999999;
        var audioMetaSent = false;

        var vEncoder = new w.VideoEncoder({
            output: function (chunk, meta) {
                muxer.addVideoChunk(chunk, meta);
            },
            error: function (e) { fatalErr = e || new Error('VideoEncoder error'); }
        });
        vEncoder.configure(encCfg);

        var vDecoder = new w.VideoDecoder({
            output: function (frame) {
                try {
                    if (fatalErr) { frame.close(); return; }
                    var ts = Number(frame.timestamp || 0);
                    if ((ts - lastKeptFrameTs) < minFrameStepUs) {
                        frame.close();
                        return;
                    }
                    lastKeptFrameTs = ts;
                    var isKey = (encodedVideoFrames % (outFps * 2)) === 0;
                    encodedVideoFrames++;
                    if (needsScale && ctx) {
                        ctx.drawImage(frame, 0, 0, dims.width, dims.height);
                        var scaled = new w.VideoFrame(canvas, { timestamp: ts, duration: frame.duration || Math.round(1000000 / outFps) });
                        frame.close();
                        vEncoder.encode(scaled, { keyFrame: isKey });
                        scaled.close();
                    } else {
                        vEncoder.encode(frame, { keyFrame: isKey });
                        frame.close();
                    }
                } catch (ex) {
                    try { frame.close(); } catch (_) {}
                    fatalErr = ex;
                }
            },
            error: function (e) { fatalErr = e || new Error('VideoDecoder error'); }
        });
        vDecoder.configure(vCodecCfg);

        var aEncoder = null;
        var aDecoder = null;
        if (aTranscode) {
            aEncoder = new w.AudioEncoder({
                output: function (chunk, meta) { muxer.addAudioChunk(chunk, meta); },
                error: function (e) { fatalErr = e || new Error('AudioEncoder error'); }
            });
            aEncoder.configure(aEncCfg);
            aDecoder = new w.AudioDecoder({
                output: function (audioData) {
                    try {
                        if (!fatalErr) aEncoder.encode(audioData);
                    } finally {
                        audioData.close();
                    }
                },
                error: function (e) { fatalErr = e || new Error('AudioDecoder error'); }
            });
            aDecoder.configure(aDecCfg);
        }

        try {
            // Find earliest negative timestamp shift if edit-list caused cts < 0
            var ctsShiftUs = 0;
            for (var k = 0; k < Math.min(30, vSamples.length); k++) {
                var vts0 = Math.round((vSamples[k].cts * 1000000) / vSamples[k].timescale);
                if (vts0 < -ctsShiftUs) ctsShiftUs = -vts0;
            }
            for (var ka = 0; ka < Math.min(30, aSamples.length); ka++) {
                var ats0 = Math.round((aSamples[ka].cts * 1000000) / aSamples[ka].timescale);
                if (ats0 < -ctsShiftUs) ctsShiftUs = -ats0;
            }

            // Stream sequentially across file using a sliding 4 MB read buffer (two-pointer offset merge)
            var vi = 0;
            var ai = 0;
            var totalV = vSamples.length;
            var totalA = aSamples.length;
            var winStart = -1;
            var winEnd = -1;
            var winBytes = null;
            var lastPct = -1;
            var lastAudioTsUs = -1;

            while ((vi < totalV || ai < totalA) && !fatalErr) {
                var pickVideo = false;
                if (vi < totalV && ai < totalA) {
                    pickVideo = vSamples[vi].offset <= aSamples[ai].offset;
                } else {
                    pickVideo = vi < totalV;
                }

                var s = pickVideo ? vSamples[vi++] : aSamples[ai++];
                if (!s || !s.size) continue;

                var sStart = s.offset;
                var sEnd = sStart + s.size;
                var sampleBytes;
                if (s.size > READ_WINDOW_BYTES) {
                    sampleBytes = new Uint8Array(await file.slice(sStart, sEnd).arrayBuffer());
                } else {
                    if (!winBytes || sStart < winStart || sEnd > winEnd) {
                        winStart = sStart;
                        winEnd = Math.min(file.size, sStart + READ_WINDOW_BYTES);
                        if (winEnd < sEnd) winEnd = sEnd;
                        winBytes = new Uint8Array(await file.slice(winStart, winEnd).arrayBuffer());
                    }
                    sampleBytes = new Uint8Array(winBytes.subarray(sStart - winStart, sEnd - winStart));
                }

                var tsUs = Math.max(0, Math.round((s.cts * 1000000) / s.timescale) + ctsShiftUs);
                var durUs = Math.max(1, Math.round((s.duration * 1000000) / s.timescale));

                if (pickVideo) {
                    while ((vDecoder.decodeQueueSize > 8 || vEncoder.encodeQueueSize > 8) && !fatalErr) {
                        await sleep(5);
                    }
                    if (fatalErr) break;
                    vDecoder.decode(new w.EncodedVideoChunk({
                        type: s.is_sync ? 'key' : 'delta',
                        timestamp: tsUs,
                        duration: durUs,
                        data: sampleBytes
                    }));

                    var pct = totalV > 0 ? Math.min(99, Math.round((vi * 100) / totalV)) : 0;
                    if (pct !== lastPct) {
                        lastPct = pct;
                        onProgress(pct, 'Compressing (' + dims.height + 'p FastStart): ' + pct + '%');
                    }
                } else {
                    if (tsUs <= lastAudioTsUs) {
                        tsUs = lastAudioTsUs + 1;
                    }
                    lastAudioTsUs = tsUs;
                    if (aPassthrough) {
                        var meta = !audioMetaSent ? {
                            decoderConfig: {
                                codec: aTrack.codec,
                                numberOfChannels: aTrack.audio.channel_count || 2,
                                sampleRate: aTrack.audio.sample_rate || 44100,
                                description: aDesc
                            }
                        } : undefined;
                        audioMetaSent = true;
                        muxer.addAudioChunkRaw(sampleBytes, s.is_sync ? 'key' : 'delta', tsUs, durUs, meta);
                    } else if (aDecoder) {
                        while ((aDecoder.decodeQueueSize > 16 || (aEncoder && aEncoder.encodeQueueSize > 16)) && !fatalErr) {
                            await sleep(4);
                        }
                        if (fatalErr) break;
                        aDecoder.decode(new w.EncodedAudioChunk({
                            type: s.is_sync ? 'key' : 'delta',
                            timestamp: tsUs,
                            duration: durUs,
                            data: sampleBytes
                        }));
                    }
                }
            }

            winBytes = null;
            if (fatalErr) throw fatalErr;

            onProgress(99, 'Finalizing FastStart MP4...');
            await vDecoder.flush();
            await vEncoder.flush();
            if (aDecoder) await aDecoder.flush();
            if (aEncoder) await aEncoder.flush();
            if (fatalErr) throw fatalErr;

            muxer.finalize();
            var outFile;
            if (muxChunks.length > 0) {
                muxChunks.sort(function (a, b) { return a.pos - b.pos; });
                var blobParts = muxChunks.map(function (c) { return c.data; });
                outFile = new File(blobParts, makeOutputFilename(file.name), { type: 'video/mp4' });
                muxChunks = null;
                blobParts = null;
            } else {
                var buf = muxTarget.buffer;
                outFile = new File([buf], makeOutputFilename(file.name), { type: 'video/mp4' });
            }
            return outFile;
        } finally {
            try { if (vDecoder && vDecoder.state !== 'closed') vDecoder.close(); } catch (_) {}
            try { if (vEncoder && vEncoder.state !== 'closed') vEncoder.close(); } catch (_) {}
            try { if (aDecoder && aDecoder.state !== 'closed') aDecoder.close(); } catch (_) {}
            try { if (aEncoder && aEncoder.state !== 'closed') aEncoder.close(); } catch (_) {}
            try { if (canvas) { canvas.width = 0; canvas.height = 0; } } catch (_) {}
            muxTarget = null;
            muxChunks = null;
            muxer = null;
        }
    }

    async function compressVideo(opts) {
        var file = opts.file;
        var preset = PRESETS[opts.preset] || PRESETS.standard;
        var onProgress = typeof opts.onProgress === 'function' ? opts.onProgress : function () {};

        if (!isSupported()) {
            return { skipped: true, file: file, reason: 'WebCodecs unsupported in this browser.' };
        }
        if (!file || !isMp4Container(file)) {
            return { skipped: true, file: file, reason: 'Only MP4/MOV files can be compressed in-browser.' };
        }
        if (file.size < (5 * 1024 * 1024)) {
            return { skipped: true, file: file, reason: 'Video already small (< 5 MB).' };
        }

        onProgress(0, 'Inspecting video headers...');

        var boxes = await scanTopLevelBoxes(file);
        var moovBox = null;
        var ftypBox = null;
        var mdatBoxes = [];
        for (var bi = 0; bi < boxes.length; bi++) {
            if (boxes[bi].type === 'ftyp' && !ftypBox) ftypBox = boxes[bi];
            else if (boxes[bi].type === 'moov' && !moovBox) moovBox = boxes[bi];
            else if (boxes[bi].type === 'mdat') mdatBoxes.push(boxes[bi]);
        }
        if (!moovBox || !mdatBoxes.length || moovBox.size > (120 * 1024 * 1024)) {
            return { skipped: true, file: file, reason: 'Unsupported MP4 layout; uploading directly.' };
        }

        var parsed = await parseMoovHeader(file, ftypBox, moovBox);
        var mp4 = parsed.mp4;
        var movieInfo = parsed.info;
        if (!movieInfo) {
            return { skipped: true, file: file, reason: 'Could not read MP4 index; uploading directly.' };
        }

        var vTrack = (movieInfo.videoTracks || [])[0];
        if (!vTrack) {
            return { skipped: true, file: file, reason: 'No video track found.' };
        }
        var vTrak = mp4.getTrackById(vTrack.id);
        var vSamples = (vTrak && vTrak.samples) ? vTrak.samples : [];
        if (!vSamples.length) {
            return { skipped: true, file: file, reason: 'No video frames indexed in moov.' };
        }

        var srcW = (vTrack.video && vTrack.video.width) || vTrack.track_width || 1280;
        var srcH = (vTrack.video && vTrack.video.height) || vTrack.track_height || 720;
        var durationSec = (vTrack.duration && vTrack.timescale)
            ? (vTrack.duration / vTrack.timescale)
            : ((movieInfo.duration && movieInfo.timescale) ? (movieInfo.duration / movieInfo.timescale) : 0);
        var totalSamples = Number(vTrack.nb_samples || vSamples.length || 0);
        var srcFps = (durationSec > 0 && totalSamples > 0) ? Math.min(60, Math.max(15, Math.round(totalSamples / durationSec))) : 30;
        var srcBps = durationSec > 0 ? Math.round((file.size * 8) / durationSec) : 0;

        var dims = computeTargetDims(srcW, srcH, preset.maxHeight);
        var outFps = Math.min(srcFps, preset.fpsCap);
        var estOutBytes = durationSec > 0 ? Math.round(((preset.bitrate + 96000) / 8) * durationSec * 1.1) : file.size;

        if (estOutBytes > maxAllowedOutputBytes()) {
            return { skipped: true, file: file, reason: 'Target exceeds browser memory limit; uploading directly.' };
        }
        if (srcH <= preset.maxHeight && srcBps > 0 && srcBps <= (preset.bitrate * 1.05) && moovBox.start < mdatBoxes[0].start) {
            return { skipped: true, file: file, reason: 'Already 720p FastStart (' + Math.round(srcBps / 1000) + ' kbps).' };
        }

        var vCodecCfg = {
            codec: vTrack.codec,
            codedWidth: srcW,
            codedHeight: srcH
        };
        var vDesc = getAvcOrHevcDescription(mp4, vTrack.id);
        if (vDesc) vCodecCfg.description = vDesc;

        try {
            var decSup = await w.VideoDecoder.isConfigSupported(vCodecCfg);
            if (!decSup || !decSup.supported) {
                return { skipped: true, file: file, reason: 'Source video codec (' + vTrack.codec + ') uses direct upload.' };
            }
        } catch (_) {
            return { skipped: true, file: file, reason: 'Source codec uses direct upload.' };
        }

        var encCfg = await pickVideoEncoderConfig(dims.width, dims.height, preset.bitrate, outFps, ['prefer-hardware', 'no-preference', 'prefer-software']);
        if (!encCfg) {
            return { skipped: true, file: file, reason: 'H.264 WebCodecs encoder unavailable.' };
        }

        var aTrack = (movieInfo.audioTracks || [])[0] || null;
        var aTrak = aTrack ? mp4.getTrackById(aTrack.id) : null;
        var aSamples = (aTrak && aTrak.samples) ? aTrak.samples : [];
        var aPassthrough = false;
        var aTranscode = false;
        var aDesc = null;
        var aDecCfg = null;
        var aEncCfg = null;

        if (aTrack && aTrack.audio && aSamples.length) {
            aDesc = getAudioSpecificConfig(mp4, aTrack.id);
            if (/^mp4a\./i.test(String(aTrack.codec || '')) && aDesc) {
                aPassthrough = true;
            } else if (w.AudioDecoder && w.AudioEncoder) {
                aDecCfg = {
                    codec: aTrack.codec,
                    numberOfChannels: aTrack.audio.channel_count || 2,
                    sampleRate: aTrack.audio.sample_rate || 44100
                };
                if (aDesc) aDecCfg.description = aDesc;
                aEncCfg = {
                    codec: 'mp4a.40.2',
                    numberOfChannels: Math.min(2, aTrack.audio.channel_count || 2),
                    sampleRate: aTrack.audio.sample_rate || 44100,
                    bitrate: 96000
                };
                try {
                    var adSup = await w.AudioDecoder.isConfigSupported(aDecCfg);
                    var aeSup = await w.AudioEncoder.isConfigSupported(aEncCfg);
                    if (adSup && adSup.supported && aeSup && aeSup.supported) {
                        aTranscode = true;
                    }
                } catch (_) {}
            }
        }

        var passOpts = {
            file: file,
            vSamples: vSamples,
            aSamples: (aPassthrough || aTranscode) ? aSamples : [],
            vTrack: vTrack,
            aTrack: aTrack,
            vCodecCfg: vCodecCfg,
            encCfg: encCfg,
            dims: dims,
            srcW: srcW,
            srcH: srcH,
            outFps: outFps,
            aPassthrough: aPassthrough,
            aTranscode: aTranscode,
            aDesc: aDesc,
            aDecCfg: aDecCfg,
            aEncCfg: aEncCfg,
            onProgress: onProgress
        };

        var outFile;
        try {
            outFile = await runTranscodePass(passOpts);
        } catch (errPass1) {
            // Retry once with software/no-preference H.264 if hardware encoder driver fails mid-stream
            var swCfg = await pickVideoEncoderConfig(dims.width, dims.height, preset.bitrate, outFps, ['prefer-software', 'no-preference']);
            if (!swCfg) throw errPass1;
            passOpts.encCfg = swCfg;
            onProgress(0, 'Retrying compression with software H.264 encoder...');
            outFile = await runTranscodePass(passOpts);
        }

        if (!outFile || !outFile.size) {
            return { skipped: true, file: file, reason: 'Compressed output empty.' };
        }
        // Keep original only if already FastStart and compressed wasn't smaller
        if (outFile.size >= file.size && moovBox.start < mdatBoxes[0].start) {
            return { skipped: true, file: file, reason: 'Original file was already smaller than re-encode.' };
        }

        onProgress(100, 'Compressed (' + (file.size / (1024 * 1024)).toFixed(1) + ' MB -> ' + (outFile.size / (1024 * 1024)).toFixed(1) + ' MB)');
        return { skipped: false, file: outFile, origBytes: file.size, compressedBytes: outFile.size };
    }

    function compressVideoInWorker(opts) {
        var onProgress = (opts && typeof opts.onProgress === 'function') ? opts.onProgress : function () {};
        if (typeof Worker === 'undefined' || !_scriptSrc) {
            return compressVideo(opts);
        }

        var jsBase = _scriptSrc.replace(/[^/]*$/, '');
        var mp4boxUrl = jsBase + 'mp4box.all.min.js';
        var mp4MuxerUrl = jsBase + 'mp4-muxer.min.js';
        var compUrl = _scriptSrc;

        var workerCode = [
            "self.importScripts(" + JSON.stringify(mp4boxUrl) + ", " + JSON.stringify(mp4MuxerUrl) + ", " + JSON.stringify(compUrl) + ");",
            "self.onmessage = async function (ev) {",
            "    var d = ev.data || {};",
            "    try {",
            "        if (!self.NexGdriveVideoCompressor) throw new Error('Compressor unavailable in worker');",
            "        var res = await self.NexGdriveVideoCompressor.compressVideo({",
            "            file: d.file,",
            "            preset: d.preset,",
            "            onProgress: function (pct, msg) {",
            "                self.postMessage({ type: 'progress', pct: pct, msg: msg });",
            "            }",
            "        });",
            "        self.postMessage({ type: 'done', res: res });",
            "    } catch (err) {",
            "        self.postMessage({ type: 'error', message: (err && err.message) ? err.message : 'Worker compression error' });",
            "    }",
            "};"
        ].join('\n');

        var blob = new Blob([workerCode], { type: 'application/javascript' });
        var workerUrl = URL.createObjectURL(blob);
        var startedProgress = false;

        return new Promise(function (resolve, reject) {
            var worker;
            try {
                worker = new Worker(workerUrl);
            } catch (initErr) {
                URL.revokeObjectURL(workerUrl);
                compressVideo(opts).then(resolve, reject);
                return;
            }

            function cleanup() {
                try { worker.terminate(); } catch (_) {}
                try { URL.revokeObjectURL(workerUrl); } catch (_) {}
            }

            worker.onmessage = function (ev) {
                var msg = ev.data || {};
                if (msg.type === 'progress') {
                    startedProgress = true;
                    onProgress(msg.pct, msg.msg);
                } else if (msg.type === 'done') {
                    cleanup();
                    resolve(msg.result || msg.res);
                } else if (msg.type === 'error') {
                    cleanup();
                    if (!startedProgress) {
                        compressVideo(opts).then(resolve, reject);
                    } else {
                        reject(new Error(msg.message || 'Worker compression failed'));
                    }
                }
            };

            worker.onerror = function (err) {
                cleanup();
                if (!startedProgress) {
                    compressVideo(opts).then(resolve, reject);
                } else {
                    reject(new Error((err && err.message) ? err.message : 'Worker runtime error'));
                }
            };

            try {
                worker.postMessage({ file: opts.file, preset: opts.preset });
            } catch (postErr) {
                cleanup();
                compressVideo(opts).then(resolve, reject);
            }
        });
    }

    w.NexGdriveVideoCompressor = {
        isSupported: isSupported,
        compressVideo: compressVideo,
        compressVideoInWorker: compressVideoInWorker,
        _parseMoovHeaderForTest: parseMoovHeader
    };
})(typeof window !== 'undefined' ? window : self);
