
# Reifeprogramm-API für WBCE-Modul "Reifebuch"

Diese API bietet einen strukturierten Zugriff auf Reifeprogramm-Daten, die im "Reifebuch"-Modul deines WBCE CMS verwaltet werden. Sie ermöglicht es externen Anwendungen (wie z.B. die Reifeschrank BOF), Reifeschritte und zugehörige Metadaten in einem maschinenlesbaren JSON-LD-Format abzurufen.

## Inhaltsverzeichnis

1. [API-Endpunkte](#1-api-endpunkte)  
2. [Parameter](#2-parameter)  
3. [Erfolgreiche Antwort (HTTP Status: 200 OK)](#3-erfolgreiche-antwort-http-status-200-ok)  
4. [Fehlerantworten (HTTP Status: 200 OK mit Fehler im JSON)](#4-fehlerantworten-http-status-200-ok-mit-fehler-im-json)  
5. [API-Aktivierung](#5-api-aktivierung)  

---

## 1. API-Endpunkte

Die API ist über einen dedizierten Endpunkt zugänglich, der außerhalb des regulären WBCE-Template-Renderings arbeitet, um eine saubere JSON-Ausgabe ohne HTML-Störungen zu gewährleisten.

### Haupt-API-Endpunkt

- **URL**: `https://your-domain.de/modules/mod_reifebuch/api.php`  
- **Methode**: GET  
- **Beschreibung:** Dies ist der direkte Endpunkt für den Abruf der Reifeprogramm-Daten.  

### Freundlicher Weiterleitungs-Endpunkt (Optional)

- **URL**: `https://your-domain.de/pages/reifebuchseite.php` (oder die tatsächliche URL deiner Reifebuch-Seite im Frontend)  
- **Methode**: GET  
- **Beschreibung:** Dieser Endpunkt dient als bequeme Weiterleitung. Wenn dieser mit den erforderlichen API-Parametern aufgerufen wird, leitet er serverseitig (HTTP 302 Redirect) zur `api.php`-URL weiter.  

---

## 2. Parameter

Beide Endpunkte (direkt `api.php` und die Weiterleitung über `view.php`) akzeptieren die folgenden GET-Parameter:

| Parameter   | Typ     | Erforderlich | Beschreibung                                                                 | Beispielwert |
|-------------|---------|--------------|-----------------------------------------------------------------------------|--------------|
| `recipe_id` | Integer | Ja           | Die eindeutige ID des Rezepts, für das das Reifeprogramm abgerufen werden soll. | 1            |
| `format`    | String  | Ja           | Muss den Wert `json-ld` haben, um den API-Modus zu aktivieren.               | `json-ld`    |

---

## 3. Erfolgreiche Antwort (HTTP Status: 200 OK)

Bei einem erfolgreichen Abruf liefert die API ein JSON-LD-Objekt zurück, das ein Reifeprogramm im Schema.org Recipe-Format darstellt, ergänzt um die spezifischen Reifeschritte.

### Beispiel einer erfolgreichen Antwort:

```json
{
  "@context": "https://schema.org/",
  "@type": "Recipe",
  "name": "Schinken Mexicana",
  "description": "Ein würziger Schinken, der nach mexikanischer Art zubereitet und gereift wird. Ideal für Liebhaber intensiver Aromen.",
  "recipeCuisine": "Reifungsprozess",
  "ripeningInstructions": [
    {
      "@type": "HowToStep",
      "step_order": 1,
      "duration_h": 12,
      "target_temp": 7.6,
      "target_humidity": 86.0,
      "mode_id": 1,
      "notes": "asdsadfasd\r\nasdasd\r\nasd\r\nasd\r\nasd\r\nas."
    },
    {
      "@type": "HowToStep",
      "step_order": 2,
      "duration_h": 24,
      "target_temp": 17.0,
      "target_humidity": 85.0,
      "mode_id": 2,
      "notes": "werfsdf\r\nsdf\r\nsdaf\r\nads\r\ndsa."
    }
  ]
}
```

### Erläuterung der JSON-Struktur:

- `@context`: Definiert den Kontext des Schemas. Immer `https://schema.org/`.  
- `@type`: Definiert den Typ des Hauptobjekts, hier `Recipe`.  
- `name`: Der Name des Reifeprogramms.  
- `description`: Eine Beschreibung des Reifeprogramms.  
- `recipeCuisine`: Eine allgemeine Kategorie für den Prozess, hier "Reifungsprozess".  
- `ripeningInstructions`: Ein Array von Objekten, das jeden einzelnen Reifeschritt detailliert beschreibt.  

Jedes Objekt in `ripeningInstructions` enthält:  
- `@type`: `HowToStep` (für Schema.org-Kompatibilität).  
- `step_order`: Die Reihenfolge des Schritts im Reifeprogramm.  
- `duration_h`: Die Dauer des Schritts in Stunden.  
- `target_temp`: Die Zieltemperatur für diesen Schritt in Grad Celsius.  
- `target_humidity`: Die Ziel-Luftfeuchtigkeit für diesen Schritt in Prozent.  
- `mode_id`: Eine optionale ID, die einen spezifischen Reifeschrank-Modus darstellen könnte.  
- `notes`: Zusätzliche Hinweise oder Anweisungen für diesen Schritt.  

---

## 4. Fehlerantworten (HTTP Status: 200 OK mit Fehler im JSON)

Die API liefert bei Fehlern einen HTTP 200 Status mit einer strukturierten JSON-Fehlermeldung.

### Beispiele für Fehlerantworten:

**Ungültige oder fehlende Anfrageparameter:**
```json
{
  "error": "Ungültige Anfrage. Erwarte ?recipe_id<TD>&format=json-1d"
}
```

**API ist in den Modul-Einstellungen nicht aktiviert:**
```json
{
  "error": "Reifeprogramm API ist nicht aktiviert."
}
```

**Kein Reifeprogramm für die angegebene Rezept-ID gefunden:**
```json
{
  "error": "Kein Reifeprogramm gefunden f\u00FCr dieses Rezept oder ung\u00FCltige Rezept ID."
}
```

---

## 5. API-Aktivierung

Die API-Funktionalität ist direkt an die Aktivierung der "Reifeprogramm-Funktion" im Backend des "Reifebuch"-Moduls gekoppelt. Wenn diese Funktion im Modul deaktiviert ist, gibt die API eine Fehlermeldung aus und keine Daten.

### Aktivierung über das WBCE Admin-Panel:
1. Navigieren Sie im WBCE Admin-Bereich zu "Admin-Tools" -> "Modul 'Reifebuch'".  
2. Dort finden Sie eine Sektion "Reifeprogramme" mit einer Checkbox: "Reifeprogramm-Funktion aktiveren".  
3. Setzen Sie einen Haken bei dieser Checkbox, um die Funktion zu aktivieren.  
4. Klicken Sie auf "Einstellungen speichern".  

### Datenbank-Einstellung (für direkte Überprüfung oder manuelle Aktivierung):
Die Aktivierung wird in der Datenbank in der Tabelle `[DEIN_TABELLEN_PREFIX]mod_reifebuch_settings` gespeichert.  

- **Einstellungsname:** `enable_ripening_feature`  
- **Erforderlicher Wert zur Aktivierung:** `'active'` (als String)  
- **Wert bei Deaktivierung:** `'inactive'` (als String, Standardwert)  

Stellen Sie sicher, dass der Wert für `enable_ripening_feature` auf `'active'` gesetzt ist, damit die API Daten liefert.  

