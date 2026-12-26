# Meilenstein 1 · Prüfprotokoll vom 26. Dezember 2026

Geprüft wurde der lokale Erststand auf `dev` mit PHP 8.5.10 und den offiziellen SymconStubs `f5a55625`. Die [Anleitung](../PROJECT_CONTEXT.md) beschreibt die Voraussetzungen. Die ausschließlich fiktiven Preiswerte stammen aus der Projektübergabe. Alle folgenden Abnahmefälle bestanden offline.

| Fall am 15.01.2026 in Berlin | Beobachtung |
| --- | --- |
| DEMO-A / M1 um 12:14:59 | Aktuell 30, danach 12 ct/kWh. Timer bis zum Wechsel eine Sekunde. |
| 12:15:00 | Aktuell 12, danach 8 ct/kWh. Die Ladezeit bleibt 12:00 Uhr. |
| 30 Minuten bei 2 kW, frühestens 12:00 Uhr, Ende bis 13:15 Uhr | 12:15–12:45 Uhr für 10 ct/kWh im Mittel und 0,10 €. |
| 12:30–12:45 Uhr fehlt | 12:45–13:15 Uhr für 20 ct/kWh im Mittel. Die Lücke überspringt keinen Folgepreis. |
| Gleiche Lücke, nur 12:15–12:45 Uhr erlaubt | `plan` bleibt `null`. Keine Verbraucherfreigabe. |

## Lokal ausgeführt

- `php -d allow_url_fopen=0 tests/run.php` deckt Tarifauswertung, Transport, Instanzen und Struktur ab. Wiederholt mit `date.timezone=Pacific/Auckland` und `America/Los_Angeles`. Die Testuhr wird unabhängig vom Ausführungsdatum gesetzt.
- [Tarife und Zeit](../tests/prices.php) prüfen 92, 96 und 100 Viertelstunden, Mitternacht, unvollständige Folgetage, Gleichstand, doppelte und überlappende Intervalle sowie Preisgrenzen. Der [Referenzvergleich](../tests/planner-reference.php) kontrolliert 22.464 Fenster-, Lücken- und Grenzwertkombinationen anhand aller sekündlichen Starts.
- [Transport](../tests/simulation.php) prüft HTTP-Ausfälle, simulierten Tokenablauf, GraphQL-Teilantworten, Limits, wachsende Wartezeiten und Wiederanlauf. Fehlerdetails werden nicht an Kinder weitergereicht.
- [Integration](../tests/modules.php) prüft Erkennung bei gleichen Namen, zwei Konten, getrennte Gateway-Verbindungen, erneutes Anwenden, Benutzername und Variablen-IDs nach Tarifwechsel, negative und kostenlose Intervalle, Mehrdeutigkeit, Lücken, Ablauf, Neustart und exaktes `MarketData`-Format. Die erste Ausführung fand einen ungeeigneten Callback bei der Listenprüfung. Der korrigierte Fall bestand erneut.
- PHP-Syntax, `php tests/validate_structure.php`, Prüfsummen aller fünf Helper, JSON-Validierung und UTF-8-Kontrolle von ModuleCI, StylePHP-JSON und php-cs-fixer 3.95.27 im Prüfmodus. Zusätzlich lokaler SymconStubs-Validator mit PHPUnit 10.5.63 für Library und drei Module, 130 Assertions. Git-Diff und direkte LF-Prüfung aller neuen Dateien ergänzen die Tests im noch leeren Index.

## Reichweite und offene Nachweise

Die Regressionseinteilung nach Web QA & Release 0.2.1 priorisiert Preisgrenzen, Identität, Datenlücken und fehlende Freigaben vor Zusatzfällen wie Wiederversuch und Uhrwechsel. Für diesen Erststand existiert kein früherer Testlauf einer Veröffentlichung. Impeccable 4.13.8 diente zur Quellprüfung von Beschriftungen, flexiblen Formularen und Fehlermeldungen. Die Prüfung umfasst die DE/EN-Kataloge und die Liste mit und ohne Verbindung. Native Formularbreite, Tastatur, Fokus, Farbschemata, Schrifthöhe und tatsächliche Timer-Ausführung in Symcon 9 sind offen. Keine Bildschirmaufnahmen, keine laufende Installation und kein Energie-Manager-Test.

Awesome Maintainer Defense 1.4.2 meldete im vollständigen lokalen Audit keine kritischen oder hohen Befunde. Gegenüber dem leeren Repository verbleiben zwei neue mittlere Hinweise `MD-WF-003` für die nach CI-Standard vorgesehenen Tags `Symcon_ModuleCI/style@v1.2.0` und `php-tests@v1.2.0`. Lokales Tag-Ziel `7805d0062c04d89443ca9028a8be6e240223bed8`. Tags bleiben verschiebbar. Checkout und Werkzeugstände sind auf vollständige Commit-IDs festgelegt. Die Workflows prüfen Push und Pull Request auf `dev` und `main` mit Leserechten ohne gespeicherte Checkout-Zugangsdaten. Kein Bot-Push.

Die fünf ursprünglichen Hinweise betreffen CODEOWNERS, Sicherheitsrichtlinie, Update-Regeln, Issue-Formular und Branch-Schutz. Vor Veröffentlichung separat klären. Keine automatischen Patches oder serverseitigen Prüfungen. GitHub Actions, automatische Helper-Verteilung und reale API-Berechtigungen bleiben ungeprüft.
