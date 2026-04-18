(function () {
    var mq = window.matchMedia('(min-width: 1025px)');

    function sync() {
        var open = mq.matches;
        document.querySelectorAll('details.mtl-primary-nav-accordion').forEach(function (el) {
            if (open) {
                el.setAttribute('open', '');
            } else {
                el.removeAttribute('open');
            }
        });
    }

    if (typeof mq.addEventListener === 'function') {
        mq.addEventListener('change', sync);
    } else if (typeof mq.addListener === 'function') {
        mq.addListener(sync);
    }
    sync();
})();
