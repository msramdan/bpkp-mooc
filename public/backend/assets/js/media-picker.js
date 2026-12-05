/*
 * Pemilih file dari File Manager di form aktivitas kursus (Video / Berkas / Penugasan).
 * Nilai yang dikirim: input hidden media_file_id. Unggahan baru tetap lewat input file biasa.
 * admin-topics.js memanggil FmPicker.reset(tipe) setiap kali form dibuka / tipe berubah.
 */
(function () {
    var cfg = window.FM_PICKER || {};
    var t = cfg.i18n || {};
    var hidden = document.getElementById('activityMediaFileId');
    var form = document.getElementById('activityCreateForm');
    if (!hidden || !form) { return; }

    var currentType = '';
    var timers = {};

    var ICONS = { pdf: 'ri-file-pdf-2-line', doc: 'ri-file-word-2-line', docx: 'ri-file-word-2-line', ppt: 'ri-file-ppt-2-line', pptx: 'ri-file-ppt-2-line', xls: 'ri-file-excel-2-line', xlsx: 'ri-file-excel-2-line', zip: 'ri-file-zip-line', rar: 'ri-file-zip-line', txt: 'ri-file-text-line' };

    function esc(v) {
        return String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }
    function parts(field) {
        return {
            source: form.querySelector('[data-fm-source="' + field + '"]'),
            library: form.querySelector('[data-fm-library="' + field + '"]'),
            picked: form.querySelector('[data-fm-picked="' + field + '"]'),
            upload: form.querySelector('[data-fm-upload="' + field + '"]'),
            input: form.querySelector('[name="' + (field === 'video' ? 'video_file' : 'berkas_file') + '"]')
        };
    }
    function extsFor(field) {
        var ex = cfg.exts || {};
        if (field === 'video') { return ex.video || []; }
        return currentType === 'penugasan' ? (ex.penugasan || []) : (ex.berkas || []);
    }

    function setMode(field, mode) {
        var p = parts(field);
        if (!p.source) { return; }
        p.source.querySelectorAll('button').forEach(function (b) {
            var on = b.dataset.mode === mode;
            b.classList.toggle('is-active', on);
            b.setAttribute('aria-selected', String(on));
        });
        var lib = mode === 'library';
        p.upload.hidden = lib;
        p.library.hidden = !lib;
        p.picked.hidden = true;
        if (lib) {
            if (p.input) {
                if (p.input.dataset.fmWasRequired === undefined) { p.input.dataset.fmWasRequired = p.input.required ? '1' : '0'; }
                p.input.required = false;
                p.input.value = '';
            }
            load(field);
            var q = p.library.querySelector('[data-fm-q]');
            if (q) { setTimeout(function () { q.focus(); }, 50); }
        } else {
            hidden.value = '';
            if (p.input && p.input.dataset.fmWasRequired !== undefined) {
                p.input.required = p.input.dataset.fmWasRequired === '1';
                delete p.input.dataset.fmWasRequired;
            }
        }
    }

    function load(field) {
        var p = parts(field);
        var list = p.library.querySelector('[data-fm-list]');
        var q = p.library.querySelector('[data-fm-q]').value.trim();
        var cat = p.library.querySelector('[data-fm-cat]').value;
        var url = cfg.searchUrl + '?' + new URLSearchParams({ q: q, kategori: cat, ext: extsFor(field).join(',') }).toString();
        list.innerHTML = '<li class="fm-picker__state">' + esc(t.loading) + '</li>';
        fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (r) { if (!r.ok) { throw r; } return r.json(); })
            .then(function (res) { render(field, res.data || []); })
            .catch(function () { list.innerHTML = '<li class="fm-picker__state text-danger">' + esc(t.error) + '</li>'; });
    }

    function meta(f) {
        var used = f.usage_count > 0 ? String(t.usedIn || '').replace(':n', f.usage_count) : t.unused;
        var bits = [String(f.ext).toUpperCase(), f.size_h, used];
        if (f.courses && f.courses.length) { bits.push(f.courses.join(', ')); }
        return bits.join(' · ');
    }
    function icon(f) { return ICONS[f.ext] || (f.kind === 'video' ? 'ri-movie-2-line' : (f.kind === 'gambar' ? 'ri-image-line' : 'ri-file-line')); }

    function render(field, files) {
        var list = parts(field).library.querySelector('[data-fm-list]');
        if (!files.length) {
            list.innerHTML = '<li class="fm-picker__state">' + esc(t.empty) + '</li>';
            return;
        }
        list.innerHTML = files.map(function (f, i) {
            return '<li><button type="button" role="option" class="fm-pick fm-kind--' + esc(f.kind) + (hidden.value === f.id ? ' is-selected' : '') + '" data-i="' + i + '">' +
                '<span class="fm-pick__icon"><i class="' + icon(f) + '"></i></span>' +
                '<span class="d-block" style="min-width:0"><span class="fm-pick__name d-block">' + esc(f.title) + '</span>' +
                '<span class="fm-pick__meta d-block">' + esc(meta(f)) + '</span></span>' +
                '<i class="ri-checkbox-circle-fill fm-pick__check"></i></button></li>';
        }).join('');
        list.querySelectorAll('.fm-pick').forEach(function (btn) {
            btn.addEventListener('click', function () { pick(field, files[+btn.dataset.i]); });
        });
    }

    function pick(field, f) {
        var p = parts(field);
        hidden.value = f.id;
        p.library.hidden = true;
        p.picked.hidden = false;
        p.picked.className = 'fm-picked fm-kind--' + f.kind;
        p.picked.querySelector('[data-fm-picked-icon]').innerHTML = '<i class="' + icon(f) + '"></i>';
        p.picked.querySelector('[data-fm-picked-name]').textContent = f.title;
        p.picked.querySelector('[data-fm-picked-meta]').textContent = meta(f);
        var judul = form.querySelector('[name="judul"]');
        if (judul && !judul.value.trim()) { judul.value = f.title; }
    }

    // Wiring per field
    ['video', 'berkas'].forEach(function (field) {
        var p = parts(field);
        if (!p.source) { return; }
        p.source.querySelectorAll('button').forEach(function (b) {
            b.addEventListener('click', function () { setMode(field, b.dataset.mode); });
        });
        var q = p.library.querySelector('[data-fm-q]');
        q.addEventListener('input', function () {
            clearTimeout(timers[field]);
            timers[field] = setTimeout(function () { load(field); }, 280);
        });
        q.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); load(field); } });
        p.library.querySelector('[data-fm-cat]').addEventListener('change', function () { load(field); });
        p.picked.querySelector('[data-fm-unpick]').addEventListener('click', function () {
            p.picked.hidden = true;
            p.library.hidden = false;
            load(field);
        });
    });

    // Mode pustaka tapi belum memilih file yang wajib: tahan submit.
    form.addEventListener('submit', function (e) {
        ['video', 'berkas'].forEach(function (field) {
            var p = parts(field);
            var visible = p.source && p.source.offsetParent !== null;
            if (visible && !p.library.hidden && !hidden.value && p.input && p.input.dataset.fmWasRequired === '1') {
                e.preventDefault();
                e.stopImmediatePropagation();
                var list = p.library.querySelector('[data-fm-list]');
                list.insertAdjacentHTML('afterbegin', '<li class="fm-picker__state text-danger">' + esc(t.pickFirst) + '</li>');
            }
        });
    }, true);

    window.FmPicker = {
        reset: function (type) {
            currentType = type || '';
            hidden.value = '';
            ['video', 'berkas'].forEach(function (field) {
                var p = parts(field);
                if (!p.source) { return; }
                if (p.input) { delete p.input.dataset.fmWasRequired; }
                setMode(field, 'upload');
                // Paket H5P diproses per aktivitas, tidak bisa dipakai bersama.
                p.source.hidden = field === 'berkas' && currentType === 'h5p';
            });
        }
    };
})();
