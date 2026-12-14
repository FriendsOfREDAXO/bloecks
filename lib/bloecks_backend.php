<?php

namespace FriendsOfRedaxo\Bloecks;

use rex;
use rex_addon;
use rex_article;
use rex_article_revision;
use rex_be_controller;
use rex_csrf_token;
use rex_extension;
use rex_extension_point;
use rex_i18n;
use rex_sql;
use rex_view;

use function count;
use function in_array;
use function rex_session;
use function rex_set_session;
use function rex_unset_session;
use function sprintf;

/**
 * Backend functionality for BLOECKS addon.
 */
class Backend
{
    /**
     * Registriert die Extension Points und lädt die Assets – je nach Einstellung und Rechten.
     */
    public static function init(): void
    {
        $user = rex::getUser();
        if (!$user) {
            return;
        }

        $addon = rex_addon::get('bloecks');
        $copyPasteEnabled = (bool) $addon->getConfig('enable_copy_paste', false);
        $dragDropEnabled = (bool) $addon->getConfig('enable_drag_drop', false);

        // Only register extension points if features are enabled AND user has permissions
        if ($copyPasteEnabled
            && ($user->hasPerm('bloecks[]') || $user->hasPerm('bloecks[copy]'))) {
            // Register slice menu extensions for copy/paste
            rex_extension::register('STRUCTURE_CONTENT_SLICE_MENU', self::addButtons(...));

            // Add paste button to module select menu when no slices exist
            rex_extension::register('STRUCTURE_CONTENT_MODULE_SELECT', self::addPasteToModuleSelect(...));

        }

        // Register drag & drop extension points if enabled AND user has permissions
        if ($dragDropEnabled
            && ($user->hasPerm('bloecks[]') || $user->hasPerm('bloecks[order]'))) {
            rex_extension::register('SLICE_SHOW', Wrapper::addDragDropWrapper(...), rex_extension::EARLY);
        } else {
            // If drag & drop is disabled but compact mode is enabled, use compact mode only
            $compactModeEnabled = (bool) $addon->getConfig('enable_compact_mode', false);
            if ($compactModeEnabled) {
                rex_extension::register('SLICE_SHOW', Wrapper::addCompactModeWrapper(...), rex_extension::LATE);
            }
        }

        // Load assets on content edit pages ONLY if features are enabled
        if ('content' === rex_be_controller::getCurrentPagePart(1)) {
            // Only load assets if at least one feature is enabled and user has permissions
            $loadCopyPasteAssets = $copyPasteEnabled
                && ($user->hasPerm('bloecks[]') || $user->hasPerm('bloecks[copy]'));
            $loadDragDropAssets = $dragDropEnabled
                && ($user->hasPerm('bloecks[]') || $user->hasPerm('bloecks[order]'));

            if ($loadCopyPasteAssets || $loadDragDropAssets) {
                // JS config for drag & drop ordering
                rex_view::setJsProperty('bloecks', [
                    'token' => rex_csrf_token::factory('bloecks')->getValue(),
                    'perm_order' => $user->hasPerm('bloecks[]') || $user->hasPerm('bloecks[order]'),
                    'enable_copy_paste' => $loadCopyPasteAssets,
                    'enable_drag_drop' => $loadDragDropAssets,
                    // Listen mit data-bloecks-dropzone werden mit der Hauptliste verbunden (siehe Clipboard-Doku)
                    'dropzones' => true,
                    'multi_clipboard' => self::isMultiClipboardAvailable(),
                    'paste_position' => $addon->getConfig('paste_position', 'after'),
                ]);

                // Load SortableJS for drag & drop only if drag & drop is enabled and user has permissions
                if ($loadDragDropAssets) {
                    rex_view::addJsFile($addon->getAssetsUrl('js/sortable.min.js'));
                }

                // ohne eigenen Query-String: der Core hängt ?buster=<filemtime> an
                rex_view::addJsFile($addon->getAssetsUrl('js/bloecks.js'));
                rex_view::addCssFile($addon->getAssetsUrl('css/bloecks.css'));
            }
        }
    }

    /**
     * Add copy/cut/paste buttons to slice menu.
     */
    public static function addButtons(rex_extension_point $ep): array
    {
        // Aktiv und Rechte prüft init() beim Registrieren
        $addon = rex_addon::get('bloecks');
        if (!$ep->getParam('perm')) {
            return $ep->getSubject();
        } // No module permissions

        $sliceId = (int) $ep->getParam('slice_id');
        $articleId = $ep->getParam('article_id');
        $clang = $ep->getParam('clang');
        $ctype = $ep->getParam('ctype');
        $moduleId = $ep->getParam('module_id');

        if ($sliceId <= 0) {
            return $ep->getSubject();
        }

        // Check for template/module exclusions
        if (self::isExcluded($articleId, $clang, $moduleId)) {
            return $ep->getSubject();
        }

        // Check if user has content edit permissions for this article
        if (!self::hasContentEditPermission($articleId, $clang, $moduleId)) {
            return $ep->getSubject();
        }

        $clipboard = rex_session('bloecks_clipboard', 'array', null);
        $isSource = $clipboard && (int) $clipboard['source_slice_id'] === (int) $sliceId;

        $buttons = [];

        // Copy button
        $buttons[] = [
            'hidden_label' => 'Copy Slice',
            'url' => '#',
            'icon' => 'copy',
            'attributes' => [
                'class' => ['btn', 'btn-default', 'bloecks-copy', $isSource && 'copy' === $clipboard['action'] ? 'is-copied' : ''],
                'title' => rex_i18n::msg('bloecks_copy_slice'),
                'data-slice-id' => (int) $sliceId, // Ensure integer cast
                'data-article-id' => $articleId,
                'data-clang-id' => $clang,
                'data-ctype-id' => $ctype,
            ],
        ];

        // Cut button
        $buttons[] = [
            'hidden_label' => 'Cut Slice',
            'url' => '#',
            'icon' => 'cut',
            'attributes' => [
                'class' => ['btn', 'btn-default', 'bloecks-cut', $isSource && 'cut' === $clipboard['action'] ? 'is-cut' : ''],
                'title' => rex_i18n::msg('bloecks_cut_slice'),
                'data-slice-id' => (int) $sliceId, // Ensure integer cast
                'data-article-id' => $articleId,
                'data-clang-id' => $clang,
                'data-ctype-id' => $ctype,
            ],
        ];

        // Paste button - always available in slice menu
        if ($clipboard) {
            $sourceInfo = $clipboard['source_info'] ?? null;

            // Get paste position from config
            $pastePosition = $addon->getConfig('paste_position', 'after');
            $isPasteBefore = 'before' === $pastePosition;

            // Check multi-clipboard status
            $multiClipboard = rex_session('bloecks_multi_clipboard', 'array', []);
            $clipboardCount = count($multiClipboard);

            // Build tooltip based on clipboard content
            if ($clipboardCount > 1) {
                // Multiple items
                $tooltipText = sprintf('Zwischenablage (%d Elemente) - %s',
                    $clipboardCount,
                    $isPasteBefore ? 'vor dem Slice einfügen' : 'nach dem Slice einfügen',
                );
                $buttonClass = ['btn', 'btn-default', 'bloecks-paste', 'has-multiple'];
            } elseif (1 === $clipboardCount && $sourceInfo) {
                // Single item with detailed info
                $actionText = 'cut' === $clipboard['action'] ? rex_i18n::msg('bloecks_action_cut') : rex_i18n::msg('bloecks_action_copied');
                $positionText = $isPasteBefore ? rex_i18n::msg('bloecks_paste_position_before') : rex_i18n::msg('bloecks_paste_position_after');
                $tooltipText = sprintf(
                    '%s: "%s" aus "%s" (ID: %d) - %s',
                    $actionText,
                    $sourceInfo['module_name'],
                    $sourceInfo['article_name'],
                    $sourceInfo['article_id'],
                    $positionText,
                );
                $buttonClass = ['btn', 'btn-default', 'bloecks-paste'];
            } else {
                // Fallback
                $tooltipText = $isPasteBefore ? rex_i18n::msg('bloecks_paste_slice_before') : rex_i18n::msg('bloecks_paste_slice_after');
                $buttonClass = ['btn', 'btn-default', 'bloecks-paste'];
            }

            $hiddenLabel = $isPasteBefore ? 'Paste before' : 'Paste after';

            $buttons[] = [
                'hidden_label' => $hiddenLabel,
                'url' => '#',
                'icon' => 'paste',
                'attributes' => [
                    'class' => $buttonClass,
                    'title' => $tooltipText,
                    'data-target-slice' => $sliceId,
                    'data-article-id' => $articleId,
                    'data-clang-id' => $clang,
                    'data-ctype-id' => $ctype,
                    'data-paste-position' => $pastePosition,
                ],
            ];
        }

        return array_merge((array) $ep->getSubject(), $buttons);
    }

    /**
     * Add paste button to module select menu when no slices exist yet.
     */
    public static function addPasteToModuleSelect(rex_extension_point $ep): string
    {
        $addon = rex_addon::get('bloecks');

        // Only show paste button if there's something in clipboard
        $clipboard = rex_session('bloecks_clipboard', 'array', null);
        if (!$clipboard) {
            return $ep->getSubject();
        }

        $articleId = rex_request('article_id', 'int');
        $clang = rex_request('clang', 'int');
        $ctype = rex_request('ctype', 'int', 1);

        if (!$articleId || !$clang) {
            return $ep->getSubject();
        }

        // Check for template exclusions (we can't check module here since it's the module select page)
        if (self::isExcluded($articleId, $clang, null)) {
            return $ep->getSubject();
        }

        // Check if user has content edit permissions for this article
        if (!self::hasContentEditPermission($articleId, $clang, null)) {
            return $ep->getSubject();
        }

        // Get revision from Version plugin if available
        $revision = 0; // Default revision (LIVE)
        if (class_exists('rex_article_revision')) {
            $revision = rex_article_revision::getSessionArticleRevision($articleId);
        }

        // Check if there are already slices in this ctype - if yes, don't show button
        $sql = rex_sql::factory();
        $existingSlices = $sql->getArray(
            'SELECT id FROM ' . rex::getTablePrefix() . 'article_slice
             WHERE article_id=? AND clang_id=? AND ctype_id=? AND revision=?',
            [$articleId, $clang, $ctype, $revision],
        );

        if (count($existingSlices) > 0) {
            // There are already slices, don't show paste button here
            return $ep->getSubject();
        }

        // Add paste button before module selection
        $sourceInfo = $clipboard['source_info'] ?? null;

        // Get paste position from config
        $pastePosition = $addon->getConfig('paste_position', 'after');

        // Bestimme den Modulnamen für den Button-Text
        $moduleName = '';

        if ($sourceInfo && !empty($sourceInfo['module_name'])) {
            $moduleName = $sourceInfo['module_name'];
        } elseif ($moduleId = $clipboard['data']['module_id'] ?? null) {
            $moduleRow = rex_sql::factory()->getArray('SELECT name FROM ' . rex::getTablePrefix() . 'module WHERE id=?', [$moduleId]);
            $moduleName = $moduleRow ? $moduleRow[0]['name'] : rex_i18n::msg('bloecks_error_unknown_module');
        }

        // Button-Text mit REDAXO-Sprachsystem (Parameter wird automatisch in {0} eingesetzt)
        if (!empty($moduleName)) {
            $buttonText = rex_i18n::msg('bloecks_paste_module', $moduleName);
        } else {
            $buttonText = rex_i18n::msg('bloecks_action_paste');
        }

        // Tooltip - sollte immer "Fügt ein: ..." sein, nicht "Kopiert: ..."
        if (!empty($moduleName)) {
            $tooltipText = sprintf('Fügt ein: "%s"', $moduleName);
            if ($sourceInfo) {
                $tooltipText = sprintf(
                    'Fügt ein: "%s" aus "%s" (ID: %d)',
                    $sourceInfo['module_name'],
                    $sourceInfo['article_name'],
                    $sourceInfo['article_id'],
                );
            }
        } else {
            $tooltipText = rex_i18n::msg('bloecks_paste_from_clipboard');
        }

        $pasteButton = sprintf(
            '<div class="rex-toolbar"><div class="btn-toolbar"><a href="#" class="btn btn-success bloecks-paste" title="%s" data-target-slice="0" data-article-id="%d" data-clang-id="%d" data-ctype-id="%d" data-paste-position="%s"><i class="rex-icon rex-icon-paste"></i> %s</a></div></div>',
            htmlspecialchars($tooltipText),
            $articleId,
            $clang,
            $ctype,
            $pastePosition,
            htmlspecialchars($buttonText),
        );

        return $pasteButton . $ep->getSubject();
    }

    /**
     * Check if template or module is excluded from BLOECKS functionality.
     */
    public static function isExcluded($articleId, $clang, $moduleId): bool
    {
        $addon = rex_addon::get('bloecks');

        // Check module exclusions
        $modulesExclude = $addon->getConfig('modules_exclude', '');
        if ($modulesExclude && $moduleId) {
            $excludedModules = array_map('trim', explode(',', $modulesExclude));
            if (in_array((string) $moduleId, $excludedModules)) {
                return true;
            }
        }

        // Check template exclusions
        $templatesExclude = $addon->getConfig('templates_exclude', '');
        if ($templatesExclude && $articleId && $clang) {
            $article = rex_article::get($articleId, $clang);
            if ($article && $article->getTemplateId()) {
                $excludedTemplates = array_map('trim', explode(',', $templatesExclude));
                if (in_array((string) $article->getTemplateId(), $excludedTemplates)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Clear clipboard at session start for security
     * This ensures clipboard is cleared on login/logout/session restart.
     */
    public static function clearClipboardOnSessionStart(): void
    {
        // Check if this is a fresh session or no user logged in
        if (!rex::getUser() || false === rex_session('bloecks_session_started', 'bool', false)) {
            self::clearClipboard();
            rex_set_session('bloecks_session_started', true);
        }

        // Also clear on logout detection
        if (rex_request('logout') || 'login' === rex_be_controller::getCurrentPagePart(1)) {
            self::clearClipboard();
            rex_unset_session('bloecks_session_started');
        }
    }

    /**
     * Clear all clipboard data from session.
     */
    public static function clearClipboard(): void
    {
        rex_unset_session('bloecks_clipboard');
    }

    /**
     * Check if user has content edit permissions for article/template/module
     * Based on REDAXO structure content permissions.
     */
    public static function hasContentEditPermission($articleId, $clang, $moduleId = null): bool
    {
        $user = rex::getUser();

        if (!$user) {
            return false;
        }

        // Admin users always have permission
        if ($user->isAdmin()) {
            return true;
        }

        // Check if user has structure permission for this article/category
        $article = rex_article::get($articleId, $clang);
        if (!$article) {
            return false;
        }

        $structurePerm = $user->getComplexPerm('structure');
        if ($structurePerm) {
            // Check category permission (articles inherit from their category)
            $categoryId = $article->getCategoryId();
            if ($categoryId && !$structurePerm->hasCategoryPerm($categoryId)) {
                return false;
            }
        }

        // Check module permissions if module is specified
        if ($moduleId) {
            $modulePerm = $user->getComplexPerm('modules');
            if ($modulePerm && !$modulePerm->hasPerm($moduleId)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Clean up clipboard and multi-clipboard by removing items with invalid slice IDs.
     */
    public static function cleanupClipboard(): void
    {
        $multiClipboard = rex_session('bloecks_multi_clipboard', 'array', []);
        $clipboard = rex_session('bloecks_clipboard', 'array', null);
        $ids = array_filter(array_map(static fn ($item) => (int) ($item['source_slice_id'] ?? 0), $multiClipboard));
        if ($clipboard) {
            $ids[] = (int) ($clipboard['source_slice_id'] ?? 0);
        }
        $ids = array_values(array_unique(array_filter($ids)));
        if (!$multiClipboard && !$clipboard) {
            return;
        }

        $existing = [];
        if ($ids) {
            $rows = rex_sql::factory()->getArray('SELECT id FROM ' . rex::getTablePrefix() . 'article_slice WHERE id IN (' . implode(',', $ids) . ')');
            $existing = array_map('intval', array_column($rows, 'id'));
        }

        $cleaned = array_values(array_filter($multiClipboard, static fn ($item) => in_array((int) ($item['source_slice_id'] ?? 0), $existing, true)));
        if (count($cleaned) !== count($multiClipboard)) {
            rex_set_session('bloecks_multi_clipboard', $cleaned);
        }
        if ($clipboard && !in_array((int) ($clipboard['source_slice_id'] ?? 0), $existing, true)) {
            rex_unset_session('bloecks_clipboard');
        }
    }

    /**
     * Check if user has Multi-Clipboard permission.
     */
    public static function hasMultiClipboardPermission(): bool
    {
        $user = rex::getUser();

        // Check if user is logged in
        if (!$user) {
            return false;
        }

        // Admin can always use multi-clipboard
        if ($user->isAdmin()) {
            return true;
        }

        // Check if user has specific multi-clipboard permission
        if ($user->hasPerm('bloecks[multi]')) {
            return true;
        }

        return false;
    }

    /**
     * Check if multi-clipboard is available for current user.
     * Requires BOTH: global setting enabled AND user permission.
     */
    public static function isMultiClipboardAvailable(): bool
    {
        $addon = rex_addon::get('bloecks');

        // Feature must be globally enabled first
        if (!$addon->getConfig('enable_multi_clipboard', false)) {
            return false;
        }

        // Then user needs permission
        return self::hasMultiClipboardPermission();
    }

}
