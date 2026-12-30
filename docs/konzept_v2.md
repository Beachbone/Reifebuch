# ReifeBuch 2 – Konzept

Stand: 28.12.2026 · Status: in Abstimmung

ReifeBuch 2 ist eine Neuentwicklung für WBCE CMS 1.7+. Aus Version 1 werden nur die
Reifeschritte und die Schnittstelle zu reifpi übernommen, beides darf sich dabei ändern.

## Rahmen

| Punkt | Entscheidung |
|---|---|
| WBCE-Version | nur 1.7+ (Versionssperre per `precheck.php`) |
| Datenbank | MySQL/MariaDB **und** SQLite: nur Platzhalter-Abfragen, Schema über `importSql` + `{TABLE_ENGINE}`, Schema-Helfer des Cores, keine MySQL-Sonderbefehle |
| Modulordner | neu: `reifebuch2`, Tabellen `mod_reifebuch2_*`, Medien `media/reifebuch2/` (v1 = `mod_reifebuch` mit `media/reifebuch/` bleibt bis nach dem Import unberührt) |
| Repo | dieses Repo, v1 bleibt im Verlauf erhalten |
| Bücher | ein globales Rezeptbuch, keine `book_id`. Mehrere Bücher ließen sich später per Upgrade nachrüsten |
| Einstellungen | Core-Klasse `Settings` mit Präfix `reifebuch2_`, keine eigene Tabelle |
| IDs | jeder Eintrag hat zusätzlich eine `uuid` (für Export/Import) |
| Bildpfade | immer relativ zum Media-Ordner |
| Sprachen | DE/EN über `Lang::loadLanguage()` |
| Oberfläche | `cp-*`-Klassen nach dem WBCE-1.7-Backend-Design-System, Twig-Templates |

## Rechte

- **Seitenabschnitt** (`modify.php`): Rezepte bearbeiten. Das darf jeder mit Seitenrechten auf der Seite.
  - Redakteure dürfen neue **Schlagwörter** sofort anlegen.
  - Redakteure dürfen **Reifeprogramme** anlegen und klonen. Ein Programm, das nur dieses Rezept nutzt, dürfen sie direkt ändern. Wird es auch von anderen Rezepten genutzt, ist es für sie schreibgeschützt („Klonen und bearbeiten“). Admins dürfen ein gemeinsames Programm für alle ändern, mit Warnung.
- **Admin-Tool** (nur Admins): Einstellungen, Kategorien, Übersicht der Reifeprogramme (Umbenennen, Löschen, Aufräumen), Schlagwörter, Export/Import, Import aus v1.

## Admin-Tool

- Reiter oben: **Übersicht | Kategorien | Reifeprogramme | Schlagwörter | Export/Import | Einstellungen**, dazu **Import aus v1**, solange die Tabellen von `mod_reifebuch` vorhanden sind.
- **Übersicht** ist die Startseite:
  - Kennzahlen (Rezepte/Entwürfe, Kategorien, Programme, Schlagwörter, jeweils mit Unbenutztem), verlinkt auf den passenden Reiter.
  - Seiten mit ReifeBuch: Seite, Pfad, Abschnitt, Sichtbarkeit, Links „Seite bearbeiten“ und „Ansehen“.
  - Hinweise, z. B. Rezepte ohne Kategorie, unbenutzte Programme, gefundene v1-Tabellen, Demo-Daten bei leerem Buch.

### Reiter Kategorien

- Aufbau wie der Explorer: links Baum mit Anzahl und Suche, rechts das Formular der gewählten Kategorie.
- „Neue Kategorie“ legt unter der markierten an, die Höchsttiefe wird geprüft.
- Formular: Name (Pflicht), Kurzname (erzeugt, alte bleiben als Umleitung), übergeordnete Kategorie, Bild über `MediaUploadArea`, Beschreibung, Schalter „Im Frontend anzeigen“.
- Ziehen im Baum sortiert nur innerhalb einer Ebene. Den Elternknoten ändert das Feld „Übergeordnete Kategorie“.
- Löschen nur, wenn die Kategorie leer ist (keine Unterkategorien, keine Rezepte). Sonst ist die Schaltfläche gesperrt und nennt den Grund.

### Reiter Reifeprogramme

- Tabelle: Name, Schritte, Gesamtdauer, genutzt von (Anzahl, aufklappbar mit Links zu den Rezepten), geändert (Datum, wer). Suche und Filter „nur unbenutzte“.
- Aktionen: Bearbeiten (Schritt-Formular wie im Rezept, Warnung „ändert X Rezepte“), Klonen, Löschen nur wenn unbenutzt, Aufräumen (alle unbenutzten nach Bestätigung mit Liste).
- **Zusammenführen:** Programm A und B wählen, alle Rezepte mit B nutzen danach A, B wird gelöscht.
- Neue Programme entstehen nur im Rezept, nicht im Admin-Tool.

### Reiter Schlagwörter

- Tabelle: Name, Kurzname (Filter-Link im Frontend), Rezepte (Anzahl, Link zur gefilterten Liste). Suche und Filter „nur unbenutzte“.
- Neu anlegen ist möglich, z. B. als Vorschlagsliste für Redakteure.
- Umbenennen direkt in der Zeile. Ein bereits vorhandener Name führt nach Rückfrage zusammen.
- Zusammenführen: mehrere markieren, eines als Ziel wählen.
- Löschen auch bei Nutzung, nach Bestätigung („wird aus X Rezepten entfernt“). Aufräumen löscht alle unbenutzten.

### Reiter Einstellungen

| Gruppe | Einstellung | Standard |
|---|---|---|
| Allgemein | Höchsttiefe der Kategorien | 3 |
| | Editor für Beschreibungen (`WysiwygEditor::choices()`) | Core-Standard |
| | **Reifeprogramme verwenden** (aus: Reiter im Rezept, Admin-Reiter, Frontend-Anzeige und JSON-LD-Ausgabe für reifpi entfallen, gespeicherte Daten bleiben erhalten) | an |
| Rezepte | Länge des automatischen Kurztexts | 160 Zeichen |
| | Nachkommastellen beim Umrechnen (min. 1) | 1 |
| | Einheiten-Vorschläge (eine pro Zeile) | g, kg, ml, l, Stück, Prise, … |
| Bilder | Höchstmaß Breite × Höhe | 2000 × 2000 px |
| | Umwandeln | aus (WebP / AVIF / JPG) |
| | Qualität bei Umwandlung | 82 |
| Frontend | Rezepte pro Seite | 12 |
| | Standard-Sortierung | Titel A–Z |
| | Strukturierte Daten (Schema.org) | an |
| | Reifeprogramm öffentlich zeigen (nur wenn Reifeprogramme an) | an |

- Speichern-Knopf, je Gruppe „Standard wiederherstellen“.
- **Je Abschnitt** gibt es nur eine eigene Einstellung: die **Startkategorie** (Standard: alle). So zeigt eine Seite einen Ausschnitt des Buchs. Festgelegt wird sie im Seitenabschnitt.

## Kategorien und Schlagwörter

- Baum mit einstellbarer Höchsttiefe (Standard 3).
- Ein Rezept kann in mehreren Kategorien stehen, eine davon ist die **Hauptkategorie** (Brotkrumenpfad).
- Eine Kategorie kann Unterkategorien und eigene Rezepte zugleich haben.
- Je Kategorie: Name, Bild, optionale Beschreibung, Sortierung per Ziehen.
- Schlagwörter als Querverbindung und Filter im Frontend. Beim Vergleich wird Groß-/Kleinschreibung ignoriert.

## Rezeptliste im Seitenabschnitt

Explorer-Ansicht: links der Kategorienbaum, rechts je nach Auswahl die Liste oder das Rezept.

- **Baum:** „Alle Rezepte“ und darunter die Kategorien mit Anzahl. Er hat eine Suche (Kategorie oder Rezept), und Rezepte lassen sich als Blätter einblenden. Kategorien werden hier nicht angelegt oder verschoben, das geschieht im Admin-Tool.
- **Kategorie gewählt:** Pfad, Rezeptliste (Bild, Titel, Status, Reifeprogramm, Geändert, Aktionen Bearbeiten/Duplizieren/Ansehen/Löschen), Statusfilter, Schalter „Mit Unterkategorien“. „Neues Rezept hier“ legt das Rezept gleich in dieser Kategorie an.
- **Rezept gewählt:** Umschalter Anzeigen/Bearbeiten, das Formular mit den Reitern erscheint rechts, der Baum bleibt stehen.
- Mockup: https://claude.ai/artifact/9TPXky2oRxBpBEgetRQSzo (Variante C)

## Rezept

### Formular

Reiter **Grunddaten | Zutaten | Zubereitung | Reifeprogramm & Bilder**, gespeichert wird alles gemeinsam in einer Transaktion. Reiter mit Fehlern werden markiert, beim Speichern springt das Formular zum ersten Fehler.

### Grunddaten

| Feld | Regel |
|---|---|
| Titel | Pflicht, max. 200 Zeichen |
| Kurzname | aus dem Titel erzeugt (ä → ae, Leerzeichen → `-`), änderbar, eindeutig (`-2` usw.). Alte Kurznamen bleiben gespeichert und werden auf den neuen umgeleitet |
| Kurztext | reiner Text, max. 300 Zeichen mit Zähler. Wird für Kacheln, Listen und die Meta-Beschreibung genutzt. Ist er leer, wird er aus der Beschreibung gebildet (Länge einstellbar) |
| Beschreibung | Editor laut Einstellung (`WysiwygEditor::choices()`; TipTap erscheint automatisch, sobald installiert) |
| Status | Entwurf / Veröffentlicht, Standard Entwurf |
| Quelle | Bezeichnung + URL (nur http/https), beides optional |
| Kategorien | Auswahl mit Suche und Pfadanzeige, mindestens eine, eine davon Hauptkategorie |
| Schlagwörter | Eingabe mit Vorschlägen, Enter/Komma übernimmt |
| Arbeitszeit, Wartezeit | Zahl + Einheit (Min./Std./Tage), gespeichert in Minuten |
| Reifezeit, Gesamtzeit | berechnet, nur Anzeige |
| **Grundmenge** | Zahl + Einheit (Freitext mit Vorschlägen), z. B. „10 l Milch“. Schalter „Mengen umrechenbar“ |
| Interne Notizen | erscheinen nie im Frontend |

Beim Umrechnen wird sinnvoll gerundet, mit mindestens einer Nachkommastelle (Anzahl einstellbar). Mengen in „Stück“ bleiben ganzzahlig.

### Zutaten

- Gruppen, eine Überschrift erscheint nur bei mehr als einer Gruppe.
- Je Zeile: Menge (optional), Einheit, Zutat (Pflicht), Hinweis, Schalter „skaliert nicht“.
- Sortieren per Ziehen, auch zwischen Gruppen. Keine Mengenbereiche.
- **Liste einfügen**: Text wird in Menge/Einheit/Zutat/Hinweis zerlegt (`1,5`, `1/2`, `½`, Klammer- oder Komma-Hinweis, `…:` wird zur Gruppe), mit Vorschau als Tabelle, dann an die Liste angehängt.

### Zubereitung

- Gruppen wie bei den Zutaten, die Schritte sind über alle Gruppen durchnummeriert.
- Je Schritt: reiner Text (Pflicht), optional Dauer, Temperatur und ein Bild. Dauer und Temperatur erscheinen im Frontend als Kennzeichen.
- Liste einfügen: jede Zeile bzw. jeder Absatz wird ein Schritt, eine vorangestellte Nummerierung wird entfernt.

### Reifeprogramm

- Eigenständig und wiederverwendbar, ein Rezept verweist auf ein Programm oder auf keines.
- Programm: Name, Beschreibung, Schritte (max. 20).
- Je Schritt:

| Feld | Grenze |
|---|---|
| Dauer (Std. oder Tage, gespeichert in Std.) | 1–9999 Std. |
| Zieltemperatur °C | −2 bis 40 |
| Zielfeuchte % | 0–100, optional bei Modus „Nur Temperatur“ |
| Modus | 1 = Volle Regelung (Standard), 2 = Nur Temperatur |
| Ziel-Gewichtsverlust % | optional |
| Notizen | Freitext |

- Bearbeitung direkt im Rezept-Reiter (siehe Rechte), Prüfung gegen die Grenzen von reifpi, Gesamtdauer wird angezeigt.

### Bilder

- Hauptbild, Galerie und Schrittbilder über **`MediaUploadArea`** aus dem Core. Bilder werden auf das einstellbare Höchstmaß verkleinert und kommen in einen eigenen Ordner `media/reifebuch2/<Rezept>/`. Je Bild gibt es eine Bildunterschrift oder einen Alternativtext.
- Das Format bleibt erhalten, eine Umwandlung (WebP/AVIF/JPG) ist als Einstellung zuschaltbar.
- Bilder aus der Mediathek können nicht übernommen werden.
- Fehlt das Hauptbild, wird das erste Galeriebild verwendet, sonst ein Standardbild.

## Frontend

- **Startseite:** Hauptkategorien als Kacheln, Suche, Filter nach Schlagwörtern.
- **Kategorieseite:** Brotkrumenpfad, Unterkategorien, darunter Rezepte mit Sortierung und Blättern.
- **Rezeptseite:** Kopfbereich mit Bild, Zeiten, Schlagwörtern; Mengenrechner; Zutaten und Schritte in Gruppen; Reifeprogramm als Tabelle mit Klartext-Modus und Gesamtdauer; Galerie; Quelle.
- Druckansicht über ein eigenes Druck-CSS.
- Strukturierte Daten (Schema.org Recipe) über `json_encode`.
- Lesbare Adressen: `?recipe=camembert`.

## Export/Import

- **ZIP** mit `manifest.json` (Format, Version, Datum, Anzahlen), `data.json` (lesbar) und `media/` (Bilder, Pfade relativ).
- Verweise in der Datei nur über UUIDs.
- **Export:** ganzes Buch oder Auswahl (einzelne Rezepte oder eine Kategorie mit Inhalt). Abhängige Kategorien, Schlagwörter und Reifeprogramme werden mitgenommen.
  - Bedienung: Kategorienbaum mit Häkchen bis zu den Rezepten, oben „Ganzes Buch“. Zusammenfassung (Rezepte, Kategorien, Programme, Bilder, Größe) und „ZIP herunterladen“.
  - Häkchen „Entwürfe mitnehmen“, Standard aus.
- **Import** (nur Admins):
  - Ablauf: ZIP hochladen (Grenze aus PHP wird angezeigt) → Vorschau → Ausführen mit Ergebnis („7 angelegt, 1 übersprungen“) und Links.
  - Der Status aus der Datei bleibt erhalten.
  - Vorschau mit Anzahlen. Für schon vorhandene Einträge wählt man überspringen, überschreiben oder als Kopie anlegen.
  - Ein Import läuft in einer Transaktion.
  - Doppelte Bilder werden am Inhalt erkannt und nur einmal abgelegt.
  - Fehlende Kategorien werden standardmäßig mit ganzem Pfad angelegt. In der Vorschau kann man stattdessen eine Zielkategorie wählen.
  - Prüfungen: nur bekannte Dateien im ZIP, nur echte Bilder, kein Pfad außerhalb des Zielordners, Größengrenzen, HTML wird bereinigt.
  - Bilder werden mit `MediaEditor::fit()` auf das Höchstmaß gebracht.
- **Demo-Inhalte** werden in diesem Format mitgeliefert. Ein eigener Knopf „Demo-Inhalte importieren“ steigt direkt bei der Vorschau ein.
- **Import aus v1:** Er liest die Tabellen von `mod_reifebuch` und nimmt denselben Importweg. Der Reiter dafür erscheint nur, solange diese Tabellen vorhanden sind.
  - v1-Daten werden nur gelesen. Jeder Eintrag merkt sich seine v1-ID, ein zweiter Lauf erkennt Übernommenes (überspringen oder überschreiben).
  - Zuordnung: Kategorien mit Pfad; Rezepte als Veröffentlicht; `prep_time`/`cook_time` → Arbeits-/Wartezeit; `servings` → Grundmenge „X Portionen“; Zutaten und Schritte in je einer Gruppe (Schritte als reiner Text); Programme mit Verweis vom Rezept; Bilder nach `media/reifebuch2/<Rezept>/`, auf Höchstmaß gebracht.
  - Modus 0, 3 oder leer wird als Modus 1 übernommen und in der Vorschau als Warnung gelistet.
  - Programme mit genau gleichen Schritten werden zu einem zusammengefasst (Name des ersten).
  - Danach Hinweis, dass das alte Modul deinstalliert werden kann.

## Schnittstelle zu reifpi

reifpi (`app/api/import_recipe.py`) lädt Reifeprogramme über die Rezeptseite. Beide Seiten laufen nur beim Entwickler und dürfen gemeinsam angepasst werden.

- Das Schema.org-JSON-LD der Rezeptseite bleibt sauber (`recipeInstructions` = Zubereitung). Für reifpi gibt es eine eigene Ausgabe `…&format=reifpi`, die so nah wie möglich an JSON-LD bleibt (Aufbau folgt).
- Abrufbar ist sie immer, wenn die Funktion „Reifeprogramme verwenden“ an ist und das Rezept ein Programm hat. „Reifeprogramm öffentlich zeigen“ betrifft nur die Anzeige im ReifeBuch, nicht reifpi. Kein Zugriffsschlüssel.
- Im Rezept gibt es den Knopf „Link für reifpi kopieren“. ReifeBuch schickt nichts an den Pi.
- Die Programm-UUID wird mitgeliefert, damit reifpi ein vorhandenes Programm erkennen und aktualisieren kann.
- Auch bei Rezepten im Status Entwurf abrufbar, damit ein Programm vor der Veröffentlichung am Pi getestet werden kann.

### Aufbau der Ausgabe

JSON-LD vom Schema.org-Typ `HowTo`, Content-Type `application/ld+json`. Klimawerte mit eigenem Präfix `rb:`, das auf die eigene Installation zeigt:

```json
{
  "@context": {"@vocab": "https://schema.org/", "rb": "<WB_URL>/modules/reifebuch2/ns#"},
  "@type": "HowTo",
  "identifier": "<Programm-UUID>",
  "name": "Weichkäse Standard",
  "description": "…",
  "url": "<Rezept-URL>",
  "totalTime": "PT504H",
  "rb:formatVersion": 1,
  "step": [
    {"@type": "HowToStep", "position": 1, "duration": "PT48H",
     "text": "Bis die Rinde trocken ist.",
     "rb:temperature": 18, "rb:humidity": 70, "rb:mode": 1,
     "rb:targetWeightLossPct": null}
  ]
}
```

Anpassung in reifpi: `format=reifpi` anhängen, `step` und die `rb:`-Felder lesen, Programm über `identifier` wiedererkennen. Der alte Weg über `recipeInstructions` bleibt als Rückfall, solange v1 läuft.

## Weitere Wünsche

- ~~Im Admin-Tool eine Liste der Seiten mit ReifeBuch-Abschnitt~~ → Übersicht im Admin-Tool.

## Core-Bausteine (WBCE 1.7, geprüft am Stand `eb3b5d3`, 28.12.2026)

| Zweck | Baustein |
|---|---|
| Export/Import-ZIP | `WbceZipper` (läuft auch ohne PHP-Erweiterung zip). Einträge mit `names()`/`getFromIndex()` lesen und selbst prüfen, Bilder nie per `unpack()` ablegen. Packen mit `WbceZipper::pack()` |
| Bilder | `MediaUploadArea`, `MediaEditor::fit()`, `MediaThumbs` (Vorschauen im Backend), `MediaTrash` (gelöschte Rezeptbilder bleiben wiederherstellbar), `MediaUsage` (vor dem Löschen prüfen, ob ein Bild woanders benutzt wird) |
| Datenbank | `fetchAll`/`fetchRow`/`fetchValue`, `insertRow`/`upsertRow`/`deleteRow`, `transaction()`, `importSql` + `{TABLE_ENGINE}`, Schema-Helfer (`addField`, `addIndex`, `tableExists` …) |
| Sortierung | `Order` (Position in Kategorien, Gruppen, Zutaten, Schritten, Programmschritten) |
| Links, Sitemap, SEO | eigene `LinkResolver.php` im Modulordner: Rezepte als `[reifebuch2:NN]` im Link-Dialog, `sitemapItems()` für die Sitemap, `currentItemId()`/`backendEditUrl()` für das Frontend-Bearbeiten, `itemMeta()` für Titel, Beschreibung und Bild der Rezeptseite |
| Kopfbereich | `I::insertTitle()`, `I::insertMetaTag()` (escapt selbst), `I::insertCssFile()`, `I::loadPlugin()` |
| Suche | `search_index.php` für WBCE Search (Vorlage: news_img, `modules/wbce_search/SEARCH_INDEX_HOWTO.md`) |
| Backend-Oberfläche | Twig, `wbeSelect` (Kategorien- und Schlagwort-Auswahl mit Suche), `CharCounter` (Kurztext), `micromodal` (Bestätigungen, Zusammenführen), `Alerts` (Toasts), `WysiwygEditor` |
| Einstellungen | `Settings::get()`/`set()`/`getByPrefix('reifebuch2_')`, beim Deinstallieren mit `Settings::delete()` entfernen |
| Sicherheit | FTAN, `getIDKEY`/`checkIDKEY`, `BackendAjax::denyIfAjax()` für Script-Anfragen, `hasToolPermission` |
| Texte und Zeiten | `Lang`/`LangPlural` („1 Rezept / 2 Rezepte“), `DateTimeFormat` (Datumsausgabe, „vor 2 Tagen“), `page_filename()` als Grundlage für Kurznamen |
| Links zu Seiten | `Wbce::pageLink()` für die Liste „Seiten mit ReifeBuch“ |

Nicht genutzt: `PlainMDE` (Beschreibung nutzt den WYSIWYG-Editor), `LinkWidget` (Quelle ist eine freie URL), `MediaFetch` (kein Bild-Download von Adressen), `LayoutParser` (Frontend über Twig), `PageTree`, `htmx` (erst bei Bedarf).

## Datenmodell

Alle Tabellen mit Präfix `mod_reifebuch2_`. Zeitstempel als INT (Unix-Zeit). Fremdschlüssel werden nicht von der Datenbank erzwungen, Löschen und Aufräumen erledigt das Modul in einer Transaktion.

| Tabelle | Inhalt |
|---|---|
| `recipes` | id, uuid, slug, title, teaser, description, status, source_label, source_url, work_min, wait_min, base_qty, base_unit, scalable, notes_internal, program_id, v1_id, created_at/by, updated_at/by |
| `categories` | id, uuid, parent_id, slug, name, description, image, visible, position, v1_id |
| `recipe_categories` | recipe_id, category_id, is_main |
| `tags` | id, uuid, slug, name, name_lc |
| `recipe_tags` | recipe_id, tag_id |
| `groups` | id, recipe_id, kind (ingredients/steps), title, position |
| `ingredients` | id, recipe_id, group_id, position, qty, unit, name, hint, no_scale |
| `steps` | id, recipe_id, group_id, position, text, duration_min, temp |
| `programs` | id, uuid, name, description, v1_id, created_at/by, updated_at/by |
| `program_steps` | id, program_id, position, duration_h, temp, humidity, mode, weight_loss_pct, notes |
| `images` | id, recipe_id, role (main/gallery/step), step_id, path, caption, alt, position, hash |
| `slugs` | kind (recipe/category), entity_id, slug (alte Kurznamen für Umleitungen) |
| `sections` | section_id, page_id, start_category_id |

## Umsetzungsplan

Code im Ordner `reifebuch2/` auf dem Zweig `v2`, ZIP mit `tools/build.sh` (landet in `dist/`). Jede Stufe ergibt ein installierbares ZIP.

1. Grundgerüst: info, precheck (WBCE ≥ 1.7.0, PHP ≥ 8.1), install/upgrade/uninstall, Tabellen, Einstellungen, Sprachen DE/EN, leerer Seitenabschnitt, Admin-Tool mit Reitern ✔ (2.0.0-dev.1)
2. Kategorien im Admin-Tool: Baum mit Suche, Reihenfolge per Ziehen oder Pfeiltasten am Griff, Formular mit Kurzname (alte Adressen gemerkt), Ebene, Bild, Beschreibung, Sichtbarkeit; Löschen nur wenn leer ✔ (2.0.0-dev.2)
3. Rezept im Seitenabschnitt: Explorer, Formular, Bilder, Schlagwörter
   - 3a Explorer: Baum mit „Alle Rezepte“, Kategorien (Zahl ohne Doppelte) und „Ohne Kategorie“, Suche, Rezepte als Blätter; Liste mit Statusfilter, Sortierung, Schalter „Mit Unterkategorien“, 50 je Seite; Duplizieren (Kopie als Entwurf, gleiches Reifeprogramm) und Löschen; Rezept nur lesend ✔ (2.0.0-dev.3)
   - 3b Formular mit Reitern:
     - Teil 1 Rahmen + Grunddaten: Speichern bleibt im Formular, Fehlerliste mit Links, Reiter mit Fehlermarke, Warnung bei zwischenzeitlicher Änderung durch andere (zweites Speichern überschreibt), Kategorien als Liste mit Filter und „Haupt“, Schlagwörter als Chips (neue beim Speichern angelegt) ✔ (2.0.0-dev.4)
     - Teil 2 Zutaten: Gruppen mit Überschrift, Zeilen mit Menge (1,5 · 1/2 · ½), Einheit, Zutat, Hinweis, „fest“; Griff zum Ziehen oder Pfeiltasten, auch in die Nachbargruppe; „Liste einfügen“ mit Vorschau, zerlegt vom Server (ohne Script beim Speichern angehängt); ohne Script 5 leere Zeilen ✔ (2.0.0-dev.5)
     - Teil 3 Zubereitung: Gruppen, Schritte durchgehend nummeriert, Dauer (Zahl + Min./Std./Tage), Temperatur in °C mit einer Nachkommastelle; „Text einfügen“ (Absätze oder Zeilen, Nummern wie „1.“ und „Schritt 3:“ werden entfernt); Schritte behalten beim Umsortieren ihre ID, Bilder gelöschter Schritte wandern in die Galerie ✔ (2.0.0-dev.7)
     - Teil 4 Reifeprogramm & Bilder: Auswahl des Reifeprogramms (zählt zur Gesamtzeit); Hauptbild, Galerie (bis 30) und ein Bild je Schritt über `MediaUploadArea`, je Bild eine Pflicht-Beschreibung (Alternativtext); Verkleinern und Umwandeln nach den Einstellungen; Ordner `media/reifebuch2/rezepte/<id>`, Bilder erst nach dem ersten Speichern; Duplizieren kopiert die Bilder, Löschen legt den Ordner in den Papierkorb der Mediathek (wenn an) ✔ (2.0.0-dev.8)
4. Reifeprogramme: Rezept-Reiter, Admin-Reiter, Ausgabe `format=reifpi`, danach reifpi anpassen
   - 4a Programm im Rezept-Reiter: „So verwenden“, „Dieses Programm ändern“, „Als neues Programm speichern“ (Name + „(Kopie)“ vorgeschlagen); gespeichert mit dem Rezept; Schritte mit Dauer (Std./Tage, gespeichert in Std.), Temperatur, Feuchte, Modus, Ziel-Gewichtsverlust, Notizen, geprüft gegen die reifpi-Grenzen; geteiltes Programm: Redakteure nur als neues Programm, Admins mit Bestätigung für alle; Ansicht zeigt das Programm als Tabelle ✔ (2.0.0-dev.10)
   - 4b Admin-Reiter Reifeprogramme, 4c Ausgabe `format=reifpi` und „Link für reifpi kopieren“
5. Frontend
6. Export/Import und Demo-Inhalte
7. Import aus v1
8. Übersicht, Einstellungen, Schlagwörter-Reiter, Feinschliff, Sicherheitsprüfung

## Offen

- nichts
