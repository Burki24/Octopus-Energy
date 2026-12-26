# Octopus-Energy

[![Symcon PHPModul](https://img.shields.io/badge/Symcon-PHPModul-214C79)](https://www.symcon.de/)
[![Symcon 9.0+](https://img.shields.io/badge/Symcon-9.0%2B-214C79)](library.json)
[![License](https://img.shields.io/badge/License-PolyForm%20Noncommercial%201.0.0-555)](LICENSE)
[![Check Style](https://github.com/Burki24/Octopus-Energy/actions/workflows/style.yml/badge.svg?branch=dev)](https://github.com/Burki24/Octopus-Energy/actions/workflows/style.yml?query=branch%3Adev)
[![Tests](https://github.com/Burki24/Octopus-Energy/actions/workflows/tests.yml/badge.svg?branch=dev)](https://github.com/Burki24/Octopus-Energy/actions/workflows/tests.yml?query=branch%3Adev)
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#spenden)

**Offline-Simulation für IP-Symcon 9.0+ mit PHP 8.5.** Mit drei fiktiven Verbrauchsstellen kannst du Strompreise vergleichen und den günstigsten zusammenhängenden Zeitraum für einen Verbraucher berechnen. Es gibt keine Anmeldung, keine Gerätebefehle und keine Schaltfreigabe. Verwende die Beispielwerte nicht zur Steuerung.

## Die Demo ausprobieren

Die Bibliothek ist noch unveröffentlicht. Für eine getrennte Testumgebung wird die komplette lokale Bibliothek einschließlich der Beispieldaten benötigt. Eine Installation über den Module Store ist noch nicht verfügbar.

1. Lege ein [Octopus Demo Gateway](Gateway/README.md) an. Es simuliert zwei vollständige Kalendertage ab heute um 00:00 Uhr Berliner Zeit.
2. Verbinde den [Octopus Demo Konfigurator](Konfigurator/README.md) mit diesem Gateway. Wähle das Konto `DEMO-A` und die Marktlokation `M1`.
3. Erstelle die [Strominstanz](Strom/README.md). Sie zeigt den aktuellen Preis, den Folgepreis und **Morgen vollständig** an.
4. Öffne den [Preisplaner · Simulation](Strom/README.md#preisplaner). Wähle **Heute**, gib **23:00** als Start und **01:00** als Ende ein. Belasse die Laufzeit bei 30 Minuten und die Leistung bei 2 kW. Klicke auf **Günstigstes Zeitfenster finden**.

Das günstigste Fenster liegt zwischen **23:45 Uhr heute und 00:15 Uhr morgen**. Die blauen Kurven zeigen die simulierten Preise beider Tage. Die grüne Markierung beginnt rechts in der heutigen Kurve und setzt sich links in der morgigen fort. Die beiden Viertelstunden kosten 6 und 4 ct/kWh. Bei 1 kWh Verbrauch ergibt das **0,05 €**. Um Mitternacht wird der bisherige Folgetag zu heute und ein neuer Tag kommt hinzu.

Die senkrechte rote Linie zeigt die Uhrzeit des Gateways. Der rote Punkt markiert den aktuellen Preis auf der heutigen Kurve. Die Grafik führt die Uhrzeit jede Minute nach und behält das grün markierte Zeitfenster bei. Du kannst das Konfigurationsfenster direkt schließen. In Symcon läuft kein eigener Minutentimer für die Grafik weiter.

Mit den Formularvorgaben von 12:00 bis 13:15 Uhr ergibt sich weiterhin ein Lauf von 12:15 bis 12:45 Uhr für 0,10 €. Für die ursprüngliche Demo mit Vertragswechsel und ablaufenden Preisen aktiviere im Gateway das **Mittagsbeispiel**.

## Lizenz

[PolyForm Noncommercial 1.0.0](LICENSE) gilt für den Projektcode. Die mitgelieferten [Symcon-Helper](libs/helper/README.md) stehen unter der [MIT-Lizenz](libs/helper/LICENSE).

[Änderungen](CHANGELOG.md)

## Spenden

In den Konfigurationsformularen aller drei Module findest du das PayPal-Logo unter **Spenden / Schenkung**.

Mit einer freiwilligen Spende kannst du die Weiterentwicklung von Octopus-Energy unterstützen.

[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](https://www.paypal.me/BurkhardKneiseler)
