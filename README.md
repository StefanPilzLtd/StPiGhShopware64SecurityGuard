# Shopware 6.4 Security Guard

[Deutsch](README.de.md) · [Coverage and limits](docs/coverage.md) · [Security reports](SECURITY.md)

Independent, MIT-licensed plugin with **targeted, configurable mitigations for legacy Shopware 6.4**. Initial community preview: **0.1.0**. Not affiliated with or endorsed by Shopware.

**This does not make Shopware 6.4 fully secure.** It does not backport all upstream fixes, repair compromised shops, patch PHP/dependencies, or replace an upgrade. No new vulnerability discovery or complete CVE remediation is claimed. Use a maintained Shopware/PHP stack as the long-term solution.

Shopware's [official security-plugin documentation](https://developer.shopware.com/docs/guides/hosting/installation-updates/security-best-practices/security-plugin.html) lists its 6.4 plugin line as unmaintained and explains the limits of plugin-based fixes. This project is an additional community mitigation, not an official successor or a support commitment.

## What it does

- Validates nested request aggregation identifiers, fields, types and bounds before the core parser runs; denies selected sensitive entity aggregations.
- Blocks client-supplied Store API aggregations and associations by default. Server-generated storefront criteria still work.
- Requires a human administrator for writes to security-sensitive users, credentials, integrations, roles, extensions, scripts and webhooks, including DAL writes through sync. Non-admin users retain ordinary updates to their own profile.
- Blocks generic recovery-token entity routes and restricts user access-key routes to human administrators.
- Restricts admin password-recovery hosts to explicit configuration, or `APP_URL` plus active sales-channel domains. Incoming Host/Forwarded headers never populate this allowlist.
- Limits password strings to 4,096 bytes and account/auth request bodies to 128 KiB.
- Allows only closures in Twig `map`, `filter`, `reduce` and comparator `sort` callbacks. Normal Twig arrow functions remain available.
- Optionally locks extension action routes; blocks URL-based media imports and selected active upload extensions by default; adds `X-Content-Type-Options: nosniff`.
- Revokes admin refresh/recovery tokens when persisted password, email, active or admin fields actually change. Already issued access tokens retain their normal expiry.

Read [the exact boundaries](docs/coverage.md) before relying on any of these measures. Custom controllers, direct SQL, custom importers and programmatically built DAL criteria can bypass protections at the standard request/parser boundaries.

## Compatibility

Targets Shopware `>=6.4.0.0 <6.5.0.0`, with PHP `>=7.4.3` subject to **your exact Shopware version's PHP requirements**. A successful plugin test on a newer PHP version is not a recommendation to run that PHP version with an unsupported core.

See [validation](docs/validation.md) for tested versions and what was actually checked. This preview has no certification, independent audit or production compatibility guarantee. Test checkout, payment, search, integrations, templates and media workflows on a staging copy first.

## Install

1. Back up files/database and test on staging. Obtain `Sw64SecurityGuard-0.1.0.zip` and `SHA256SUMS` from [Releases](https://github.com/StefanPilzLtd/shopware64-security-guard/releases). The release upload ZIP differs from GitHub's automatic source archive.
2. Verify the archive:

   ```sh
   sha256sum -c SHA256SUMS
   ```

3. Upload the ZIP through Administration → Extensions → My extensions, then install and activate. The web/PHP user needs the normal Shopware installation permissions.
4. Alternatively extract its `Sw64SecurityGuard/` directory into `custom/plugins/` and run, using the shop's usual deployment user:

   ```sh
   php bin/console plugin:refresh
   php bin/console plugin:install --activate Sw64SecurityGuard
   php bin/console cache:clear
   ```

5. Open the plugin configuration. Verify the recovery hosts and application workflows before exposing the deployment to traffic.

There are no activation-time account changes, migrations, remote update checks or telemetry. No customer data, incident material, domain list or credentials ship with the plugin. Do not combine callback/parser overrides from multiple security plugins without testing their registration order.

## Configuration

Values live under `Sw64SecurityGuard.config.*`. Missing values use these defaults:

| Key | Default | Effect / operational cost |
| --- | --- | --- |
| `blockClientAggregations` | `true` | Reject nonempty client Store API aggregations; headless facets/clients may need adjustment. Parser validation remains active when disabled. |
| `blockClientAssociations` | `true` | Reject nonempty client Store API associations; headless clients may need adjustment. |
| `lockExtensionChanges` | `false` | Opt-in denial of mutating standard extension action routes. Configuration API remains available to unlock. Not an OS/filesystem lock. |
| `blockRemoteMedia` | `true` | Deny URL imports through the standard media upload action, including ordinary remote images. |
| `blockActiveUploads` | `true` | Deny selected active extensions, including SVG/SVGZ/XML/HTML/PHP. Existing media are not scanned or removed. |
| `revokeChangedAdminSessions` | `true` | Delete refresh/recovery tokens for an account whose security fields actually changed through the DAL; access tokens remain valid until expiry. |
| `logClientIp` | `false` | Opt-in client IP in the plugin's blocked-request log; respect your retention/privacy policy and configure trusted proxies correctly. |
| `allowedHosts` | empty | Comma/space/semicolon-separated exact hosts without scheme or port. Explicit entries replace automatic `APP_URL`/active-channel hosts. No wildcards. Empty trusted set denies admin recovery. |

Always-on rules (parser validation, privileged writes, credential read routes, password bounds, Twig callbacks, recovery hosts and `nosniff`) are intentionally not toggles. If they conflict with a workflow, evaluate the workflow and plugin on staging before deployment.

Blocked-request logs contain a reason and HTTP method, plus an IP only if enabled. This plugin does not log request paths, query strings, cookies, headers or bodies. Other installed components may have separate logging policies.

## Development

```sh
python3 bin/test-dependencies.py 6.4.16.0
composer --working-dir=.test-runtime update --no-plugins --no-scripts
python3 bin/build.py
SW64_TEST_VENDOR_AUTOLOAD="$PWD/.test-runtime/vendor/autoload.php" .test-runtime/vendor/bin/phpunit -c phpunit.xml
```

The fixture installs an intentionally old core for isolated regression testing. It must not be used as a live shop or exposed to the Internet. On Composer versions that block vulnerable legacy dependencies, `COMPOSER_NO_SECURITY_BLOCKING=1` may be needed **only for this disposable fixture**. Never disable security checks for a production deployment to install this plugin. The test fixture pins selected Enqueue releases whose historical PHP constraints are too broad.

`bin/build.py` produces a deterministic upload ZIP and SHA-256 file under `dist/`, from an explicit source allowlist. It excludes dependencies, tests, local files and repository metadata. [Contributions](CONTRIBUTING.md) and regression tests are welcome.

## License

[MIT](LICENSE). No warranty. Names and trademarks belong to their respective owners.
