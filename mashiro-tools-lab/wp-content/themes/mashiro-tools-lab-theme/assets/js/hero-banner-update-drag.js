(function () {
    var mqDesktop = window.matchMedia('(min-width: 641px)');
    var storageKey = 'mtlHeroBannerUpdatePositionV4';
    var banner = document.querySelector('.hero-banner');
    var panel = document.querySelector('.hero-banner-update');
    var label = panel ? panel.querySelector('.hero-banner-update__label') : null;

    if (!banner || !panel || !label) {
        return;
    }

    function isDesktop() {
        return mqDesktop.matches;
    }

    function clamp(value, min, max) {
        return Math.min(Math.max(value, min), max);
    }

    function getBounds() {
        return {
            maxLeft: Math.max(0, banner.clientWidth - panel.offsetWidth),
            maxTop: Math.max(0, banner.clientHeight - panel.offsetHeight)
        };
    }

    function applyPosition(pos) {
        var bounds = getBounds();
        var left = clamp(pos.left, 0, bounds.maxLeft);
        var top = clamp(pos.top, 0, bounds.maxTop);
        panel.style.left = left + 'px';
        panel.style.top = top + 'px';
        panel.style.transform = 'none';
        return { left: left, top: top };
    }

    function savePosition(pos) {
        try {
            localStorage.setItem(storageKey, JSON.stringify(pos));
        } catch (e) {
            // ignore write failures
        }
    }

    function loadPosition() {
        try {
            var raw = localStorage.getItem(storageKey);
            if (!raw) {
                return null;
            }
            var parsed = JSON.parse(raw);
            if (!parsed || typeof parsed.left !== 'number' || typeof parsed.top !== 'number') {
                return null;
            }
            return parsed;
        } catch (e) {
            return null;
        }
    }

    function clearPosition() {
        panel.style.left = '';
        panel.style.top = '';
        panel.style.transform = '';
        try {
            localStorage.removeItem(storageKey);
        } catch (e) {
            // ignore write failures
        }
    }

    function getCurrentPosition() {
        var rect = panel.getBoundingClientRect();
        var bRect = banner.getBoundingClientRect();
        return {
            left: rect.left - bRect.left,
            top: rect.top - bRect.top
        };
    }

    if (isDesktop()) {
        var loaded = loadPosition();
        if (loaded) {
            applyPosition(loaded);
        }
    }

    var enableAdjuster = false;
    if (enableAdjuster && document.body.classList.contains('logged-in')) {
        var adjuster = document.createElement('div');
        adjuster.className = 'hero-banner-update-adjuster';
        adjuster.innerHTML =
            '<p class="hero-banner-update-adjuster__title">更新情報の位置調整</p>' +
            '<div class="hero-banner-update-adjuster__grid">' +
            '<button type="button" class="hero-banner-update-adjuster__btn" data-dx="-10" data-dy="0">←</button>' +
            '<button type="button" class="hero-banner-update-adjuster__btn" data-dx="10" data-dy="0">→</button>' +
            '<button type="button" class="hero-banner-update-adjuster__btn" data-dx="0" data-dy="-10">↑</button>' +
            '<button type="button" class="hero-banner-update-adjuster__btn" data-dx="0" data-dy="10">↓</button>' +
            '</div>' +
            '<div class="hero-banner-update-adjuster__actions">' +
            '<button type="button" class="hero-banner-update-adjuster__action" data-action="reset">リセット</button>' +
            '</div>';
        banner.appendChild(adjuster);

        function nudge(dx, dy) {
            if (!isDesktop()) {
                return;
            }
            var current = getCurrentPosition();
            var applied = applyPosition({
                left: current.left + dx,
                top: current.top + dy
            });
            savePosition(applied);
        }

        adjuster.addEventListener('click', function (event) {
            var target = event.target;
            if (!(target instanceof HTMLElement)) {
                return;
            }

            if (target.hasAttribute('data-action') && target.getAttribute('data-action') === 'reset') {
                clearPosition();
                return;
            }

            if (!target.hasAttribute('data-dx') || !target.hasAttribute('data-dy')) {
                return;
            }

            var dx = parseInt(target.getAttribute('data-dx') || '0', 10);
            var dy = parseInt(target.getAttribute('data-dy') || '0', 10);
            if (!Number.isFinite(dx) || !Number.isFinite(dy)) {
                return;
            }
            nudge(dx, dy);
        });
    }

    function onViewportChange() {
        if (!isDesktop()) {
            return;
        }
        var pos = loadPosition();
        if (pos) {
            applyPosition(pos);
        }
    }

    if (typeof mqDesktop.addEventListener === 'function') {
        mqDesktop.addEventListener('change', onViewportChange);
    } else if (typeof mqDesktop.addListener === 'function') {
        mqDesktop.addListener(onViewportChange);
    }

    window.addEventListener('resize', function () {
        if (!isDesktop()) {
            return;
        }
        var pos = loadPosition();
        if (pos) {
            applyPosition(pos);
        }
    });
})();
