=== MRS AI Kalorien Teller ===
Contributors: mrsdigital
Tags: ai, nutrition, calories, food-analysis
Requires at least: 6.2
Requires PHP: 8.1
Stable tag: 0.11.0
License: GPLv2 or later

Modulare technische Basis für ein KI-gestütztes Kalorien- und Mahlzeitenanalyse-Tool.

== Description ==
Die Basis aus Version 0.1.0 enthält Plugin-Core, Aktivierungslogik, Datenbankgrundlage, Administrationsseite, geschützte Provider-Konfiguration und erste REST-Statusendpunkte. Die eigentliche Bildanalyse, Frontend-Formulare, Provider-API-Aufrufe, Statistikbuchungen und AdSense-Ausgabe sind noch nicht aktiviert.

== Installation ==
1. ZIP über Plugins > Installieren > Plugin hochladen installieren.
2. Plugin aktivieren.
3. MRS AI Kalorien Teller im WordPress-Admin öffnen.
4. Provider- und Limit-Konfiguration vorbereiten.

== External services ==
Der Verbindungstest ruft auf Knopfdruck die Modellliste von Cloudflare (api.cloudflare.com), Google (generativelanguage.googleapis.com) oder Anthropic (api.anthropic.com) ab. Übertragen wird der hinterlegte API-Key, keine Besucherdaten.

== Changelog ==
= 0.11.0 =
* Kalorien als Spanne, Prozentwerte, Zusatzangaben vor der Analyse, konkreter Tipp, sichtbarer Button für Portionen.

= 0.10.0 =
* AdSense-Anzeige (pagead2.googlesyndication.com) unter dem Tool, nur wenn aktiviert. Einwilligung über eine CMP erforderlich.

= 0.9.2 =
* Einheitliche Abstände, Mahlzeiten ohne Icons, Datenschutzlink im Einwilligungstext.

= 0.9.1 =
* Umschaltleiste Scanner, Hochladen, Barcode.

= 0.9.0 =
* Barcode-Suche über Open Food Facts (world.openfoodfacts.org; übertragen werden Barcode, Admin-E-Mail als Kontakt und die Server-IP). Daten unter ODbL.
* Portion oder ganze Packung, faire Einstufung. Enthält ZXing (Apache 2.0).

= 0.8.0 =
* Portionen anpassbar, größere Kalorienanzeige, Nutzungsstatistik in der Übersicht.

= 0.7.0 =
* Neues Design mit Mahlzeitenwahl und Nährwert-Balken.

= 0.6.0 =
* Cloudflare Workers AI (Gemma 4) als erster Anbieter, FreeAI entfernt.

= 0.5.0 =
* Besucher-Frontend per Shortcode [mrs_kalorien_teller] mit Einwilligung und Limits.

= 0.4.1 =
* Fehlermeldungen der Anbieter in der Testanalyse sichtbar.

= 0.4.0 =
* OpenAI entfernt, FreeAI (nur für Tests) ergänzt.

= 0.3.0 =
* Testanalyse im Dashboard. Fotos werden an Google, Cloudflare oder Anthropic gesendet.
* Automatischer Anbieter-Fallback, Nutzungserfassung, Tages- und Kostenlimits.

= 0.2.0 =
* Dashboard mit Tabs; jeder Tab speichert nur seine Felder.
* Prompt-Editor DE/EN mit Versionsverlauf.
* API-Verbindungstest und Modellauswahl.
* Datenschutz, Mahlzeitenverteilung, Kostenlimits.

= 0.1.0 =
* Initiale technische Grundstruktur.
* Admin-Einstellungen für OpenAI, Gemini und Claude vorbereitet.
* API-Key-Speicherung verschlüsselt.
* Datenbanktabellen für Nutzungsstatistik angelegt.
* REST-Status und Admin-Konfigurationsendpunkt ergänzt.
