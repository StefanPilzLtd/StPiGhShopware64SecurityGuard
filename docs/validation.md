# Validation

Validation uses isolated synthetic test fixtures, not a production shop. The regression suite checks malformed and valid aggregation input, nesting, legitimate Twig arrow functions, rejected non-closure callbacks, request event ordering with the real Shopware JSON listener, normal account data, password boundaries, recovery hosts including trusted proxies, media restrictions, legacy versioned routes, configuration defaults, privacy-conscious logs, privileged DAL contexts and actual changesets for token revocation.

The GitHub Actions workflow resolves exact Shopware core versions in disposable projects and runs the same suite. It also checks PHP syntax, configuration schema, service XML and reproducible archive packaging. A green run demonstrates those checks on that commit; it does not demonstrate all application workflows or all exploit variants.

## Local results — 2026-12-11

| Core | PHP | Regression suite |
| --- | --- | --- |
| 6.4.0.0 | 7.4.33 | 106 tests, 168 assertions passed |
| 6.4.16.0 | 7.4.33 | 106 tests, 168 assertions passed |
| 6.4.20.2 | 7.4.33 | 106 tests, 168 assertions passed |
| 6.4.16.0 | 8.3.25 | 106 tests, 168 assertions passed |

Each suite includes the actual core `PluginExtractor` installing and replacing the built release ZIP. The boundary versions use separately resolved core dependency projects. These are class-level/parser/listener/schema/archive tests; they are not full application boots for every core release.

A separate **fresh Shopware 6.4.16.0 installation on PHP 8.3.25** passed **20 kernel/API checks**: plugin installation/activation, actual Twig extension ordering, ordinary arrow templates, denied string callbacks, normal Store API products/cart, denied client criteria, password/recovery restrictions, Administration HTML/login, configuration access, extension locking/unlocking and persisted DAL changesets. Existing refresh tokens survived an unchanged email; a changed email revoked them. The generic plugin was the only additional plugin. See the [sanitized check record](validation-kernel.json).

PHP 8.3 was used as an additional plugin regression environment; this does not establish upstream support for that PHP/core combination. No browser checkout, live payment provider, production data or deployed customer shop was used. Full end-to-end testing on every 6.4 release remains outstanding.

The archive build was repeated with byte-identical SHA-256 output. All source/test PHP passed PHP 7.4 syntax validation, configuration XML validated against the tested cores, and Composer metadata validated (the expected version-field advisory is retained because the upload ZIP needs a version). Test dependencies are intentionally old and may carry known vulnerabilities. No test fixture is suitable for a production deployment.
