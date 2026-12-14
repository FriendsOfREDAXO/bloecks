/**
 * BLOECKS - REDAXO Backend Drag & Drop System with Wrapper Support
 * Based on SortableJS for modern drag & drop functionality
 * Now supports slice_columns-style wrappers and toast notifications
 */

var BLOECKS = (function($) {
    'use strict';
    
    var sortableInstances = [];
    
    // Toasts (Aussehen in bloecks.css, Farben über die Bootstrap-Klassen alert-*)
    var toastContainer = null;
    var toastCounter = 0;

    function createToastContainer() {
        if (!toastContainer) {
            toastContainer = document.createElement('div');
            toastContainer.className = 'bloecks-toast-container';
            document.body.appendChild(toastContainer);
        }
        return toastContainer;
    }

    // toastId optional (z. B. um einen Lade-Toast später gezielt zu entfernen)
    function showToast(message, type, duration, toastId) {
        type = type || 'success';
        duration = duration || ((type === 'warning' || type === 'error') ? 4000 : 2500);
        toastId = toastId || 'bloecks-toast-' + (++toastCounter);

        var container = createToastContainer();
        var toast = document.createElement('div');
        toast.id = toastId;
        toast.className = 'bloecks-toast ' + (type === 'error' ? 'alert-danger' : 'alert-' + type);
        toast.setAttribute('data-toast-type', type);
        toast.innerHTML = '<button type="button" class="close" aria-label="Close"><span aria-hidden="true">&times;</span></button>' + message;
        container.insertBefore(toast, container.firstChild);

        setTimeout(function() { toast.classList.add('is-visible'); }, 10);
        setTimeout(function() { removeToast(toastId); }, duration);
        // Klick irgendwo auf den Toast (auch auf ×) schließt ihn
        toast.addEventListener('click', function() { removeToast(toastId); });

        return toastId;
    }

    function removeToast(toastId) {
        var toast = document.getElementById(toastId);
        if (toast) {
            toast.classList.remove('is-visible');
            setTimeout(function() { toast.remove(); }, 300);
        }
    }

    function closeToast(toastId) {
        removeToast(toastId);
    }
    
    // Remove success/info toasts on scroll (keep warnings and errors)
    var lastScrollTime = 0;
    function attachScrollListener() {
        var scrollTimeout;
        
        window.addEventListener('scroll', function() {
            // Debounce scroll event
            clearTimeout(scrollTimeout);
            scrollTimeout = setTimeout(function() {
                var now = Date.now();
                // Only process every 200ms
                if (now - lastScrollTime < 200) {
                    return;
                }
                lastScrollTime = now;
                
                // Remove all success/info toasts, keep warnings and errors
                if (toastContainer) {
                    var toasts = toastContainer.querySelectorAll('.bloecks-toast');
                    toasts.forEach(function(toast) {
                        var toastType = toast.getAttribute('data-toast-type');
                        // Only remove success and info toasts on scroll
                        if (toastType === 'success' || toastType === 'info') {
                            var toastId = toast.id;
                            if (toastId) {
                                removeToast(toastId);
                            }
                        }
                    });
                }
            }, 100);
        }, { passive: true });
    }
    
    function initDragDrop() {
        // Check if drag & drop is enabled in PHP config
        var bloecksConfig = rex.bloecks || {};
        if (!bloecksConfig.enable_drag_drop) {
            return;
        }
        
        // Find the parent container that holds all wrapper elements
        var mainContainer = document.body;
        
        // Check if we have drag elements
        var dragElements = mainContainer.querySelectorAll('.bloecks-dragdrop');
        
        if (dragElements.length === 0) {
            return;
        }
        
        // Find the common parent of all drag elements
        var commonParent = dragElements[0].parentNode;
        while (commonParent && commonParent !== document.body) {
            var allInParent = true;
            dragElements.forEach(function(el) {
                if (!commonParent.contains(el)) {
                    allInParent = false;
                }
            });
            if (allInParent) break;
            commonParent = commonParent.parentNode;
        }
        
        // Gemeinsame Optionen für die Hauptliste und alle Ablageflächen (data-bloecks-dropzone)
        var options = function(extra) {
            var opts = {
                group: 'bloecks',
                draggable: '.bloecks-dragdrop',
                // nur der eigene Kopf des Slices – nicht Panels im Modul-Inhalt (MForm, MBlock, Gridblock …)
                handle: '.rex-slice-output > .rex-page-section > .panel > .panel-heading',
                filter: 'a, button, input, select, textarea, .btn, .dropdown-toggle, [data-toggle], [data-bs-toggle]',
                preventOnFilter: false,
                animation: 150,
                ghostClass: 'bloecks-sortable-ghost',
                chosenClass: 'bloecks-sortable-chosen',
                dragClass: 'bloecks-dragging',

                // beim Greifen (vor dem Platzhalter): AddOns können sich vorbereiten, z. B. Höhen einfrieren
                onChoose: function(evt) {
                    document.dispatchEvent(new CustomEvent('bloecks:dragstart', { detail: { item: evt.item } }));
                },
                onUnchoose: function(evt) {
                    document.dispatchEvent(new CustomEvent('bloecks:dragend', { detail: { item: evt.item, from: evt.from, to: evt.to } }));
                },

                // Blöcke mit eigenen Ablageflächen (z. B. ein Spalten-Layout) überholt man nur über ihren Kopf. Gerät der
                // Zeiger zwischen deren Listen (Lücke zwischen Spalten, Fußbereich), bleibt der gezogene Block, wo er ist –
                // sonst spränge er vor/hinter den Container und alles darunter verrutscht.
                onMove: function(evt) {
                    var related = evt.related;
                    if (related && related.querySelector('[data-bloecks-dropzone]')) {
                        var y = evt.originalEvent && evt.originalEvent.clientY;
                        var head = related.querySelector('.panel-heading');
                        var limit = head ? head.getBoundingClientRect().bottom : evt.relatedRect.top + 44;
                        if (!y || y > limit) {
                            return false;
                        }
                    }
                },

                onStart: function(evt) {
                    evt.item.classList.add('bloecks-dragging');
                    document.body.classList.add('bloecks-drag-active');

                    // Hide all open dropdowns immediately
                    var openDropdowns = document.querySelectorAll('.dropdown.open, .dropdown.show');
                    openDropdowns.forEach(function(dropdown) {
                        dropdown.classList.remove('open', 'show');
                        dropdown.style.display = 'none';
                    });
                },

                onEnd: function(evt) {
                    evt.item.classList.remove('bloecks-dragging');
                    document.body.classList.remove('bloecks-drag-active');
                    var moved = evt.oldIndex !== evt.newIndex || evt.from !== evt.to;

                    // Flash effect on drop
                    if (moved) {
                        evt.item.classList.add('bloecks-dropped-flash');
                        setTimeout(function() {
                            evt.item.classList.remove('bloecks-dropped-flash');
                        }, 600);
                    }

                    // Re-enable dropdowns after a short delay
                    setTimeout(function() {
                        var hiddenDropdowns = document.querySelectorAll('.rex-slice-select > .dropdown[style*="display: none"]');
                        hiddenDropdowns.forEach(function(dropdown) {
                            dropdown.style.display = '';
                        });
                    }, 100);

                    if (moved) {
                        updateSliceOrder(evt);
                    }
                }
            };
            for (var k in extra) {
                opts[k] = extra[k];
            }
            return opts;
        };

        try {
            var sortable = Sortable.create(commonParent, options({}));
            sortableInstances.push(sortable);

            // Ablageflächen anderer AddOns (z. B. Spalten): eigene Listen in derselben Gruppe. Mit
            // data-bloecks-reject="<Selektor>" lassen sich Blöcke abweisen, die den Selektor enthalten.
            document.querySelectorAll('[data-bloecks-dropzone]').forEach(function(zone) {
                var reject = zone.getAttribute('data-bloecks-reject');
                sortableInstances.push(Sortable.create(zone, options({
                    swapThreshold: 0.65,
                    emptyInsertThreshold: 24,
                    group: {
                        name: 'bloecks',
                        put: function(to, from, item) {
                            return !reject || !(item.matches(reject) || item.querySelector(reject));
                        }
                    }
                })));
            });
        } catch (error) {
            console.error('BLOECKS: Error creating sortable:', error);
        }
    }

    function updateSliceOrder(evt) {
        var draggedElement = evt.item;
        var sliceId = draggedElement.getAttribute('data-slice-id');
        var articleId = draggedElement.getAttribute('data-article-id');
        var clangId = draggedElement.getAttribute('data-clang-id');
        
        if (!sliceId || !articleId || !clangId) {
            console.error('BLOECKS: Missing data attributes for slice reorder');
            return;
        }
        
        // Get all slice IDs in new order from wrapper elements
        // (dazu je Slice die Ablagefläche, in der er liegt – leer = Hauptliste)
        var sliceOrder = [];
        var dropzones = {};
        var containers = document.querySelectorAll('.bloecks-dragdrop');
        containers.forEach(function(container) {
            var id = container.getAttribute('data-slice-id');
            if (id) {
                sliceOrder.push(id);
                var zone = container.parentNode && container.parentNode.closest ? container.parentNode.closest('[data-bloecks-dropzone]') : null;
                dropzones[id] = zone ? zone.getAttribute('data-bloecks-dropzone') : '';
            }
        });
        
        api('update_order', {
            article: articleId,
            clang: clangId,
            order: JSON.stringify(sliceOrder),
            dropzones: JSON.stringify(dropzones)
        }).done(function(response) {
            // Ein AddOn hat die Reihenfolge angepasst (BLOECKS_UPDATE_ORDER) oder der Block hat die Liste
            // gewechselt (Ablagefläche): neu laden, damit die Anzeige stimmt
            if (response && (response.reload_needed || evt.from !== evt.to)) {
                window.location.reload();
                return;
            }
            showToast(t('order_saved'), 'success', 3000);
        }).fail(function() {
            showToast(t('order_error'), 'error', 5000);
            // Ansicht zurücksetzen
            evt.from.insertBefore(evt.item, evt.from.children[evt.oldIndex] || null);
        });
    }

    function destroy() {
        sortableInstances.forEach(function(sortable) {
            if (sortable && typeof sortable.destroy === 'function') {
                sortable.destroy();
            }
        });
        sortableInstances = [];
    }
    
    // Check for scroll target after page reload
    function checkForScrollTarget() {
        var scrollTarget = sessionStorage.getItem('bloecks_scroll_target');
        var scrollPosition = sessionStorage.getItem('bloecks_scroll_position');
        
        if (scrollTarget) {
            // Clear the target immediately to prevent repeated scrolling
            sessionStorage.removeItem('bloecks_scroll_target');
            
            // Use shorter delays for PJAX-optimized system
            var delay = 200; // Fixed short delay for PJAX
            
            setTimeout(function() {
                var targetSlice = findSliceById(scrollTarget);
                
                if (targetSlice) {
                    scrollToSlice(targetSlice);
                }
            }, delay);
        } else if (scrollPosition) {
            // Restore scroll position für copy/cut operations
            sessionStorage.removeItem('bloecks_scroll_position');
            
            setTimeout(function() {
                window.scrollTo(0, parseInt(scrollPosition, 10));
            }, 100); // Shorter delay for position restore
        }
    }
    
    function findSliceById(sliceId) {
        
        // First, try to find slice_id input fields (most reliable in REDAXO)
        var sliceInputs = document.querySelectorAll('input[name="slice_id"]');
        
        for (var i = 0; i < sliceInputs.length; i++) {
            var input = sliceInputs[i];
            if (input.value == sliceId) {
                // Find the parent slice container
                var sliceContainer = input.closest('.rex-slice, .panel, .bloecks-dragdrop, form');
                if (sliceContainer) {
                    return sliceContainer;
                }
                return input.parentNode;
            }
        }
        
        // Try other selectors as fallback
        var selectors = ['#slice' + sliceId, '[data-slice-id="' + sliceId + '"]'];
        
        for (var j = 0; j < selectors.length; j++) {
            var element = document.querySelector(selectors[j]);
            if (element) {
                return element;
            }
        }
        
        return null;
    }
    
    function scrollToSlice(sliceElement) {
        if (!sliceElement) {
            return;
        }
        
        // Make sure the element is visible and rendered
        if (sliceElement.offsetParent === null) {
            return;
        }
        
        // Scroll to the slice element with some offset
        setTimeout(function() {
            try {
                var rect = sliceElement.getBoundingClientRect();
                var targetPosition = rect.top + window.pageYOffset - 100; // 100px offset from top
                
                
                // Make sure we have a valid position
                if (targetPosition < 0) targetPosition = 0;
                
                window.scrollTo({
                    top: targetPosition,
                    behavior: 'smooth'
                });
                
                
                // Find the .rex-slice element inside the wrapper for animation
                var rexSliceElement = sliceElement.querySelector('.rex-slice');
                if (!rexSliceElement) {
                    // If no .rex-slice found, check if the element itself is .rex-slice
                    if (sliceElement.classList.contains('rex-slice')) {
                        rexSliceElement = sliceElement;
                    }
                }
                
                if (rexSliceElement) {
                    // kurz hervorheben (Animation in bloecks.css)
                    rexSliceElement.classList.remove('bloecks-highlight');
                    void rexSliceElement.offsetWidth;
                    rexSliceElement.classList.add('bloecks-highlight');
                    setTimeout(function() { rexSliceElement.classList.remove('bloecks-highlight'); }, 2400);
                }

            } catch (e) {
                console.error('Error during scrolling:', e);
            }
        }, 50);
    }
    
    // Ein Startweg: der Core feuert rex:ready beim ersten Laden und nach jedem PJAX-Wechsel. Kurz verzögert, damit
    // AddOns ihre Listen (Ablageflächen) vorher aufbauen; destroy() im Timeout, falls ein AddOn schon init() gerufen hat.
    var scrollListenerAttached = false;
    $(document).on('rex:ready', function() {
        if (!window.location.href.includes('page=content')) {
            return;
        }
        setTimeout(function() {
            destroy();
            initDragDrop();
            initCopyPasteHandlers();
            if (!scrollListenerAttached) {
                attachScrollListener();
                scrollListenerAttached = true;
            }
            loadMultiClipboardFromServer();
            checkForScrollTarget();
        }, 100);
    });

    // ------------------------------------------------------------------ Hilfen
    function cfg() {
        return (window.rex && rex.bloecks) || {};
    }

    // Text aus rex.bloecks.i18n, Platzhalter {0}, {1} …
    function t(key) {
        var text = (cfg().i18n && cfg().i18n[key]) || key;
        for (var i = 1; i < arguments.length; i++) {
            text = text.split('{' + (i - 1) + '}').join(arguments[i]);
        }
        return text;
    }

    function esc(value) {
        return $('<div>').text(value === undefined || value === null ? '' : String(value)).html();
    }

    // Aufruf der bloecks-API (mit CSRF-Token)
    function api(fn, data) {
        return $.ajax({
            url: 'index.php',
            type: 'POST',
            dataType: 'json',
            data: $.extend({ 'rex-api-call': 'bloecks', 'function': fn, '_csrf_token': cfg().token }, data || {})
        });
    }

    // Inhalt neu laden (PJAX wie der Core), ohne Bearbeiten-Parameter
    function reloadContent(delay) {
        setTimeout(function() {
            var url = new URL(window.location.href);
            ['function', 'slice_id', 'save', 'update'].forEach(function(p) { url.searchParams.delete(p); });
            $.pjax({ url: url.toString(), container: '#rex-js-page-main-content', fragment: '#rex-js-page-main-content', push: false });
        }, delay || 0);
    }

    // ------------------------------------------------------------------ Kopieren, Ausschneiden, Einfügen
    var multiClipboard = [];
    var isMultiClipboardEnabled = !!cfg().multi_clipboard;
    var activeDropdown = null;

    function initCopyPasteHandlers() {
        $(document).off('click.bloecks').on('click.bloecks', '.bloecks-copy, .bloecks-cut', function(e) {
            e.preventDefault();
            var sliceId = $(this).data('slice-id');
            if (!sliceId) {
                showToast(t('slice_id_missing'), 'error');
                return;
            }
            copyOrCut($(this).hasClass('bloecks-copy') ? 'copy' : 'cut', sliceId);
        }).on('click.bloecks', '.bloecks-paste', function(e) {
            e.preventDefault();
            showClipboardDropdown($(this));
        }).on('click.bloecks', function(e) {
            // Klick daneben schließt das Overlay
            if (activeDropdown && !$(e.target).closest('.bloecks-clipboard-dropdown, .bloecks-paste').length) {
                hideClipboardDropdown();
            }
        });
    }

    function copyOrCut(action, sliceId) {
        var loading = showToast(t('processing'), 'info', 30000);
        api(action, { slice_id: sliceId }).done(function(response) {
            removeToast(loading);
            if (!response.success) {
                showToast(response.message || t('unknown_error'), 'error');
                return;
            }
            showToast(response.message, 'success');
            if (response.clipboard_item) {
                addToMultiClipboard(response.clipboard_item);
            }
            // nach dem Neuladen an derselben Stelle weiter
            sessionStorage.setItem('bloecks_scroll_position', window.pageYOffset || document.documentElement.scrollTop);
            reloadContent();
        }).fail(function() {
            removeToast(loading);
            showToast(t('network_error'), 'error');
        });
    }

    // Einfügen aus der Zwischenablage – ein Weg für ein und mehrere Elemente; indexes leer = alle
    function paste($button, position, indexes) {
        var articleId = $button.data('article-id');
        var clangId = $button.data('clang-id');
        if (!articleId || !clangId) {
            showToast(t('missing_parameters'), 'error');
            return;
        }
        hideClipboardDropdown();

        var count = indexes.length || multiClipboard.length;
        var loading = showToast(count > 1 ? t('pasting', count) : t('processing'), 'info', 30000);
        api('paste', {
            selected_items: JSON.stringify(indexes),
            bloecks_target: $button.data('target-slice') || 0,
            article_id: articleId,
            clang: clangId,
            ctype: $button.data('ctype-id') || 1,
            paste_position: position
        }).done(function(response) {
            removeToast(loading);
            if (!response.success) {
                showToast(response.message || t('paste_error'), 'error');
                return;
            }
            showToast(response.message, 'success');
            if (response.new_slice_id) {
                sessionStorage.setItem('bloecks_scroll_target', response.new_slice_id);
            }
            reloadContent();
        }).fail(function() {
            removeToast(loading);
            showToast(t('paste_error'), 'error');
        });
    }

    function setMultiClipboardEnabled(enabled) {
        isMultiClipboardEnabled = enabled;
    }

    function addToMultiClipboard(item) {
        var existing = multiClipboard.findIndex(function(clip) {
            return clip.source_slice_id === item.source_slice_id;
        });
        if (existing !== -1) {
            multiClipboard[existing] = item;
        } else if (isMultiClipboardEnabled) {
            multiClipboard.push(item);
        } else {
            multiClipboard = [item];
        }
        updatePasteButtons();
        updateAllButtonStates();
    }

    // Kopieren/Ausschneiden-Buttons der Elemente in der Zwischenablage markieren
    function updateAllButtonStates() {
        $('.bloecks-copy, .bloecks-cut').removeClass('btn-success active').removeAttr('data-bloecks-cutncopy-iscopied');
        multiClipboard.forEach(function(item) {
            $('.bloecks-' + item.action + '[data-slice-id="' + item.source_slice_id + '"]')
                .addClass('btn-success active')
                .attr('data-bloecks-cutncopy-iscopied', 'true');
        });
    }

    // Den Hinweistext setzt PHP beim Rendern; hier nur die Markierung für mehrere Elemente
    function updatePasteButtons() {
        $('.bloecks-paste').toggleClass('has-multiple', multiClipboard.length > 1);
    }

    function clearMultiClipboard() {
        multiClipboard = [];
        updatePasteButtons();
        hideClipboardDropdown();
        api('clear_clipboard').done(function(response) {
            if (response.success) {
                showToast(response.message, 'success');
                reloadContent();
            } else {
                showToast(t('clear_error'), 'error');
            }
        }).fail(function() {
            showToast(t('clear_error'), 'error');
        });
    }

    function button(cls, action, text, extra) {
        return '<button type="button" class="btn ' + cls + '" data-action="' + action + '"' + (extra || '') + '>' + text + '</button>';
    }

    // Overlay am Einfügen-Button: Auswahl, „Darüber“/„Darunter einfügen“, „Leeren“
    function showClipboardDropdown($button) {
        hideClipboardDropdown();
        if (!multiClipboard.length) {
            showToast(t('clipboard_empty'), 'warning');
            return;
        }

        var $dropdown = $('<div class="bloecks-clipboard-dropdown" role="dialog"></div>');
        $dropdown.append('<div class="dropdown-header">' + esc(multiClipboard.length === 1 ? t('clipboard_one') : t('clipboard_items', multiClipboard.length)) + '</div>');

        var $list = $('<div class="bloecks-clipboard-list"></div>');
        var selectable = multiClipboard.length > 1 || isMultiClipboardEnabled;
        // in der Reihenfolge des Kopierens
        multiClipboard.map(function(item, index) {
            return { item: item, index: index };
        }).sort(function(a, b) {
            return (a.item.timestamp || 0) - (b.item.timestamp || 0);
        }).forEach(function(entry) {
            var item = entry.item;
            var info = item.source_info || null;
            var cut = item.action === 'cut';
            var $item = $('<label class="bloecks-clipboard-item"></label>');
            if (selectable) {
                $item.append('<input type="checkbox" checked data-index="' + entry.index + '">');
            }
            $item.append('<span class="bloecks-clipboard-item-info"><span class="bloecks-clipboard-item-title"><i class="rex-icon rex-icon-' + (cut ? 'cut' : 'copy') + ' bloecks-clip-icon' + (cut ? ' is-cut' : '') + '"></i>' + esc((info && info.module_name) || t('unknown_module')) + '</span>'
                + (info ? '<span class="bloecks-clipboard-item-meta">' + esc(t(cut ? 'cut_from' : 'copied_from', info.article_name, info.article_id)) + '</span>' : '') + '</span>');
            $list.append($item);
        });
        $dropdown.append($list);

        // Fuß: Alle/Keine, Einfügen darüber/darunter (Standardposition grün), Leeren
        var $footer = $('<div class="bloecks-dropdown-footer"></div>');
        if (selectable && $list.children().length > 1) {
            $footer.append('<span class="bloecks-dropdown-select">' + button('btn-xs btn-link', 'select-all', esc(t('select_all'))) + button('btn-xs btn-link', 'select-none', esc(t('select_none'))) + '</span>');
        }
        var $paste = $('<span class="bloecks-dropdown-paste"></span>');
        if ($button.data('target-slice')) {
            var before = cfg().paste_position === 'before';
            $paste.append(button('btn-sm ' + (before ? 'btn-success' : 'btn-default'), 'paste', '<i class="rex-icon fa-arrow-up"></i> ' + esc(t('paste_above')), ' data-position="before"'));
            $paste.append(button('btn-sm ' + (before ? 'btn-default' : 'btn-success'), 'paste', '<i class="rex-icon fa-arrow-down"></i> ' + esc(t('paste_below')), ' data-position="after"'));
        } else {
            $paste.append(button('btn-sm btn-success', 'paste', esc(t('paste')), ' data-position="after"'));
        }
        $footer.append($paste);
        $footer.append(button('btn-sm btn-link bloecks-dropdown-clear', 'clear', esc(t('clear'))));
        $dropdown.append($footer);
        openOverlay($dropdown, $button);

        $dropdown.on('click', '[data-action="select-all"], [data-action="select-none"]', function() {
            $dropdown.find('input[type="checkbox"]').prop('checked', $(this).data('action') === 'select-all');
        });
        $dropdown.on('click', '[data-action="clear"]', clearMultiClipboard);
        $dropdown.on('click', '[data-action="paste"]', function() {
            var indexes = $dropdown.find('input[data-index]:checked').map(function() {
                return parseInt($(this).attr('data-index'), 10);
            }).get();
            if (selectable && !indexes.length) {
                showToast(t('none_selected'), 'warning');
                return;
            }
            paste($button, $(this).data('position'), indexes);
        });
    }

    function openOverlay($overlay, $button) {
        $('body').append($overlay);
        var offset = $button.offset();
        var width = $overlay.outerWidth();
        var left = Math.min(offset.left - width / 2 + $button.outerWidth() / 2, $(window).width() - width - 10);
        $overlay.css({ top: offset.top + $button.outerHeight() + 5, left: Math.max(10, left) }).show();
        activeDropdown = $overlay;
        $overlay.on('keydown', function(e) {
            if (e.key === 'Escape') {
                hideClipboardDropdown();
                $button.trigger('focus');
            }
        });
    }

    function hideClipboardDropdown() {
        if (activeDropdown) {
            activeDropdown.remove();
            activeDropdown = null;
        }
    }

    // einmal pro Seitenaufbau (rex:ready); der Server gibt die Session sofort wieder frei
    function loadMultiClipboardFromServer() {
        api('get_clipboard_status').done(function(response) {
            if (!response.success) {
                return;
            }
            multiClipboard = response.multi_clipboard_items || [];
            if (response.multi_clipboard_enabled) {
                setMultiClipboardEnabled(true);
            }
            updatePasteButtons();
            updateAllButtonStates();
        });
    }

    return {
        init: initDragDrop,
        destroy: destroy,
        showToast: showToast,
        closeToast: closeToast,
        checkForScrollTarget: checkForScrollTarget,
        initCopyPasteHandlers: initCopyPasteHandlers,
        setMultiClipboardEnabled: setMultiClipboardEnabled,
        addToMultiClipboard: addToMultiClipboard,
        clearMultiClipboard: clearMultiClipboard,
        loadMultiClipboardFromServer: loadMultiClipboardFromServer,
        updateAllButtonStates: updateAllButtonStates,
        version: '2.6.0'
    };
    
})(jQuery);
