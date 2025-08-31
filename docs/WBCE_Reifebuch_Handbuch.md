# Bedienungsanleitung für das Modul "Reifebuch"

## 1. Einführung

Das ReifeBuch-Modul ermöglicht die Verwaltung von Rezepten mit speziellen Funktionen für Reifeprozesse. Diese Anleitung erklärt die grundlegenden Funktionen für Redakteure und Administratoren.

## 2. Rezepte verwalten

### 2.1 Neues Rezept anlegen
1. Im Backend navigieren Sie zu "Seiten" und erstellen eine neue Seite der Art: "ReifeBuch"
2. Öffnen Sie die neue Seite zum Bearbeiten. Klicken Sie auf "Neues Rezept hinzufügen"
3. Füllen Sie die Grundinformationen aus:
   - Titel
   - Beschreibung
   - Vorbereitungs- und Kochzeit
   - Portionen
4. Wählen Sie eine Kategorie aus
5. Fügen Sie Zutaten und Zubereitungsschritte hinzu
6. Speichern Sie das Rezept

### 2.2 Rezept bearbeiten
1. Öffnen Sie die Rezeptliste
2. Klicken Sie neben dem gewünschten Rezept auf "Bearbeiten"
3. Nehmen Sie Ihre Änderungen vor
4. Speichern Sie die Änderungen

### 2.3 Rezept löschen
1. Öffnen Sie die Rezeptliste
2. Klicken Sie neben dem gewünschten Rezept auf "Löschen"
3. Bestätigen Sie die Löschung

## 3. Kategorien verwalten

### 3.1 Kategorie hinzufügenie Änderungen werden automatisch ge
1. Navigieren Sie zu "Admin-Tools" > "ReifeBuch" > "Kategorien verwalten"
2. Klicken Sie auf "Neue Kategorie"
3. Geben Sie den Namen ein
4. Wählen Sie eine übergeordnete Kategorie (optional)
5. Fügen Sie ein Kategoriebild hinzu (optional)
6. Speichern Sie die Kategorie

### 3.2 Kategorie bearbeiten
1. Öffnen Sie die Kategorieliste
2. Klicken Sie auf "Bearbeiten" neben der gewünschten Kategorie
3. Nehmen Sie Ihre Änderungen vor
4. Speichern Sie die Änderungen

### 3.3 Kategorien sortieren
1. Öffnen Sie die Kategorieliste
2. "Bearbeiten" der entsprechenden Kategorie.
3. Bei "Sortierreihenfolge" kann die Sortierung der Liste geändert werden.
4. Nach Abschluß aller Änderungen mit "Datenbank aufräumen" die Einträge bereinigen lassen.

## 4. Reifeprogramme (wenn aktiviert)

### 4.1 Reifeprogramm erstellen
Voraussetzung ist, das die FUnktion in den Einstellungen im "Admin-Tool" Bereich aktiviert ist.

1. Bearbeiten Sie ein Rezept oder erstellen Sie ein neues
2. Aktivieren Sie die Option "Dieses Rezept hat ein Reifungsprogramm"
3. Geben Sie Name und Beschreibung ein
4. Fügen Sie Reifungsschritte hinzu:
   - Dauer in Stunden
   - Zieltemperatur
   - Zielluftfeuchtigkeit
   - Modus (1 für Vollregelung, 2 für nur Temperatur)
   - Notizen (optional)
5. Speichern Sie das Rezept

### 4.2 Reifeprogramm bearbeiten
1. Öffnen Sie das entsprechende Rezept zur Bearbeitung
2. Nehmen Sie Ihre Änderungen am Reifeprogramm vor
3. Speichern Sie die Änderungen

## 5. Frontend-Nutzung

### 5.1 Rezepte durchsuchen
1. Auf der Website navigieren Sie zur ReifeBuch-Seite
2. Durchsuchen Sie Kategorien oder Unterkategorien
3. Klicken Sie auf eine Kategorie, um die enthaltenen Rezepte anzuzeigen

### 5.2 Rezeptdetails anzeigen
1. Klicken Sie auf ein Rezept in der Liste
2. Die Detailseite zeigt:
   - Rezeptbild
   - Beschreibung
   - Zutatenliste
   - Zubereitungsschritte
   - Reifeprogramm (falls vorhanden)

### 5.3 Portionen anpassen
1. Auf der Rezeptdetailseite finden Sie den Portionsrechner
2. Geben Sie die gewünschte Anzahl von Portionen ein
3. Die Zutatenmengen werden automatisch angepasst

### 5.4 JSON-LD
1. Die Rezeptdaten werden zusätzlich als JSON-LD "recipe" nach schema.org bereitgestellt.

## 6. Moduleinstellungen
Nur mit Adminrechten erreichbar

### 6.1 Einstellungen anpassen
1. Navigieren Sie zu "ReifeBuch" > "Einstellungen"
2. Passen Sie die Optionen an:
   - Kategoriebilder anzeigen (ein/aus)
   - Anzahl der Rezepte pro Seite
   - Standardsortierung
   - Kommentare erlauben (ein/aus)
   - Reifeprogramm-Funktion aktivieren (ein/aus)
3. Klicken Sie auf "Einstellungen speichern"

## 7. Tipps und Tricks

1. **Bilder hochladen**:
   - Verwenden Sie den integrierten Medienbrowser für den Upload von Rezept- und Kategoriebilder
   - Optimale Bildgröße für Rezeptbilder Verhältnis: 	300x440 Pixel
   - Optimale Bildgröße für Kategoriebilder Verhältnis:	382x160 Pixel
   

2. **Zutaten eingeben**:
   - Mengen können als Dezimalzahlen (1.5) eingegeben werden

3. **Reifeprogramme**:
   - Planen Sie die Schritte chronologisch
   - Verwenden Sie Modus 1 für präzise Steuerung von Temperatur und Feuchtigkeit, MOdus 2 für reine Temperaturregelung.
   - Daten können per API z.B. in die Reifeschrank BOF übernommen werden (siehe Dokumentation der API)

4. **Mobile Nutzung**:
   - Das Modul ist für die Nutzung auf Smartphones optimiert
   - Bilder werden automatisch für kleine Bildschirme angepasst

## 8. Häufige Fragen

**F: Wie füge ich ein Rezept mehreren Kategorien hinzu?**
A: Aktuell kann jedes Rezept nur einer Kategorie zugeordnet werden. Verwenden Sie ggf. Unterkategorien.

**F: Warum werden meine Zutatenmengen nicht korrekt angepasst?**
A: Stellen Sie sicher, dass Sie Zahlen im richtigen Format eingeben (Punkt als Dezimaltrennzeichen).

**F: Wie aktiviere ich die Reifeprogramm-Funktion?**
A: Gehen Sie zu den Moduleinstellungen und aktivieren Sie die Option "Reifeprogramm-Funktion aktivieren".

Diese Anleitung deckt die grundlegenden Funktionen des ReifeBuch-Moduls ab. Für fortgeschrittene Funktionen oder individuelle Anpassungen wenden Sie sich bitte an Ihren Systemadministrator.
