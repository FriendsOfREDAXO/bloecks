# Changelog

## 5.4.0-beta4
- Backend-Boot ohne Session (z. B. rexstan oder eigene Skripte auf der Kommandozeile) bricht nicht mehr mit „Session not started“ ab: Die Zwischenablage wird nur bei laufender Session geprüft.

## 5.4.0-beta3
- README neu: erklärt Funktionen, Einstellungen, Rechte und Entwickler-Schnittstellen, mit Screenshots, Titel- und Social-Bild in `assets/screenshots/`
- Änderungen stehen jetzt in `CHANGELOG.md`, im Backend als Unterseite „Changelog“

## 5.4.0-beta2
- Kompakt-Modus: Leiste „Block hinzufügen“ größer (30 px in 32 px Lücke, normale Schriftgröße)

## 5.4.0-beta1
- **Einfüge-Overlay schlanker** ([#185](https://github.com/FriendsOfREDAXO/bloecks/issues/185)): statt Auswahlliste für die Position zwei Knöpfe „Darüber einfügen“ und „Darunter einfügen“, „Leeren“ in der Fußzeile. Bei mehreren Einträgen bleiben die Häkchen – die Knöpfe fügen alle markierten Einträge in der Reihenfolge des Kopierens ein. Die eingestellte Standardposition ist grün hervorgehoben.
- **Drag & Drop** ([#183](https://github.com/FriendsOfREDAXO/bloecks/issues/183)): Beim Ziehen springt nichts mehr – Rahmen per `outline` statt Padding, Margin oder Skalierung. Gegriffen wird am eigenen Kopf des Slices; Panels im Modul-Inhalt (MForm, MBlock, Gridblock …) starten kein Ziehen mehr und bekommen keinen Griff-Look.
- **Kompakt-Modus** ([#184](https://github.com/FriendsOfREDAXO/bloecks/issues/184)): „Block hinzufügen“ liegt nicht mehr halb verdeckt über dem Slice-Kopf, sondern erscheint beim Überfahren (oder per Tastatur-Fokus) als Leiste in der Lücke zwischen den Slices. Funktioniert auch ohne Copy/Paste und Drag & Drop.
- Einfügen schneller: Die Statusabfrage gibt die PHP-Session sofort frei, nach dem Einfügen wird ohne künstliche Pause neu geladen
- Ablageflächen: Blöcke mit eigenen Listen (z. B. ein Spalten-Layout) überholt man in der Hauptliste nur über ihren Kopf. Gerät der Zeiger zwischen deren Listen, springt der gezogene Block nicht mehr vor oder hinter den Container.
- Ereignisse `bloecks:dragstart` und `bloecks:dragend` beim Greifen und Loslassen eines Blocks
- Neue Extension Points, damit AddOns mehrere Slices als Einheit behandeln können (z. B. ein Spalten-Layout mit seinen Inhalten): `BLOECKS_CLIPBOARD_SLICES`, `BLOECKS_PASTE_PRIORITY`, `BLOECKS_SLICES_PASTED`, `BLOECKS_UPDATE_ORDER`
- Kopieren/Einfügen übernimmt alle Spalten eines Slices, auch die, die andere AddOns an `rex_article_slice` ergänzen
- Einfügen über Ajax und über URL-Parameter nutzt denselben Code (`FriendsOfRedaxo\Bloecks\Clipboard`)
- Drag & Drop lädt die Seite neu, wenn ein AddOn die Reihenfolge angepasst hat
- Einfügen vereinheitlicht: ein Weg für ein und mehrere Elemente (`function=paste`, `multi_paste` bleibt als Alias). Reihenfolge wie beim Kopieren, ausgeschnittene Elemente verlassen danach in beiden Fällen die Zwischenablage
- Alle Texte in JavaScript und PHP über die Sprachdateien (`rex.bloecks.i18n`); Modul- und Artikelnamen im Dropdown werden maskiert
- CSS mit Variablen für hell und dunkel (rund 400 Zeilen weniger); das Dropdown wird nur noch dunkel, wenn das REDAXO-Theme dunkel ist oder auf „Automatisch“ steht – nicht mehr bei hellem Theme und dunklem System
- Kompakt-Modus ohne Drag & Drop zeigt keinen Ziehgriff mehr; Hervorheben nach dem Einfügen per CSS-Animation (berücksichtigt „Bewegung reduzieren“)
- Sicherheit: die API prüft jetzt das CSRF-Token
- Aufgeräumt (rund 1.150 Zeilen weniger, Verhalten unverändert): tote Extension-Point-Handler und Umgehungen für slice_id=0, nie aufgerufene Methoden, ungenutzter Aktionsweg über `bloecks_action`, ungenutztes CSS und doppelte Sprachschlüssel entfernt
- Ein Startweg im JavaScript (`rex:ready`) statt sieben, kein MutationObserver mehr; beim Laden eine Abfrage des Zwischenablage-Status statt bis zu fünf
- Kein Inline-Skript mehr im Backend (CSP): Einstellungen kommen über `rex.bloecks` (`multi_clipboard`, `paste_position`); Toasts ohne Inline-Handler und Inline-Styles
- Assets ohne `?v=time()` – der Browser cached wieder (Core-Buster nach Dateidatum); keine zusätzliche Datenbankabfrage mehr je Slice
- Fehlender Sprachschlüssel `bloecks_error_unknown_module` ergänzt; Entwicklungsdateien nicht mehr im Installer-Paket
- Ablageflächen für Drag & Drop: Listen mit `data-bloecks-dropzone` werden mit der Hauptliste verbunden (z. B. Spalten), `BLOECKS_UPDATE_ORDER` erhält dazu den Parameter `dropzones`

## 5.3.4
- LICENSE-Datei wieder ergänzt (#186)
- Fehler-Toasts erfassen keine fremden Alerts mehr (unqualifizierter Selektor, #182)

## 5.3.3
- Backend-/Konsolen-Prüfung über die Umgebung statt über SAPI (#180)

## 5.3.2
- Scope-Fix für Toast-Erkennung: Konvertierung von Backend-Alerts zu BLOECKS-Toasts erfolgt nur noch für BLOECKS-eigene, markierte Meldungen.
- Verhindert Fehltrigger mit Alerts aus anderen AddOns.

## 5.3.1
- Syntaxfehler in `bloecks_api.php` behoben, der Kopieren/Einfügen nach 5.3.0 blockierte (#173)

## 5.3.0
- Toasts überarbeitet: keine Duplikate bei PJAX, kürzere Anzeigedauer, Erfolgsmeldungen verschwinden beim Scrollen, neue Meldungen oben (#168)
- Hover-Effekte beim Drag & Drop entfernt, die weiße Schrift auf weißem Grund erzeugten (#167)

## Ältere Versionen
Siehe [GitHub-Releases](https://github.com/FriendsOfREDAXO/bloecks/releases).
