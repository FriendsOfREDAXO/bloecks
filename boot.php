<?php

/**
 * BLOECKS - Simple Drag & Drop + Copy/Paste for REDAXO.
 */

use FriendsOfRedaxo\Bloecks\Api;
use FriendsOfRedaxo\Bloecks\Backend;

rex_api_function::register('bloecks', Api::class);

rex_perm::register('bloecks[]');
rex_perm::register('bloecks[copy]');
rex_perm::register('bloecks[order]');
rex_perm::register('bloecks[multi]');

if (rex::isBackend() && 'console' != rex::getEnvironment()) {
    rex_extension::register('PACKAGES_INCLUDED', static function () {
        // Zwischenablage bei neuer Sitzung leeren, ungültige Einträge entfernen.
        // Ohne laufende Session (z. B. Backend-Boot von der Kommandozeile durch rexstan) gibt es keine Zwischenablage.
        if (PHP_SESSION_ACTIVE === session_status()) {
            Backend::clearClipboardOnSessionStart();
            Backend::cleanupClipboard();
        }

        Backend::init();
    });
}
