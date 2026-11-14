/**
 * SMCstylus Gallery – album, image and upload forms: delete confirmation, album image picker,
 * library search, "Use default" switches and the upload drop zone.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
define(['Magento_Ui/js/modal/confirm', 'Magento_Ui/js/modal/alert', 'mage/translate'], function (confirm, alert, $t) {
    'use strict';

    return function (config, form) {
        var albumList = form.querySelector('[data-smcgallery-list="album"]'),
            libraryList = form.querySelector('[data-smcgallery-list="library"]');

        // delete buttons submit their own form, after a confirmation
        document.querySelectorAll('[data-smcgallery-confirm]').forEach(function (button) {
            button.addEventListener('click', function (event) {
                event.preventDefault();
                confirm({
                    title: button.textContent.trim(),
                    content: button.getAttribute('data-smcgallery-confirm'),
                    actions: {
                        confirm: function () {
                            document.getElementById(button.getAttribute('form')).submit();
                        }
                    }
                });
            });
        });

        function refreshEmpty() {
            form.querySelectorAll('[data-smcgallery-empty]').forEach(function (note) {
                var list = form.querySelector('[data-smcgallery-list="' + note.getAttribute('data-smcgallery-empty') + '"]');
                note.hidden = !!list && list.children.length > 0;
            });
        }

        // moves a card between the album and the library; only album cards post their position and cover
        function move(card, toAlbum) {
            var position = card.querySelector('input[type="number"]'),
                last = 0;
            card.querySelectorAll('[data-smcgallery-in-album] input').forEach(function (input) {
                input.disabled = !toAlbum;
                if (!toAlbum && input.type === 'radio') {
                    input.checked = false;
                }
            });
            card.querySelector('[data-smcgallery-in-album]').hidden = !toAlbum;
            card.querySelector('[data-smcgallery-add]').hidden = toAlbum;
            card.querySelector('[data-smcgallery-remove]').hidden = !toAlbum;
            if (toAlbum) {
                albumList.querySelectorAll('input[type="number"]').forEach(function (input) {
                    last = Math.max(last, parseInt(input.value, 10) || 0);
                });
                position.value = last + 10;
                albumList.appendChild(card);
            } else {
                libraryList.insertBefore(card, libraryList.firstChild);
            }
            refreshEmpty();
        }

        if (albumList && libraryList) {
            form.addEventListener('click', function (event) {
                var add = event.target.closest('[data-smcgallery-add]'),
                    remove = event.target.closest('[data-smcgallery-remove]');
                if (add || remove) {
                    move((add || remove).closest('[data-smcgallery-item]'), !!add);
                }
            });
        }

        // library search by title or #ID
        form.querySelectorAll('[data-smcgallery-filter]').forEach(function (input) {
            input.addEventListener('input', function () {
                var needle = input.value.trim().toLowerCase();
                libraryList.querySelectorAll('[data-smcgallery-item]').forEach(function (card) {
                    card.hidden = needle !== '' && card.getAttribute('data-smcgallery-search').indexOf(needle) === -1;
                });
            });
        });

        // "Use default" switches disable the Store View value next to them
        form.querySelectorAll('[data-smcgallery-default]').forEach(function (box) {
            var field = document.getElementById(box.getAttribute('data-smcgallery-default'));
            function sync() {
                field.disabled = box.checked;
            }
            box.addEventListener('change', sync);
            sync();
        });

        // upload: list the chosen files and accept files dropped on the zone
        form.querySelectorAll('[data-smcgallery-drop]').forEach(function (zone) {
            var input = zone.querySelector('input[type="file"]'),
                list = zone.querySelector('[data-smcgallery-files]');
            function show() {
                list.replaceChildren();
                Array.prototype.forEach.call(input.files, function (file) {
                    var row = document.createElement('li'),
                        name = document.createElement('span'),
                        size = document.createElement('span');
                    name.textContent = file.name;
                    size.textContent = Math.round(file.size / 1024) + ' KB';
                    row.appendChild(name);
                    row.appendChild(size);
                    list.appendChild(row);
                });
            }
            input.addEventListener('change', show);
            ['dragenter', 'dragover'].forEach(function (type) {
                zone.addEventListener(type, function (event) {
                    event.preventDefault();
                    zone.classList.add('is-over');
                });
            });
            ['dragleave', 'drop'].forEach(function (type) {
                zone.addEventListener(type, function () {
                    zone.classList.remove('is-over');
                });
            });
            zone.addEventListener('drop', function (event) {
                event.preventDefault();
                input.files = event.dataTransfer.files;
                show();
            });
        });

        // nothing to upload: say so instead of posting an empty form
        form.addEventListener('submit', function (event) {
            var file = form.querySelector('[data-smcgallery-drop] input[type="file"]');
            if (file && !file.files.length) {
                event.preventDefault();
                alert({title: $t('Upload Images'), content: $t('Choose at least one image.')});
            }
        });
    };
});
