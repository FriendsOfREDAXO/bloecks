<?php

namespace FriendsOfRedaxo\Bloecks;

use rex;
use rex_addon;
use rex_api_function;
use rex_article;
use rex_article_cache;
use rex_article_slice_history;
use rex_extension;
use rex_extension_point;
use rex_functional_exception;
use rex_i18n;
use rex_plugin;
use rex_sql;
use rex_sql_exception;

use function count;
use function in_array;
use function is_array;

/**
 * API endpoint for drag & drop ordering (exactly like slice_columns sorter.php).
 */
class Api extends rex_api_function
{
    protected $published = false;  // Backend calls only

    /** Alle Aufrufe kommen aus bloecks.js und senden das Token aus rex.bloecks.token mit */
    protected function requiresCsrfProtection(): bool
    {
        return true;
    }


    public function execute(): never
    {
        $function = rex_request('function', 'string', '');

        // Handle copy/paste AJAX operations
        if (in_array($function, ['copy', 'cut', 'paste', 'clear_clipboard', 'multi_paste', 'get_clipboard_status'], true)) {
            $this->handleCopyPasteAjax($function);
            exit;
        }

        if ('update_order' === $function) {
            $article_id = rex_request('article', 'int', 0);
            $article_clang = rex_request('clang', 'int', 1);
            $order = rex_request('order', 'string', '');

            $order = json_decode($order);

            if (!$order || !$article_id) {
                echo json_encode(['error' => rex_i18n::msg('bloecks_api_error_missing_parameters')]);
                exit;
            }

            $order = array_values(array_filter(array_map('intval', (array) $order)));

            // Ablagefläche je Slice (data-bloecks-dropzone, '' = Hauptliste) – für AddOns mit eigenen Listen
            $dropzones = [];
            foreach ((array) json_decode(rex_request('dropzones', 'string', ''), true) as $id => $zone) {
                if (is_scalar($zone)) {
                    $dropzones[(int) $id] = (string) $zone;
                }
            }

            // AddOns können die neue Reihenfolge anpassen (z. B. zusammengehörige Slices beisammen halten)
            $requested = $order;
            $order = array_values(array_filter(array_map('intval', (array) rex_extension::registerPoint(new rex_extension_point('BLOECKS_UPDATE_ORDER', $order, [
                'article_id' => $article_id,
                'clang_id' => $article_clang,
                'requested_order' => $requested,
                'dropzones' => $dropzones,
            ])))));

            $sql = rex_sql::factory();
            foreach ($order as $key => $value) {
                $sql->setQuery('UPDATE ' . rex::getTablePrefix() . 'article_slice SET priority = :prio WHERE id = :id', ['prio' => $key + 1, 'id' => $value]);
            }

            if (rex_plugin::get('structure', 'history')->isAvailable()) {
                rex_article_slice_history::makeSnapshot($article_id, $article_clang, 'bloecks_updateorder');
            }
            rex_article_cache::delete($article_id, $article_clang);

            // Wurde die Reihenfolge angepasst, muss das Backend neu laden, um sie richtig zu zeigen
            echo json_encode([$function, $order, $article_id, 'reload_needed' => $order !== $requested]);
            exit;
        }

        echo json_encode(['error' => rex_i18n::msg('bloecks_api_error_unknown_function')]);
        exit;
    }

    private function handleCopyPasteAjax($action)
    {
        $user = rex::getUser();
        if (!$user->hasPerm('bloecks[]') && !$user->hasPerm('bloecks[copy]')) {
            echo json_encode(['success' => false, 'message' => rex_i18n::msg('bloecks_error_no_permission')]);
            return;
        }

        switch ($action) {
            case 'copy':
            case 'cut':
                $this->handleCopyOrCut($action);
                break;

            case 'paste':
            case 'multi_paste': // früherer Name, gleiches Verhalten
                $this->handlePaste();
                break;

            case 'clear_clipboard':
                $this->handleClearClipboard();
                break;

            case 'get_clipboard_status':
                $this->handleGetClipboardStatus();
                break;
        }
    }

    private function handleCopyOrCut($action)
    {
        $sliceId = rex_request('slice_id', 'int');
        if (!$sliceId || $sliceId <= 0) {
            echo json_encode(['success' => false, 'message' => rex_i18n::msg('bloecks_error_slice_id_missing') . ' (ID: ' . $sliceId . ')']);
            return;
        }

        $sql = rex_sql::factory();
        $row = $sql->getArray('SELECT * FROM ' . rex::getTablePrefix() . 'article_slice WHERE id=?', [$sliceId]);

        if (!$row) {
            echo json_encode(['success' => false, 'message' => rex_i18n::msg('bloecks_error_slice_not_found')]);
            return;
        }

        $row = $row[0];
        $user = rex::getUser();

        if (!$user->getComplexPerm('modules')->hasPerm($row['module_id'])) {
            echo json_encode(['success' => false, 'message' => rex_i18n::msg('bloecks_error_no_module_permission')]);
            return;
        }

        // Check if user has content edit permissions for this slice
        if (!Backend::hasContentEditPermission($row['article_id'], $row['clang_id'], $row['module_id'])) {
            echo json_encode(['success' => false, 'message' => rex_i18n::msg('bloecks_error_no_content_permission')]);
            return;
        }

        try {
            $group = Clipboard::collect($row, $action);
        } catch (rex_functional_exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            return;
        }
        $slices = $group['slices'];
        $sourceIds = $group['source_slice_ids'];
        $data = Clipboard::sliceData($row);

        // Get source slice info
        $sourceArticle = rex_article::get($row['article_id'], $row['clang_id']);

        // Get module name
        $moduleSql = rex_sql::factory();
        $moduleRow = $moduleSql->getArray('SELECT name FROM ' . rex::getTablePrefix() . 'module WHERE id=?', [$row['module_id']]);
        $moduleName = $moduleRow ? $moduleRow[0]['name'] : rex_i18n::msg('bloecks_error_unknown_module');

        // Create clipboard item
        $clipboardItem = [
            'data' => $data,
            'slices' => $slices,
            'source_slice_id' => $sliceId,
            'source_slice_ids' => $sourceIds,
            'source_revision' => $row['revision'] ?? 0,
            'action' => $action,
            'timestamp' => time(),
            'source_info' => [
                'article_name' => $sourceArticle ? $sourceArticle->getName() : rex_i18n::msg('bloecks_error_unknown_article'),
                'module_name' => count($slices) > 1 ? $moduleName . ' (+' . (count($slices) - 1) . ')' : $moduleName,
                'article_id' => $row['article_id'],
                'clang_id' => $row['clang_id'],
            ],
        ];

        // Store in regular clipboard (backward compatibility)
        rex_set_session('bloecks_clipboard', $clipboardItem);

        // Always use multi-clipboard system now
        $multiClipboard = rex_session('bloecks_multi_clipboard', 'array', []);

        // Check if item already exists (by slice_id)
        $existingIndex = -1;
        foreach ($multiClipboard as $index => $item) {
            if ($item['source_slice_id'] == $sliceId) {
                $existingIndex = $index;
                break;
            }
        }

        if (-1 !== $existingIndex) {
            // Update existing item
            $multiClipboard[$existingIndex] = $clipboardItem;
        } else {
            // Add new item or replace if single-clipboard mode
            // Multi-clipboard is available if setting is enabled AND user has permission
            $isMultiClipboardAvailable = Backend::isMultiClipboardAvailable();

            if (!$isMultiClipboardAvailable) {
                // Single clipboard mode - replace all items
                $multiClipboard = [$clipboardItem];
            } else {
                // Multi clipboard mode - add to existing
                $multiClipboard[] = $clipboardItem;
            }
        }

        rex_set_session('bloecks_multi_clipboard', $multiClipboard);

        $message = 'cut' === $action ? rex_i18n::msg('bloecks_slice_cut') : rex_i18n::msg('bloecks_slice_copied');

        // Return clipboard item for JavaScript multi-clipboard
        echo json_encode([
            'success' => true,
            'message' => $message,
            'reload_needed' => false,
            'clipboard_item' => $clipboardItem,
        ]);
    }

    /**
     * Einfügen – ein Weg für ein und mehrere Elemente der Zwischenablage.
     *
     * selected_items: JSON-Liste der Indizes (leer = alle); ohne Mehrfach-Zwischenablage nur das zuletzt kopierte.
     * paste_position: before/after (Standard aus den Einstellungen). Eingefügt wird in der Reihenfolge des Kopierens;
     * ausgeschnittene Elemente verlassen danach die Zwischenablage.
     */
    private function handlePaste()
    {
        Backend::cleanupClipboard();

        $targetSlice = rex_request('bloecks_target', 'int');
        $articleId = rex_request('article_id', 'int');
        $clang = rex_request('clang', 'int');
        $ctype = rex_request('ctype', 'int', 1);
        $pastePosition = rex_request('paste_position', 'string', '');
        if (!in_array($pastePosition, ['before', 'after'], true)) {
            $pastePosition = (string) rex_addon::get('bloecks')->getConfig('paste_position', 'after');
        }
        if (!$articleId || !$clang) {
            echo json_encode(['success' => false, 'message' => rex_i18n::msg('bloecks_error_missing_parameters')]);
            return;
        }

        $multiClipboard = rex_session('bloecks_multi_clipboard', 'array', []);
        if (!$multiClipboard) {
            echo json_encode(['success' => false, 'message' => rex_i18n::msg('bloecks_error_clipboard_empty')]);
            return;
        }

        $indices = json_decode(rex_request('selected_items', 'string', ''), true);
        if (!is_array($indices) || !$indices) {
            $indices = array_keys($multiClipboard);
        }
        $indices = array_values(array_filter(array_map('intval', $indices), static fn (int $i): bool => isset($multiClipboard[$i])));
        if (!Backend::isMultiClipboardAvailable()) {
            $indices = [array_key_last($multiClipboard)];
        }
        // in der Reihenfolge des Kopierens einfügen
        usort($indices, static fn (int $a, int $b): int => ($multiClipboard[$a]['timestamp'] ?? 0) <=> ($multiClipboard[$b]['timestamp'] ?? 0));

        $newSliceIds = [];
        $inserted = [];
        try {
            foreach ($indices as $index) {
                $item = $multiClipboard[$index];
                $result = Clipboard::insert($item, (int) $targetSlice, (int) $articleId, (int) $clang, (int) $ctype, $pastePosition);
                if (!$result['success']) {
                    if (!$inserted) {
                        echo json_encode($result);
                        return;
                    }
                    continue;
                }
                $inserted[] = $index;
                array_push($newSliceIds, ...$result['new_slice_ids']);
                // „danach“: das nächste Element hinter das gerade eingefügte; „davor“ ergibt die Reihenfolge von selbst
                if ('after' === $pastePosition) {
                    $targetSlice = end($result['new_slice_ids']);
                }
            }
        } catch (rex_sql_exception $e) {
            echo json_encode(['success' => false, 'message' => rex_i18n::msg('bloecks_error_insert_failed', $e->getMessage())]);
            return;
        }

        // Meldung vor dem Aufräumen (braucht die Daten des Elements)
        if (1 === count($inserted)) {
            $item = $multiClipboard[$inserted[0]];
            $message = rex_i18n::msg(
                'bloecks_slice_inserted',
                $item['source_info']['module_name'] ?? rex_i18n::msg('bloecks_error_unknown_module'),
                rex_i18n::msg('cut' === $item['action'] ? 'bloecks_action_cut' : 'bloecks_action_copy'),
            );
        } else {
            $message = rex_i18n::msg('bloecks_slices_inserted', count($inserted), count($indices));
        }

        // Ausgeschnittenes verlässt die Zwischenablage
        $clipboard = rex_session('bloecks_clipboard', 'array', null);
        foreach ($inserted as $index) {
            if ('cut' !== $multiClipboard[$index]['action']) {
                continue;
            }
            if ($clipboard && (int) $clipboard['source_slice_id'] === (int) $multiClipboard[$index]['source_slice_id']) {
                rex_unset_session('bloecks_clipboard');
            }
            unset($multiClipboard[$index]);
        }
        rex_set_session('bloecks_multi_clipboard', array_values($multiClipboard));
        rex_article_cache::delete($articleId, $clang);

        echo json_encode([
            'success' => true,
            'message' => $message,
            'reload_needed' => true,
            'new_slice_id' => $newSliceIds[0] ?? null,
            'new_slice_ids' => $newSliceIds,
            'inserted_count' => count($inserted),
        ]);
    }

    private function handleClearClipboard()
    {
        // Clear both regular and multi clipboard
        rex_unset_session('bloecks_clipboard');
        rex_unset_session('bloecks_multi_clipboard');

        echo json_encode([
            'success' => true,
            'message' => rex_i18n::msg('bloecks_clear_clipboard'),
            'reload_needed' => false,
        ]);
    }

    private function handleGetClipboardStatus()
    {
        // Clean up clipboard before checking status
        Backend::cleanupClipboard();

        $clipboard = rex_session('bloecks_clipboard', 'array', null);
        $multiClipboard = rex_session('bloecks_multi_clipboard', 'array', []);

        // Session wird nicht mehr gebraucht: Sperre freigeben, damit z. B. ein Klick auf „Einfügen“ nicht wartet
        session_write_close();

        echo json_encode([
            'success' => true,
            'has_clipboard' => !empty($clipboard),
            'multi_clipboard_enabled' => Backend::isMultiClipboardAvailable(),
            'multi_clipboard_count' => count($multiClipboard),
            'multi_clipboard_items' => $multiClipboard,
        ]);
    }
}
