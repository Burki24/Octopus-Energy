# Octopus Demo Strom

Die Instanz zeigt simulierte Bruttoarbeitspreise für eine Strom-Marktlokation. Voraussetzungen sind das [Demo-Gateway](../Gateway/README.md) und die Zuordnung im [Konfigurator](../Konfigurator/README.md). Grundpreise fließen nicht in die Laufkosten ein.

| Einstellung | Property | Typ und Standard | Bedeutung |
| --- | --- | --- | --- |
| Konto | `Account` | String, leer | Kontokennung aus der Liste, z. B. `DEMO-A` |
| Marktlokation | `Location` | String, leer | Technische Kennung innerhalb des Kontos, z. B. `M1` |

Beide Angaben sind erforderlich. Nutze je Marktlokation eine eigene Instanz. Ein Vertragswechsel ändert die Preisquelle automatisch.

## Variablen

Alle Variablen sind schreibgeschützt. Zeiten beziehen sich auf die Simulation und werden als Unix-Sekunden gespeichert. Die Konsole kann Zeiten in ihrer eigenen Zeitzone darstellen.

| Ident | Typ | Bedeutung |
| --- | --- | --- |
| `DataValid` | Boolean | Aktueller Preis ist gültig |
| `CurrentPrice` | Float | Aktueller Bruttoarbeitspreis in ct/kWh |
| `ValidUntil` | Integer | Exklusives Ende des aktuellen Intervalls |
| `NextAvailable` | Boolean | Es gibt einen direkt anschließenden Preis |
| `NextPrice` | Float | Direkt anschließender Preis in ct/kWh |
| `TomorrowAvailable` | Boolean | Der gesamte nächste Berliner Kalendertag ist abgedeckt |
| `LastUpdate` | Integer | Ladezeitpunkt im Gateway, beim Mittagsbeispiel auf der Beispieluhr |
| `MarketData` | String | JSON-Liste der gelieferten Intervalle des aktuellen Vertrags mit `start`, `end` und `price` in ct/kWh |

Im Standardmodus umfasst `MarketData` heute und morgen von 00:00 Uhr heute bis zum Ende des Folgetags nach Berliner Zeit. Für `DEMO-A` / `M1` sind das normalerweise 192 Viertelstunden. Der Tag der Zeitumstellung hat im Frühjahr 92 und im Herbst 100 Viertelstunden. Der Timer aktualisiert die Reihe um Mitternacht.

Fehlende Preise und Gültigkeitszeiten werden ausgeblendet. Zuletzt gespeicherte Werte können erhalten bleiben. Lies den aktuellen Preis nur bei `DataValid` und den Folgepreis nur bei `NextAvailable`. Auch 0 und negative Preise sind möglich. Eine Lücke in der Vorschau wird im Status gemeldet. Bei unklarer Vertragslage oder abgelaufenem Vertrag ist die Preisliste leer.

## Preisplaner

Öffne **Preisplaner · Simulation** im Konfigurationsformular. Die Berechnung verwendet die gespeicherte Zuordnung zu Konto und Marktlokation. Änderungen an dieser Zuordnung musst du vorher übernehmen.

| Eingabe | Vorgabe | Bedeutung |
| --- | --- | --- |
| Starttag | Heute | Heute oder morgen nach der Uhr des Gateways |
| Frühester Start | 12:00 | Berliner Uhrzeit im Format HH:MM |
| Spätestes Ende | 13:15 | Eine frühere Uhrzeit gilt für den Folgetag. 24:00 steht für das Tagesende. |
| Laufzeit | 30 min | Ganze Minuten, mindestens eine, ohne Unterbrechung |
| Konstante Leistung | 2 kW | Leistung während des Laufs, ab 0,001 kW im Formular |
| Höchstpreis | leer | Optional in ct/kWh für jedes Intervall. Komma oder Punkt sind möglich. Null und negative Grenzen gelten ausdrücklich. |

Wähle **Günstigstes Zeitfenster finden**. Für `DEMO-A` / `M1` ergeben die Vorgaben 12:15 bis 12:45 Uhr, 1,00 kWh Verbrauch, 10,00 ct/kWh im Mittel und 0,10 € Stromkosten. Mit einem Höchstpreis von 11 ct/kWh scheidet dieser Lauf aus, weil die ersten 15 Minuten 12 ct/kWh kosten.

**Über Mitternacht testen** kannst du mit **Heute**, 23:00 bis 01:00 Uhr, 30 Minuten und 2 kW. Das Ergebnis ist 23:45 bis 00:15 Uhr für 0,05 € bei durchschnittlich 5 ct/kWh. Ein Höchstpreis von 6 ct/kWh erlaubt den Lauf, 5 ct/kWh schließen ihn aus.

### Grafik lesen

Unter der Schaltfläche zeigt der Preisplaner die letzte Berechnung. Die beiden blauen Stufenkurven zeigen die simulierten Preise für heute und morgen auf derselben Skala in ct/kWh. Eine Unterbrechung der Linie bedeutet, dass Preise fehlen. Eine Linie bei 0 bedeutet einen Preis von 0 ct/kWh.

Die **rote Linie** zeigt die aktuelle Uhrzeit auf der heutigen Kurve. Ein roter Punkt markiert den zugehörigen Preis. Über der Kurve stehen Uhrzeit, Zeitzone und Preis in ct/kWh. Fehlt für diesen Zeitpunkt ein Preis, bleibt die Linie sichtbar und statt des Punktes erscheint der Hinweis „Kein Preis“. Im Mittagsbeispiel gilt die Beispieluhr.

Die **grüne Fläche** markiert die genaue Laufzeit. Ein Dreieck und die Uhrzeiten über der Kurve helfen auch bei kurzen Läufen. Über Mitternacht erscheint die Markierung in beiden Tagen, im Beispiel von 23:45 bis 24:00 Uhr und von 00:00 bis 00:15 Uhr. Ohne passendes Fenster verschwindet die Markierung. Im Mittagsbeispiel zeigt die Grafik nur den Zeitraum 12:00 bis 13:15 Uhr.

Beim Öffnen gelten die Formularvorgaben. Solange der Preisplaner aufgeklappt ist, aktualisieren sich **Uhrzeit und Preis zu jeder vollen Minute** der Gateway-Uhr. Das zuletzt berechnete Zeitfenster behält sein Datum. Bei einem Nachtlauf von 23:45 bis 00:15 Uhr zeigt die heutige Kurve nach Mitternacht noch den Abschnitt von 00:00 bis 00:15 Uhr. Geänderte Eingaben übernimmst du mit **Günstigstes Zeitfenster finden**.

**Du kannst das Konfigurationsfenster direkt schließen.** Die Minutenschritte laufen in der angezeigten SVG-Grafik. Sie benötigen keinen eigenen Timer in Symcon. Beim erneuten Öffnen oder Aufklappen erscheint der aktuelle Stand. Die Strominstanz prüft Preise und Tageswechsel wie gewohnt auch bei geschlossenem Fenster.

Die Minutenschritte setzen eine Konsole mit Unterstützung für animierte SVG-Bilder voraus. Bei statischer Anzeige aktualisiert sich die Grafik beim nächsten Preiswechsel oder wenn du den Preisplaner wieder aufklappst. Geöffnete Formulare derselben Instanz teilen sich weiterhin die letzte Berechnung.

Für einen ganzen Tag wähle 00:00 bis 24:00 Uhr. Gleiche Start- und Endzeiten sind ungültig. Die Vorschau reicht bis morgen um 24:00 Uhr. Bei der Zeitumstellung dürfen die eingegebenen Uhrzeiten weder ausfallen noch doppelt vorkommen. Für eine bestimmte der beiden Herbststunden nutze `OEPOWER_Plan` mit Unix-Zeitpunkten.

Wenn kein Fenster passt, zeigt der Dialog an, ob durchgängige Preisdaten fehlen oder der Höchstpreis zu niedrig ist. Im optionalen Mittagsbeispiel ist **Heute** der 15. Januar 2026. Nur dort enden die Preise um 13:15 Uhr und lassen sich im Gateway neu starten. Die Eingaben gelten nur im geöffneten Formular. Ein Ergebnis löst keine Schaltung aus.

### Vorschau per PHP

`OEPOWER_PreviewPlan(int $InstanceID, string $Start, string $End, int $Minutes, float $PowerKW, string $Limit): string` liefert denselben lokalisierten Text wie der Dialog, einschließlich möglicher Eingabe- und Statusmeldungen. Stelle der Startzeit für morgen `+1 ` voran. Übergib für einen Lauf ohne Höchstpreis eine leere Zeichenfolge.

```php
echo OEPOWER_PreviewPlan($stromID, '23:00', '01:00', 30, 2.0, '');
echo OEPOWER_PreviewPlan($stromID, '+1 12:00', '13:15', 30, 2.0, '');
```

`OEPOWER_ShowPlan` hat dieselben Parameter und denselben Rückgabetyp. Die Schaltfläche verwendet diesen Aufruf, um zusätzlich den Ergebnistext und die Grafik der geöffneten Formulare zu aktualisieren. Für reine Textabfragen bleibt `OEPOWER_PreviewPlan` ohne Einfluss auf die Anzeige.

### Strukturierte Ergebnisse per PHP

`OEPOWER_Plan(int $InstanceID, string $Request): string` berechnet je Aufruf einen Verbraucher mit gleichbleibender Leistung. Verwende die ID der Strominstanz. Übergebe ein JSON-Objekt mit frühestem Start `earliest` und spätestem Ende `latest` als ganze Unix-Sekunden, positiver ganzzahliger Laufzeit `seconds` und positiver Leistung `powerKW` in kW. Das optionale Feld `maxPrice` begrenzt **jedes** berührte Intervall in ct/kWh. Auch eine Grenze von 0 ist zulässig.

Dieses Beispiel plant über Mitternacht für DEMO-A / M1 im Standardmodus. Setze für `$stromID` die ID deiner Strominstanz ein.

```php
$heute = new DateTimeImmutable('today', new DateTimeZone('Europe/Berlin'));
$antwort = OEPOWER_Plan($stromID, json_encode([
    'earliest' => $heute->setTime(23, 0)->getTimestamp(),
    'latest'   => $heute->modify('+1 day')->setTime(1, 0)->getTimestamp(),
    'seconds'  => 1800,
    'powerKW'  => 2,
    'maxPrice' => 6
]));
$ergebnis = json_decode($antwort, true);
```

Die Antwort enthält `simulation: true` und im Erfolgsfall `plan` mit `start`, `end`, dem zeitgewichteten Mittel `average` in ct/kWh und `costEUR` in Euro. Im Beispiel ergibt sich 23:45 bis 00:15 Uhr für 0,05 € bei 5 ct/kWh. Bei gleichen Kosten gewinnt der frühere Start. Die Simulation erlaubt rückblickende Berechnungen innerhalb des momentan aktiven Vertrags.

`plan: null` bedeutet, dass es kein vollständiges passendes Fenster gibt. Bei fehlerhafter Eingabe enthält die Antwort `issue` mit `parameters`. Bei fehlender Verbindung, ungültigen Preisen oder unklarem Vertrag beschreibt `issue` den jeweiligen Ausfall. Es erfolgt weder eine Vormerkung noch eine Gerätefreigabe.

`OEPOWER_Update(int $InstanceID): void` aktualisiert die Variablen aus dem lokalen Demo-Gateway und plant den nächsten Wechsel. Normalerweise übernimmt das der Timer. Die Funktion gibt keinen Wert zurück. Maßgeblich sind Instanzstatus und Verfügbarkeitsvariablen.

## Spenden

Unter **Spenden / Schenkung** im Konfigurationsformular öffnet ein Klick auf das PayPal-Logo die PayPal.Me-Seite des Autors.
