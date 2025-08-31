# Vollständige Dokumentation des Moduls "Reifebuch" für WBCE

## 1. Modul-Übersicht

Das Modul "Reifebuch" ist ein umfassendes Rezeptverwaltungssystem speziell für WBCE CMS, das sich besonders für Rezepte mit Reifeprozessen (wie Fleisch- und Wurstwaren) eignet.

### Hauptmerkmale:
- **Rezeptverwaltung** mit Kategorienhierarchie
- **Zutatenmanagement** mit Mengenangaben und Einheiten
- **Schritt-für-Schritt-Anleitungen**
- **Spezielle Reifeprogramm-Funktion** (Temperatur- und Feuchtigkeitssteuerung)
- **Responsives Frontend** mit anpassbaren Layouts
- **Umfangreiches Backend** für Verwaltung
- **API-Schnittstelle** für externe Systeme

## 2. Frontend-Darstellung

### Layout und Styling (reifebuch.css)

Das Frontend verwendet ein modernes, responsives Design mit folgenden Komponenten:

1. **Kategorienansicht**:
   - Rasterbasierte Kacheln mit Bildern
   - Hover-Effekte für bessere Benutzerführung
   - Anzeige von Unterkategorien und Rezeptanzahl

2. **Rezeptlistenansicht**:
   - Kartenlayout mit Bildern und Kurzbeschreibungen
   - Responsive Spaltenanordnung
   - "Mehr erfahren"-Buttons

3. **Detailansicht**:
   - Bild-Metadaten-Beschreibung in Flexbox
   - Portionsrechner für dynamische Zutatenmengen
   - Formatierte Zutaten- und Schrittlisten
   - Optimierte Darstellung für mobile Geräte

### Besondere Features:
- **Portionsrechner**: Dynamische Anpassung der Zutatenmengen
- **Bildergalerie**: Integrierte Bildauswahl aus Medienordnern
- **Strukturierte Daten**: Schema.org Markup für bessere Suchmaschinenoptimierung

## 3. Backend-Verwaltung

### Einstellungen (settings.css)

Das Backend verwendet ein Kachelsystem für die Einstellungen:

1. **Layout**:
   - Responsive Grid mit mindestens 300px breiten Kacheln
   - Hover-Effekte für bessere Interaktion
   - Klare Gruppierung von Funktionen

2. **Einstellungsbereiche**:
   - Anzeigeoptionen (Kategoriebilder, Rezepte pro Seite)
   - Sortierung (Standard-Sortierreihenfolge)
   - Kommentare (Aktivierung)
   - Zutaten-Einheiten (Metrisches System)
   - Reifeprogramm-Funktion (Aktivierung)

3. **Formularelemente**:
   - Konsistente Styling für Inputs, Selects und Buttons
   - Hilfetexte für bessere Bedienbarkeit
   - Klare Aktionsbuttons (Speichern/Abbrechen)

### Rezeptverwaltung

1. **Rezepteditor**:
   - Tabbed Interface für verschiedene Bereiche
   - Dynamische Zutaten- und Schrittverwaltung
   - Bildauswahl über Medienbrowser
   - Reifeprogramm-Editor (wenn aktiviert)

2. **Kategorienverwaltung**:
   - Hierarchische Struktur
   - Drag & Drop Sortierung
   - Bildupload für Kategorien

3. **Datenbankwartung**:
   - Tools zur Neuordnung der Kategoriesortierung
   - Konsistenzprüfungen

## 4. Datenbankstruktur

Das Modul verwendet 10 Haupttabellen:

1. **Kern-Tabellen**:
   - `mod_reifebuch_categories` (Hierarchische Kategorien)
   - `mod_reifebuch_recipes` (Rezeptgrunddaten)
   - `mod_reifebuch_ingredients` (Zutatenstammdaten)

2. **Verknüpfungstabellen**:
   - `mod_reifebuch_recipe_categories` (Rezept-Kategorie-Zuordnung)
   - `mod_reifebuch_recipe_ingredients` (Rezept-Zutaten mit Mengen)
   - `mod_reifebuch_steps` (Zubereitungsschritte)

3. **Reifeprogramm-Tabellen**:
   - `mod_reifebuch_ripening_programs` (Programmdefinitionen)
   - `mod_reifebuch_ripening_steps` (Einzelschritte mit Parametern)

4. **Systemtabellen**:
   - `mod_reifebuch_settings` (Moduleinstellungen)
   - `mod_reifebuch_units` (Maßeinheiten)

## 5. Besondere Funktionen

### Reifeprogramm-Funktion

1. **Merkmale**:
   - Mehrstufige Programme mit Zeitsteuerung
   - Temperatur- und Feuchtigkeitsziele
   - Verschiedene Betriebsmodi (Vollregelung, nur Temperatur)
   - Notizen für jeden Schritt

2. **Implementierung**:
   - Aktivierbar über Moduleinstellungen
   - Eigenes Interface im Rezepteditor
   - Speicherung in separaten Tabellen

### API-Schnittstelle

1. **Funktionen**:
   - Bereitstellung von Rezeptdaten im JSON-LD Format
   - Spezielle Abfrage für Reifeprogramme
   - Authentifizierung über WBCE-System

## 6. Installation und Wartung

1. **Installation**:
   - Automatische Tabellenerstellung
   - Beispieldaten für erste Nutzung
   - Fremdschlüsselbeziehungen

2. **Aktualisierung**:
   - Version 0.6.1 auf 0.7.0 mit neuen Tabellen
   - Datenmigration bei Bedarf

3. **Deinstallation**:
   - Vollständige Entfernung aller Moduldaten
   - Bereinigung des Dateisystems

## 7. Systemanforderungen
   - WBCE 1.6 oder höher
   - PHP 7.4 - PHP 8.3
   - MySQL 5.7+ oder MariaDB 10.2+
   - JavaScript-Unterstützung im Browser

## 8. Design-Prinzipien

1. **Frontend**:
   - Mobile-first Ansatz
   - Barrierefreie Gestaltung
   - Klare visuelle Hierarchie

2. **Backend**:
   - Intuitive Bedienung
   - Konsistente Formulare

3. **Datenbank**:
   - Normalisierte Struktur
   - Fremdschlüsselbeziehungen
   - Transaktionssicherheit

## 9. Verwendete Drittanbieter-Bibliotheken

Dieses Modul verwendet die folgenden Bibliotheken und erfüllt die jeweiligen Lizenzbestimmungen:

### Parsedown
- **Zweck:** Wird zum Parsen von Markdown-Inhalten in HTML verwendet.
- **Lizenz:** MIT-Lizenz
- **Copyright:** Copyright © 2013-2024 Erich Naumann
- **Lizenz-Datei:** `parsedown_MIT_LICENSE.txt` im Modulverzeichnis

Diese Dokumentation gibt einen umfassenden Überblick über das Modul "Reifebuch". Für spezifische Implementierungsdetails stehen die gut kommentierten Quelldateien zur Verfügung.
