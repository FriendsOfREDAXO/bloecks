# blÖcks

![blÖcks – Blöcke kopieren, ausschneiden, einfügen und per Drag & Drop sortieren](https://raw.githubusercontent.com/FriendsOfREDAXO/bloecks/main/assets/screenshots/title.jpg)

blÖcks macht die Arbeit mit Blöcken (Slices) im REDAXO-Backend schneller: Blöcke lassen sich kopieren, ausschneiden
und an beliebiger Stelle wieder einfügen – auch in andere Artikel und Sprachen – und per Drag & Drop umsortieren.
Alles geschieht direkt in der Artikelbearbeitung, ohne Umweg über Formulare.

Alle Funktionen sind einzeln schaltbar und nach der Installation ausgeschaltet. Änderungen je Version stehen im
[Changelog](CHANGELOG.md).

## Funktionen

### Kopieren, Ausschneiden, Einfügen

Jeder Block bekommt im Kopf drei zusätzliche Knöpfe: **Kopieren**, **Ausschneiden** und – sobald etwas in der
Zwischenablage liegt – **Einfügen**. Ein kopierter Block ist grün markiert.

![Kopf eines Blocks mit den Knöpfen Kopieren, Ausschneiden und Einfügen](https://raw.githubusercontent.com/FriendsOfREDAXO/bloecks/main/assets/screenshots/slice-menu.png)

Ein Klick auf **Einfügen** öffnet die Zwischenablage. Mit **Darüber einfügen** oder **Darunter einfügen** landet der
Inhalt direkt über oder unter dem Block, an dem man geklickt hat. Die in den Einstellungen gewählte Standardposition ist
grün hervorgehoben. **Leeren** räumt die Zwischenablage auf.

![Zwischenablage mit zwei Einträgen und den Knöpfen Darüber einfügen, Darunter einfügen und Leeren](https://raw.githubusercontent.com/FriendsOfREDAXO/bloecks/main/assets/screenshots/paste-overlay.png)

- Kopiert wird der vollständige Block mit allen Werten – auch Werte, die andere AddOns am Block speichern.
- Ausgeschnittene Blöcke verschwinden beim Einfügen an ihrer alten Stelle und verlassen die Zwischenablage; kopierte
  bleiben drin und lassen sich mehrfach einfügen.
- In einem leeren Artikel erscheint über „Block hinzufügen“ ein grüner Knopf zum Einfügen.
- Nach dem Einfügen scrollt das Backend zum neuen Block und hebt ihn kurz hervor.
- Die Zwischenablage gilt für die Sitzung und funktioniert über Artikel und Sprachen hinweg, auch mit Arbeitsversionen.

### Mehrere Blöcke auf einmal (Multi-Clipboard)

Mit eingeschaltetem Multi-Clipboard sammelt die Zwischenablage beliebig viele Blöcke. Beim Einfügen sind alle Einträge
vorausgewählt; per Häkchen lässt sich die Auswahl ändern. Eingefügt wird in der Reihenfolge, in der kopiert wurde.

### Drag & Drop

Blöcke lassen sich am Kopf (Griff ⋮⋮) greifen und an eine andere Stelle ziehen. Der gezogene Block ist umrandet, die
Liste behält ihr Layout – nichts springt. Knöpfe im Kopf bleiben normal klickbar. Die neue Reihenfolge wird sofort
gespeichert.

![Ein Block wird am Kopf gegriffen und verschoben](https://raw.githubusercontent.com/FriendsOfREDAXO/bloecks/main/assets/screenshots/drag-drop.png)

Gezogen wird nur am eigenen Kopf eines Blocks. Panels innerhalb des Modul-Inhalts (z. B. aus MForm, MBlock oder
Gridblock) lösen kein Ziehen aus.

### Kompakt-Modus

Im Kompakt-Modus nimmt „Block hinzufügen“ zwischen den Blöcken keinen Platz ein. Die Leiste erscheint erst, wenn man
einen Block überfährt – in der Lücke über diesem Block. Per Tab-Taste ist sie ebenfalls erreichbar. Der letzte
„Block hinzufügen“ am Ende des Artikels bleibt immer sichtbar. Der Kompakt-Modus funktioniert auch ohne Kopieren und
Drag & Drop.

![Kompakt-Modus: die Leiste „Block hinzufügen“ erscheint beim Überfahren in der Lücke zwischen zwei Blöcken](https://raw.githubusercontent.com/FriendsOfREDAXO/bloecks/main/assets/screenshots/compact-mode.png)

### Rückmeldungen

Kurze Meldungen (Toasts) bestätigen Kopieren, Einfügen und Sortieren. Erfolgsmeldungen verschwinden von selbst,
Warnungen und Fehler bleiben länger stehen.

## Einstellungen

Unter **AddOns → blÖcks → Einstellungen** (nur für Administratoren):

![Einstellungsseite von blÖcks](https://raw.githubusercontent.com/FriendsOfREDAXO/bloecks/main/assets/screenshots/settings.png)

| Einstellung | Wirkung |
|---|---|
| Copy & Paste aktivieren | Knöpfe Kopieren, Ausschneiden und Einfügen |
| Drag & Drop aktivieren | Blöcke am Kopf greifen und verschieben |
| Standard-Einfügeposition | Welcher Einfüge-Knopf grün hervorgehoben ist: „Darunter“ (Standard) oder „Darüber“ |
| Multi-Clipboard aktivieren | Mehrere Blöcke sammeln und gezielt einfügen |
| Kompakt-Modus aktivieren | „Block hinzufügen“ zwischen den Blöcken erst beim Überfahren |
| Template-IDs ausschließen | In Artikeln mit diesen Templates ist blÖcks aus (kommagetrennt) |
| Modul-IDs ausschließen | Blöcke dieser Module bekommen keine blÖcks-Funktionen (kommagetrennt) |

## Rechte

| Funktion | Recht |
|---|---|
| Kopieren, Ausschneiden, Einfügen | `bloecks[]` oder `bloecks[copy]` |
| Multi-Clipboard | `bloecks[multi]` (Administratoren immer) |
| Drag & Drop | `bloecks[]` oder `bloecks[order]` |
| Einstellungen | nur Administratoren |

Zusätzlich gelten die üblichen REDAXO-Rechte: Kopiert und eingefügt werden nur Blöcke, deren Modul der Benutzer
verwenden darf, und nur in Artikeln, die er bearbeiten darf.

## Zusammenspiel mit anderen AddOns

- **MForm, MBlock, Gridblock:** Werte (auch JSON) werden beim Kopieren 1:1 übernommen. Ziehen startet nur am Kopf
  des Blocks, nicht an Panels im Modul-Inhalt.
- **Arbeitsversion (structure/version):** Kopieren, Einfügen und Sortieren wirken auf die gerade bearbeitete Version.
- **Module Organizer und andere Modulauswahlen:** Der Kompakt-Modus funktioniert, solange die Auswahl im üblichen
  `.rex-slice-select > .dropdown` liegt.
- blÖcks greift nicht in Modul-Eingaben oder das Speichern eines Blocks ein. Es nutzt die Extension Points
  `SLICE_SHOW`, `STRUCTURE_CONTENT_SLICE_MENU` und `STRUCTURE_CONTENT_MODULE_SELECT`.

## Für Entwickler

### Mehrere Blöcke als Einheit (Extension Points)

AddOns, die mehrere Blöcke zusammengehörig verwalten (etwa ein Spalten-Layout mit seinen Inhalten), können
Kopieren, Einfügen und Sortieren steuern:

| Extension Point | Subject | Params | Zweck |
|---|---|---|---|
| `BLOECKS_CLIPBOARD_SLICES` | Liste der Slice-IDs (zunächst nur der gewählte Slice) | `slice_id`, `article_id`, `clang_id`, `ctype_id`, `revision`, `module_id`, `action` (`copy`/`cut`) | Zusammengehörige Slices gemeinsam kopieren/ausschneiden. Es zählen nur Slices aus demselben Artikel, ctype und derselben Revision; eingefügt wird in ihrer bisherigen Reihenfolge. |
| `BLOECKS_PASTE_PRIORITY` | Priorität, an der eingefügt wird | `article_id`, `clang_id`, `ctype_id`, `revision`, `target_slice_id`, `position` (`before`/`after`), `action`, `slices` (Daten der einzufügenden Slices) | Einfügeposition anpassen. |
| `BLOECKS_SLICES_PASTED` | IDs der neuen Slices (nur lesend) | wie `BLOECKS_PASTE_PRIORITY` | Nacharbeiten, z. B. eigene Spalten der neuen Slices setzen. |
| `BLOECKS_UPDATE_ORDER` | Neue Reihenfolge (Slice-IDs) beim Drag & Drop | `article_id`, `clang_id`, `requested_order`, `dropzones` (Slice-ID → Schlüssel der Ablagefläche, `''` = Hauptliste) | Reihenfolge anpassen, eigene Daten aus der Ablagefläche setzen. Weicht die Reihenfolge vom Ergebnis des Ziehens ab oder wechselt ein Block die Liste, lädt das Backend neu. |

Beispiel: ein Layout-Modul nimmt seine Inhalte beim Kopieren mit.

```php
rex_extension::register('BLOECKS_CLIPBOARD_SLICES', static function (rex_extension_point $ep) {
    if (MY_LAYOUT_MODULE_ID !== $ep->getParam('module_id')) {
        return $ep->getSubject();
    }
    return array_merge($ep->getSubject(), my_children_of($ep->getParam('slice_id')));
});
```

### Ablageflächen für Drag & Drop

Eigene Listen im Backend (z. B. die Spalten eines Layouts) lassen sich mit der Hauptliste verbinden. Die Liste bekommt
`data-bloecks-dropzone="<schlüssel>"`, ihre Einträge sind die `.bloecks-dragdrop`-Wrapper der Slices. Mit
`data-bloecks-reject="<Selektor>"` weist sie Blöcke ab, die den Selektor enthalten (etwa ein weiteres Layout).

```html
<ul data-bloecks-dropzone="my_columns:42:2" data-bloecks-reject=".my-layout">
    <li class="bloecks-dragdrop" data-slice-id="…">…</li>
</ul>
```

- Blöcke, die Ablageflächen enthalten, werden in der Hauptliste nur über ihren Kopf (`.panel-heading`) überholt –
  gerät der Zeiger zwischen ihre Listen, bleibt der gezogene Block, wo er ist.
- Wer Listen nach dem Laden von blÖcks aufbaut, ruft danach `BLOECKS.destroy(); BLOECKS.init();` auf. Ob blÖcks
  Ablageflächen kann, steht in `rex.bloecks.dropzones`.
- Beim Speichern kommt im Extension Point `BLOECKS_UPDATE_ORDER` der Parameter `dropzones` mit, z. B.
  `[17 => '', 18 => 'my_columns:42:2']`.

### JavaScript-Ereignisse

Beim Greifen und Loslassen eines Blocks feuert blÖcks `bloecks:dragstart` und `bloecks:dragend` auf `document`
(`detail.item`, bei `dragend` auch `from` und `to`) – etwa um Höhen festzuhalten, damit die Seite beim Ziehen nicht
springt.

### Entwicklung

Voraussetzungen: PHP ≥ 8.1, REDAXO ≥ 5.18. SortableJS wird über npm aktualisiert:

```bash
npm install
npm run update-sortable   # aktualisiert SortableJS und kopiert es nach assets/js
```

## Lizenz

MIT

**Lead:** [Thomas Skerbis](https://github.com/skerbis)

### DankeschÖn

blÖcks wurde ursprünglich von [Thomas Göllner](https://github.com/tgoellner) entwickelt – deshalb die Sache mit dem Ö.
Gepflegt und weiterentwickelt wird es von den [Friends Of REDAXO](https://github.com/FriendsOfREDAXO/bloecks).
