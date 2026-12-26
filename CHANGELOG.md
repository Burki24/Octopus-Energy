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
- Im aufgeklappten Preisplaner aktualisieren sich die rote Zeitlinie, der Preispunkt und der Wert in ct/kWh automatisch zu jeder vollen Minute. Das berechnete Zeitfenster und die Eingaben bleiben erhalten.
