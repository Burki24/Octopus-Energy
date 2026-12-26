# Octopus Demo Gateway

Das Gateway stellt allen verbundenen Instanzen dieselben fiktiven Konten und dieselbe Simulationszeit bereit. Voraussetzung ist die vollständige [Bibliothek](../README.md) mit den Beispieldaten. Der Betrieb ist lokal und benötigt keine Zugangsdaten.

Lege das Gateway einmal an und wähle es als übergeordnete Instanz im [Konfigurator](../Konfigurator/README.md). Es hat keine einstellbaren Eigenschaften oder Statusvariablen. Der Simulationsbeginn bleibt beim erneuten Anwenden der Konfiguration erhalten.

**Simulation neu starten** lädt die Beispiele neu und setzt die Beispieluhr für die Verbindung auf 12:00 Uhr zurück. Die Strominstanzen aktualisieren sich anschließend. Öffne den Konfigurator erneut, um die Vertragsliste neu einzulesen.

Bei fehlenden oder ungültigen Beispieldaten, unvollständiger Antwort, simulierter abgelaufener Anmeldung oder einem simulierten Limit zeigt der Instanzstatus die Ursache. Bei wiederholten Fehlern verlängert sich die Wartezeit für das erneute Laden.

## Spenden

Unter **Spenden / Schenkung** im Konfigurationsformular öffnet ein Klick auf das PayPal-Logo die PayPal.Me-Seite des Autors.
