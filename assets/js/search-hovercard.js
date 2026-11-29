/* Hovercard ringkas untuk kartu hasil pencarian naskah.
 * Hanya aktif pada perangkat yang benar-benar memiliki hover; keyboard focus
 * juga memicu kartu ini, Escape menutupnya, dan tap di mobile tetap ke detail. */
(function (window, document) {
    'use strict';

    if (!window.matchMedia || !window.matchMedia('(hover: hover)').matches) return;

    var activeHost = null;

    function place(card, host) {
        var hostRect = host.getBoundingClientRect();
        var cardRect = card.getBoundingClientRect();
        var maxLeft = Math.max(8, hostRect.width - cardRect.width - 8);
        var left = Math.min(Math.max((hostRect.width - cardRect.width) / 2, 8), maxLeft);

        card.style.left = left + 'px';
        card.style.right = 'auto';
        card.style.top = 'auto';
        card.style.bottom = 'calc(100% + 10px)';

        if (hostRect.top - cardRect.height - 10 < 8) {
            card.style.top = 'calc(100% + 10px)';
            card.style.bottom = 'auto';
        }
    }

    function hide(host) {
        if (!host) return;
        var card = document.getElementById(host.getAttribute('data-kandaga-hovercard'));
        if (card) {
            card.classList.remove('is-visible');
            card.setAttribute('aria-hidden', 'true');
        }
        host.classList.remove('is-hovercard-open');
        host.removeAttribute('aria-describedby');
        if (activeHost === host) activeHost = null;
    }

    function show(host) {
        if (activeHost === host) return;
        if (activeHost) hide(activeHost);

        var card = document.getElementById(host.getAttribute('data-kandaga-hovercard'));
        if (!card) return;

        activeHost = host;
        host.classList.add('is-hovercard-open');
        host.setAttribute('aria-describedby', card.id);
        card.setAttribute('aria-hidden', 'false');
        card.classList.add('is-visible');
        place(card, host);
    }

    document.addEventListener('mouseover', function (event) {
        var host = event.target.closest('[data-kandaga-hovercard]');
        if (host) show(host);
    });

    document.addEventListener('mouseout', function (event) {
        var host = event.target.closest('[data-kandaga-hovercard]');
        if (!host || host.contains(event.relatedTarget)) return;
        hide(host);
    });

    document.addEventListener('focusin', function (event) {
        var host = event.target.closest('[data-kandaga-hovercard]');
        if (host) show(host);
    });

    document.addEventListener('focusout', function (event) {
        var host = event.target.closest('[data-kandaga-hovercard]');
        if (!host || host.contains(event.relatedTarget)) return;
        hide(host);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && activeHost) hide(activeHost);
    });

    window.addEventListener('scroll', function () {
        if (activeHost) hide(activeHost);
    }, true);
})(window, document);
