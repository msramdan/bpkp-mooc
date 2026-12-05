/* File Manager — unggah (dengan progres), detail & ubah, hapus. */
(function () {
    var cfg = window.FM_CONFIG || {};
    var t = cfg.i18n || {};
    var token = (document.querySelector('meta[name=csrf-token]') || {}).content;

    function esc(v) {
        return String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }
    function toast(msg, type) {
        if (window.BpkpBootstrapToast) { BpkpBootstrapToast.show(msg, type || 'success'); }
    }
    function alertError(msg) {
        if (window.Swal) { Swal.fire({ icon: 'error', title: t.failed || 'Gagal', text: msg || t.error }); } else { alert(msg || t.error); }
    }

    // ---------- Panel unggah ----------
    var panel = document.getElementById('fmUpload');
    document.querySelectorAll('[data-fm-toggle-upload]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            panel.hidden = !panel.hidden;
            document.querySelectorAll('[data-fm-toggle-upload][aria-expanded]').forEach(function (b) { b.setAttribute('aria-expanded', String(!panel.hidden)); });
            if (!panel.hidden) { panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }
        });
    });

    var drop = document.querySelector('[data-fm-drop]');
    var input = document.querySelector('[data-fm-input]');
    var queue = document.querySelector('[data-fm-queue]');
    var kategori = document.querySelector('[data-fm-kategori]');

    if (drop && input) {
        ['dragenter', 'dragover'].forEach(function (ev) {
            drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('is-over'); });
        });
        ['dragleave', 'drop'].forEach(function (ev) {
            drop.addEventListener(ev, function () { drop.classList.remove('is-over'); });
        });
        drop.addEventListener('drop', function (e) {
            e.preventDefault();
            if (e.dataTransfer && e.dataTransfer.files.length) { uploadAll(Array.prototype.slice.call(e.dataTransfer.files, 0, 20)); }
        });
        input.addEventListener('change', function () {
            if (input.files.length) { uploadAll(Array.prototype.slice.call(input.files, 0, 20)); }
            input.value = '';
        });
    }

    function isVideo(name) {
        var ext = (name.split('.').pop() || '').toLowerCase();
        return (cfg.videoExts || []).indexOf(ext) !== -1;
    }

    function uploadAll(files) {
        var rows = files.map(function (file) {
            var li = document.createElement('li');
            li.innerHTML = '<span class="fm-queue__name">' + esc(file.name) + '</span>' +
                '<span class="fm-queue__state">' + esc(t.uploading) + '…</span>' +
                '<span class="fm-queue__bar"><span></span></span>';
            queue.appendChild(li);
            return { file: file, li: li };
        });

        var changed = false;
        var i = 0;
        (function next() {
            if (i >= rows.length) {
                if (changed) {
                    var done = document.createElement('li');
                    done.innerHTML = '<span class="fm-queue__msg">' + esc(t.doneReload) + '</span>';
                    queue.appendChild(done);
                    setTimeout(function () { window.location.reload(); }, 1100);
                }
                return;
            }
            var row = rows[i++];
            var limitKb = isVideo(row.file.name) ? cfg.videoMaxKb : cfg.docMaxKb;
            if (row.file.size > limitKb * 1024) {
                finish(row.li, 'error', t.tooBig + ' (' + Math.round(limitKb / 1024) + ' MB)');
                next();
                return;
            }
            send(row, function (ok) { if (ok) { changed = true; } next(); });
        })();
    }

    function send(row, cb) {
        var fd = new FormData();
        fd.append('files[]', row.file);
        if (kategori && kategori.value) { fd.append('kategori', kategori.value); }

        var xhr = new XMLHttpRequest();
        xhr.open('POST', cfg.storeUrl);
        xhr.setRequestHeader('X-CSRF-TOKEN', token);
        xhr.setRequestHeader('Accept', 'application/json');
        var bar = row.li.querySelector('.fm-queue__bar span');
        var state = row.li.querySelector('.fm-queue__state');
        xhr.upload.addEventListener('progress', function (e) {
            if (e.lengthComputable) {
                var pct = Math.round(e.loaded / e.total * 100);
                bar.style.width = pct + '%';
                state.textContent = t.uploading + ' ' + pct + '%';
            }
        });
        xhr.onload = function () {
            var res = {};
            try { res = JSON.parse(xhr.responseText); } catch (e) { /* abaikan */ }
            if (xhr.status >= 200 && xhr.status < 300 && res.results && res.results[0]) {
                var r = res.results[0];
                finish(row.li, r.status, r.status === 'saved' ? '' : r.message);
                cb(r.status !== 'error');
            } else {
                var msg = (res.errors && Object.values(res.errors)[0] && Object.values(res.errors)[0][0]) || res.message || t.error;
                finish(row.li, 'error', msg);
                cb(false);
            }
        };
        xhr.onerror = function () { finish(row.li, 'error', t.error); cb(false); };
        xhr.send(fd);
    }

    function finish(li, status, message) {
        var cls = { saved: 'is-saved', reused: 'is-reused', error: 'is-error' }[status] || 'is-error';
        var label = { saved: t.saved, reused: t.reused, error: t.failed }[status] || t.failed;
        li.classList.add(cls);
        li.querySelector('.fm-queue__bar span').style.width = '100%';
        li.querySelector('.fm-queue__state').textContent = label;
        if (message) {
            var m = document.createElement('span');
            m.className = 'fm-queue__msg';
            m.textContent = message;
            li.appendChild(m);
        }
    }

    // ---------- Filter otomatis ----------
    document.querySelectorAll('[data-fm-autosubmit]').forEach(function (sel) {
        sel.addEventListener('change', function () { sel.form.submit(); });
    });

    // ---------- Hapus ----------
    document.querySelectorAll('[data-fm-delete]').forEach(function (btn) {
        btn.addEventListener('click', function () { confirmDelete(btn.dataset.fmDelete, btn.dataset.title); });
    });

    function confirmDelete(url, title) {
        var go = function () {
            fetch(url, {
                method: 'DELETE', credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token }
            }).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, body: j }; }); })
              .then(function (res) {
                  if (!res.ok) { throw new Error(res.body.message); }
                  toast(res.body.message);
                  setTimeout(function () { window.location.reload(); }, 500);
              })
              .catch(function (e) { alertError(e.message); });
        };
        if (!window.Swal) { if (confirm(t.deleteTitle + '\n' + title)) { go(); } return; }
        Swal.fire({
            icon: 'warning', title: t.deleteTitle, html: '<b>' + esc(title) + '</b><br><span class="fs-13">' + esc(t.deleteText) + '</span>',
            showCancelButton: true, confirmButtonText: t.yesDelete, cancelButtonText: t.cancel, confirmButtonColor: '#d33a3a'
        }).then(function (r) { if (r.isConfirmed) { go(); } });
    }

    // ---------- Detail ----------
    var detailEl = document.getElementById('fmDetail');
    if (!detailEl) { return; }
    var detailBody = detailEl.querySelector('[data-fm-detail-body]');
    var detailTitle = document.getElementById('fmDetailTitle');

    document.querySelectorAll('[data-fm-detail]').forEach(function (btn) {
        btn.addEventListener('click', function () { openDetail(btn.dataset.fmDetail); });
    });

    function preview(f) {
        if (f.kind === 'video') { return '<video src="' + esc(f.url) + '" controls preload="metadata"></video>'; }
        if (f.kind === 'gambar') { return '<img src="' + esc(f.url) + '" alt="">'; }
        if (f.ext === 'pdf') { return '<iframe src="' + esc(f.url) + '#toolbar=0" title="' + esc(f.title) + '"></iframe>'; }
        return '<div class="text-center p-3"><i class="' + esc(f.icon) + ' fs-1 d-block mb-1"></i><span class="fs-13">' + esc(t.noPreview) + '</span></div>';
    }

    function openDetail(url) {
        detailBody.innerHTML = '<div class="text-muted fs-13">…</div>';
        bootstrap.Offcanvas.getOrCreateInstance(detailEl).show();
        fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (r) { if (!r.ok) { throw r; } return r.json(); })
            .then(function (res) { renderDetail(res.file, res.usages); })
            .catch(function () { detailBody.innerHTML = '<div class="text-danger fs-13">' + esc(t.error) + '</div>'; });
    }

    function renderDetail(f, usages) {
        detailTitle.textContent = f.title;
        var cats = (cfg.categories || []).map(function (c) {
            return '<option value="' + esc(c) + '"' + (c === f.kategori ? ' selected' : '') + '>' + esc(c) + '</option>';
        }).join('');
        var uses = usages.length
            ? '<ul class="fm-uses">' + usages.map(function (u) {
                return '<li><a href="' + esc(u.url) + '"><span class="fw-semibold">' + esc(u.course) + '</span><small>' + esc(u.lesson) + (u.kategori ? ' · ' + esc(u.kategori) : '') + '</small></a></li>';
            }).join('') + '</ul>'
            : '<div class="fm-uses__empty">' + esc(t.notUsed) + '</div>';

        detailBody.innerHTML =
            '<div class="fm-detail__preview fm-kind--' + esc(f.kind) + '">' + preview(f) + '</div>' +
            '<form data-fm-edit class="d-flex flex-column gap-2">' +
            '  <div><label class="form-label fs-13 mb-1" for="fmEditTitle">' + esc(t.title) + '</label>' +
            '  <input id="fmEditTitle" name="title" class="form-control" maxlength="255" required value="' + esc(f.title) + '"></div>' +
            '  <div><label class="form-label fs-13 mb-1" for="fmEditKategori">' + esc(t.category) + '</label>' +
            '  <select id="fmEditKategori" name="kategori" class="form-select"><option value="">' + esc(t.noCategory) + '</option>' + cats + '</select></div>' +
            '  <div class="d-flex gap-2 mt-1">' +
            '    <button type="submit" class="btn btn-primary btn-sm">' + esc(t.save) + '</button>' +
            '    <a href="' + esc(f.url) + '" target="_blank" rel="noopener" class="btn btn-light btn-sm"><i class="ri-external-link-line me-1"></i>' + esc(t.open) + '</a>' +
            '    <button type="button" class="btn btn-light btn-sm" data-fm-copy><i class="ri-file-copy-line me-1"></i>' + esc(t.copy) + '</button>' +
            '  </div>' +
            '</form>' +
            '<dl>' +
            '  <dt>' + esc(t.type) + '</dt><dd>' + esc(f.kind_label) + ' · ' + esc(String(f.ext).toUpperCase()) + '</dd>' +
            '  <dt>' + esc(t.size) + '</dt><dd>' + esc(f.size_h) + '</dd>' +
            '  <dt>' + esc(t.original) + '</dt><dd>' + esc(f.original_name) + '</dd>' +
            '  <dt>' + esc(t.uploadedAt) + '</dt><dd>' + esc(f.created_at || '-') + '</dd>' +
            '</dl>' +
            '<div><p class="fm-detail__section">' + esc(t.usedIn) + ' (' + usages.length + ')</p>' + uses + '</div>';

        detailBody.querySelector('[data-fm-copy]').addEventListener('click', function () {
            if (navigator.clipboard) { navigator.clipboard.writeText(f.url).then(function () { toast(t.copied); }); }
        });
        var form = detailBody.querySelector('[data-fm-edit]');
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var btn = form.querySelector('[type=submit]');
            btn.disabled = true;
            fetch(f.update_url, {
                method: 'PUT', credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({ title: form.title.value, kategori: form.kategori.value || null })
            }).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, body: j }; }); })
              .then(function (res) {
                  if (!res.ok) { throw new Error(res.body.message); }
                  toast(res.body.message);
                  setTimeout(function () { window.location.reload(); }, 600);
              })
              .catch(function (err) { alertError(err.message); })
              .finally(function () { btn.disabled = false; });
        });
    }
})();
