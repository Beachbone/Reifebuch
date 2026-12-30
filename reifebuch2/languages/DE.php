<?php
/**
 * ReifeBuch 2 — Deutsch
 *
 * @package   reifebuch2
 * @copyright 2026 Jürgen Auerbach
 * @license   GNU GPL v2 https://www.gnu.org/licenses/gpl-2.0.html
 */

$module_description = 'Rezeptbuch mit Kategorien, Schlagwörtern, Zutaten, Zubereitung und Reifeprogrammen (Schnittstelle zu reifpi).';

// Reiter des Admin-Tools
$MOD_REIFEBUCH2['TAB_OVERVIEW']   = 'Übersicht';
$MOD_REIFEBUCH2['TAB_CATEGORIES'] = 'Kategorien';
$MOD_REIFEBUCH2['TAB_PROGRAMS']   = 'Reifeprogramme';
$MOD_REIFEBUCH2['TAB_TAGS']       = 'Schlagwörter';
$MOD_REIFEBUCH2['TAB_IO']         = 'Export/Import';
$MOD_REIFEBUCH2['TAB_SETTINGS']   = 'Einstellungen';
$MOD_REIFEBUCH2['TAB_V1']         = 'Import aus v1';

// allgemein
$MOD_REIFEBUCH2['RECIPES']        = 'Rezepte';
$MOD_REIFEBUCH2['ADMIN_TOOL']     = 'ReifeBuch-Verwaltung';
$MOD_REIFEBUCH2['ADMINS_ONLY']    = 'Die ReifeBuch-Verwaltung dürfen nur Administratoren öffnen.';
$MOD_REIFEBUCH2['COMING_IN']      = 'Dieser Teil folgt in Stufe %s.';

// Seitenabschnitt (Backend)
$MOD_REIFEBUCH2['ALL_RECIPES']    = 'Alle Rezepte';
$MOD_REIFEBUCH2['EMPTY_BOOK']     = 'Im Buch gibt es noch keine Rezepte.';
$MOD_REIFEBUCH2['TREE']           = 'Kategorien';

// Seitenabschnitt (Frontend)
$MOD_REIFEBUCH2['FE_SETUP']       = 'Das Rezeptbuch wird gerade eingerichtet.';

// Übersicht: Prüfung der Installation (Stufe 1)
$MOD_REIFEBUCH2['CHECK']          = 'Prüfung der Installation';
$MOD_REIFEBUCH2['DB_DRIVER']      = 'Datenbank';
$MOD_REIFEBUCH2['TABLE']          = 'Tabelle';
$MOD_REIFEBUCH2['ROWS']           = 'Zeilen';
$MOD_REIFEBUCH2['STATUS']         = 'Status';
$MOD_REIFEBUCH2['PRESENT']        = 'vorhanden';
$MOD_REIFEBUCH2['MISSING']        = 'fehlt';
$MOD_REIFEBUCH2['ALL_TABLES_OK']  = 'Alle %s Tabellen sind vorhanden.';
$MOD_REIFEBUCH2['TABLES_MISSING'] = 'Es fehlen Tabellen. Ein Upgrade des Moduls legt sie an.';
$MOD_REIFEBUCH2['SECTIONS']       = 'Abschnitte mit ReifeBuch';
$MOD_REIFEBUCH2['V1_FOUND']       = 'Tabellen von ReifeBuch 1 gefunden. Der Import folgt in Stufe 7.';

// Einstellungen (in Stufe 1 nur lesend)
$MOD_REIFEBUCH2['SETTING']        = 'Einstellung';
$MOD_REIFEBUCH2['VALUE']          = 'Wert';
$MOD_REIFEBUCH2['SETTINGS_READONLY'] = 'Gespeicherte Werte; ändern lassen sie sich ab Stufe 8.';

// tab "Categories" (stage 2)
$MOD_REIFEBUCH2['TOP_LEVEL'] = '(oberste Ebene)';
$MOD_REIFEBUCH2['IMAGE'] = 'Bild';
$MOD_REIFEBUCH2['NAME'] = 'Name';
$MOD_REIFEBUCH2['SLUG'] = 'Kurzname';
$MOD_REIFEBUCH2['SLUG_HINT'] = 'Teil der Adresse im Frontend. Leer = aus dem Namen gebildet. Ändert er sich, leitet die alte Adresse auf die neue weiter.';
$MOD_REIFEBUCH2['PARENT'] = 'Übergeordnete Kategorie';
$MOD_REIFEBUCH2['PARENT_HINT'] = 'Höchstens %d Ebenen. Ausgegraut: Dort wäre die Kategorie mit allem darunter zu tief.';
$MOD_REIFEBUCH2['DESCRIPTION'] = 'Beschreibung';
$MOD_REIFEBUCH2['DESCRIPTION_HINT'] = 'Reiner Text, optional, höchstens 2000 Zeichen.';
$MOD_REIFEBUCH2['VISIBLE'] = 'Im Frontend anzeigen';
$MOD_REIFEBUCH2['HIDDEN'] = 'versteckt';
$MOD_REIFEBUCH2['COUNT_HINT'] = 'Rezepte in dieser Kategorie und darunter';
$MOD_REIFEBUCH2['MOVE_LABEL'] = '%s verschieben';
$MOD_REIFEBUCH2['MOVE_HINT'] = 'Ziehen oder Pfeil hoch/runter';
$MOD_REIFEBUCH2['TREE_SEARCH'] = 'Kategorien durchsuchen';
$MOD_REIFEBUCH2['NEW_TOP'] = 'Neue Kategorie';
$MOD_REIFEBUCH2['NEW_CHILD'] = 'Neue Unterkategorie';
$MOD_REIFEBUCH2['NEW_CATEGORY'] = 'Neue Kategorie';
$MOD_REIFEBUCH2['TREE_NO_MATCH'] = 'Keine Kategorie passt.';
$MOD_REIFEBUCH2['SORT_HINT'] = 'Die Reihenfolge innerhalb einer Ebene änderst du am Griff; eine andere Ebene wählst du im Feld „Übergeordnete Kategorie“.';
$MOD_REIFEBUCH2['NO_CATEGORIES'] = 'Es gibt noch keine Kategorien.';
$MOD_REIFEBUCH2['PICK_CATEGORY'] = 'Wähle eine Kategorie im Baum oder lege eine neue an.';
$MOD_REIFEBUCH2['FIRST_CATEGORY'] = 'Lege mit „Neue Kategorie“ die erste Kategorie an.';
$MOD_REIFEBUCH2['MAX_DEPTH_IS'] = 'Kategorien lassen sich bis zu %d Ebenen tief verschachteln (Einstellung).';
$MOD_REIFEBUCH2['PATH'] = 'Pfad';
$MOD_REIFEBUCH2['CAT_META'] = '%d Rezepte direkt darin, %d Unterkategorien';
$MOD_REIFEBUCH2['CONFIRM_DELETE'] = 'Kategorie „%s“ löschen?';
$MOD_REIFEBUCH2['BLOCK_HAS_CHILDREN'] = 'Löschen nicht möglich: Sie hat %d Unterkategorien.';
$MOD_REIFEBUCH2['BLOCK_HAS_RECIPES'] = 'Löschen nicht möglich: Sie enthält %d Rezepte.';
$MOD_REIFEBUCH2['ERR_NAME_REQUIRED'] = 'Bitte einen Namen eingeben.';
$MOD_REIFEBUCH2['ERR_NAME_TOO_LONG'] = 'Der Name ist länger als 200 Zeichen.';
$MOD_REIFEBUCH2['ERR_SLUG_TAKEN'] = 'Diesen Kurznamen nutzt schon eine andere Kategorie.';
$MOD_REIFEBUCH2['ERR_PARENT_MISSING'] = 'Die übergeordnete Kategorie gibt es nicht (mehr).';
$MOD_REIFEBUCH2['ERR_PARENT_SELF'] = 'Eine Kategorie kann nicht in sich selbst oder unter sich selbst stehen.';
$MOD_REIFEBUCH2['ERR_TOO_DEEP'] = 'Dort wäre sie tiefer als die erlaubte Zahl an Ebenen.';
$MOD_REIFEBUCH2['ERR_DESC_TOO_LONG'] = 'Die Beschreibung ist länger als 2000 Zeichen.';
$MOD_REIFEBUCH2['ERR_FORM'] = 'Nicht gespeichert. Bitte prüfen:';
$MOD_REIFEBUCH2['ERR_CAT_MISSING'] = 'Diese Kategorie gibt es nicht (mehr).';
$MOD_REIFEBUCH2['ERR_NOT_EMPTY'] = 'Nur leere Kategorien lassen sich löschen.';
$MOD_REIFEBUCH2['ERR_ORDER_OUTDATED'] = 'Die Reihenfolge wurde nicht gespeichert: Die Kategorien haben sich inzwischen geändert. Die Seite wird neu geladen.';
$MOD_REIFEBUCH2['ORDER_SAVED'] = 'Reihenfolge gespeichert.';
$MOD_REIFEBUCH2['CAT_SAVED'] = 'Kategorie „%s“ gespeichert.';
$MOD_REIFEBUCH2['CAT_DELETED'] = 'Kategorie „%s“ gelöscht.';
$MOD_REIFEBUCH2['MOVED'] = '%s an Position %d verschoben.';

// Seitenabschnitt: Explorer (Stufe 3)
$MOD_REIFEBUCH2['TREE_SEARCH_RECIPES'] = 'Kategorie oder Rezept suchen';
$MOD_REIFEBUCH2['SHOW_RECIPES'] = 'Rezepte im Baum zeigen';
$MOD_REIFEBUCH2['TREE_NO_HIT'] = 'Keine Kategorie und kein Rezept passt.';
$MOD_REIFEBUCH2['UNCATEGORIZED'] = 'Ohne Kategorie';
$MOD_REIFEBUCH2['NO_CATEGORIES_YET'] = 'Noch keine Kategorien. Sie werden in der ReifeBuch-Verwaltung angelegt.';
$MOD_REIFEBUCH2['EDIT_CATEGORIES'] = 'Kategorien bearbeiten';
$MOD_REIFEBUCH2['NEW_RECIPE'] = 'Neues Rezept';
$MOD_REIFEBUCH2['NEW_RECIPE_HERE'] = 'Neues Rezept hier';
$MOD_REIFEBUCH2['STATUS_draft'] = 'Entwurf';
$MOD_REIFEBUCH2['STATUS_published'] = 'Veröffentlicht';
$MOD_REIFEBUCH2['ALL_STATUSES'] = 'Alle';
$MOD_REIFEBUCH2['SORT'] = 'Sortierung';
$MOD_REIFEBUCH2['SORT_title'] = 'Titel';
$MOD_REIFEBUCH2['SORT_updated'] = 'Zuletzt geändert';
$MOD_REIFEBUCH2['WITH_SUB'] = 'Mit Unterkategorien';
$MOD_REIFEBUCH2['APPLY'] = 'Anwenden';
$MOD_REIFEBUCH2['LIST_COUNT'] = 'Rezepte: %d';
$MOD_REIFEBUCH2['TITLE'] = 'Titel';
$MOD_REIFEBUCH2['PROGRAM'] = 'Reifeprogramm';
$MOD_REIFEBUCH2['CHANGED'] = 'Geändert';
$MOD_REIFEBUCH2['ACTIONS'] = 'Aktionen';
$MOD_REIFEBUCH2['SHOW'] = 'Anzeigen';
$MOD_REIFEBUCH2['EDIT'] = 'Bearbeiten';
$MOD_REIFEBUCH2['EDIT_X'] = '„%s“ bearbeiten';
$MOD_REIFEBUCH2['VIEW'] = 'Im Frontend ansehen';
$MOD_REIFEBUCH2['VIEW_X'] = '„%s“ im Frontend ansehen (neues Fenster)';
$MOD_REIFEBUCH2['DUPLICATE'] = 'Duplizieren';
$MOD_REIFEBUCH2['DUPLICATE_X'] = '„%s“ duplizieren';
$MOD_REIFEBUCH2['DELETE'] = 'Löschen';
$MOD_REIFEBUCH2['DELETE_X'] = '„%s“ löschen';
$MOD_REIFEBUCH2['CONFIRM_RECIPE_DELETE'] = 'Rezept „%s“ mit Zutaten, Schritten und Bildern löschen? Das lässt sich nicht rückgängig machen.';
$MOD_REIFEBUCH2['PAGES'] = 'Seiten der Liste';
$MOD_REIFEBUCH2['NO_RECIPES_HERE'] = 'Hier gibt es noch keine Rezepte.';
$MOD_REIFEBUCH2['NO_RECIPES_FILTER'] = 'Kein Rezept passt zum Filter.';
$MOD_REIFEBUCH2['RECIPE_VIEW'] = 'Ansicht';
$MOD_REIFEBUCH2['CATEGORIES'] = 'Kategorien';
$MOD_REIFEBUCH2['MAIN_CATEGORY'] = 'Hauptkategorie';
$MOD_REIFEBUCH2['TAGS'] = 'Schlagwörter';
$MOD_REIFEBUCH2['TEASER'] = 'Kurztext';
$MOD_REIFEBUCH2['BACK_TO_LIST'] = 'Zur Liste';
$MOD_REIFEBUCH2['FOR_BASE'] = 'für %s';
$MOD_REIFEBUCH2['FORM_NEXT'] = 'Das Rezeptformular folgt im nächsten Schritt von Stufe 3.';
$MOD_REIFEBUCH2['VIEW_DRAFT_HINT'] = 'Entwurf: Im Frontend ist das Rezept erst nach dem Veröffentlichen zu sehen.';
$MOD_REIFEBUCH2['COPY_OF'] = '%s (Kopie)';
$MOD_REIFEBUCH2['RECIPE_COPIED'] = 'Rezept „%s“ dupliziert. Die Kopie ist ein Entwurf.';
$MOD_REIFEBUCH2['RECIPE_DELETED'] = 'Rezept „%s“ gelöscht.';
$MOD_REIFEBUCH2['ERR_RECIPE_MISSING'] = 'Dieses Rezept gibt es nicht (mehr).';

// Rezeptformular (Stufe 3b)
$MOD_REIFEBUCH2['RECIPE_PARTS'] = 'Teile des Rezepts';
$MOD_REIFEBUCH2['TAB_BASICS'] = 'Grunddaten';
$MOD_REIFEBUCH2['TAB_INGREDIENTS'] = 'Zutaten';
$MOD_REIFEBUCH2['TAB_STEPS'] = 'Zubereitung';
$MOD_REIFEBUCH2['TAB_PROGRAM'] = 'Reifeprogramm & Bilder';
$MOD_REIFEBUCH2['TAB_HAS_ERRORS'] = '(enthält Fehler)';
$MOD_REIFEBUCH2['CATS_HINT'] = 'Mindestens eine. Mit „Haupt“ wählst du die Kategorie für den Brotkrumenpfad.';
$MOD_REIFEBUCH2['CAT_SEARCH'] = 'Kategorien filtern';
$MOD_REIFEBUCH2['MAIN_SHORT'] = 'Haupt';
$MOD_REIFEBUCH2['MAIN_FOR'] = 'Hauptkategorie: %s';
$MOD_REIFEBUCH2['TAGS_HINT'] = 'Mit Komma oder Enter trennen. Neue Schlagwörter werden beim Speichern angelegt.';
$MOD_REIFEBUCH2['TAG_REMOVE'] = 'Schlagwort „%s“ entfernen';
$MOD_REIFEBUCH2['TEASER_HINT'] = 'Reiner Text für Listen, Kacheln und die Meta-Beschreibung. Leer = aus der Beschreibung gebildet.';
$MOD_REIFEBUCH2['TIMES'] = 'Zeiten';
$MOD_REIFEBUCH2['WORK_TIME'] = 'Arbeitszeit';
$MOD_REIFEBUCH2['WAIT_TIME'] = 'Wartezeit';
$MOD_REIFEBUCH2['RIPE_TIME'] = 'Reifezeit';
$MOD_REIFEBUCH2['TOTAL_TIME'] = 'Gesamtzeit';
$MOD_REIFEBUCH2['TIMES_HINT'] = 'Die Reifezeit kommt aus dem Reifeprogramm; die Gesamtzeit wird daraus berechnet.';
$MOD_REIFEBUCH2['NO_PROGRAM'] = 'kein Reifeprogramm';
$MOD_REIFEBUCH2['UNIT_OF'] = 'Einheit der %s';
$MOD_REIFEBUCH2['UNIT_min'] = 'Min.';
$MOD_REIFEBUCH2['UNIT_h'] = 'Std.';
$MOD_REIFEBUCH2['UNIT_d'] = 'Tage';
$MOD_REIFEBUCH2['DUR_D'] = '%d Tg.';
$MOD_REIFEBUCH2['DUR_H'] = '%d Std.';
$MOD_REIFEBUCH2['DUR_M'] = '%d Min.';
$MOD_REIFEBUCH2['BASE_QTY'] = 'Grundmenge';
$MOD_REIFEBUCH2['BASE_QTY_HINT'] = 'Zum Beispiel 10 l Milch. Darauf beziehen sich alle Mengen; im Frontend lässt sie sich umrechnen, wenn „Mengen umrechenbar“ an ist.';
$MOD_REIFEBUCH2['QTY'] = 'Menge';
$MOD_REIFEBUCH2['UNIT'] = 'Einheit';
$MOD_REIFEBUCH2['SCALABLE'] = 'Mengen umrechenbar';
$MOD_REIFEBUCH2['SOURCE'] = 'Quelle';
$MOD_REIFEBUCH2['SOURCE_LABEL'] = 'Bezeichnung';
$MOD_REIFEBUCH2['SOURCE_URL'] = 'Adresse (http oder https)';
$MOD_REIFEBUCH2['NOTES'] = 'Interne Notizen';
$MOD_REIFEBUCH2['NOTES_HINT'] = 'Erscheinen nie im Frontend.';
$MOD_REIFEBUCH2['SAVE'] = 'Speichern';
$MOD_REIFEBUCH2['CANCEL'] = 'Abbrechen';
$MOD_REIFEBUCH2['RECIPE_SAVED'] = 'Rezept „%s“ gespeichert.';
$MOD_REIFEBUCH2['ERR_CHANGED'] = 'Das Rezept wurde inzwischen von %s geändert. Speicherst du noch einmal, überschreibst du diese Änderungen.';
$MOD_REIFEBUCH2['ERR_TITLE_REQUIRED'] = 'Bitte einen Titel eingeben.';
$MOD_REIFEBUCH2['ERR_TITLE_TOO_LONG'] = 'Der Titel ist länger als 200 Zeichen.';
$MOD_REIFEBUCH2['ERR_RECIPE_SLUG_TAKEN'] = 'Diesen Kurznamen nutzt schon ein anderes Rezept.';
$MOD_REIFEBUCH2['ERR_TEASER_TOO_LONG'] = 'Der Kurztext ist länger als 300 Zeichen.';
$MOD_REIFEBUCH2['ERR_SOURCE_LABEL_TOO_LONG'] = 'Die Bezeichnung der Quelle ist länger als 255 Zeichen.';
$MOD_REIFEBUCH2['ERR_SOURCE_URL'] = 'Die Adresse der Quelle muss mit http:// oder https:// beginnen.';
$MOD_REIFEBUCH2['ERR_CATS_REQUIRED'] = 'Bitte mindestens eine Kategorie wählen.';
$MOD_REIFEBUCH2['ERR_TAG_TOO_LONG'] = 'Ein Schlagwort ist länger als 100 Zeichen.';
$MOD_REIFEBUCH2['ERR_TOO_MANY_TAGS'] = 'Höchstens 30 Schlagwörter je Rezept.';
$MOD_REIFEBUCH2['ERR_TIME'] = 'Bitte eine Zahl eingeben, zum Beispiel 30 oder 1,5.';
$MOD_REIFEBUCH2['ERR_BASE_QTY'] = 'Die Grundmenge muss eine Zahl größer 0 sein, zum Beispiel 10 oder 2,5.';
$MOD_REIFEBUCH2['ERR_UNIT_TOO_LONG'] = 'Die Einheit ist länger als 50 Zeichen.';

// Reiter Zutaten (Stufe 3b)
$MOD_REIFEBUCH2['ING_INTRO'] = 'Menge und Einheit beziehen sich auf die Grundmenge (Reiter Grunddaten). Leere Zeilen werden beim Speichern ignoriert, Gruppen ohne Zeilen entfallen.';
$MOD_REIFEBUCH2['ING_NOJS'] = 'Nach jedem Speichern stehen hier wieder 5 leere Zeilen. Weitere Gruppen legst du mit „Liste einfügen“ an (Zeile mit Doppelpunkt am Ende).';
$MOD_REIFEBUCH2['INGREDIENT'] = 'Zutat';
$MOD_REIFEBUCH2['ING_HINT'] = 'Hinweis';
$MOD_REIFEBUCH2['NO_SCALE'] = 'fest';
$MOD_REIFEBUCH2['NO_SCALE_HINT'] = 'Skaliert nicht: Die Menge bleibt beim Umrechnen gleich (z. B. 1 Prise Salz).';
$MOD_REIFEBUCH2['ORDER'] = 'Reihenfolge';
$MOD_REIFEBUCH2['ROW_MOVE'] = 'Zeile verschieben';
$MOD_REIFEBUCH2['ROW_ADD'] = 'Zeile hinzufügen';
$MOD_REIFEBUCH2['ROW_REMOVE'] = 'Zeile entfernen';
$MOD_REIFEBUCH2['ROW_REMOVED'] = 'Zeile entfernt.';
$MOD_REIFEBUCH2['ROW_MOVED'] = 'Zeile an Position %d in Gruppe %d verschoben.';
$MOD_REIFEBUCH2['GROUP'] = 'Gruppe';
$MOD_REIFEBUCH2['GROUP_N'] = 'Gruppe %d';
$MOD_REIFEBUCH2['GROUP_TITLE'] = 'Überschrift';
$MOD_REIFEBUCH2['GROUP_TITLE_PH'] = 'optional, z. B. Für den Teig';
$MOD_REIFEBUCH2['GROUP_ADD'] = 'Gruppe hinzufügen';
$MOD_REIFEBUCH2['GROUP_REMOVE'] = 'Gruppe entfernen';
$MOD_REIFEBUCH2['GROUP_MOVE'] = 'Gruppe verschieben';
$MOD_REIFEBUCH2['GROUP_MOVE_HINT'] = 'Ziehen oder Pfeil hoch/runter';
$MOD_REIFEBUCH2['GROUP_MOVED'] = 'Gruppe an Position %d verschoben.';
$MOD_REIFEBUCH2['CONFIRM_GROUP_REMOVE'] = 'Gruppe mit allen Zeilen entfernen? Endgültig weg ist sie erst beim Speichern.';
$MOD_REIFEBUCH2['PASTE'] = 'Liste einfügen';
$MOD_REIFEBUCH2['PASTE_LABEL'] = 'Zutatenliste, eine Zutat je Zeile';
$MOD_REIFEBUCH2['PASTE_HINT'] = 'Zum Beispiel „500 g Mehl (Type 550)“ oder „½ TL Salz, fein“. Eine Zeile mit Doppelpunkt am Ende („Für den Teig:“) beginnt eine Gruppe. Mengenbereiche wie „1-2“ bleiben Text. Ohne Vorschau wird die Liste beim Speichern angehängt.';
$MOD_REIFEBUCH2['PASTE_PREVIEW'] = 'Vorschau';
$MOD_REIFEBUCH2['PASTE_TAKE'] = 'An die Liste anhängen';
$MOD_REIFEBUCH2['PASTE_NONE'] = 'In dem Text steht keine Zutat.';
$MOD_REIFEBUCH2['PASTE_FAIL'] = 'Die Vorschau ging nicht. Speichere einfach: Die Liste wird dann angehängt.';
$MOD_REIFEBUCH2['ERR_GROUP_TITLE_TOO_LONG'] = 'Zutaten, Gruppe %d: Die Überschrift ist länger als 200 Zeichen.';
$MOD_REIFEBUCH2['ERR_ING_NAME_REQUIRED'] = 'Zutat %d: Bitte die Zutat eintragen (oder die Zeile leeren).';
$MOD_REIFEBUCH2['ERR_ING_TOO_LONG'] = 'Zutat %d: Zutat oder Hinweis ist länger als 255 Zeichen.';
$MOD_REIFEBUCH2['ERR_ING_UNIT_TOO_LONG'] = 'Zutat %d: Die Einheit ist länger als 50 Zeichen.';
$MOD_REIFEBUCH2['ERR_ING_QTY'] = 'Zutat %d: Die Menge muss eine Zahl größer 0 sein, z. B. 2, 1,5, 1/2 oder ½.';
$MOD_REIFEBUCH2['ERR_TOO_MANY_INGREDIENTS'] = 'Höchstens %d Zutaten je Rezept.';

// Reiter Zubereitung (Stufe 3b)
$MOD_REIFEBUCH2['STEP'] = 'Schritt';
$MOD_REIFEBUCH2['STEP_N'] = 'Schritt %d';
$MOD_REIFEBUCH2['STEP_INTRO'] = 'Reiner Text je Schritt. Dauer und Temperatur sind optional und erscheinen im Frontend als Kennzeichen. Die Schritte werden über alle Gruppen durchnummeriert.';
$MOD_REIFEBUCH2['STEP_NOJS'] = 'Nach jedem Speichern stehen hier wieder 3 leere Schritte. Weitere Gruppen legst du mit „Liste einfügen“ an (kurze Zeile mit Doppelpunkt am Ende).';
$MOD_REIFEBUCH2['STEP_ADD'] = 'Schritt hinzufügen';
$MOD_REIFEBUCH2['STEP_REMOVE'] = 'Schritt entfernen';
$MOD_REIFEBUCH2['STEP_REMOVED'] = 'Schritt entfernt.';
$MOD_REIFEBUCH2['STEP_MOVE'] = 'Schritt verschieben';
$MOD_REIFEBUCH2['STEP_MOVED'] = 'Jetzt Schritt %d.';
$MOD_REIFEBUCH2['STEP_GROUP_PH'] = 'optional, z. B. Dicklegen';
$MOD_REIFEBUCH2['CONFIRM_STEP_GROUP_REMOVE'] = 'Gruppe mit allen Schritten entfernen? Endgültig weg ist sie erst beim Speichern.';
$MOD_REIFEBUCH2['DURATION'] = 'Dauer';
$MOD_REIFEBUCH2['TEMPERATURE'] = 'Temperatur';
$MOD_REIFEBUCH2['STEP_PASTE_LABEL'] = 'Zubereitung als Text';
$MOD_REIFEBUCH2['STEP_PASTE_HINT'] = 'Jeder Absatz wird ein Schritt; gibt es keine Leerzeilen, jede Zeile. Nummerierungen wie „1.“ oder „Schritt 2:“ werden entfernt. Eine kurze Zeile mit Doppelpunkt am Ende beginnt eine Gruppe. Ohne Vorschau werden die Schritte beim Speichern angehängt.';
$MOD_REIFEBUCH2['ERR_STEP_GROUP_TOO_LONG'] = 'Zubereitung, Gruppe %d: Die Überschrift ist länger als 200 Zeichen.';
$MOD_REIFEBUCH2['ERR_STEP_TEXT_REQUIRED'] = 'Schritt %d: Bitte den Text eintragen (oder Dauer, Temperatur und Bild leeren).';
$MOD_REIFEBUCH2['ERR_STEP_TOO_LONG'] = 'Schritt %d: Der Text ist länger als 5000 Zeichen.';
$MOD_REIFEBUCH2['ERR_STEP_TIME'] = 'Schritt %d: Die Dauer muss eine Zahl sein, z. B. 30 oder 1,5.';
$MOD_REIFEBUCH2['ERR_STEP_TEMP'] = 'Schritt %d: Die Temperatur muss eine Zahl zwischen -100 und 1000 sein, z. B. 32 oder 32,5.';
$MOD_REIFEBUCH2['ERR_TOO_MANY_STEPS'] = 'Höchstens %d Schritte je Rezept.';

// program & images
$MOD_REIFEBUCH2['IMAGES'] = 'Bilder';
$MOD_REIFEBUCH2['IMG_MAIN'] = 'Hauptbild';
$MOD_REIFEBUCH2['IMG_GALLERY'] = 'Galerie';
$MOD_REIFEBUCH2['STEP_IMAGE'] = 'Bild zum Schritt';
$MOD_REIFEBUCH2['IMG_INTRO'] = 'Zu jedem Bild gehört eine kurze Beschreibung. Sie wird als Alternativtext für Menschen genutzt, die das Bild nicht sehen. Ohne Hauptbild zeigt das Rezept das erste Galeriebild.';
$MOD_REIFEBUCH2['IMG_AFTER_SAVE'] = 'Bilder können nach dem ersten Speichern hinzugefügt werden.';
$MOD_REIFEBUCH2['PROGRAM_HINT'] = 'Die Reifedauer des Programms zählt zur Gesamtzeit.';
$MOD_REIFEBUCH2['ERR_PROGRAM_MISSING'] = 'Das gewählte Reifeprogramm gibt es nicht mehr. Bitte ein anderes wählen.';
$MOD_REIFEBUCH2['ERR_IMG_TEXT_REQUIRED'] = 'Bild „%s“: Bitte eine Beschreibung eintragen.';

// ripening programs in the recipe
$MOD_REIFEBUCH2['PROGRAM_NONE_YET'] = 'Es gibt noch keine Reifeprogramme. Lege unten eines an („Als neues Programm speichern“).';
$MOD_REIFEBUCH2['PROG_MODE'] = 'Was soll mit dem Programm geschehen?';
$MOD_REIFEBUCH2['PROG_MODE_USE'] = 'So verwenden, wie es ist';
$MOD_REIFEBUCH2['PROG_MODE_EDIT'] = 'Dieses Programm ändern';
$MOD_REIFEBUCH2['PROG_MODE_NEW'] = 'Als neues Programm speichern (Name und Schritte unten)';
$MOD_REIFEBUCH2['PROG_SHARED_USER'] = 'Dieses Programm nutzen noch %d andere Rezepte. Ändern dürfen es nur Admins. Du kannst es als neues Programm speichern.';
$MOD_REIFEBUCH2['PROG_SHARED_ADMIN'] = 'Dieses Programm nutzen noch %d andere Rezepte. Eine Änderung gilt für alle.';
$MOD_REIFEBUCH2['PROG_SHARED_OK'] = 'Ja, für alle Rezepte mit diesem Programm ändern.';
$MOD_REIFEBUCH2['PROG_LOCKED'] = 'Zum Ändern oben „Dieses Programm ändern“ oder „Als neues Programm speichern“ wählen.';
$MOD_REIFEBUCH2['PROG_NAME'] = 'Name des Programms';
$MOD_REIFEBUCH2['PROG_DESCRIPTION'] = 'Beschreibung des Programms';
$MOD_REIFEBUCH2['PROG_TOTAL'] = 'Dauer des Programms';
$MOD_REIFEBUCH2['PSTEPS'] = 'Reifeschritte';
$MOD_REIFEBUCH2['PSTEP_INTRO'] = 'Je Schritt: Dauer (ganze Stunden, 1 bis 9999), Temperatur −2 bis 40 °C, Feuchte 0 bis 100 % (bei „Nur Temperatur“ freiwillig), Ziel-Gewichtsverlust freiwillig. Höchstens 20 Schritte.';
$MOD_REIFEBUCH2['PSTEP_N'] = 'Reifeschritt %d: Dauer';
$MOD_REIFEBUCH2['PSTEP_ADD'] = 'Reifeschritt hinzufügen';
$MOD_REIFEBUCH2['PSTEP_MOVE'] = 'Reifeschritt verschieben';
$MOD_REIFEBUCH2['PSTEP_REMOVE'] = 'Reifeschritt entfernen';
$MOD_REIFEBUCH2['PSTEP_MOVED'] = 'Jetzt Reifeschritt %d.';
$MOD_REIFEBUCH2['PSTEP_REMOVED'] = 'Reifeschritt entfernt.';
$MOD_REIFEBUCH2['HUMIDITY'] = 'Feuchte';
$MOD_REIFEBUCH2['MODE'] = 'Modus';
$MOD_REIFEBUCH2['MODE_FULL'] = 'Volle Regelung';
$MOD_REIFEBUCH2['MODE_TEMP'] = 'Nur Temperatur';
$MOD_REIFEBUCH2['WEIGHT_LOSS'] = 'Ziel-Gewichtsverlust';
$MOD_REIFEBUCH2['ERR_PROGRAM_RELOAD'] = 'Das Formular zeigt ein anderes Programm als das gewählte. Bitte „So verwenden“ wählen, speichern und dann ändern.';
$MOD_REIFEBUCH2['ERR_PROGRAM_SHARED'] = 'Dieses Programm nutzen noch %d andere Rezepte. Bitte als neues Programm speichern.';
$MOD_REIFEBUCH2['ERR_PROGRAM_SHARED_CONFIRM'] = 'Die Änderung betrifft %d weitere Rezepte. Bitte das Häkchen setzen, um sie für alle zu ändern.';
$MOD_REIFEBUCH2['ERR_PROGRAM_NAME_REQUIRED'] = 'Bitte einen Namen für das Programm eintragen.';
$MOD_REIFEBUCH2['ERR_PROGRAM_NAME_TOO_LONG'] = 'Der Name des Programms ist länger als 200 Zeichen.';
$MOD_REIFEBUCH2['ERR_PROGRAM_DESC_TOO_LONG'] = 'Die Beschreibung des Programms ist länger als 2000 Zeichen.';
$MOD_REIFEBUCH2['ERR_PROGRAM_NO_STEPS'] = 'Das Programm braucht mindestens einen Reifeschritt.';
$MOD_REIFEBUCH2['ERR_PROGRAM_TOO_MANY_STEPS'] = 'Höchstens %d Reifeschritte je Programm.';
$MOD_REIFEBUCH2['ERR_PSTEP_DURATION_REQUIRED'] = 'Reifeschritt %d: Bitte die Dauer eintragen.';
$MOD_REIFEBUCH2['ERR_PSTEP_DURATION'] = 'Reifeschritt %d: Die Dauer muss ganze Stunden von 1 bis 9999 ergeben, z. B. 48 Std. oder 2 Tage.';
$MOD_REIFEBUCH2['ERR_PSTEP_TEMP_REQUIRED'] = 'Reifeschritt %d: Bitte die Temperatur eintragen.';
$MOD_REIFEBUCH2['ERR_PSTEP_TEMP'] = 'Reifeschritt %d: Die Temperatur muss zwischen −2 und 40 °C liegen.';
$MOD_REIFEBUCH2['ERR_PSTEP_HUM'] = 'Reifeschritt %d: Die Feuchte muss zwischen 0 und 100 %% liegen.';
$MOD_REIFEBUCH2['ERR_PSTEP_HUM_REQUIRED'] = 'Reifeschritt %d: Bitte die Feuchte eintragen (oder Modus „Nur Temperatur“ wählen).';
$MOD_REIFEBUCH2['ERR_PSTEP_LOSS'] = 'Reifeschritt %d: Der Gewichtsverlust muss zwischen 0 und 100 %% liegen.';
$MOD_REIFEBUCH2['ERR_PSTEP_NOTES_TOO_LONG'] = 'Reifeschritt %d: Die Notizen sind länger als 1000 Zeichen.';
$MOD_REIFEBUCH2['PSTEP_NOTES'] = 'Notizen';
