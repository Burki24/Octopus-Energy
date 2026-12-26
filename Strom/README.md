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
| `LastUpdate` | Integer | Zeitpunkt des Ladens auf der Beispieluhr |
| `MarketData` | String | JSON-Liste der gelieferten Intervalle des aktuellen Vertrags mit `start`, `end` und `price` in ct/kWh |

Fehlende Preise und Gültigkeitszeiten werden ausgeblendet. Zuletzt gespeicherte Werte können erhalten bleiben. Lies den aktuellen Preis nur bei `DataValid` und den Folgepreis nur bei `NextAvailable`. Auch 0 und negative Preise sind möglich. Eine Lücke in der Vorschau wird im Status gemeldet. Bei unklarer Vertragslage oder abgelaufenem Vertrag ist die Preisliste leer.

## Preisplaner

`OEPOWER_Plan(int $InstanceID, string $Request): string` berechnet je Aufruf einen Verbraucher mit gleichbleibender Leistung. Verwende die ID der Strominstanz. Übergebe ein JSON-Objekt mit frühestem Start `earliest` und spätestem Ende `latest` als ganze Unix-Sekunden, positiver ganzzahliger Laufzeit `seconds` und positiver Leistung `powerKW` in kW. Das optionale Feld `maxPrice` begrenzt **jedes** berührte Intervall in ct/kWh. Auch eine Grenze von 0 ist zulässig.

Beispiel für DEMO-A / M1 mit `$stromID` als ID deiner Strominstanz im Demozeitraum

```php
$antwort = OEPOWER_Plan($stromID, json_encode([
    'earliest' => strtotime('2026-01-15T12:00:00+01:00'),
    'latest'   => strtotime('2026-01-15T13:15:00+01:00'),
    'seconds'  => 1800,
    'powerKW'  => 2,
    'maxPrice' => 12
]));
$ergebnis = json_decode($antwort, true);
```

Die Antwort enthält `simulation: true` und im Erfolgsfall `plan` mit `start`, `end`, dem zeitgewichteten Mittel `average` in ct/kWh und `costEUR` in Euro. Im Beispiel ergibt sich 12:15 bis 12:45 Uhr für 0,10 € bei 10 ct/kWh. Bei gleichen Kosten gewinnt der frühere Start. Die Simulation erlaubt rückblickende Berechnungen innerhalb des momentan aktiven Vertrags.

`plan: null` bedeutet, dass es kein vollständiges passendes Fenster gibt. Bei fehlerhafter Eingabe enthält die Antwort `issue` mit `parameters`. Bei fehlender Verbindung, ungültigen Preisen oder unklarem Vertrag beschreibt `issue` den jeweiligen Ausfall. Es erfolgt weder eine Vormerkung noch eine Gerätefreigabe.

`OEPOWER_Update(int $InstanceID): void` aktualisiert die Variablen aus dem lokalen Demo-Gateway und plant den nächsten Wechsel. Normalerweise übernimmt das der Timer. Die Funktion gibt keinen Wert zurück. Maßgeblich sind Instanzstatus und Verfügbarkeitsvariablen.

## Spenden

Unter **Spenden / Schenkung** im Konfigurationsformular öffnet ein Klick auf das PayPal-Logo die PayPal.Me-Seite des Autors.
