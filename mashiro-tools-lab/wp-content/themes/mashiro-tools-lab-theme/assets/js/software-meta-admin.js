(function ($) {
    'use strict';

    $(function () {
        var $input = $('#mtl_software_download_url');
        var $btn = $('#mtl_software_download_pick_media');
        if (!$input.length || !$btn.length) {
            return;
        }

        var frame;

        $btn.on('click', function (e) {
            e.preventDefault();

            if (frame) {
                frame.open();
                return;
            }

            // library.type を付けない（付けると application/zip などが一覧から漏れるサーバーがある）
            frame = wp.media({
                title: (typeof mtlSoftwareMetaAdmin !== 'undefined' && mtlSoftwareMetaAdmin.pickTitle) ? mtlSoftwareMetaAdmin.pickTitle : 'ファイルを選択',
                button: {
                    text: (typeof mtlSoftwareMetaAdmin !== 'undefined' && mtlSoftwareMetaAdmin.pickButton) ? mtlSoftwareMetaAdmin.pickButton : 'このURLを挿入',
                },
                multiple: false,
            });

            frame.on('select', function () {
                var att = frame.state().get('selection').first().toJSON();
                if (att && att.url) {
                    $input.val(att.url).trigger('change');
                }
            });

            frame.open();
        });
    });

    $(function () {
        var $idsInput = $('#mtl_software_screenshot_ids');
        var $preview = $('#mtl_software_screenshot_preview');
        var $pick = $('#mtl_software_screenshot_pick');
        var $clear = $('#mtl_software_screenshot_clear');
        if (!$idsInput.length || !$pick.length) {
            return;
        }

        var shotFrame;

        function getIds() {
            var raw = $idsInput.val();
            if (!raw) {
                return [];
            }
            return raw.split(',').map(function (s) {
                var n = parseInt(s, 10);
                return n > 0 ? n : 0;
            }).filter(Boolean);
        }

        function setPreviewFromSelection(selection) {
            $preview.empty();
            selection.each(function (att) {
                var url =
                    att.get('sizes') && att.get('sizes').thumbnail && att.get('sizes').thumbnail.url
                        ? att.get('sizes').thumbnail.url
                        : att.get('url');
                if (!url) {
                    return;
                }
                $('<img/>', {
                    src: url,
                    alt: '',
                    css: {
                        maxWidth: '80px',
                        height: 'auto',
                        borderRadius: '4px',
                        border: '1px solid #c3c4c7',
                        verticalAlign: 'top',
                    },
                }).appendTo($preview);
            });
        }

        $pick.on('click', function (e) {
            e.preventDefault();

            if (shotFrame) {
                shotFrame.open();
                return;
            }

            shotFrame = wp.media({
                title:
                    typeof mtlSoftwareMetaAdmin !== 'undefined' && mtlSoftwareMetaAdmin.screenshotsTitle
                        ? mtlSoftwareMetaAdmin.screenshotsTitle
                        : '画像を選択',
                button: {
                    text:
                        typeof mtlSoftwareMetaAdmin !== 'undefined' && mtlSoftwareMetaAdmin.screenshotsButton
                            ? mtlSoftwareMetaAdmin.screenshotsButton
                            : '選択した画像を使う',
                },
                library: { type: 'image' },
                multiple: true,
            });

            shotFrame.on('open', function () {
                var selection = shotFrame.state().get('selection');
                selection.reset([]);
                getIds().forEach(function (id) {
                    var attachment = wp.media.attachment(id);
                    attachment.fetch();
                    selection.add(attachment);
                });
            });

            shotFrame.on('select', function () {
                var selection = shotFrame.state().get('selection');
                var ids = [];
                selection.each(function (att) {
                    ids.push(att.id);
                });
                $idsInput.val(ids.join(','));
                setPreviewFromSelection(selection);
            });

            shotFrame.open();
        });

        if ($clear.length) {
            $clear.on('click', function (e) {
                e.preventDefault();
                $idsInput.val('');
                $preview.empty();
            });
        }
    });
}(jQuery));
