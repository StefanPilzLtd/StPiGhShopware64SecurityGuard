# Shopware 6.4 Sicherheitsplugin – kostenloser Security Guard

[English](README.md) · **[Plugin-ZIP herunterladen](https://github.com/StefanPilzLtd/StPiGhShopware64SecurityGuard/releases/tag/v0.4.2)** · [Installation](#installation) · [Testergebnisse](docs/validation.md) · [Sicherheitsmeldungen](SECURITY.md)

**StPiGh Shopware 6.4 Security Guard** ist ein kostenloses Open-Source-Sicherheitsplugin für Shops, die noch mit Shopware 6.4 laufen. Es ergänzt Prüfungen bei ausgewählten Kontoänderungen, Bestellzugriffen, Zahlungsstarts, Datei-Uploads und API-Anfragen, während du das Update auf eine gepflegte Shop-Version vorbereitest.

**Version 0.4.2 ist eine Community-Vorabversion.** Sie schließt nicht alle Sicherheitslücken, bereinigt keinen bereits gehackten Shop und ersetzt keine Shopware- oder PHP-Updates. Das Projekt stammt von Stefan Pilz Ltd. und ist kein offizielles Shopware-Produkt.

| Vor der Installation | Das solltest du wissen |
| --- | --- |
| Shopware-Version | Zielbereich: 6.4.0.0 bis vor 6.5.0.0. Deine konkrete Patch-Version und die installierten Erweiterungen müssen gemeinsam getestet werden. |
| PHP | Deklarierte Mindestversion: 7.4.3, innerhalb der PHP-Unterstützung deiner Shopware-Version. Zusätzliche Regressionstests mit PHP 8.0.30 sind bestanden; Einzelheiten unten. |
| Kosten | Der Plugin-Code ist unter MIT-Lizenz kostenlos. Unterstützung bei Installation, Anpassungen und Wartung wird separat vereinbart. |
| Erster Schritt | Auf Staging testen: einer getrennten Testkopie deines Shops mit eigener Datenbank und Sandbox-Einstellungen für Zahlungen. |

## Wobei hilft das Sicherheitsplugin?

- **Bestellungen und Zahlungen:** Vor dem normalen Zahlungsstart oder Dokumentdownload wird geprüft, ob die Bestellung zum Kunden und Verkaufskanal gehört.
- **Zugriffe auf die Administration:** Sicherheitsrelevante Änderungen an Konten, Rechten und Einstellungen werden auf menschliche Administratoren beschränkt. Bestimmte Aktionen benötigen volle Administratorrechte.
- **Dateien und Erweiterungen:** Ausgewählte aktive Dateitypen, Medienimporte per URL und problematische XML-/ZIP-Pakete werden an den Standard-Eingängen abgewiesen.
- **Shop-Anfragen und Templates:** Ausgewählte fehlerhafte oder sensible API-Abfragen und gefährliche Template-Callbacks werden eingeschränkt.

Die [technischen Schutzfunktionen](#schutzfunktionen) und die [Abdeckungsmatrix](docs/coverage.md) beschreiben die genauen Grenzen. Das Plugin untersucht nicht jede installierte Erweiterung oder vorhandene Datei.

## Was kann sich im Shop verändern?

Prüfe diese Abläufe auf der Testkopie, bevor du den Guard produktiv einsetzt:

| Shop-Ablauf | Was zu beachten ist |
| --- | --- |
| Warenwirtschaft, Apps und Automationen | Ausgehende Standard-Shopware-Webhooks sind gesperrt, bis geprüfte IDs in `approvedWebhookIds` freigegeben sind. Eingehende Zahlungsbestätigungen verwenden einen anderen Weg. |
| Medienimporte und Produktbilder | URL-Importe und Uploads etwa von SVG/XML sind standardmäßig gesperrt. Vorhandene Dateien werden weder untersucht noch gelöscht. |
| Schnittstellen und eingeschränkte Admin-Konten | Bestimmte Konfigurations- und Erweiterungsänderungen brauchen einen menschlichen Volladministrator. Automatische Schreibzugriffe können abgewiesen werden. |
| Headless-Shops, Suche und Filter | Eigene Frontends, die zusätzliche API-Auswertungen oder verknüpfte Daten ausdrücklich anfordern, benötigen gegebenenfalls Anpassungen. |
| Gast-Bestelllinks und angepasste Kasse | Ohne passenden Kundenkontext können der korrekte Gastlink, die E-Mail und die Rechnungs-Postleitzahl nötig sein. Auch Zahlungswiederholung und Dokumentdownload testen. |

## Installation

1. Backup erstellen und zunächst auf einer Staging-Kopie testen.
2. `StPiGhShopware64SecurityGuard-0.4.2.zip` und `SHA256SUMS` aus den [Releases](https://github.com/StefanPilzLtd/StPiGhShopware64SecurityGuard/releases) laden. Verwende die angehängte Plugin-ZIP, nicht GitHubs automatisch erzeugtes „Source code“-Archiv; mit `sha256sum -c SHA256SUMS` prüfen.
3. Die Release-ZIP unter Administration → Erweiterungen → Meine Erweiterungen hochladen, installieren und aktivieren. Der PHP-/Webbenutzer braucht die normalen Shopware-Installationsrechte.
4. Alternativ `StPiGhShopware64SecurityGuard/` aus der ZIP nach `custom/plugins/` entpacken und im Shop-Verzeichnis ausführen:

   ```sh
   php bin/console plugin:refresh
   php bin/console plugin:install --activate StPiGhShopware64SecurityGuard
   php bin/console cache:clear
   php bin/console messenger:stop-workers
   ```

5. **Konfiguration öffnen und benötigte ausgehende Webhooks freigeben.** Danach Hosts, Checkout, Zahlung, Suche, Integrationen, Templates sowie Medienabläufe prüfen. Die [Konfiguration](#konfiguration) erklärt die Vorgaben.

Es gibt keine kontobezogenen Aktivierungsaktionen, Migrationen, Telemetrie oder externen Update-Abfragen. Das Paket enthält keine Kunden-, Vorfalls- oder Zugangsdaten. Überschreibungen desselben Parsers bzw. derselben Twig-Filter durch mehrere Plugins müssen gemeinsam getestet werden.

Hinweise für ältere technische Plugin-Namen stehen gesammelt in den [technischen Versionshinweisen](docs/case-correction.md).

## Häufige Fragen von Shopbetreibern

### Läuft das Plugin mit PHP 8.0?

Die Regressionstests des Plugins wurden am 13. Dezember 2026 mit **PHP 8.0.30 sowie Shopware 6.4.16.0 und 6.4.20.2** bestanden: je 194 Tests und 315 Assertions, ohne Fehler oder übersprungene Tests. Ein separater lokaler Frontendtest mit vollständiger Shop-Installation lief unter Shopware 6.4.16.0 und PHP 8.0.30. Das bestätigt nicht jede 6.4-/PHP-Kombination und erweitert nicht die PHP-Unterstützung des Herstellers. Die [Testdokumentation](docs/validation.md#supplemental-local-checks--2026-12-13) nennt Umgebungen und Grenzen.

### Kann das Plugin PayPal oder andere Zahlungen beeinflussen?

Ja: Der Guard prüft vor dem normalen Zahlungsstart die Bestellzugehörigkeit. Im lokalen Frontendtest wurden Kunden- und Gastkäufe, Zahlungsweiterleitung, Abbruch, Fehlerbehandlung und der Wechsel einer bestehenden PayPal-Bestellung auf Rechnung geprüft. Zusätzlich lief die echte PayPal-Erweiterung **SwagPayPal 6.5.0** mit **lokal simulierten API-Antworten und Zahlungsbestätigung**. Die Versionsnummer 6.5.0 gehört zur PayPal-Erweiterung. Die echte eingehende Webhook-Route setzte eine Testzahlung von unbestätigt auf bezahlt.

**Es gab keine echte PayPal-Sandbox-Zahlung und keinen Geldfluss.** Externe SDK-Aufrufe waren bewusst gesperrt und erzeugten erwartete Browserfehler `Failed to fetch`. Express Checkout, Smart Payment Buttons, Kreditkarte/3-D-Secure sowie dein eigenes Theme und weitere Plugins sind damit noch nicht geprüft. Teste diese Varianten mit Sandbox-Zugängen auf der Testkopie. Zugangsdaten gehören nicht in öffentliche Issues.

### Hilft das auch, wenn mein Shop schon gehackt wurde?

Das Plugin entfernt keine Schadsoftware, unerwünschten Konten oder gestohlenen Zugangsdaten. Ein betroffener Shop muss separat untersucht und bereinigt werden; kompromittierte Zugänge müssen ersetzt und die nötigen Plattformupdates geplant werden. Die Installation des Guards allein belegt keine erfolgreiche Bereinigung.

### Was soll ich nach dem Aktivieren prüfen?

Führe eine Kunden- und eine Gastbestellung durch, teste jede verwendete Zahlungsart mit Rückkehr zum Shop, brich eine Zahlung ab und wiederhole sie. Öffne ein Bestelldokument und prüfe Suche, Medienimporte sowie deine tatsächlichen Schnittstellen. Benötigte ausgehende Webhooks müssen freigegeben sein. Scheitert ein Ablauf, vergleiche ihn auf Staging mit deaktiviertem Guard; leere nach Änderungen den Cache und starte lang laufende Worker neu. Einzelne Schutzregeln sind nicht abschaltbar. Lass die Ursache vor der Übernahme in den Live-Shop durch den zuständigen Entwickler prüfen.

## Shopware-Update geplant? Sprich direkt mit Stefan Pilz.

Du betreibst noch Shopware 6.4 und möchtest deinen Shop weiterentwickeln? Ich unterstütze dich bei der Bestandsaufnahme, beim Update auf eine aktuelle Shopware-Version und bei der Anpassung von Plugins, Theme und Schnittstellen. Dazu gehören die Tests der vereinbarten Shop-Abläufe und die laufende technische Betreuung.

**[Shopware-Update anfragen](https://stefanpilz.ltd/shopware-freelancer/shopware-update/shopware-6-4-auf-6-7)** · **[Kontakt aufnehmen](https://stefanpilz.ltd/kontakt-stefan-pilz-php-developer)**

| Stefan Pilz · Stefan Pilz Ltd. | Direkter Kontakt |
| --- | --- |
| E-Mail | [post@stefanpilz.ltd](mailto:post@stefanpilz.ltd) |
| Telefon | [+49 1590 6787569](tel:+4915906787569) |
| WhatsApp | [+49 1590 6787569](https://wa.me/4915906787569) |
| Telegram | [+357 94 05 64 24](https://t.me/+35794056424) |
| Website | [stefanpilz.ltd](https://stefanpilz.ltd) |

Nenne mir für eine erste Einschätzung deine Shopware-Version, die Shop-URL und dein Ziel. Leistungen und Umfang stimmen wir für deinen Shop ab. [Alle Kontaktwege](CONTACT.md).

## Technische Details und Schutzgrenzen

Eigenständiges, allgemeines Sicherheitsplugin unter MIT-Lizenz für Shopware 6.4. **Version 0.4.2 ist eine Community-Vorabversion.** Kein offizielles Shopware-Produkt.

**Das Plugin schließt nicht alle Sicherheitslücken von Shopware 6.4.** Es ergänzt gezielte Schutzmaßnahmen an Standard-Endpunkten, am Aggregationsparser, bei DAL-Schreibvorgängen und in bestimmten Twig-Filtern. Es bereinigt keinen bereits kompromittierten Shop und ersetzt weder Core-, PHP- und Bibliotheksupdates noch den Wechsel auf eine gepflegte Shopware-Version. Es werden keine neu entdeckten Schwachstellen oder vollständig behobenen CVEs beansprucht.

Die [offizielle Dokumentation](https://developer.shopware.com/docs/guides/hosting/installation-updates/security-best-practices/security-plugin.html) führt die Shopware-6.4-Linie des offiziellen Sicherheitsplugins als nicht mehr gepflegt. Auch dieses Community-Projekt ist keine vollständige Sicherheitsversorgung.

## Schutzfunktionen

- Prüfung verschachtelter Client-Aggregationen vor dem Core-Parser: Namen, Feldpfade, Typen, Grenzen und ausgewählte sensible Entitäten.
- Standardmäßig keine vom Client vorgegebenen Store-API-Aggregationen und -Assoziationen. Serverseitig erzeugte Storefront-Kriterien bleiben möglich.
- Sicherheitsrelevante DAL-Schreibvorgänge für Konten, Zugangsschlüssel, Integrationen, Rollen, Erweiterungen, Skripte und Webhooks nur für menschliche Administratoren; normale eigene Profiländerungen bleiben möglich.
- Einschränkung generischer API-Routen für Recovery-Tokens und Benutzer-Zugangsschlüssel.
- Vertrauenswürdige Hosts für die Admin-Passwortwiederherstellung; Passwortgrenze von 4.096 Bytes und 128 KiB für Account-/Authentifizierungsanfragen.
- Nur Closures als Callbacks in Twig `map`, `filter`, `reduce` und `sort`; normale Twig-Pfeilfunktionen funktionieren weiter.
- Optionale Sperre von Erweiterungsaktionen, standardmäßig gesperrte URL-Medienimporte und aktive Dateiendungen wie SVG/XML/HTML/PHP, dazu `nosniff`.
- Widerruf von Refresh- und Recovery-Tokens bei tatsächlich geänderten Admin-Sicherheitsfeldern. Bereits ausgestellte Access-Tokens behalten ihre normale Laufzeit.

Die [englische Abdeckungsmatrix](docs/coverage.md) beschreibt die Grenzen und verweist auf öffentliche Herstellerhinweise. Ein Standard-Endpunkt-Filter schützt keine beliebigen eigenen Controller, direkten SQL-Zugriffe oder bereits hochgeladenen Dateien.

## Zusätzlicher Schutz in 0.4.1

Die neun ergänzten Bereiche enthalten gezielte Korrekturen und bewusst eingeschränkte Funktionen. Die [Abdeckungsmatrix](docs/coverage.md) unterscheidet beides.

- Exakte Gast-Bestellfilter statt unsicherer Teiltreffer oder verschachtelter Linkfilter.
- Besitzer- und Verkaufskanalprüfung vor Zahlungen und Dokumentdownloads, auch im alten Storefront-Dokumentpfad. Nicht angemeldete Gäste brauchen den passenden Link, die E-Mail und die Rechnungs-Postleitzahl. Dokument- und Bestelllinks sind verschiedene Nachweise.
- Beim Store-API-Logout wird die gespeicherte Kundenidentität vor der weiteren Tokenbehandlung entfernt.
- Sichere Kompilierung des Feature-Tags und geprüfter Zugriff auf sensible Template-Objekte vor Shopwares Struct-Schnellzugriff.
- Klonaktionen, schreibende Standard-Erweiterungsaktionen und **alle Systemkonfigurationsänderungen** nur für menschliche Volladministratoren. Integrationen und eingeschränkte Rollen dürfen diese Funktionen nicht mehr schreiben.
- XML-/ZIP-Prüfung vor dem Entpacken hochgeladener Erweiterungen; problematische XML-Konstrukte, Pfadwechsel, mehrere Paketwurzeln und Symlinks werden abgelehnt.
- **Webhook-Auslieferungen sind zunächst gesperrt**, einschließlich bestehender und wartender Aufträge. Erst geprüfte IDs in `approvedWebhookIds` erlauben die jeweilige aktuelle Ziel-/Ereigniskombination. Keine Weiterleitungen. Unterdrückte Auslieferungen erzeugen eine lokale markierte 204-Antwort und eine Warnung; alte Shopware-Protokolle können deshalb trotzdem „erfolgreich“ anzeigen. Das ist eine Freigabesperre, kein vollständiger ACL-Backport. Nichtstandardisierte App-Flow-Action-Payloads bleiben gesperrt.
- Ein lokales Skript entfernt Admin-Anmeldetokens aus SDK-Nachrichten vor der Übertragung an andere Origins. Es läuft vor dem Admin-Code, mit passendem CSP-Hash und ohne externen Download oder Asset-Build.

**Vor dem Upgrade beachten:** Webhooks, Benachrichtigungen und App-Automationen benötigen eine Prüfung/Freigabe. Alte Gast-Dokumentlinks ohne angemeldeten Kontext oder zusätzliche Nachweise können 403 liefern. Bestimmte Erweiterungs-XML-Dateien werden bewusst abgewiesen. Eigene Twig-Umgebungen und Templates, die den Context verändern, brauchen eine Integration. Bestehende Konten, Dateien und Zugangsschlüssel werden nicht automatisch bereinigt.

## Konfiguration

Alle Schlüssel beginnen mit `StPiGhShopware64SecurityGuard.config.`. Die vollständige Tabelle steht in der [englischen Anleitung](README.md#configuration).

| Einstellung | Vorgabe | Auswirkung |
| --- | --- | --- |
| `blockClientAggregations` | an | Client-Aggregationen der Store API sperren; Headless-Filter gegebenenfalls anpassen. |
| `blockClientAssociations` | an | Client-Assoziationen der Store API sperren; Headless-Clients gegebenenfalls anpassen. |
| `lockExtensionChanges` | aus | Bei Bedarf schreibende Erweiterungsaktionen sperren. Konfiguration bleibt zum Entsperren erreichbar. |
| `blockRemoteMedia` | an | URL-Importe über den Standard-Medienupload sperren. |
| `blockActiveUploads` | an | Aktive Endungen einschließlich SVG/XML sperren; vorhandene Dateien bleiben unverändert. |
| `revokeChangedAdminSessions` | an | Refresh-/Recovery-Tokens betroffener Konten bei Änderungen von Passwort, E-Mail, Aktivstatus oder Adminrechten widerrufen. |
| `logClientIp` | aus | Optional IP bei gesperrten Anfragen protokollieren; Aufbewahrung und Proxy-Konfiguration beachten. |
| `approvedWebhookIds` | leer | Geprüfte Webhook-IDs (32 Hex-Zeichen), kommagetrennt. Leer unterdrückt sämtliche Standard-Webhook-Auslieferungen. |
| `allowedHosts` | leer | Automatisch Hosts aus `APP_URL` und aktiven Verkaufskanälen; eigene Hostliste ersetzt diese Vorgabe. Ohne Protokoll/Port, keine Wildcards. |

Fehlen alle vertrauenswürdigen Hosts, wird die Admin-Passwortwiederherstellung abgelehnt. Immer aktive Regeln lassen sich nicht einzeln abschalten. Die Plugin-Protokollierung enthält nur Grund und HTTP-Methode, optional die IP; keine Pfade, Anfrageinhalte oder Tokens.

Zielbereich ist Shopware `>=6.4.0.0 <6.5.0.0` und PHP `>=7.4.3`, jeweils innerhalb der PHP-Unterstützung deiner konkreten Shopware-Version. Die [Testdokumentation](docs/validation.md) trennt lokale Prüfungen von Produktivbetrieb und externer Abnahme.

Nach einem Upgrade müssen lang laufende Worker neu starten, damit auch wartende Aufträge den neuen Schutz verwenden. `messenger:stop-workers` fordert ein geordnetes Ende an; der Prozessmanager muss die Worker wieder starten.

## Mitarbeit und Lizenz

Tests und Build-Anleitung stehen im [englischen README](README.md#development). Beiträge sind willkommen. Vertrauliche Sicherheitsmeldungen bitte über [SECURITY.md](SECURITY.md), keine Shop-Zugangsdaten oder Dumps in öffentliche Issues.

[MIT-Lizenz](LICENSE), [Hersteller-Lizenzhinweise](THIRD_PARTY_NOTICES.md), ohne Gewährleistung. Keine Zertifizierung oder unabhängige Sicherheitsabnahme.

## Ergänzungen aus dem Vergleich mit dem offiziellen Plugin

0.4.1 übernimmt gezielt Prüfungen aus dem als MIT lizenzierten SwagPlatformSecurity 1.0.39: Statusaktionen benötigen das passende Entity-Lese-/Schreibrecht, Produktsuchen werden auf 300 Unicode-Zeichen begrenzt (Array-Eingaben abgelehnt), unbekannte Kunden erhalten beim Passwort-Zurücksetzen eine generische Erfolgsmeldung, Newsletter-Anmeldungen beachten die Double-Opt-in-Einstellung des Verkaufskanals, und Mengen desselben Produkts werden über unterschiedliche/verschachtelte Warenkorbpositionen addiert. PHP-Callback-Namen werden auch in der separaten SEO-Twig-Umgebung abgewiesen. Der Standard-SQL-Loghandler speichert keine Business-Event-Daten mehr; andere Logziele und vorhandene Einträge bleiben separat zu prüfen.

Der [vollständige Vergleich](docs/official-plugin-comparison.md) benennt übernommene Prüfungen, bereits vorhandene Schutzmaßnahmen und verbleibende Lücken. Das offizielle Plugin wird nicht vollständig ersetzt. Es werden weder Core-Dateien noch `.htaccess`-Dateien überschrieben.
