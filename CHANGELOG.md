# Changelog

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
