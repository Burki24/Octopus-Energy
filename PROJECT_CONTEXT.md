# Octopus-Energy · Projektkontext

## Ausgangslage am 26. Dezember 2026

Der Arbeitsbereich `E:\git` war kein Git-Repository. Es lagen die Übergabe und Referenzprojekte vor. Weder `Octopus-Energy` noch ein Vorgänger-Repository mit Modulcode waren vorhanden. Das neue lokale Repository startet auf `dev` ohne Historie oder Remote. Metadaten und Badges verwenden den geplanten GitHub-Pfad `Burki24/Octopus-Energy`. Die Badges zeigen erst nach Veröffentlichung und einem CI-Lauf einen Status.

Ziel ist eine lokale Bibliothek für Stromkunden in Deutschland, Symcon 9.0 und PHP 8.5. Meilenstein 1 beschränkt sich auf Simulation und Berechnung. Keine OAuth-App, Zugangsdaten, API-Aufrufe, Gerätesteuerung oder Aufträge an laufende Symcon-Systeme. Für Brand, Store-Namen und Logo steht die Klärung aus.

## Datenfluss und Entscheidungen

- [Gateway](Gateway/module.php) ist der Splitter für alle Beispielkonten. [Simulation](libs/Simulation.php) liest über `Transport::viewer()` ausschließlich synthetische Antworten. Standardmäßig liefert [daily.php](tests/fixtures/daily.php) den aktuellen und nächsten Berliner Kalendertag. Mit `ReplayExample` läuft das [Mittagsbeispiel](tests/fixtures/viewer.json) ab 12:00 Uhr mit der verstrichenen Zeit.
- Der instanzlokale Cache `SimulationV1` enthält den Ladezeitpunkt und Beispieldaten oder einen reduzierten Fehler samt Wiederholfrist. Das optionale Feld `day` ist der Unix-Zeitpunkt des ersten Berliner Tagesbeginns. Ein alter Bestand ohne `day` entspricht dem Mittagsbeispiel und wird im Standardmodus automatisch neu aufgebaut. Tages- und Moduswechsel laden die passende Antwort. Erneutes Anwenden im selben Modus erhält den Bezugspunkt. Moduswechsel und `RestartDemo` fordern die Kinder zur Aktualisierung auf. Ein späterer Live-Zugang braucht einen getrennten Cache.
- Der [Konfigurator](Konfigurator/module.php) fragt über `discover` die Marktlokationen ab. Die [Strominstanz](Strom/module.php) fordert über `prices` nur ihre Preisreihe an. Die Identität besteht aus Gateway-Verbindung, `Account` und `Location`. Die Vertrags-ID ist veränderlich. Keine eigene Kontoinstanz. Öffentliche Präfixe sind `OEGW`, `OECFG` und `OEPOWER`. [Variablen und PHP-Aufrufe](Strom/README.md) bleiben schreibgeschützt gegenüber Verbrauchern.
- [Tariffs](libs/Tariffs.php) wählt genau einen aktiven Vertrag, begrenzt die Vorschau auf dessen eindeutigen Zeitraum und verwendet nur Bruttoarbeitspreise. [Prices](libs/Prices.php) sortiert halboffene Unix-Intervalle, entfernt identische Duplikate und verwirft widersprüchliche Reihen. Tagesgrenzen folgen `Europe/Berlin`. Fehlende Preise führen zu Lücken. `DataValid` bezieht sich nur auf das aktuelle Intervall. Der Timer prüft Preisgrenzen, Mitternacht und Vertragswechsel. Ein erneuter Kernelstart löst eine Gültigkeitsprüfung aus.
- [Planner](libs/Planner.php) berechnet pro Aufruf einen Verbraucher mit konstanter Leistung. Zwischen zwei Zeitpunkten, an denen eine Fensterkante eine Preisgrenze passiert, sind die Kosten linear. Deshalb genügen die zulässigen Randpunkte und alle Intervalle mit Start- oder Endgrenze am Fensterrand. Jede überdeckte Sekunde muss bepreist sein. Bei gleichem Preis gewinnt der frühere Beginn. Keine Freigabe, Schaltung oder Speicherung von Verbraucherplänen.

### Preisplanung im Stromformular

Die Formularaktion [Preisplaner](Strom/form.json) verwendet `OEPOWER_ShowPlan` für Ergebnistext und Grafik. `OEPOWER_PreviewPlan` bleibt eine reine Textabfrage. Die Eingaben liegen ausschließlich im Bereich `actions`. Die Vorschau bestimmt den Berliner Starttag aus der Uhrzeit der Gateway-Antwort und der Tagesauswahl. Sie nutzt wie `OEPOWER_Plan` die gespeicherte Marktlokation und `Planner::best`. Bei einem erfolglosen Versuch mit Preisgrenze prüft sie denselben Datenstand zusätzlich ohne Grenze, um fehlende Daten von einem zu niedrigen Limit zu unterscheiden. Der JSON-Vertrag von `OEPOWER_Plan` bleibt erhalten.

[PriceChart](Strom/PriceChart.php) zeichnet je Berliner Tag eine SVG-Stufenkurve mit gemeinsamer Preisskala. Zeitpositionen folgen den tatsächlich verstrichenen Sekunden. Das Gateway kennzeichnet die kurze Demo mit `replay`. Text und Markierung stammen aus derselben Berechnung. Beim Öffnen lädt `ConfigurationFormHelper` die Vorgaben, anschließend aktualisiert `UpdateFormField` die Anzeige bei jeder Berechnung in allen offenen Formularen dieser Instanz. Der Timer ändert keine Formulare. Es gibt keinen zusätzlichen Speicher und keine externen Bildquellen.

Die rote Zeitlinie basiert auf `now` derselben Gateway-Antwort. Den aktuellen Preis bestimmt `Prices::at` wie in der Strominstanz. Fehlt der Preis, bleibt die Linie ohne Punkt sichtbar. Die Grafik zeigt die Berliner Zeitzone an, damit die beiden Herbststunden unterscheidbar bleiben.

[Grafiktests](tests/chart.php) prüfen die eingebetteten SVGs und protokollieren Formularänderungen mit den Stubs. Sie decken unter anderem Tageswechsel, Zeitumstellungen, Lücken, Nullpreise, negative Preise, abgelehnte Pläne und die kurze Demo ab. Die Prüfung in der laufenden Symcon-Konsole steht aus.

[Modultests](tests/modules.php) prüfen Formularvorgaben, Button-Aufruf, Kosten, kleine Werte, ungültige Eingaben, Preisgrenzen, Vertragswechsel, Lücken und abgelaufene Daten mit den SymconStubs. Die [Tagespreistests](tests/daily.php) prüfen zusätzlich beide Kalendertage, den Lauf über Mitternacht, den Tageswechsel, die Modusumschaltung und beide Zeitumstellungen. Die tatsächliche Darstellung des Ergebnisdialogs in der Symcon-Konsole ist offen.

## Quellen und Grenzen

Die [deutsche Preisabfrage](https://octopusenergy.de/wissen/alles-zu-deinem-vertrag/dynamisch-sparen-per-api) beschreibt `unitRateForecast`. Die [Kraken-Referenz](https://developer.oeg-kraken.energy/graphql/reference/unions/unitrateinformation/) unterscheidet [Festpreise](https://developer.oeg-kraken.energy/graphql/reference/objects/simpleproductunitrateinformation/) und [zeitabhängige Preise](https://developer.oeg-kraken.energy/graphql/reference/objects/timeofuseproductunitrateinformation/). Das Beispiel übernimmt den Bruttowert `latestGrossUnitRateCentsPerKwh`. Die verschachtelte Sammelantwort, IDs, Aktivkennzeichen, Unix-Zeitfelder und bereits aufgelösten Tarifstufen sind **synthetische Vereinbarungen**. Sie sind keine geprüfte GraphQL-Abfrage für ein echtes Konto.

Die [Symcon-Referenz für Strompreise](https://github.com/symcon/Strompreis/blob/master/PowerPrice/module.php) dient als Formatvorlage für `MarketData`. Die tatsächliche Annahme durch den Energie Manager ist offen. Für die SDK-Recherche gelten [Dokumentationsindex](https://www.symcon.de/de/llms.txt) und [Funktionsindex](https://www.symcon.de/de/llms/function-index.md).

## Abhängigkeiten und lokale Prüfung

Der Erstbestand in `libs/helper` und die freigegebene Ergänzung um `SVGPreviewHelper` 1.0.0 wurden ohne Fernzugriff mit `combined_consumer_bundle_files` und `readme` aus dem lokalen `main` von Symcon_ModuleHelper 3.30.14 erzeugt. [Manifest](libs/helper/manifest.json) und [Subscription](.helper-sync.json) beschreiben die sechs unveränderten Helper. Ihre Prüfsummen werden getestet. Die automatische Verteilung ist noch nicht zentral freigeschaltet. Der zentrale SymconOAuthHelper bindet einen Vermittlungsdienst ein und ist für eine mögliche direkte Geräteautorisierung nicht eingebunden.

`php tests/prices.php` benötigt nur PHP 8.5. Für `php -d allow_url_fopen=0 tests/run.php` werden zusätzlich die offiziellen SymconStubs benötigt. Die Suche nutzt `SYMCON_STUBS`, dann `tests/stubs`, dann den lokalen Nachbarn `../Symcon_ModuleCI/tests/stubs`. Der Test ersetzt die Uhr ausschließlich im PHP-Namensraum der Bibliothek. Der Stub-Kernel bleibt im Prozess. Kein Konto, Internet oder laufender Server ist erforderlich.

`php tests/validate_structure.php` prüft Metadaten, Formulare, Lokalisierung, Datenfluss und Helper. Für StylePHP die [offiziellen Regeln](.style/README.md) bereitstellen. Dann `php .style/json-check.php` und `php-cs-fixer fix --config=.style/.php-cs-fixer.php --allow-risky=yes --dry-run --using-cache=no` ausführen. Für die PHP-Mindestversion verwendet ModuleCI vorübergehend sein `scripts/style-composer.php`. Die [Tests](.github/workflows/tests.yml) und [Style-Prüfung](.github/workflows/style.yml) verwenden ModuleCI v1.2.0 mit Leserechten und separaten, fest referenzierten Checkouts der offiziellen Werkzeuge. Dies erlaubt eine erste Übergabe ohne gestagte Submodule. Keine JS-Paketprojekte.

## Weiterarbeit

Siehe [Prüfprotokoll](docs/Meilenstein-1.md). Vor jeder Live-Entwicklung Rückmeldung von Octopus auswerten. Zu klären sind Clientregistrierung, Device Code oder PKCE, Refresh Tokens, Scopes, Kontosuche, Rollen für SmartFlex, Limits, Sandbox, Gebühren, Netzentgelte und Nutzungsrechte. Kein Passwortlogin. Spätere Systemtests benötigen einen eigenen Auftrag. Smart Meter, Gas, Abrechnung, SmartFlex, Kacheln und IPSView sind zurückgestellt.
