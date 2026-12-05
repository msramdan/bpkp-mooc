/* Navigasi soal ala CBT: nomor soal, status terjawab, lompat ke soal. */
(function () {
    'use strict';

    function init() {
        var nav = document.getElementById('quizNav');
        var form = document.getElementById('surveySubmitForm');
        if (!nav || !form) return;

        var items = Array.prototype.slice.call(form.querySelectorAll('[data-quiz-q]'));
        var dots = {};
        nav.querySelectorAll('[data-quiz-dot]').forEach(function (d) { dots[d.getAttribute('data-quiz-dot')] = d; });
        var countEl = nav.querySelector('[data-quiz-answered]');
        var bar = nav.querySelector('[data-quiz-progress]');
        var tried = false;

        function isAnswered(item) {
            var ok = false;
            item.querySelectorAll('input[type=radio], input[type=checkbox]').forEach(function (el) { if (el.checked) ok = true; });
            item.querySelectorAll('textarea').forEach(function (el) { if (el.value.trim() !== '') ok = true; });
            return ok;
        }

        function refresh() {
            var answered = 0;
            items.forEach(function (item) {
                var no = item.getAttribute('data-quiz-q');
                var dot = dots[no];
                var done = isAnswered(item);
                if (done) answered++;
                if (!dot) return;
                dot.classList.toggle('is-answered', done);
                dot.classList.toggle('is-missing', tried && !done && !!item.querySelector('[required]'));
                dot.setAttribute('aria-label', dot.textContent.trim() + (done ? ' – terjawab' : ''));
            });
            if (countEl) countEl.textContent = answered;
            if (bar) bar.style.width = (items.length ? Math.round(answered / items.length * 100) : 0) + '%';
        }

        form.addEventListener('change', refresh);
        form.addEventListener('input', function (e) { if (e.target.tagName === 'TEXTAREA') refresh(); });
        form.addEventListener('submit', function () { tried = true; refresh(); }, true);

        // Lompat ke soal: gulir halus dengan jarak dari header + panel navigasi.
        nav.addEventListener('click', function (e) {
            var dot = e.target.closest('[data-quiz-dot]');
            if (!dot) return;
            e.preventDefault();
            var target = form.querySelector('[data-quiz-q="' + dot.getAttribute('data-quiz-dot') + '"]');
            if (!target) return;
            var offset = nav.getBoundingClientRect().height + 90;
            window.scrollTo({ top: target.getBoundingClientRect().top + window.pageYOffset - offset, behavior: 'smooth' });
            var input = target.querySelector('input, textarea');
            if (input) setTimeout(function () { input.focus({ preventScroll: true }); }, 350);
        });

        // Soal yang sedang dibaca ditandai di navigasi.
        if ('IntersectionObserver' in window) {
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (en) {
                    if (!en.isIntersecting) return;
                    Object.keys(dots).forEach(function (k) { dots[k].classList.remove('is-current'); });
                    var d = dots[en.target.getAttribute('data-quiz-q')];
                    if (d) d.classList.add('is-current');
                });
            }, { rootMargin: '-35% 0px -55% 0px' });
            items.forEach(function (it) { io.observe(it); });
        }

        var toggle = nav.querySelector('[data-quiz-toggle]');
        if (toggle) {
            toggle.addEventListener('click', function () {
                var collapsed = nav.classList.toggle('is-collapsed');
                toggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            });
        }

        refresh();
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
