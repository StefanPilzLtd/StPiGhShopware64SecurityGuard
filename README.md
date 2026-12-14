# Shopware 6.4 security plugin – free Security Guard

**[Deutsch: Anleitung für Shopbetreiber](README.de.md)** · [Download ZIP](https://github.com/StefanPilzLtd/StPiGhShopware64SecurityGuard/releases/tag/v0.4.2) · [Install](#install) · [Test results](docs/validation.md) · [Security reports](SECURITY.md)

**StPiGh Shopware 6.4 Security Guard** is a free, open-source security plugin for shops still running Shopware 6.4. It adds checks around selected account changes, order access, payment initiation, file uploads and API requests while you plan an upgrade to a maintained shop platform.

**Version 0.4.2 is a community preview.** It does not close every security gap, clean an already compromised shop or replace Shopware and PHP updates. It is an independent project by Stefan Pilz Ltd., not an official Shopware product.

| Before you install | What to know |
| --- | --- |
| Shopware version | Target range: 6.4.0.0 up to, but not including, 6.5.0.0. Test your exact patch version and extensions. |
| PHP | Minimum declared requirement: 7.4.3, within your core version's supported PHP range. Additional regression checks passed on PHP 8.0.30; details below. |
| Cost | Plugin code is free under the MIT license. Installation help, adaptations and maintenance are separately agreed services. |
| First step | Use a staging copy: a separate test copy of your shop with its own database and sandbox payment settings. |

## What does the plugin help protect?

- **Orders and payments:** checks whether an order belongs to the customer and sales channel before standard payment initiation or document downloads.
- **Administration access:** restricts security-sensitive account, permission and configuration changes to human administrators. Some actions require full administrator rights.
- **Uploads and extension packages:** rejects selected active file types, URL-based media imports and problematic XML/ZIP packages at standard entry points.
- **Shop requests and templates:** rejects selected malformed or sensitive API queries and restricts dangerous template callbacks.

The [technical protection list](#what-it-does) and [coverage matrix](docs/coverage.md) explain exactly which entry points are covered. These measures do not inspect every installed extension or existing file.

## What could change in my shop?

Check these workflows on staging before using the plugin in production:

| Workflow | What needs attention |
| --- | --- |
| ERP notifications, apps and automation | Outgoing standard Shopware webhooks are suppressed until reviewed IDs are configured in `approvedWebhookIds`. Incoming payment notifications are a separate route. |
| Media imports and product images | URL imports and uploads such as SVG/XML are blocked by default. Existing files are not scanned or removed. |
| Integrations and restricted admin accounts | Certain configuration and extension changes now require a human full administrator. Automated writes can be denied. |
| Headless storefronts, search and filters | Clients that explicitly request API aggregations or associations may need adjustments. |
| Guest order links and custom checkout | A missing customer context can require the correct guest link, email and billing postcode. Test payment retries and document downloads too. |

## Install

1. Back up files/database and test on staging. Obtain `StPiGhShopware64SecurityGuard-0.4.2.zip` and `SHA256SUMS` from [Releases](https://github.com/StefanPilzLtd/StPiGhShopware64SecurityGuard/releases). The release upload ZIP differs from GitHub's automatic source archive.
2. Verify the archive:

   ```sh
   sha256sum -c SHA256SUMS
   ```

3. Upload the ZIP through Administration → Extensions → My extensions, then install and activate. The web/PHP user needs the normal Shopware installation permissions.
4. Alternatively extract its `StPiGhShopware64SecurityGuard/` directory into `custom/plugins/` and run, using the shop's usual deployment user:

   ```sh
   php bin/console plugin:refresh
   php bin/console plugin:install --activate StPiGhShopware64SecurityGuard
   php bin/console cache:clear
   php bin/console messenger:stop-workers
   ```

5. **Open the plugin configuration and approve required outgoing webhooks.** Verify recovery hosts and shop workflows before exposing the deployment to traffic. See [configuration](#configuration) for the defaults.

There are no activation-time account changes, migrations, remote update checks or telemetry. No customer data, incident material, domain list or credentials ship with the plugin. Do not combine callback/parser overrides from multiple security plugins without testing their registration order.

Notes for earlier technical plugin names are available in the [technical version notes](docs/case-correction.md).

## Questions from shop owners

### Does it work with PHP 8.0?

The plugin regression suite passed on **PHP 8.0.30 with Shopware 6.4.16.0 and 6.4.20.2** on 13 December 2026: 194 tests and 315 assertions per version, with no failures, errors or skips. A separate local full-shop frontend test used Shopware 6.4.16.0 and PHP 8.0.30. This does not certify every 6.4/PHP combination or change upstream PHP support. See [the recorded environments and limits](docs/validation.md#supplemental-local-checks--2026-12-13).

### Can it affect PayPal or another payment provider?

Yes: the guard checks order ownership before standard payment initiation. The local frontend tests covered customer and guest checkout, payment redirects, cancellation, failure and switching an existing PayPal order to invoice payment. They also exercised **SwagPayPal 6.5.0**, the actual PayPal extension version, with **local simulated API responses and approval**. The real incoming webhook route changed a test transaction from unconfirmed to paid.

**No real PayPal sandbox or live payment was used.** External SDK requests were deliberately blocked and produced expected `Failed to fetch` browser errors. Express Checkout, Smart Payment Buttons, card/3-D-Secure and your own theme and extensions remain untested. Run those scenarios with sandbox credentials on your staging copy before deployment; never place payment credentials in public issues.

### What if the shop has already been hacked?

This plugin does not remove malware, unwanted accounts or stolen credentials. Investigate and clean the affected environment separately, rotate compromised access and plan the necessary platform updates. Installing the guard alone is not evidence that the shop is clean.

### What should I test after activation?

Place a customer order and a guest order, check each payment method and its return path, cancel and retry a payment, open an order document, and test search, media imports and the integrations you actually use. Confirm that required outgoing webhooks are approved. If a workflow fails, use the staging copy to compare behaviour with the guard deactivated; clear the cache and restart long-running workers after a change. Some protections cannot be disabled individually. Have the responsible developer review the cause before deploying.

## Planning a Shopware update? Talk directly to Stefan Pilz.

Still running Shopware 6.4? I help you assess the existing shop, update to a current Shopware version and adapt plugins, themes and integrations. We agree the scope and the shop workflows to test, with ongoing technical maintenance available.

**[Discuss your Shopware update](https://stefanpilz.ltd/en/shopware-freelancer/shopware-update/shopware-6-4-to-6-7)** · **[Contact Stefan](https://stefanpilz.ltd/en/contact-stefan-pilz-php-developer)**

| Stefan Pilz · Stefan Pilz Ltd. | Direct contact |
| --- | --- |
| Email | [post@stefanpilz.ltd](mailto:post@stefanpilz.ltd) |
| Phone | [+49 1590 6787569](tel:+4915906787569) |
| WhatsApp | [+49 1590 6787569](https://wa.me/4915906787569) |
| Telegram | [+357 94 05 64 24](https://t.me/+35794056424) |
| Website | [stefanpilz.ltd](https://stefanpilz.ltd/en/) |

For an initial assessment, tell me your Shopware version, shop URL and what you want to achieve. We agree commercial services and scope for your shop. [All contact options](CONTACT.md).

## Technical details and protection boundaries

Independent, MIT-licensed plugin with **targeted, configurable mitigations for legacy Shopware 6.4**. Community preview: **0.4.2**. Not affiliated with or endorsed by Shopware.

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

## Additional protections in 0.4.1

The new release addresses nine additional advisory areas with a mixture of targeted fixes and deliberately restricted features. Read [coverage](docs/coverage.md) for what is and is not fixed.

- Guest order searches require one exact top-level order-link filter, then the core's guest authentication. Non-equality/nested link filters are rejected.
- Standard payment initiation and document downloads verify persisted live-order ownership and sales channel. A non-owner can access a guest order only with its correct link, email and billing postcode. Document links and order links are separate credentials. The legacy Storefront document path is checked too.
- Store API logout clears the persisted customer identity before core token replacement/reuse, including the legacy retain-session configuration.
- Feature-tag flag strings are quoted during compilation. Template access to sensitive Context methods, sources, containers, repositories and database connections is checked before Shopware's Struct fast path.
- Clone actions, mutating standard extension actions and **all system configuration writes** require a human full administrator; ordinary integrations and restricted roles are denied. Internal system-context PHP remains trusted.
- Uploaded extension packages pass a bounded XML/ZIP preflight before extraction. DTDs, XInclude/schema imports, processing instructions, traversal, multiple roots and symlinks are rejected. This is package-boundary protection, not replacement of every XML loader.
- **Standard webhook deliveries are suppressed until approved IDs are configured**, including existing registrations and queued retries. Approval is checked at delivery and redirects are disabled. Suppression produces a local tagged 204 response and a warning; legacy delivery logs may therefore show success even though nothing was sent. This is an operator review gate, not a complete creator-ACL backport. Nonstandard App Flow Action payloads are suppressed as well.
- A small local script runs first in Administration HTML and removes login credentials from legacy SDK JSON message envelopes before cross-origin transfer. Ordinary API JSON and the live login context stay intact. The response includes the script's exact CSP hash; no external asset build or download is required.

**Upgrade impact:** review webhooks before expecting notifications, automation or app callbacks to run. Guest links without a matching authenticated context now need explicit proof; older document links may otherwise return 403. Some extension XML packages are intentionally incompatible. Custom Twig environments or code that mutates Context objects from templates need integration work. Existing files, keys, users and app permissions are not automatically cleaned up.

## Compatibility

Targets Shopware `>=6.4.0.0 <6.5.0.0`, with PHP `>=7.4.3` subject to **your exact Shopware version's PHP requirements**. A successful plugin test on a newer PHP version is not a recommendation to run that PHP version with an unsupported core.

See [validation](docs/validation.md) for tested versions and what was actually checked. This preview has no certification, independent audit or production compatibility guarantee. Test checkout, payment, search, integrations, templates and media workflows on a staging copy first.

## Configuration

Values live under `StPiGhShopware64SecurityGuard.config.*`. Missing values use these defaults:

| Key | Default | Effect / operational cost |
| --- | --- | --- |
| `blockClientAggregations` | `true` | Reject nonempty client Store API aggregations; headless facets/clients may need adjustment. Parser validation remains active when disabled. |
| `blockClientAssociations` | `true` | Reject nonempty client Store API associations; headless clients may need adjustment. |
| `lockExtensionChanges` | `false` | Opt-in denial of mutating standard extension action routes. Configuration API remains available to unlock. Not an OS/filesystem lock. |
| `blockRemoteMedia` | `true` | Deny URL imports through the standard media upload action, including ordinary remote images. |
| `blockActiveUploads` | `true` | Deny selected active extensions, including SVG/SVGZ/XML/HTML/PHP. Existing media are not scanned or removed. |
| `revokeChangedAdminSessions` | `true` | Delete refresh/recovery tokens for an account whose security fields actually changed through the DAL; access tokens remain valid until expiry. |
| `logClientIp` | `false` | Opt-in client IP in the plugin's blocked-request log; respect your retention/privacy policy and configure trusted proxies correctly. |
| `approvedWebhookIds` | empty | Comma/space/semicolon-separated reviewed 32-hex webhook IDs. Empty suppresses every standard webhook delivery. Review the current destination and event before approval. |
| `allowedHosts` | empty | Comma/space/semicolon-separated exact hosts without scheme or port. Explicit entries replace automatic `APP_URL`/active-channel hosts. No wildcards. Empty trusted set denies admin recovery. |

Always-on rules (parser validation, order/payment/document access, logout, clone/config restrictions, XML preflight, webhook approval, Admin bridge, template object checks, privileged writes, credential read routes, password bounds, recovery hosts and `nosniff`) are intentionally not toggles. If they conflict with a workflow, evaluate the workflow and plugin on staging before deployment.

Blocked-request logs contain a reason and HTTP method, plus an IP only if enabled. This plugin does not log request paths, query strings, cookies, headers or bodies. Other installed components may have separate logging policies.

Restart supervised long-running workers after upgrading so queued jobs use the new guard. `messenger:stop-workers` requests a graceful stop; your process supervisor must start the workers again.

## Development

```sh
python3 bin/test-dependencies.py 6.4.16.0
composer --working-dir=.test-runtime update --no-plugins --no-scripts
python3 bin/build.py
SW64_TEST_VENDOR_AUTOLOAD="$PWD/.test-runtime/vendor/autoload.php" .test-runtime/vendor/bin/phpunit -c phpunit.xml
```

The fixture installs an intentionally old core for isolated regression testing. It must not be used as a live shop or exposed to the Internet. On Composer versions that block vulnerable legacy dependencies, `COMPOSER_NO_SECURITY_BLOCKING=1` may be needed **only for this disposable fixture**. Never disable security checks for a production deployment to install this plugin. The test fixture pins selected Enqueue releases whose historical PHP constraints are too broad.

Full disposable kernel/API tests are documented in [tests-kernel](tests-kernel/README.md). Browser and SDK-shaped message tests are in `tests-js/`; use `npm install --prefix .browser-runtime --no-save --ignore-scripts playwright@1.58.2` and `.browser-runtime/node_modules/.bin/playwright install chromium` for the optional local browser fixture.

`bin/build.py` produces a deterministic upload ZIP and SHA-256 file under `dist/`, from an explicit source allowlist. It excludes dependencies, tests, local files and repository metadata. [Contributions](CONTRIBUTING.md) and regression tests are welcome.

## License

[MIT](LICENSE). [Third-party notices](THIRD_PARTY_NOTICES.md). No warranty. Names and trademarks belong to their respective owners.

## Official-plugin comparison

0.4.1 adapts seven focused controls from the MIT-licensed SwagPlatformSecurity 1.0.39 reference: entity ACL for state-machine actions, a 300-character Unicode product-search bound (arrays rejected), generic unknown-customer recovery success, sales-channel newsletter double opt in, combined cart quantities, sensitive SQL business-event log suppression, and callback protection in the separate SEO Twig environment. Existing records and other configured log sinks remain the operator's responsibility. The [complete comparison](docs/official-plugin-comparison.md) records all reviewed fix classes and remaining gaps. This does not replace the entire official plugin or overwrite Core/server files.
