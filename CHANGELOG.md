# Changelog

## 0.4.2 — 2026-12-12

- Add Stefan Pilz Ltd. contact and Shopware-update service information at the top of both READMEs and in the plugin configuration.
- Add public business contact/manufacturer/support metadata, a bundled contact page and contact links in supporting documentation.
- Keep technical version-handover notes available without leading the main README with them.

## 0.4.1 — 2026-12-12

- Correct the requested prefix casing to `StPiGh` in the technical identity, PHP namespace, ZIP root, repository and labels. The lowercase Composer package is unchanged.
- Preserve read-only configuration fallback from both the 0.4.0 `STPiGhShopware64SecurityGuard` identity and the older `Sw64SecurityGuard` identity.
- Match webhook configuration keys by exact bytes so an explicit new revocation cannot be bypassed through case-insensitive database collation.
- Document the offline case-only handover; do not keep both case variants in the plugin directory.

## 0.4.0 — 2026-12-11

- Rename the technical identity to `STPiGhShopware64SecurityGuard`, PHP namespace to `STPiGh\Shopware64SecurityGuard`, and Composer package to `stpi/stpigh-shopware64-security-guard`.
- Rename repository, upload ZIP root, service identifiers and current configuration prefix consistently.
- Read old `Sw64SecurityGuard.config.*` values only when the corresponding new setting is absent. Explicit new webhook revocation never falls back to old approval.
- Reject simultaneous active old/new bundles and document the maintenance-mode handover/rollback. No automatic account/configuration changes.

This is a new Shopware identity rather than an in-place update of the old entry. Previous release assets remain unchanged.

## 0.3.0 — 2026-12-11

Seven focused additions following review of the MIT-licensed SwagPlatformSecurity 1.0.39 reference package:

- Require entity read/update privileges on standard state-machine actions while preserving authorized roles.
- Bound product-search terms to 300 Unicode characters; reject array input and normalize conflicting request sources without logging terms.
- Return generic recovery success for unknown customers while preserving core validation and rate limiting.
- Enforce newsletter double opt in using inherited sales-channel configuration.
- Aggregate quantities across distinct/nested cart positions of the same product; retain trusted stock-validation bypass behavior and unlimited maxima.
- Suppress sensitive business-event records in the standard SQL log handler while retaining operational logs.
- Apply closure-only callback and object restrictions to the real factory-created SEO Twig environment.
- Document all 38 supplied fix classes, provenance, adaptations and explicit remaining gaps.

Search arrays are now rejected and overlong searches truncated. Newsletter `direct` requests follow channel configuration. This remains a community preview with incomplete legacy/Core/dependency coverage.

## 0.2.0 — 2026-12-11

Additional targeted protections for nine published advisory areas. This remains a community preview, not a complete security backport.

- Require exact guest order-link filters; authorize payment/document access using live persisted customer and sales-channel ownership, or explicit guest proof.
- Cover both the Store API document route and the legacy Storefront page-loader path.
- Clear persisted customer identity before legacy Store API logout token handling.
- Compile feature-flag names as quoted strings; check sensitive template object access before Shopware's Struct fast path.
- Restrict clone actions and system configuration writes to human administrators.
- Preflight extension ZIP/XML before extraction; reject DTDs, XInclude/schema imports, processing instructions, traversal, multiple roots and symlinks.
- Require reviewed webhook IDs before every standard synchronous/queued delivery; suppress unapproved deliveries and disable redirects. This is an operator approval restriction, not a full creator-ACL backport.
- Filter login credentials from legacy Administration SDK JSON envelopes before cross-origin transfer; inject the guard before Administration code and authorize it with an exact CSP hash.
- Add regression tests, an isolated Chromium cross-origin/CSP test and documented operational restrictions.

### Operational changes

Standard webhook delivery is disabled until reviewed IDs are configured. Restricted roles/integrations can no longer clone entities or modify system configuration. Non-owner guest document/payment access needs explicit link, email and postcode proof. XML packages with the prohibited constructs are rejected. Custom Twig environments need explicit integration. Read the updated coverage and configuration documentation before upgrading.

## 0.1.0 — 2026-12-11

Initial general-purpose community preview under the MIT license.

- Targeted aggregation/parser, Store API criteria, privileged-write, recovery-host, password-length and Twig callback mitigations.
- Configurable standard media restrictions, optional extension action lock and opt-in client-IP logging.
- Refresh/recovery token revocation based on actual persisted admin security changes.
- Generic configuration, synthetic regression fixtures, documented coverage limits and deterministic Shopware upload archive.
- No installation-time account mutation, telemetry or bundled incident/customer data.

This release is not a complete security backport for Shopware 6.4. No new vulnerability discovery is claimed.
