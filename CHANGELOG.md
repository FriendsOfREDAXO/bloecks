# Changelog

## 5.4.0 (2026-12-17)

Zusammenfassung der Betas 5.4.0-beta1 bis -beta4.

### Neu
- **Einfüge-Overlay schlanker** ([#185](https://github.com/FriendsOfREDAXO/bloecks/issues/185)): zwei Knöpfe „Darüber einfügen“ und „Darunter einfügen“ statt Auswahlliste, „Leeren“ in der Fußzeile. Bei mehreren Einträgen fügen die Knöpfe alle markierten Einträge in der Reihenfolge des Kopierens ein; die eingestellte Standardposition ist grün hervorgehoben.
- **Kompakt-Modus** ([#184](https://github.com/FriendsOfREDAXO/bloecks/issues/184)): „Block hinzufügen“ erscheint beim Überfahren (oder per Tastatur-Fokus) als Leiste in der Lücke zwischen den Slices (30 px, normale Schriftgröße), statt halb verdeckt über dem Slice-Kopf. Funktioniert auch ohne Copy/Paste und Drag & Drop.
- Kopieren/Einfügen übernimmt alle Spalten eines Slices, auch die, die andere AddOns an `rex_article_slice` ergänzen.
- Extension Points, damit AddOns mehrere Slices als Einheit behandeln können (z. B. ein Spalten-Layout mit seinen Inhalten): `BLOECKS_CLIPBOARD_SLICES`, `BLOECKS_PASTE_PRIORITY`, `BLOECKS_SLICES_PASTED`, `BLOECKS_UPDATE_ORDER` (mit Parameter `dropzones`).
- Ablageflächen für Drag & Drop: Listen mit `data-bloecks-dropzone` werden mit der Hauptliste verbunden (z. B. Spalten).
- JavaScript-Ereignisse `bloecks:dragstart` und `bloecks:dragend`.
- README neu mit Funktionen, Einstellungen, Rechten, Entwickler-Schnittstellen und Screenshots; Änderungen in `CHANGELOG.md`, im Backend als Unterseite „Changelog“.

### Geändert
- **Drag & Drop** ([#183](https://github.com/FriendsOfREDAXO/bloecks/issues/183)): beim Ziehen springt nichts mehr (Rahmen per `outline`). Gegriffen wird am Kopf des Slices; Panels im Modul-Inhalt (MForm, MBlock, Gridblock …) starten kein Ziehen mehr. Hat ein AddOn die Reihenfolge angepasst, lädt die Seite neu.
- Einfügen schneller und vereinheitlicht: ein Weg für ein und mehrere Elemente, über Ajax und URL-Parameter derselbe Code (`FriendsOfRedaxo\Bloecks\Clipboard`); ausgeschnittene Elemente verlassen danach die Zwischenablage.
- Kein Inline-Skript und keine Inline-Styles mehr im Backend (CSP-tauglich); Einstellungen über `rex.bloecks`, alle Texte über die Sprachdateien.
- CSS mit Variablen für hell und dunkel; das Dropdown wird nur dunkel, wenn das REDAXO-Theme dunkel ist oder auf „Automatisch“ steht.
- Weniger Last: ein Startweg im JavaScript statt sieben, eine Statusabfrage beim Laden statt bis zu fünf, keine zusätzliche Datenbankabfrage je Slice, Assets wieder vom Browser gecacht.
- Aufgeräumt: rund 1.150 Zeilen weniger, Entwicklungsdateien nicht mehr im Installer-Paket.

### Behoben
- Backend-Boot ohne Session (z. B. rexstan oder Skripte auf der Kommandozeile) bricht nicht mehr mit „Session not started“ ab.
- Beim Ziehen springt der Block nicht mehr vor oder hinter Container mit eigenen Listen.
- Kompakt-Modus ohne Drag & Drop zeigt keinen Ziehgriff mehr.
- Fehlender Sprachschlüssel `bloecks_error_unknown_module` ergänzt; Modul- und Artikelnamen im Dropdown werden maskiert.

### Sicherheit
- Die API prüft jetzt das CSRF-Token.

### Breaking Changes
- Für Redaktion, Module und Einstellungen: keine.
- Für eigene Skripte: Aufrufe der bloecks-API brauchen ein gültiges CSRF-Token; der ungenutzte Aktionsweg über `bloecks_action` und nie aufgerufene interne Methoden sind entfernt. `multi_paste` bleibt als Alias für `paste`.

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
