<?php

namespace FriendsOfRedaxo\Bloecks;

use rex;
use rex_addon;
use rex_article_cache;
use rex_article_revision;
use rex_content_service;
use rex_extension;
use rex_extension_point;
use rex_functional_exception;
use rex_i18n;
use rex_sql;

use function count;
use function in_array;

/**
 * Zwischenablage: Slices einsammeln und einfügen.
 *
 * Extension Points für AddOns, die mehrere Slices als Einheit behandeln:
 * - BLOECKS_CLIPBOARD_SLICES: Liste der Slice-IDs, die beim Kopieren/Ausschneiden gemeinsam in die Zwischenablage kommen
 * - BLOECKS_PASTE_PRIORITY: Priorität, an der eingefügt wird
 * - BLOECKS_SLICES_PASTED: IDs der neu eingefügten Slices (nur lesend)
 * - BLOECKS_UPDATE_ORDER: neue Reihenfolge beim Drag & Drop (in Api); Parameter dropzones = [Slice-ID => Ablagefläche]
 *
 * Ablageflächen: Eine Liste im Backend mit data-bloecks-dropzone="<schlüssel>" wird mit der Hauptliste verbunden;
 * Blöcke (ihre .bloecks-dragdrop-Wrapper) lassen sich hinein- und herausziehen. data-bloecks-reject="<Selektor>"
 * weist Blöcke ab, die den Selektor enthalten. Nach einem Wechsel der Liste lädt das Backend neu.
 */
class Clipboard
{
    /** Spalten, die beim Einfügen neu gesetzt werden */
    public const TECHNICAL_FIELDS = ['id', 'article_id', 'clang_id', 'ctype_id', 'priority', 'revision', 'createdate', 'createuser', 'updatedate', 'updateuser'];

    /**
     * Inhalt eines Slices für die Zwischenablage: alle Spalten außer den technischen,
     * also auch Spalten, die andere AddOns an rex_article_slice ergänzen.
     */
    public static function sliceData(array $row): array
    {
        return array_diff_key($row, array_flip(self::TECHNICAL_FIELDS));
    }

    /**
     * Sammelt die Slices für die Zwischenablage ein.
     *
     * @param array<string, mixed> $row Zeile aus rex_article_slice
     * @throws rex_functional_exception
     * @return array{slices: list<array<string, mixed>>, source_slice_ids: list<int>}
     */
    public static function collect(array $row, string $action): array
    {
        $sliceId = (int) $row['id'];
        // Slices für die Zwischenablage: normalerweise nur dieser eine, AddOns können
        // zusammengehörige Slices ergänzen (z. B. ein Spalten-Layout mit seinen Inhalten)
        $sliceIds = rex_extension::registerPoint(new rex_extension_point('BLOECKS_CLIPBOARD_SLICES', [$sliceId], [
            'slice_id' => $sliceId,
            'article_id' => (int) $row['article_id'],
            'clang_id' => (int) $row['clang_id'],
            'ctype_id' => (int) $row['ctype_id'],
            'revision' => (int) $row['revision'],
            'module_id' => (int) $row['module_id'],
            'action' => $action,
        ]));
        $sliceIds = array_values(array_unique(array_filter(array_map('intval', (array) $sliceIds))));
        if (!in_array($sliceId, $sliceIds, true)) {
            $sliceIds[] = $sliceId;
        }

        $slices = [];
        $sourceIds = [];
        $sql = rex_sql::factory();
        $rows = $sql->getArray(
            'SELECT * FROM ' . rex::getTablePrefix() . 'article_slice
             WHERE id IN (' . $sql->in($sliceIds) . ') AND article_id=? AND clang_id=? AND ctype_id=? AND revision=?
             ORDER BY priority',
            [$row['article_id'], $row['clang_id'], $row['ctype_id'], $row['revision']],
        );
        foreach ($rows as $groupRow) {
            if (!rex::requireUser()->getComplexPerm('modules')->hasPerm($groupRow['module_id'])) {
                throw new rex_functional_exception(rex_i18n::msg('bloecks_error_no_module_permission'));
            }
            $slices[] = self::sliceData($groupRow);
            $sourceIds[] = (int) $groupRow['id'];
        }

        return ['slices' => $slices, 'source_slice_ids' => $sourceIds];
    }

    /**
     * Fügt einen Eintrag der Zwischenablage ein: einen Slice oder mehrere zusammengehörige Slices
     * (siehe Extension Point BLOECKS_CLIPBOARD_SLICES).
     *
     * @return array{success: bool, message?: string, new_slice_id?: int, new_slice_ids?: list<int>}
     */
    public static function insert(array $clipboard, int $targetSlice, int $articleId, int $clang, int $ctype, ?string $pastePosition = null): array
    {
        $slices = array_values($clipboard['slices'] ?? [$clipboard['data']]);

        foreach ($slices as $data) {
            if (!Backend::hasContentEditPermission($articleId, $clang, $data['module_id'])) {
                return ['success' => false, 'message' => rex_i18n::msg('bloecks_error_no_content_permission')];
            }
        }

        // Get revision from Version plugin if available
        $revision = 0; // Default revision (LIVE)
        if (class_exists('rex_article_revision')) {
            $revision = rex_article_revision::getSessionArticleRevision($articleId);
        }

        // Get paste position from parameter or config
        if (null === $pastePosition) {
            $pastePosition = rex_addon::get('bloecks')->getConfig('paste_position', 'after');
        }

        $table = rex::getTablePrefix() . 'article_slice';
        $sql = rex_sql::factory();
        $priority = null;
        if ($targetSlice) {
            $sql->setQuery('SELECT priority FROM ' . $table . ' WHERE id=?', [$targetSlice]);
            if ($sql->getRows()) {
                // before: an der Stelle des Ziels, after: direkt dahinter
                $priority = (int) $sql->getValue('priority') + ('before' === $pastePosition ? 0 : 1);
            }
        }
        if (null === $priority) {
            $priority = (int) ($sql->getArray(
                'SELECT MAX(priority) p FROM ' . $table . ' WHERE article_id=? AND clang_id=? AND revision=?',
                [$articleId, $clang, $revision],
            )[0]['p'] ?? 0) + 1;
        }

        $params = [
            'article_id' => $articleId,
            'clang_id' => $clang,
            'ctype_id' => $ctype,
            'revision' => $revision,
            'target_slice_id' => $targetSlice,
            'position' => $pastePosition,
            'action' => $clipboard['action'] ?? 'copy',
            'slices' => $slices,
        ];

        // AddOns können die Einfügeposition anpassen (z. B. nicht mitten in eine Gruppe)
        $priority = max(1, (int) rex_extension::registerPoint(new rex_extension_point('BLOECKS_PASTE_PRIORITY', $priority, $params)));

        // Platz schaffen (only in current revision)
        $sql->setQuery(
            'UPDATE ' . $table . ' SET priority = priority + ? WHERE article_id=? AND clang_id=? AND revision=? AND priority>=?',
            [count($slices), $articleId, $clang, $revision, $priority],
        );

        $newSliceIds = [];
        foreach ($slices as $i => $data) {
            $ins = rex_sql::factory();
            $ins->setTable($table);
            $ins->setValue('article_id', $articleId);
            $ins->setValue('clang_id', $clang);
            $ins->setValue('ctype_id', $ctype);
            $ins->setValue('priority', $priority + $i);
            $ins->setValue('revision', $revision);

            foreach ($data as $k => $v) {
                $ins->setValue($k, $v);
            }

            $ins->addGlobalCreateFields();
            $ins->addGlobalUpdateFields();
            $ins->insert();
            $newSliceIds[] = (int) $ins->getLastId();
        }

        // If cut, delete original slices (rückwärts, damit zusammengehörige Slices bis zuletzt beisammen bleiben)
        if ('cut' === $params['action']) {
            $sourceIds = $clipboard['source_slice_ids'] ?? [(int) $clipboard['source_slice_id']];
            foreach (array_reverse($sourceIds) as $srcId) {
                $srcId = (int) $srcId;
                if ($srcId <= 0) {
                    continue;
                }
                // Check if slice still exists before trying to delete it
                $checkSql = rex_sql::factory();
                $checkSql->setQuery('SELECT id, article_id, clang_id FROM ' . $table . ' WHERE id=?', [$srcId]);
                if ($checkSql->getRows() > 0) {
                    $sourceArticleId = (int) $checkSql->getValue('article_id');
                    $sourceClangId = (int) $checkSql->getValue('clang_id');

                    rex_content_service::deleteSlice($srcId);

                    // Clear cache of source article so it disappears from frontend
                    rex_article_cache::delete($sourceArticleId, $sourceClangId);
                }
            }
        }

        // Nach dem Einfügen (z. B. um eigene Zuordnungen der neuen Slices anzupassen)
        rex_extension::registerPoint(new rex_extension_point('BLOECKS_SLICES_PASTED', $newSliceIds, $params, true));

        return ['success' => true, 'new_slice_id' => $newSliceIds[0], 'new_slice_ids' => $newSliceIds];
    }
}
