/**
 * 会話ブロック: ショートコードがブロック経路で展開されない／CSS がキャッシュで古い場合のフォールバック。
 */
(function () {
    var CRITICAL =
        '.mtl-line-msg--hakase .mtl-line-msg__bubble{--mtl-line-hakase-face:rgba(58,128,198,.92);--mtl-line-hakase-edge:rgba(100,168,255,.95);background:var(--mtl-line-hakase-face)!important;border:2px solid var(--mtl-line-hakase-edge)!important;box-shadow:0 2px 10px rgba(20,50,100,.28),0 0 0 1px rgba(95,145,255,.28),0 0 22px rgba(90,155,255,.22)!important;}' +
        '.mtl-line-msg--hakase .mtl-line-msg__bubble::before{border-color:transparent var(--mtl-line-hakase-edge) transparent transparent!important;filter:none!important;}' +
        '.mtl-line-msg--hakase .mtl-line-msg__bubble::after{border-color:transparent var(--mtl-line-hakase-face) transparent transparent!important;}' +
        '.mtl-line-msg--ringo .mtl-line-msg__bubble{--mtl-line-ringo-face:rgba(14,72,82,.96);--mtl-line-ringo-edge:rgba(100,168,255,.95);background:var(--mtl-line-ringo-face)!important;border:2px solid var(--mtl-line-ringo-edge)!important;box-shadow:0 2px 12px rgba(10,40,75,.38),0 0 0 1px rgba(95,145,255,.28),0 0 24px rgba(90,155,255,.2)!important;}' +
        '.mtl-line-msg--ringo .mtl-line-msg__bubble::before{border-color:transparent transparent transparent var(--mtl-line-ringo-edge)!important;filter:none!important;}' +
        '.mtl-line-msg--ringo .mtl-line-msg__bubble::after{border-color:transparent transparent transparent var(--mtl-line-ringo-face)!important;}';

    function injectCriticalIfMissing() {
        if (document.getElementById('mtl-line-chat-inline-css')) {
            return;
        }
        if (document.getElementById('mtl-line-chat-forced')) {
            return;
        }
        var s = document.createElement('style');
        s.id = 'mtl-line-chat-forced';
        s.textContent = CRITICAL;
        document.head.appendChild(s);
    }

    function run() {
        injectCriticalIfMissing();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run);
    } else {
        run();
    }
})();
