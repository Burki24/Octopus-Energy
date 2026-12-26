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

1. Lege ein [Octopus Demo Gateway](Gateway/README.md) an. Die Beispieluhr startet am 15. Januar 2026 um 12:00 Uhr Berliner Zeit.
2. Verbinde den [Octopus Demo Konfigurator](Konfigurator/README.md) mit diesem Gateway. Wähle das Konto `DEMO-A` und die Marktlokation `M1`.
3. Erstelle die [Strominstanz](Strom/README.md). Sie zeigt zunächst 30 ct/kWh und als Folgepreis 12 ct/kWh. Nach 15 Minuten wechselt sie auf 12 und 8 ct/kWh.
4. Mit dem [Preisplaner](Strom/README.md#preisplaner) berechnest du für 30 Minuten bei 2 kW einen Beispielpreis von 0,10 €. Der günstigste Lauf beginnt um 12:15 Uhr.

Die Beispieldaten enden um 13:15 Uhr. Mit **Simulation neu starten** im Gateway setzt du die Uhr für alle zugehörigen Instanzen zurück. Ein Neustart von Symcon setzt die Uhr nicht zurück.

## Lizenz

[PolyForm Noncommercial 1.0.0](LICENSE) gilt für den Projektcode. Die mitgelieferten [Symcon-Helper](libs/helper/README.md) stehen unter der [MIT-Lizenz](libs/helper/LICENSE).

[Änderungen](CHANGELOG.md)

## Spenden

In den Konfigurationsformularen aller drei Module findest du das PayPal-Logo unter **Spenden / Schenkung**.

Mit einer freiwilligen Spende kannst du die Weiterentwicklung von Octopus-Energy unterstützen.

[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](https://www.paypal.me/BurkhardKneiseler)
