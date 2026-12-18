(function (w) {
    'use strict';

    function getCookie(name) {
        var m = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'));
        return m ? decodeURIComponent(m[1]) : '';
    }

    function hexToBytes(hex) {
        var out = new Uint8Array(hex.length / 2);
        for (var i = 0; i < out.length; i++) {
            out[i] = parseInt(hex.substr(i * 2, 2), 16);
        }
        return out;
    }

    function deriveCtrCounter(baseIvBytes, byteOffset) {
        var ctr = new Uint8Array(baseIvBytes);
        var carry = Math.floor(byteOffset / 16);
        for (var i = 15; i >= 0 && carry > 0; i--) {
            var sum = ctr[i] + (carry % 256);
            ctr[i] = sum % 256;
            carry = Math.floor(carry / 256) + Math.floor(sum / 256);
        }
        return ctr;
    }

    async function initDriveUpload(baseUrl, payload) {
        var csrf = getCookie('csrf_cookie_name');
        if (csrf && !payload.csrf_test_name) {
            payload = Object.assign({}, payload, { csrf_test_name: csrf });
        }
        if (w.jQuery) {
            return await new Promise(function (resolve, reject) {
                w.jQuery.ajax({
                    url: baseUrl + 'admin/gdrive-video/init-upload',
                    type: 'POST',
                    data: payload,
                    dataType: 'json',
                    success: function (res) { resolve(res); },
                    error: function (xhr) {
                        var msg = 'Could not initialize Google Drive upload.';
                        if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        } else if (xhr && xhr.status) {
                            msg = 'Drive init failed (HTTP ' + xhr.status + ').';
                        }
                        reject(new Error(msg));
                    }
                });
            });
        }
        var fd = new FormData();
        Object.keys(payload).forEach(function (k) { fd.append(k, payload[k]); });
        var resp = await fetch(baseUrl + 'admin/gdrive-video/init-upload', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: fd,
            credentials: 'same-origin'
        });
        var txt = await resp.text();
        try {
            return JSON.parse(txt);
        } catch (e) {
            throw new Error('Drive init returned non-JSON response (HTTP ' + resp.status + ').');
        }
    }

    async function uploadFile(opts) {
        var file = opts.file;
        var baseUrl = (opts.baseUrl || (w.location.origin + '/')).replace(/\/+$/, '') + '/';
        var origMime = file.type || 'application/pdf';
        var useCrypto = Boolean(opts.encrypt !== false && w.crypto && w.crypto.subtle);
        var cleanTitle = String(opts.title || file.name || 'document').replace(/[\\/:*?"<>|]+/g, ' ').replace(/\s+/g, ' ').trim();
        var ext = (file.name && file.name.lastIndexOf('.') !== -1) ? file.name.slice(file.name.lastIndexOf('.')) : '.pdf';
        var driveFileName = cleanTitle ? (cleanTitle + (cleanTitle.toLowerCase().endsWith(ext.toLowerCase()) ? '' : ext)) : file.name;
        if (useCrypto) driveFileName += '.nexpdf';

        var initJson = await initDriveUpload(baseUrl, {
            file_name: driveFileName,
            file_size: String(file.size),
            mime_type: useCrypto ? 'application/octet-stream' : origMime,
            subject_id: String(opts.subjectId || ''),
            chapter_id: String(opts.chapterId || ''),
            material_type: String(opts.materialType || 'book'),
            encrypt_mode: useCrypto ? '1' : '0'
        });

        if (!initJson || !initJson.success || !initJson.upload_url) {
            throw new Error((initJson && initJson.message) || 'Could not initialize Google Drive upload.');
        }

        var isEncReady = Boolean(useCrypto && initJson.encrypted && initJson.enc_key && initJson.enc_iv && initJson.enc_ticket);
        var aesKeyObj = null;
        var baseIvBytes = null;
        if (isEncReady) {
            aesKeyObj = await w.crypto.subtle.importKey('raw', hexToBytes(initJson.enc_key), { name: 'AES-CTR' }, false, ['encrypt']);
            baseIvBytes = hexToBytes(initJson.enc_iv);
        }

        var chunkSize = Number(initJson.chunk_size || (5 * 1024 * 1024));
        var uploadUrl = initJson.upload_url;
        var start = 0;

        while (start < file.size) {
            var end = Math.min(start + chunkSize, file.size);
            var chunk = file.slice(start, end);
            if (isEncReady) {
                var plainBuf = await chunk.arrayBuffer();
                var ctr = deriveCtrCounter(baseIvBytes, start);
                var cipherBuf = await w.crypto.subtle.encrypt({ name: 'AES-CTR', counter: ctr, length: 64 }, aesKeyObj, plainBuf);
                chunk = new Blob([cipherBuf], { type: 'application/octet-stream' });
            }
            var putResp = await fetch(uploadUrl, {
                method: 'PUT',
                headers: {
                    'Content-Type': isEncReady ? 'application/octet-stream' : origMime,
                    'Content-Range': 'bytes ' + start + '-' + (end - 1) + '/' + file.size
                },
                body: chunk
            });

            if (putResp.status === 308) {
                start = end;
                if (opts.onProgress) {
                    opts.onProgress(Math.min(99, Math.round((start * 100) / file.size)));
                }
            } else if (putResp.status === 200 || putResp.status === 201) {
                var driveFile = await putResp.json();
                if (opts.onProgress) opts.onProgress(100);
                if (!driveFile || !driveFile.id) {
                    throw new Error('Google Drive did not return a file ID.');
                }
                return {
                    fileId: driveFile.id,
                    encrypted: isEncReady,
                    encTicket: isEncReady ? initJson.enc_ticket : '',
                    origMime: origMime,
                    origSize: file.size || 0
                };
            } else {
                throw new Error('Google Drive chunk upload failed (HTTP ' + putResp.status + ').');
            }
        }
        throw new Error('Upload loop ended unexpectedly.');
    }

    w.NexGdriveMaterialUpload = { uploadFile: uploadFile };
})(window);
