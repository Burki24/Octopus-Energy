# Octopus Demo Konfigurator

Verbinde die Instanz mit dem [Demo-Gateway](../Gateway/README.md). Öffne das Formular und wähle eine Zeile anhand von **Konto und Marktlokation** aus. Der angezeigte Standort „Demo Haus“ ist absichtlich mehrfach vorhanden.

| Konto | Marktlokation | Heute und morgen | Mittagsbeispiel im Gateway |
| --- | --- | --- | --- |
| DEMO-A | M1 | Viertelstundenpreise mit günstigem Lauf über Mitternacht | Fünf Viertelstunden von 12:00 bis 13:15 Uhr |
| DEMO-A | M2 | 28,75 ct/kWh von 06:00 bis 22:00 Uhr, sonst 18 ct/kWh | Festpreis bis 12:30 Uhr, danach zwei Tarifstufen |
| DEMO-B | M1 | Festpreis von 33 ct/kWh | Festpreis von 33 ct/kWh |

Über **Erstellen** übernimmt die [Strominstanz](../Strom/README.md) die beiden Kennungen. Beim erneuten Öffnen ordnet der Konfigurator vorhandene Instanzen nur innerhalb des gewählten Gateways zu. Ein anderer Vertrag an derselben Marktlokation erfordert keine neue Instanz.

Bei uneindeutigen oder abgelaufenen Verträgen zeigt die Liste den Grund und bietet keine Neuanlage an. Der Konfigurator hat keine eigenen Einstellungen oder Variablen.

## Spenden

Unter **Spenden / Schenkung** im Konfigurationsformular öffnet ein Klick auf das PayPal-Logo die PayPal.Me-Seite des Autors.
