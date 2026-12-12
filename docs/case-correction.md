# Case correction in 0.4.1

The canonical prefix is `StPiGh`, not `STPiGh`. The plugin is now `StPiGhShopware64SecurityGuard`, with namespace `StPiGh\Shopware64SecurityGuard`. Composer's lowercase package name remains `stpi/stpigh-shopware64-security-guard`.

## Existing 0.4.0 installations

Do not extract the two case variants into the plugin directory together. PHP class names ignore case while Linux paths and Composer PSR-4 prefixes distinguish case. This is an offline handover, not a simultaneous installation of both spellings.

Back up files/database and export/review the existing configuration first. In maintenance, with the old 0.4.0 directory still present, run:

```sh
php bin/console plugin:deactivate STPiGhShopware64SecurityGuard
php bin/console plugin:uninstall --keep-user-data STPiGhShopware64SecurityGuard
```

Move the old `custom/plugins/STPiGhShopware64SecurityGuard` directory to a backup location outside `custom/plugins`. Before extracting the corrected ZIP, run:

```sh
php bin/console plugin:refresh
```

This removes the now-missing, uninstalled registration. Then extract the 0.4.1 ZIP root `StPiGhShopware64SecurityGuard/` into `custom/plugins` and run:

```sh
php bin/console plugin:refresh
php bin/console plugin:install StPiGhShopware64SecurityGuard
```

Review/copy boolean choices into the corrected configuration before activation: Shopware writes new defaults during installation. Then:

```sh
php bin/console plugin:activate StPiGhShopware64SecurityGuard
php bin/console cache:clear
php bin/console messenger:stop-workers
```

Restart supervised workers and verify Administration, checkout and reviewed webhook delivery before leaving maintenance. No production change is performed by downloading this ZIP.

Configuration lookup order is the canonical `StPiGhShopware64SecurityGuard.config.*`, then the previous `STPiGhShopware64SecurityGuard.config.*`, then `Sw64SecurityGuard.config.*`. New values take precedence. In standard webhook transport, an explicit empty/null/malformed current row suppresses delivery rather than falling back; the old uppercase row likewise takes precedence over the oldest identity. SQL lookup distinguishes exact key spelling regardless of the database collation.

If rollback is required, keep maintenance enabled, deactivate/uninstall the corrected identity with `--keep-user-data`, move its directory out of `custom/plugins`, refresh missing registrations, restore the original 0.4.0 directory and refresh/install/reactivate its identity. Review configuration, clear cache and restart workers. Never leave both case variants in the plugin directory.

For 0.1–0.3 `Sw64SecurityGuard` installations use the [older handover](renaming.md) with the corrected canonical name. No accounts or tokens are modified automatically, and earlier release assets/tags remain unchanged.

---

**Stefan Pilz · Stefan Pilz Ltd.** — Shopware updates, plugin adaptations and maintenance: [post@stefanpilz.ltd](mailto:post@stefanpilz.ltd) · [WhatsApp +49 1590 6787569](https://wa.me/4915906787569) · [stefanpilz.ltd](https://stefanpilz.ltd) · [Contact](../CONTACT.md).
