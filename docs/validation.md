# Validation — 0.4.2

All results below use isolated synthetic fixtures, never a production shop. Passing them does not establish complete CVE coverage, third-party compatibility or production approval.

## Local regression matrix — 2026-12-12

| Core | PHP | Tests | Assertions | Intentional skips |
| --- | --- | --- | --- | --- |
| 6.4.0.0 | 7.4.33 | 194 | 312 | 2 |
| 6.4.16.0 | 7.4.33 | 194 | 315 | 0 |
| 6.4.20.2 | 7.4.33 | 194 | 315 | 0 |
| 6.4.16.0 | 8.3.25 | 194 | 315 | 0 |

There were no failures or errors. The two early-6.4 skips concern the absent feature tag and absent core rate-limiter service; neither can be exercised on that core. Boundary versions use separately resolved dependency projects. See [machine-readable matrix](validation-matrix.json).

The suite covers malformed and valid aggregation input; nested identifiers; real core JSON event ordering; request/media restrictions; exact guest order filters; persisted ownership decisions; conflicting payment IDs; customer logout identity invalidation; template Context aliases/methods/sources; feature-tag string compilation; original and combined CSP policies; restricted clone/config/extension actions; XML DTD/parameter entities/XInclude without external reads; unsafe ZIP paths/roots; pre-extraction rejection preserving an existing installation; reviewed webhook delivery, redirects and nonseekable request bodies. The actual core `PluginExtractor` plus the new preflight installs and replaces the exact built upload archive.

All 53 PHP files (source, unit tests and kernel scripts) passed PHP 7.4 syntax validation. System-config XML validates against tested core schemas; service XML validates against Symfony's schema. The upload archive is deterministic within the tested build environment and produced byte-identical hashes on repeated builds.

## Actual kernel/API checks

The [sanitized check record](validation-kernel.json) records 54 passed local full-platform checks, including loading the actual extracted upload package. It uses a fresh isolated Shopware 6.4.16.0 base on PHP 8.3.25 with this plugin as its only additional active plugin. Synthetic customers/guest orders, document metadata, restricted/full-admin OAuth users, product cloning, configuration writes and the local offline invoice payment handler are exercised. Foreign actions are rejected while owner/verified-guest operations work. An old context token cannot access customer data after actual Store API logout.

Both the real synchronous webhook dispatcher and real queued-message handler are wired to the guard and exercised against an owned local receiver: missing approval, approval, then revocation. No event body is retained by the receiver. The fixture deliberately forces the synchronous branch and separately invokes the actual queue handler. Only named check results are published.

The public [disposable kernel harness](../tests-kernel/README.md) and GitHub workflow create a fresh database/platform, install the exact newly built upload ZIP, and run these cases. Fixture service aliases exist only in the disposable project's configuration. No test aliases or dependencies ship in the ZIP.

## Browser/JavaScript checks

The Node regression checks SDK-envelope filtering, nested credential keys, preservation of ordinary API JSON/live login objects, custom replacer behavior and idempotent installation. A local Chromium test reproduces credential disclosure in an unguarded comparison page, then verifies removal on the guarded page across two real local origins, preservation of normal product data/login context, and execution under an exact strict CSP hash. The published legacy SDK 2.x message/EntityCollection layout is reproduced; this fixture does not boot the entire Administration or a third-party App.

The hosted workflow contains five core/PHP regression jobs, a Chromium bridge/CSP job and a fresh full-platform kernel job. Consult the run for the specific commit for hosted outcomes. PHP 8.3 is an extra plugin regression environment, not evidence that upstream supports that PHP/core combination.

## Remaining limits

No live payment provider, real customer data, production deployment, complete browser checkout or independent penetration test was used. Full end-to-end testing on every 6.4 patch release, every guest-document UX and every third-party extension remains outstanding. Test dependencies are intentionally old and may carry known vulnerabilities; fixture projects must never be exposed as live shops. See [coverage and operational restrictions](coverage.md).

## 0.4.1 reference-adaptation checks

Additional cases cover unknown-customer recovery response shape without swallowing validation exceptions; channel-specific newsletter double opt in while preserving unsubscribe/confirmation; exact entity/operation state ACL; bounded Unicode search and nested/parameter-shadow input; quantities split across nested/distinct positions, exact boundaries and unlimited quantities; suppression of business-event SQL logs while preserving ordinary logs; and injection into the actual separate SEO factory environment while retaining handler constructor options.

The full-platform harness also exercises real OAuth state-action authorization, actual recovery/newsletter endpoints with persisted newsletter status, the real SEO environment, SQL handler and registered cart validator chain, plus accepted Unicode and rejected nested product search. These are isolated synthetic tests, not evidence that every official patch or production integration works.

## 0.4.1 identity handover

Identity regressions verify that the old and new bundles cannot build together, old configuration is read only as a fallback, and new false/empty settings override legacy values. New empty/null/malformed webhook configuration never revives a legacy approval. The kernel harness also checks persisted legacy settings and actual transport handover/revocation. See [renaming instructions](renaming.md).

## 0.4.1 case correction

Additional cases verify uppercase-identity fallback precedence and exact-key webhook lookup despite case-insensitive database collation. The kernel fixture exercises canonical revocation in the presence of a conflicting uppercase approval and fallback after the canonical row is removed. See the [case-only handover](case-correction.md).

The local case-only lifecycle test started from the real 0.4.0 ZIP, deactivated/uninstalled it with data retention, removed the missing registration, then installed/activated the canonical 0.4.1 identity. Previous text configuration remained readable and the documented boolean review/copy was verified. Both case variants were never present together under the plugin directory.

---

**Stefan Pilz · Stefan Pilz Ltd.** — Shopware updates, plugin adaptations and maintenance: [post@stefanpilz.ltd](mailto:post@stefanpilz.ltd) · [WhatsApp +49 1590 6787569](https://wa.me/4915906787569) · [stefanpilz.ltd](https://stefanpilz.ltd) · [Contact](../CONTACT.md).

## 0.4.2 provider contact presentation

The provider contact card uses a native Shopware `sw-text-preview` component with fixed, bundled HTML. No shop/configuration input or remote HTML is interpolated into it. Contact links lead to the verified public business email, telephone, WhatsApp, Telegram, website and update-service page. Manufacturer/support metadata and both READMEs expose the same contact channels.

An isolated Chromium rendering uses the actual 6.4.16 `sw-card`, `sw-form-field-renderer` and `sw-text-preview` source, native styles/fonts, and a synthetic shell. This is **not a full Administration boot**. Full-page and detail captures were inspected at 1920×1080, 1440×900, 1024×768 and 390×844; all contact actions remain visible, keyboard focus reaches the update link first, and no horizontal overflow or script errors were observed. Spacing and link/button contrast were corrected and checked again (6.55:1 against white). This does not claim whole-Administration accessibility compliance.

The full-platform harness checks that the actual authenticated configuration-schema API returns the contact card first and retains all nine security settings below it. No contact form or message was submitted during validation.
