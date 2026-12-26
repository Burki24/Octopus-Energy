# Unveröffentlicht

## Neu

- Die lokale Simulation liefert für drei Verbrauchsstellen vollständige Preise für heute und morgen nach Berliner Zeit. Um Mitternacht kommt ein neuer Folgetag hinzu. Das bisherige Mittagsbeispiel bleibt im Gateway wählbar.
- Der Konfigurator erkennt bestehende Strominstanzen auch nach einem Vertragswechsel.
- Strominstanzen zeigen aktuelle und folgende Preise für Festpreis-, Stufen- und dynamische Tarife. Lücken und abgelaufene Daten sind erkennbar.
- Der Preisplaner berechnet zusammenhängende Laufzeiten, mittlere Preise und Kosten mit optionaler Preisgrenze. Die Simulation schaltet keine Geräte.
- Im Gateway, im Konfigurator und in der Strominstanz öffnet ein Klick auf das PayPal-Logo unter **Spenden / Schenkung** die PayPal.Me-Seite des Autors.
- Der Preisplaner im Stromformular zeigt das günstigste Zeitfenster, Verbrauch, Durchschnittspreis und Kosten ohne eigenes Skript. Er unterscheidet fehlende Preisdaten von einer zu niedrigen Preisgrenze. Die Vorschau ist auch über `OEPOWER_PreviewPlan` verfügbar.
- Der Preisplaner unterstützt den Start heute oder morgen sowie Zeitfenster über Mitternacht. Der Ergebnisdialog zeigt beide Daten mit Uhrzeit und Zeitzone.
- Zwei Tageskurven im Preisplaner zeigen die simulierten Preise und markieren die günstigste Laufzeit mit Farbe, Dreieck und Uhrzeiten. Die Schaltfläche aktualisiert die Grafik über `OEPOWER_ShowPlan`.
- Die rote Zeitlinie und der Preispunkt rücken in der Grafik jede Minute weiter. Beim Schließen des Konfigurationsfensters bleibt kein eigener Minutentimer aktiv. Die Strominstanz aktualisiert die Preise weiterhin an den Tarifgrenzen und um Mitternacht.
