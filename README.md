# blÖcks

Schlankes REDAXO AddOn für Copy/Cut/Paste und Drag & Drop Sortierung von Slices mit Toast-Benachrichtigungen und intelligenter Scroll-Funktionalität.

## Changelog

### 5.4.0-beta1
- Ereignisse `bloecks:dragstart` und `bloecks:dragend` beim Greifen und Loslassen eines Blocks
- Neue Extension Points, damit AddOns mehrere Slices als Einheit behandeln können (z. B. ein Spalten-Layout mit seinen Inhalten): `BLOECKS_CLIPBOARD_SLICES`, `BLOECKS_PASTE_PRIORITY`, `BLOECKS_SLICES_PASTED`, `BLOECKS_UPDATE_ORDER`
- Kopieren/Einfügen übernimmt alle Spalten eines Slices, auch die, die andere AddOns an `rex_article_slice` ergänzen
- Einfügen über Ajax und über URL-Parameter nutzt denselben Code (`FriendsOfRedaxo\Bloecks\Clipboard`)
- Drag & Drop lädt die Seite neu, wenn ein AddOn die Reihenfolge angepasst hat
- Einfügen vereinheitlicht: ein Weg für ein und mehrere Elemente (`function=paste`, `multi_paste` bleibt als Alias). Standardposition immer aus den Einstellungen, Reihenfolge wie beim Kopieren, ausgeschnittene Elemente verlassen danach in beiden Fällen die Zwischenablage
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

### 5.3.2
- Scope-Fix für Toast-Erkennung: Konvertierung von Backend-Alerts zu BLOECKS-Toasts erfolgt nur noch für BLOECKS-eigene, markierte Meldungen.
- Verhindert Fehltrigger mit Alerts aus anderen AddOns.

## Features
- **Copy/Cut/Paste**: Slices kopieren, ausschneiden und einfügen mit visueller Rückmeldung
- **Multi-Clipboard**: Mehrere Slices gleichzeitig kopieren und selektiv einfügen
- **Smart Positioning**: Wahlweise oberhalb oder unterhalb des aktuellen Slices einfügen
- **Drag & Drop**: Intuitive Neuordnung von Slices per Drag & Drop
- **Toast Notifications**: Elegante Erfolgsmeldungen und Fehlermeldungen
- **Auto-Scroll**: Automatisches Scrollen zum eingefügten Slice nach dem Einfügen
- **Version Plugin Support**: Vollständige Kompatibilität mit dem Version Plugin
- **Granulare Rechte**: `bloecks[]`, `bloecks[copy]`, `bloecks[order]`, `bloecks[multi]`, `bloecks[settings]`
- **CSRF-Schutz**: Sichere Operationen durch eingebauten CSRF-Schutz
- **Multi-Language**: Deutsche und englische Übersetzungen

## Installation
1. AddOn aktivieren
2. Features unter `AddOns → BLOECKS → Einstellungen` konfigurieren

## Konfiguration

### Grundeinstellungen
- **Copy & Paste aktivieren/deaktivieren**: Schaltet die Kopieren/Einfügen-Funktionalität ein oder aus
- **Multi-Clipboard aktivieren/deaktivieren**: Ermöglicht das Kopieren mehrerer Slices und selektives Einfügen
- **Drag & Drop aktivieren/deaktivieren**: Schaltet die Drag & Drop-Sortierung ein oder aus
- **Paste Position**: Bestimmt, wo neue Slices eingefügt werden
  - `after` (Standard): Slices werden **unterhalb** des aktuellen Slices eingefügt
  - `before`: Slices werden **oberhalb** des aktuellen Slices eingefügt

### Ausschlüsse
- **Templates ausschließen**: Template-IDs (kommagetrennt), in denen BlÖcks deaktiviert sein soll
- **Module ausschließen**: Modul-IDs (kommagetrennt), für die BlÖcks deaktiviert sein soll

### Benutzerfreundlichkeit
- **Toast-Benachrichtigungen**: Informative Erfolgsmeldungen mit 5-6 Sekunden Anzeigedauer
- **Automatisches Scrollen**: Nach dem Einfügen wird automatisch zum neuen Slice gescrollt
- **PJAX-Optimierung**: Nahtlose Integration in das REDAXO Backend ohne Seitenneuladen

## Rechte
| Funktion | Recht | Beschreibung |
|----------|-------|--------------|
| Copy/Cut/Paste | `bloecks[]` oder `bloecks[copy]` | Erlaubt das Kopieren, Ausschneiden und Einfügen von Slices |
| Multi-Clipboard | `bloecks[multi]` | Ermöglicht Zugriff auf Multi-Clipboard (Admin hat immer Zugriff) |
| Drag & Drop | `bloecks[]` oder `bloecks[order]` | Erlaubt die Neuordnung von Slices per Drag & Drop |
| Einstellungen | nur Admin | Zugriff auf die AddOn-Konfiguration |

## Bedienung

### Copy/Cut/Paste
1. **Kopieren/Ausschneiden**: Klick auf das entsprechende Icon im Slice-Menü
2. **Einfügen**: Paste-Button erscheint in verfügbaren Positionen
3. **Multi-Clipboard**: Bei mehreren kopierten Slices erscheint Dropdown mit Auswahl
4. **Position**: Je nach Einstellung wird oberhalb oder unterhalb eingefügt
5. **Rückmeldung**: Toast-Benachrichtigung bestätigt die Aktion
6. **Navigation**: Automatisches Scrollen zum eingefügten Slice

### Multi-Clipboard
1. **Mehrere Slices kopieren**: Beliebig viele Slices nacheinander kopieren/ausschneiden
2. **Dropdown-Auswahl**: Paste-Button zeigt Anzahl und öffnet Auswahl bei Klick
3. **Selektives Einfügen**: Einzelne oder mehrere Slices aus Liste auswählen
4. **Alle einfügen**: Option zum Einfügen aller Clipboard-Elemente
5. **Verwaltung**: Einzelne Elemente aus Clipboard löschen

### Drag & Drop
1. **Verschieben**: Slice am Drag-Handle greifen und ziehen
2. **Positionierung**: Drop-Zone zeigt gültige Positionen an
3. **Bestätigung**: Toast-Benachrichtigung bei erfolgreicher Sortierung

### Einfügeposition konfigurieren
Die **Paste Position** bestimmt das Verhalten beim Einfügen:
- **Nach unten** (`after`): Neue Slices werden unter dem aktuellen Slice eingefügt
- **Nach oben** (`before`): Neue Slices werden über dem aktuellen Slice eingefügt

Diese Einstellung kann in `AddOns → BLOECKS → Einstellungen` geändert werden und gilt global für alle Benutzer.

## Entwicklung
```bash
npm install
npm run copy-assets
```

## Entwicklung

### Dependencies
- PHP >= 8.1
- Node.js >= 16 (für SortableJS Updates)
- SortableJS v1.15.6 (via npm)

### Development Setup
```bash
# Im AddOn-Verzeichnis
npm install
npm run copy-assets
```

### SortableJS aktualisieren
```bash
npm run update-sortable
```

### Architektur
- Kein Frontend-Eingriff (nur Backend Bearbeitung)
- JS init über `rex:ready`
- Session-basierte Zwischenablage
- REDAXO Extension Points für nahtlose Integration

### Extension Points für andere AddOns

| Extension Point | Subject | Params | Zweck |
|---|---|---|---|
| `BLOECKS_CLIPBOARD_SLICES` | Liste der Slice-IDs (zunächst nur der gewählte Slice) | `slice_id`, `article_id`, `clang_id`, `ctype_id`, `revision`, `module_id`, `action` (`copy`/`cut`) | Zusammengehörige Slices gemeinsam kopieren/ausschneiden. Es zählen nur Slices aus demselben Artikel, ctype und derselben Revision; eingefügt wird in ihrer bisherigen Reihenfolge. |
| `BLOECKS_PASTE_PRIORITY` | Priorität, an der eingefügt wird | `article_id`, `clang_id`, `ctype_id`, `revision`, `target_slice_id`, `position`, `action`, `slices` (Daten der einzufügenden Slices) | Einfügeposition anpassen. |
| `BLOECKS_SLICES_PASTED` | IDs der neuen Slices (nur lesend) | wie `BLOECKS_PASTE_PRIORITY` | Nacharbeiten, z. B. eigene Spalten der neuen Slices setzen. |
| `BLOECKS_UPDATE_ORDER` | Neue Reihenfolge (Slice-IDs) beim Drag & Drop | `article_id`, `clang_id`, `requested_order`, `dropzones` (Slice-ID → Schlüssel der Ablagefläche, `''` = Hauptliste) | Reihenfolge anpassen, eigene Daten aus der Ablagefläche setzen. Weicht die Reihenfolge vom Ergebnis des Ziehens ab oder wechselt ein Block die Liste, lädt das Backend neu. |

### Ablageflächen für Drag & Drop

Eigene Listen im Backend (z. B. die Spalten eines Layouts) lassen sich mit der Hauptliste verbinden. Die Liste bekommt
`data-bloecks-dropzone="<schlüssel>"`, ihre Einträge sind die `.bloecks-dragdrop`-Wrapper der Slices. Mit
`data-bloecks-reject="<Selektor>"` weist sie Blöcke ab, die den Selektor enthalten (etwa ein weiteres Layout). Wer die
Listen nach dem Laden von bloecks aufbaut, ruft danach `BLOECKS.destroy(); BLOECKS.init();` auf. Ob bloecks das kann,
steht in `rex.bloecks.dropzones`.

```html
<ul data-bloecks-dropzone="my_columns:42:2" data-bloecks-reject=".my-layout">
    <li class="bloecks-dragdrop" data-slice-id="…">…</li>
</ul>
```

Beim Speichern kommt im Extension Point `BLOECKS_UPDATE_ORDER` der Parameter `dropzones` mit, z. B.
`[17 => '', 18 => 'my_columns:42:2']`.

Beim Greifen und Loslassen eines Blocks feuert bloecks `bloecks:dragstart` und `bloecks:dragend` auf `document`
(`detail.item`, bei dragend auch `from` und `to`) – etwa um Höhen festzuhalten, damit die Seite beim Ziehen nicht springt.

Beispiel: ein Layout-Modul nimmt seine Inhalte beim Kopieren mit.

```php
rex_extension::register('BLOECKS_CLIPBOARD_SLICES', static function (rex_extension_point $ep) {
    if (MY_LAYOUT_MODULE_ID !== $ep->getParam('module_id')) {
        return $ep->getSubject();
    }
    return array_merge($ep->getSubject(), my_children_of($ep->getParam('slice_id')));
});
```

## Lizenz
MIT

**Leads**
- [Thomas Skerbis](https://github.com/skerbis) 


#### DankeschÖn

BlÖcks ist ursprünglich von [Thomas Göllner](https://github.com/tgoellner) entwickelt worden. Deshalb die Sache mit dem Ö.
Es wird gepflegt und weiterentwickelt von den [Friends Of REDAXO](https://github.com/FriendsOfREDAXO/bloecks). Deshalb die Sache mit FOR.
