(function () {
    'use strict';

    var dialog = document.getElementById('mtl-screenshot-lightbox');
    if (!dialog || typeof dialog.showModal !== 'function') {
        return;
    }

    var img = dialog.querySelector('.mtl-screenshot-lightbox__img');
    if (!img) {
        return;
    }

    var lastTrigger = null;

    dialog.addEventListener('close', function () {
        img.removeAttribute('src');
        img.alt = '';
        if (lastTrigger && typeof lastTrigger.focus === 'function') {
            lastTrigger.focus();
        }
        lastTrigger = null;
    });

    dialog.addEventListener('click', function (e) {
        if (e.target === dialog) {
            dialog.close();
        }
    });

    document.querySelectorAll('.software-screenshots__trigger').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var src = btn.getAttribute('data-full-src');
            var altText = btn.getAttribute('data-img-alt') || '';
            if (!src) {
                return;
            }
            lastTrigger = btn;
            img.removeAttribute('src');
            img.alt = altText;
            img.src = src;
            dialog.showModal();
            var closeBtn = dialog.querySelector('.mtl-screenshot-lightbox__close');
            if (closeBtn) {
                closeBtn.focus();
            }
        });
    });
}());
