# Shopware 6.4 Security Guard

[English](README.md) · [Abdeckung und Grenzen](docs/coverage.md) · [Sicherheitsmeldungen](SECURITY.md)

Eigenständiges, allgemeines Sicherheitsplugin unter MIT-Lizenz für Shopware 6.4. **Version 0.1.0 ist eine erste Community-Vorabversion.** Kein offizielles Shopware-Produkt.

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

## Installation

1. Backup erstellen und zunächst auf einer Staging-Kopie testen.
2. `Sw64SecurityGuard-0.1.0.zip` und `SHA256SUMS` aus den [Releases](https://github.com/StefanPilzLtd/shopware64-security-guard/releases) laden; mit `sha256sum -c SHA256SUMS` prüfen.
3. Die Release-ZIP unter Administration → Erweiterungen → Meine Erweiterungen hochladen, installieren und aktivieren. Der PHP-/Webbenutzer braucht die normalen Shopware-Installationsrechte.
4. Alternativ `Sw64SecurityGuard/` aus der ZIP nach `custom/plugins/` entpacken und im Shop-Verzeichnis ausführen:

   ```sh
   php bin/console plugin:refresh
   php bin/console plugin:install --activate Sw64SecurityGuard
   php bin/console cache:clear
   ```

5. Konfiguration öffnen und Hosts, Checkout, Zahlung, Suche, Integrationen, Templates sowie Medienabläufe prüfen.

Es gibt keine kontobezogenen Aktivierungsaktionen, Migrationen, Telemetrie oder externen Update-Abfragen. Das Paket enthält keine Kunden-, Vorfalls- oder Zugangsdaten. Überschreibungen desselben Parsers bzw. derselben Twig-Filter durch mehrere Plugins müssen gemeinsam getestet werden.

## Konfiguration

Alle Schlüssel beginnen mit `Sw64SecurityGuard.config.`. Die vollständige Tabelle steht in der [englischen Anleitung](README.md#configuration).

| Einstellung | Vorgabe | Auswirkung |
| --- | --- | --- |
| `blockClientAggregations` | an | Client-Aggregationen der Store API sperren; Headless-Filter gegebenenfalls anpassen. |
| `blockClientAssociations` | an | Client-Assoziationen der Store API sperren; Headless-Clients gegebenenfalls anpassen. |
| `lockExtensionChanges` | aus | Bei Bedarf schreibende Erweiterungsaktionen sperren. Konfiguration bleibt zum Entsperren erreichbar. |
| `blockRemoteMedia` | an | URL-Importe über den Standard-Medienupload sperren. |
| `blockActiveUploads` | an | Aktive Endungen einschließlich SVG/XML sperren; vorhandene Dateien bleiben unverändert. |
| `revokeChangedAdminSessions` | an | Refresh-/Recovery-Tokens betroffener Konten bei Änderungen von Passwort, E-Mail, Aktivstatus oder Adminrechten widerrufen. |
| `logClientIp` | aus | Optional IP bei gesperrten Anfragen protokollieren; Aufbewahrung und Proxy-Konfiguration beachten. |
| `allowedHosts` | leer | Automatisch Hosts aus `APP_URL` und aktiven Verkaufskanälen; eigene Hostliste ersetzt diese Vorgabe. Ohne Protokoll/Port, keine Wildcards. |

Fehlen alle vertrauenswürdigen Hosts, wird die Admin-Passwortwiederherstellung abgelehnt. Immer aktive Regeln lassen sich nicht einzeln abschalten. Die Plugin-Protokollierung enthält nur Grund und HTTP-Methode, optional die IP; keine Pfade, Anfrageinhalte oder Tokens.

Zielbereich ist Shopware `>=6.4.0.0 <6.5.0.0` und PHP `>=7.4.3`, jeweils innerhalb der PHP-Unterstützung deiner konkreten Shopware-Version. Die [Testdokumentation](docs/validation.md) trennt lokale Prüfungen von Produktivbetrieb und externer Abnahme.

## Mitarbeit und Lizenz

Tests und Build-Anleitung stehen im [englischen README](README.md#development). Beiträge sind willkommen. Vertrauliche Sicherheitsmeldungen bitte über [SECURITY.md](SECURITY.md), keine Shop-Zugangsdaten oder Dumps in öffentliche Issues.

[MIT-Lizenz](LICENSE), ohne Gewährleistung. Keine Zertifizierung oder unabhängige Sicherheitsabnahme.
