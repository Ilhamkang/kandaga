/* Hovercard ringkas untuk kartu hasil pencarian naskah.
 * Perilaku: langsung muncul saat hover, mengambang di dekat kursor (bukan
 * menempel di atas/bawah kartu), tetap terbuka saat kursor masuk ke kartu,
 * dan hilang setelah jeda singkat saat kursor keluar. Posisi di-clamp agar
 * tidak terpotong viewport. Perangkat tanpa hover tetap tap-through ke detail. */
(function (window, document) {
    'use strict';

    if (!window.matchMedia || !window.matchMedia('(hover: hover)').matches) return;

    var HIDE_DELAY = 180;
    var OFFSET = 14;
    var MARGIN = 12;
    var MIN_OVERLAP = 32;

    var activeHost = null;
    var hideTimer = null;
    var pointer = { x: 0, y: 0 };

    function cardFor(host) {
        if (!host) return null;
        return document.getElementById(host.getAttribute('data-kandaga-hovercard'));
    }

    /* Pemicu dan kartunya dianggap satu "klaster", sehingga memindahkan
     * kursor dari kartu hasil ke tooltip tidak memicu penutupan. */
    function clusterHost(target) {
        if (!target || !target.closest) return null;
        var host = target.closest('[data-kandaga-hovercard]');
        if (host) return host;
        var card = target.closest('.kandaga-hovercard');
        if (card && activeHost && cardFor(activeHost) === card) return activeHost;
        return null;
    }

    function cancelHide() {
        if (hideTimer !== null) {
            window.clearTimeout(hideTimer);
            hideTimer = null;
        }
    }

    function clamp(value, min, max) {
        if (max < min) return min;
        return Math.min(Math.max(value, min), max);
    }

    function setPointer(event) {
        pointer.x = event.clientX;
        pointer.y = event.clientY;
    }

    function setPointerFromHost(host) {
        var rect = host.getBoundingClientRect();
        pointer.x = rect.left + rect.width / 2;
        pointer.y = rect.top + rect.height / 2;
    }

    function place(card, host) {
        var rect = card.getBoundingClientRect();
        var hostRect = host.getBoundingClientRect();
        var viewWidth = document.documentElement.clientWidth;
        var viewHeight = document.documentElement.clientHeight;

        /*Di depan kursor: kanan-bawah, balik ke kiri/atas bila mepet tepi.*/
        var left = pointer.x + OFFSET;
        var top = pointer.y + OFFSET;
        if (left + rect.width > viewWidth - MARGIN) left = pointer.x - rect.width - OFFSET;
        if (top + rect.height > viewHeight - MARGIN) top = pointer.y - rect.height - OFFSET;

        /*Tooltip wajib masih menyentuh kartu yang di-hover, berapa pun posisi
         * kursor di dalamnya. Overlap dibatasi setengah ukuran kartu agar tetap
         * mungkin pada kartu kecil. */
        var overlapX = Math.min(MIN_OVERLAP, hostRect.width / 2);
        var overlapY = Math.min(MIN_OVERLAP, hostRect.height / 2);
        left = Math.max(left, hostRect.left + overlapX - rect.width);
        left = Math.min(left, hostRect.right - overlapX);
        top = Math.max(top, hostRect.top + overlapY - rect.height);
        top = Math.min(top, hostRect.bottom - overlapY);

        left = clamp(left, MARGIN, viewWidth - rect.width - MARGIN);
        top = clamp(top, MARGIN, viewHeight - rect.height - MARGIN);

        card.style.left = Math.round(left) + 'px';
        card.style.top = Math.round(top) + 'px';
        card.style.right = 'auto';
        card.style.bottom = 'auto';
    }

    function hideNow(host) {
        cancelHide();
        if (!host) return;
        var card = cardFor(host);
        if (card) {
            card.classList.remove('is-visible');
            card.setAttribute('aria-hidden', 'true');
        }
        host.classList.remove('is-hovercard-open');
        host.removeAttribute('aria-describedby');
        if (activeHost === host) activeHost = null;
    }

    function showNow(host) {
        if (activeHost === host) return;
        if (activeHost) hideNow(activeHost);

        var card = cardFor(host);
        if (!card) return;

        activeHost = host;
        host.classList.add('is-hovercard-open');
        host.setAttribute('aria-describedby', card.id);
        card.setAttribute('aria-hidden', 'false');
        card.classList.add('is-visible');
        place(card, host);
    }

    function scheduleHide(host) {
        if (!host || host.contains(document.activeElement)) return;
        cancelHide();
        hideTimer = window.setTimeout(function () {
            hideTimer = null;
            if (activeHost === host) hideNow(host);
        }, HIDE_DELAY);
    }

    document.addEventListener('mouseover', function (event) {
        var host = clusterHost(event.target);
        if (!host) return;
        if (activeHost === host) {
            /*Jangan reposition: kartu harus diam agar kursor bisa masuk.*/
            cancelHide();
            return;
        }
        setPointer(event);
        showNow(host);
    });

    document.addEventListener('mouseout', function (event) {
        var fromHost = clusterHost(event.target);
        if (!fromHost) return;
        if (clusterHost(event.relatedTarget) === fromHost) return;
        if (activeHost === fromHost) scheduleHide(fromHost);
    });

    document.addEventListener('focusin', function (event) {
        var host = clusterHost(event.target);
        if (!host) return;
        cancelHide();
        setPointerFromHost(host);
        showNow(host);
    });

    document.addEventListener('focusout', function (event) {
        var fromHost = clusterHost(event.target);
        if (!fromHost) return;
        if (clusterHost(event.relatedTarget) === fromHost) return;
        hideNow(fromHost);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && activeHost) hideNow(activeHost);
    });

    function reposition() {
        if (!activeHost) return;
        var card = cardFor(activeHost);
        if (card) place(card, activeHost);
    }

    window.addEventListener('scroll', reposition, true);
    window.addEventListener('resize', reposition);
})(window, document);
