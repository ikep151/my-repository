(function () {
    var section = document.querySelector('.tech-topics');
    if (!section) {
        return;
    }
    var btn = section.querySelector('.tech-topics-toggle');
    if (!btn) {
        return;
    }

    var mqMobile = window.matchMedia('(max-width: 1024px)');
    var labels = window.mtlTechTopics || { showMore: 'さらに表示', showLess: '表示を減らす' };

    function getPhase() {
        var v = parseInt(section.getAttribute('data-tech-phase') || '0', 10);
        if (v < 0 || v > 2) {
            return 0;
        }
        return v;
    }

    function setPhase(p) {
        section.setAttribute('data-tech-phase', String(p));
    }

    function isMobile() {
        return mqMobile.matches;
    }

    /** 表示を減らす状態（最終段まで開いている）か */
    function isCollapseMode() {
        var p = getPhase();
        if (isMobile()) {
            return p === 2;
        }
        return p === 1;
    }

    function updateButton() {
        var collapse = isCollapseMode();
        section.classList.toggle('tech-topics--toggle-collapse', collapse);
        btn.setAttribute('aria-expanded', collapse ? 'true' : 'false');
        btn.textContent = collapse ? labels.showLess : labels.showMore;
    }

    btn.addEventListener('click', function () {
        var p = getPhase();
        if (isMobile()) {
            if (p === 0) {
                setPhase(1);
            } else if (p === 1) {
                setPhase(2);
            } else {
                setPhase(0);
            }
        } else {
            setPhase(p === 0 ? 1 : 0);
        }
        updateButton();
    });

    function onViewportChange() {
        setPhase(0);
        updateButton();
    }

    if (typeof mqMobile.addEventListener === 'function') {
        mqMobile.addEventListener('change', onViewportChange);
    } else if (typeof mqMobile.addListener === 'function') {
        mqMobile.addListener(onViewportChange);
    }

    setPhase(0);
    updateButton();
})();
