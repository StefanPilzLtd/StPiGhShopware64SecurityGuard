# Comparison with SwagPlatformSecurity 1.0.39

Reference: the supplied `swag/platform-security` **1.0.39** package, constrained to `~6.4.0`, declaring MIT and shopware AG as author. SHA-256 of the reviewed archive: `ba20f4a04baa091fc5d65711b68191a6797cbabdaa94d48c3d63ce9c3ca225e6`. This records that exact artifact, not proof it is the latest or a cryptographically authenticated official release. The original archive is not redistributed.

## Adopted in 0.3.0

Seven focused additions: state-machine entity ACL; product-search length bounds; recovery-response normalization; channel-aware newsletter double opt in; combined cart quantities; the SQL business-event logging restriction; and callback protection in the separate SEO Twig environment. Sources were adapted with attribution in [third-party notices](../THIRD_PARTY_NOTICES.md), retaining MIT terms.

The implementation preserves core validation/rate limiting and normal role-authorized state actions. Newsletter `direct` requests follow the inherited sales-channel double opt in setting; unsubscribe/confirmation still run through core. Search terms are capped at 300 characters and are never logged by the guard; nested/array terms are rejected. The cart check uses core-populated quantity metadata, includes nested positions, treats an unset maximum as unlimited, and honors trusted server-side stock-validation bypass behavior. Business-event logging is suppressed only in the standard SQL handler; existing records and other configured log handlers remain the operator's responsibility. The SEO environment receives closure-only callbacks and the object policy through its real factory-created service.

## Inventory

Version bounds below are the inclusive min/max declarations in the supplied fix classes. They identify when that plugin attempts a fix; they are not an independent vulnerability assessment of a particular shop. “Below 6.4.16” means no additional backport for the original target shop, not full coverage for every earlier release supported by this community plugin.

| Ticket | Supplied min | Supplied max | Reference purpose | Disposition in this project |
| --- | --- | --- | --- | --- |
| NEXT-14744 | 6.3.0 | 6.4.1.0 | CLI command to fix visibility setting of objects in S3 storage | No new backport: supplied upper version is below 6.4.16.0. This does not claim coverage on earlier 6.4 installations. |
| NEXT-14871 | 6.1.0 | 6.4.0.0 | Fix encoding of associations in admin-api | No new backport: supplied upper version is below 6.4.16.0. This does not claim coverage on earlier 6.4 installations. |
| NEXT-14883 | 6.3.3.0 | 6.4.0.0 | Prevent non-admin users from creating integrations with administrator role | No new backport: supplied upper version is below 6.4.16.0. This does not claim coverage on earlier 6.4 installations. |
| NEXT-15183 | 6.2.0 | 6.4.0.0 | Prevent cancelling of orders not related to the logged-in user | No new backport: supplied upper version is below 6.4.16.0. This does not claim coverage on earlier 6.4 installations. |
| NEXT-15669 | 6.4.0.0 | 6.4.3.1 | Fix command injection in mail agent | No new backport: supplied upper version is below 6.4.16.0. This does not claim coverage on earlier 6.4 installations. |
| NEXT-15673 | 6.2.0 | 6.4.3.1 | Prevent URL file uploads from local IPv6 addresses | No new backport: supplied upper version is below 6.4.16.0. This does not claim coverage on earlier 6.4 installations. |
| NEXT-15675 | 6.1.5 | 6.4.3.1 | Improve import export download | No new backport: supplied upper version is below 6.4.16.0. This does not claim coverage on earlier 6.4 installations. |
| NEXT-15681 | 6.3.2.0 | 6.4.3.1 | Improve product review validation | No new backport: supplied upper version is below 6.4.16.0. This does not claim coverage on earlier 6.4 installations. |
| NEXT-16429 | 6.3.2.0 | 6.4.3.1 | Filter hidden reviews from product store-api endpoint | No new backport: supplied upper version is below 6.4.16.0. This does not claim coverage on earlier 6.4 installations. |
| NEXT-17527 | 6.4.0.0 | 6.4.6.1 | Prevent Webcache Poisoning | No new backport: supplied upper version is below 6.4.16.0. This does not claim coverage on earlier 6.4 installations. |
| NEXT-19276 | 6.2.3 | 6.4.8.0 | Remove HTML code from promotion / product not found flashes | No new backport: supplied upper version is below 6.4.16.0. This does not claim coverage on earlier 6.4 installations. |
| NEXT-19820 | 6.1.0 | 6.4.9.0 | Automatically invalidate sessions upon password change | No new backport: supplied upper version is below 6.4.16.0. This does not claim coverage on earlier 6.4 installations. |
| NEXT-20305 | 6.3.1.0 | 6.4.8.2 | Restrict Admin API proxy route for switching customer | No new backport: supplied upper version is below 6.4.16.0. This does not claim coverage on earlier 6.4 installations. |
| NEXT-20309 | 6.1.0 | 6.4.8.2 | Fix cache control header for systems without cache proxy | No new backport: supplied upper version is below 6.4.16.0. This does not claim coverage on earlier 6.4 installations. |
| NEXT-20348 | 6.4.8.0 | 6.4.8.2 | Fix session cookie gets cached | No new backport: supplied upper version is below 6.4.16.0. This does not claim coverage on earlier 6.4 installations. |
| NEXT-21034 | 6.3.4.0 | 6.4.10.1 | Prevent Cart ACL bypass via Admin-API prepared context | No new backport: supplied upper version is below 6.4.16.0. This does not claim coverage on earlier 6.4 installations. |
| NEXT-21078 | 6.4.9.0 | 6.4.10.1 | Prevent blind SSRF | No new backport: supplied upper version is below 6.4.16.0. This does not claim coverage on earlier 6.4 installations. |
| NEXT-22891 | 6.2.0.0 | 6.4.18.1 | Fix double opt-in option on Newsletter Subscribe Route | New: channel-aware newsletter double opt in enforcement. |
| NEXT-23325 | 6.1.0 | 6.4.18.0 | Prevent duplicate product line items circumventing stock limitation | New: aggregate duplicate/nested product quantities in the cart validator. |
| NEXT-23464 | 6.1.0 | 6.4.15.1 | Fix security issue in the twig template engine | No new backport: supplied upper version is below 6.4.16.0. This does not claim coverage on earlier 6.4 installations. |
| NEXT-23562 | 6.1.0 | 6.4.16.0 | Fix twig template engine security issue | Not imported: version-specific App template loader/compiler replacements. Requires separate compatibility testing. |
| NEXT-23915 | 6.1.0 | 6.5.6.0 | Fix order deletion on quick order edit cancellation | Not imported: version-commit deletion backport; order quick-edit cancellation remains a coverage gap. |
| NEXT-24667 | 6.1.0 | 6.4.18.0 | Fix remote code execution in twig template engine | Partial: existing global callback restrictions now also protect factory-created SEO Twig. App ScriptExecutor/ScriptRule private environments are NOT backported. |
| NEXT-24679 | 6.1.0 | 6.4.18.0 | Remove critical logs in mail | New: suppress business_events records in the standard SQL log handler; other log sinks are unchanged. |
| NEXT-26140 | 6.4.18.0 | 6.4.20.0 | Improve twig template engine security issue | Partial: global/SEO closure-only callbacks. Not the complete upstream SecurityExtension/private-environment backport. |
| NEXT-32886 | 6.4.6.0 | none | Fixes a SSRF vulnerability in the Webhook Action in Flow Builder (SwagFlowBuilderProfessional plugin) | Not imported: SwagFlowBuilderProfessional-specific Flow Action SSRF patch. Standard webhook gating does not cover that extension. |
| NEXT-32887 | 6.1.0 | 6.5.7.4 | Fixes a SQL Injection in the Admin API and Store API | Existing: strict aggregation names/fields at the parser boundary. Not all SQL injection paths. |
| NEXT-32889 | 6.3.0.0 | 6.5.7.4 | Fixes ignored ACL permissions in state machine actions | New: require entity read/update permission on the standard state-machine actions. |
| NEXT-34608 | 6.3.5.0 | 6.5.0.0 | Fixes the logout function in store-api not working correctly | Existing: clear persisted customer identity at logout. |
| NEXT-37140 | 6.3.0.0 | 6.4.20.3 | NEXT-34609 - Fixes limit search term length | New: cap standard product-search input at 300 Unicode characters; reject array input. |
| NEXT-37397 | 6.1.0 | 6.6.10.3 | Fixes an SQL injection in aggregations in the API | Existing: strict aggregation names/fields at the parser boundary. |
| NEXT-37398 | 6.4.15.0 | 6.6.5.1 | Fixes a SSTI RCE in sw_silent_feature_call Twig function | Existing: quote feature flags in the guarded Twig environment. |
| NEXT-37399 | 6.1.0 | 6.6.5.1 | Fixes a SSTI RCE using context objects in Twig | Existing: template-side restrictions on Context and sensitive objects; no global Core Context replacement. |
| NEXT-37527 | 6.1.0 | 6.6.5.1 | Fixes a access control issue in the store-api with many to many associations | Restricted: client Store API associations are blocked by default. Not the official nested repository/visibility backport. |
| NEXT-39918 | 6.1.0 | 6.6.10.2 | Bound customer registration/login password length | Restricted: HTTP authentication/password input length limits. Not all internal AccountService callers. |
| NEXT-40208 | 6.4.14 | 6.6.10.2 | Fixes customers being able to access other customers' documents if they guess the deeplink code | Existing: persisted document owner/channel and guest proof guards. |
| NEXT-40390 | 6.1.0 | 6.6.10.2 | Avoid customer enumeration in password recovery | New: generic success for CustomerNotFoundException in the recovery route; no timing equalization. |
| PPI-737 | 6.1.0 | 6.4.20.0 | Prevent PayPal payment data manipulation | Not imported: PayPal-handler-version-specific patches. This plugin does not establish PayPal payment integrity. |

## Additional bootstrap patches and deliberate exclusions

The package also contains bootstrap replacements for old Flysystem path handling (NEXT-15858) and Dompdf font handling (NEXT-21077), plus `.htaccess` installation/update code. They are not imported: dependency patch levels and the actual webserver/document-root configuration require separate verification. This plugin does not overwrite server configuration or shadow third-party classes globally.

The supplied version-specific Core/Context/ScriptExecutor/repository replacements depend on class loading order. Copying all of them would not establish safe compatibility with every 6.4 patch release, custom loader, App or payment extension. In particular, the remaining App-script, order-version, professional Flow Builder and PayPal items above stay explicit coverage gaps. Prefer compatible official patches and dependency updates. No claim is made that this community plugin replaces SwagPlatformSecurity.

Shopware's [official guidance](https://developer.shopware.com/docs/guides/hosting/installation-updates/security-best-practices/security-plugin.html) recommends keeping a compatible official security plugin up to date; it also explains that a security plugin does not update Composer dependencies or extend end-of-life support.

---

**Stefan Pilz · Stefan Pilz Ltd.** — Shopware updates, plugin adaptations and maintenance: [post@stefanpilz.ltd](mailto:post@stefanpilz.ltd) · [WhatsApp +49 1590 6787569](https://wa.me/4915906787569) · [stefanpilz.ltd](https://stefanpilz.ltd) · [Contact](../CONTACT.md).
