# Octopus-Energy

Lies zuerst die übergeordneten Regeln in [AGENTS.md](../AGENTS.md), die [Symcon-Basis](../SymconDevelopment/AGENTS.md), die relevanten Standards und [PROJECT_CONTEXT.md](PROJECT_CONTEXT.md). Arbeite auf `dev`. Commit und Push bleiben beim Benutzer.

Für Symcon 9 und PHP 8.5 gelten der [Dokumentationseinstieg](https://www.symcon.de/de/llms.txt) und für Funktionen zuerst der [Funktionsindex](https://www.symcon.de/de/llms/function-index.md).

- Bis zur Rückmeldung von Octopus ausschließlich synthetische Antworten in `tests/fixtures`. Keine realen Zugänge, API-Aufrufe, Geräteaktionen oder Verbraucherfreigaben. Keine Systemzugriffe oder Veröffentlichung im Offline-Meilenstein.
- Gateway, Konfigurator und Strom verwenden die Verbindung, das Konto und die Marktlokation als Identität. Vertragswechsel erhalten die Instanz. Der Preisplaner in `libs` bleibt anbieterunabhängig.
- Zeitgrenzen sind Unix-Sekunden mit exklusivem Ende. Fehlende Preise bleiben unbekannt. Tests setzen die Uhr explizit.
- `libs/helper` wird aus Symcon_ModuleHelper verteilt. Keine lokalen Änderungen. Prüfanleitung und offene Nachweise stehen im Projektkontext.
