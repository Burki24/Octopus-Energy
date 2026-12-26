# Octopus Demo Gateway

Das Gateway stellt allen verbundenen Instanzen dieselben fiktiven Konten und dieselbe Simulationszeit bereit. Voraussetzung ist die vollständige [Bibliothek](../README.md) mit den Beispieldaten. Der Betrieb ist lokal und benötigt keine Zugangsdaten.

Lege das Gateway einmal an und wähle es als übergeordnete Instanz im [Konfigurator](../Konfigurator/README.md). Das Gateway hat keine eigenen Statusvariablen.

Standardmäßig liefert das Gateway vollständige Preise für heute und morgen nach Berliner Zeit. Beim ersten Abruf ab Mitternacht übernimmt es die Preise des bisherigen Folgetags unverändert und ergänzt den neuen Folgetag. Der Timer der Strominstanz stößt diesen Abruf automatisch an. **Simulation neu starten** lädt dieselben Tagespreise für das aktuelle Datum neu.

Aktiviere **Stattdessen Mittagsbeispiel vom 15. Januar 2026 abspielen** (`ReplayExample`, Boolean, Standard `false`) und übernimm die Änderung, um die kurze Demo zu starten. Die Beispieluhr läuft ab 12:00 Uhr mit der verstrichenen Zeit. Um 13:15 Uhr enden die Preise. **Simulation neu starten** setzt sie wieder auf 12:00 Uhr. Erneutes Anwenden und ein Symcon-Neustart erhalten den Startzeitpunkt.

Deaktiviere die Option für die aktuellen Kalendertage. Beim Wechsel aktualisieren sich alle verbundenen Strominstanzen. Öffne den Konfigurator erneut, um die Vertragsliste neu einzulesen.

Bei fehlenden oder ungültigen Beispieldaten, unvollständiger Antwort, simulierter abgelaufener Anmeldung oder einem simulierten Limit zeigt der Instanzstatus die Ursache. Bei wiederholten Fehlern verlängert sich die Wartezeit für das erneute Laden.

## Spenden

Unter **Spenden / Schenkung** im Konfigurationsformular öffnet ein Klick auf das PayPal-Logo die PayPal.Me-Seite des Autors.
