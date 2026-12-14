<?php

namespace FriendsOfRedaxo\Bloecks;

use rex_addon;
use rex_extension_point;

use function sprintf;

class Wrapper
{
    /**
     * Slice-Daten aus SLICE_SHOW; null = nicht umschließen (ungültig oder ausgeschlossen).
     *
     * @return array{0: int, 1: int, 2: int}|null [slice_id, article_id, clang_id]
     */
    private static function slice(rex_extension_point $ep): ?array
    {
        $sliceId = (int) $ep->getParam('slice_id');
        $articleId = (int) $ep->getParam('article_id');
        $clangId = (int) $ep->getParam('clang');
        if ($sliceId <= 0 || Backend::isExcluded($articleId, $clangId, (int) $ep->getParam('module_id'))) {
            return null;
        }

        return [$sliceId, $articleId, $clangId];
    }

    /**
     * Add drag-drop wrapper around slice content - similar to slice_columns.
     */
    public static function addDragDropWrapper(rex_extension_point $ep): string
    {
        $subject = $ep->getSubject();
        $slice = self::slice($ep);
        if (null === $slice) {
            return $subject;
        }
        [$slice_id, $article_id, $clang_id] = $slice;
        $addon = rex_addon::get('bloecks');

        // Wrap ALL slices, not just slice-output
        if (str_contains($subject, 'rex-slice')) {
            // Check if compact mode is enabled
            $compactMode = $addon->getConfig('enable_compact_mode', false) ? ' is--compact' : '';

            // Create wrapper similar to slice_columns
            $wrapper = sprintf(
                '<li class="bloecks-dragdrop%s" data-slice-id="%d" data-article-id="%d" data-clang-id="%d">
                    <ul class="bloecks-slice-container">%s</ul>
                </li>',
                $compactMode,
                $slice_id,
                $article_id,
                $clang_id,
                $subject,
            );

            return $wrapper;
        }

        return $subject;
    }

    /**
     * Add compact mode wrapper for slice select menus.
     */
    public static function addCompactModeWrapper(rex_extension_point $ep): string
    {
        $subject = $ep->getSubject();
        $slice = self::slice($ep);
        if (null === $slice) {
            return $subject;
        }
        [$slice_id, $article_id, $clang_id] = $slice;

        // nur ohne Drag & Drop registriert (siehe Backend::init) – dann gibt es keinen bloecks-dragdrop-Wrapper
        if (str_contains($subject, 'rex-slice')) {
            return sprintf(
                '<div class="rex-slice-draggable is--compact" data-slice-id="%d" data-article-id="%d" data-clang-id="%d">%s</div>',
                $slice_id,
                $article_id,
                $clang_id,
                $subject,
            );
        }

        return $subject;
    }
}
