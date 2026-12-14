(function (w) {
    'use strict';

    async function initDriveUpload(baseUrl, payload) {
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
        var cleanTitle = String(opts.title || file.name || 'document').replace(/[\\/:*?"<>|]+/g, ' ').replace(/\s+/g, ' ').trim();
        var ext = (file.name && file.name.lastIndexOf('.') !== -1) ? file.name.slice(file.name.lastIndexOf('.')) : '.pdf';
        var driveFileName = cleanTitle ? (cleanTitle + (cleanTitle.toLowerCase().endsWith(ext.toLowerCase()) ? '' : ext)) : file.name;

        var initJson = await initDriveUpload(baseUrl, {
            file_name: driveFileName,
            file_size: String(file.size),
            mime_type: file.type || 'application/pdf',
            subject_id: String(opts.subjectId || ''),
            chapter_id: String(opts.chapterId || ''),
            material_type: String(opts.materialType || 'book')
        });

        if (!initJson || !initJson.success || !initJson.upload_url) {
            throw new Error((initJson && initJson.message) || 'Could not initialize Google Drive upload.');
        }

        var chunkSize = Number(initJson.chunk_size || (5 * 1024 * 1024));
        var uploadUrl = initJson.upload_url;
        var start = 0;

        while (start < file.size) {
            var end = Math.min(start + chunkSize, file.size);
            var chunk = file.slice(start, end);
            var putResp = await fetch(uploadUrl, {
                method: 'PUT',
                headers: { 'Content-Range': 'bytes ' + start + '-' + (end - 1) + '/' + file.size },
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
                return driveFile.id;
            } else {
                throw new Error('Google Drive upload failed (HTTP ' + putResp.status + ').');
            }
        }
        throw new Error('Google Drive upload ended unexpectedly.');
    }

    w.NexGdriveMaterialUpload = { uploadFile: uploadFile };
})(window);
