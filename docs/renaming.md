# Technical identity from 0.4.1

The public plugin follows the requested `StPiGh` prefix:

| Identifier | Value |
| --- | --- |
| Technical name / ZIP root | `StPiGhShopware64SecurityGuard` |
| PHP namespace | `StPiGh\Shopware64SecurityGuard` |
| Entry class | `StPiGh\Shopware64SecurityGuard\StPiGhShopware64SecurityGuard` |
| Composer package | `stpi/stpigh-shopware64-security-guard` |
| Current config prefix | `StPiGhShopware64SecurityGuard.config.` |
| Repository | `StefanPilzLtd/StPiGhShopware64SecurityGuard` |

For an existing uppercase `STPiGhShopware64SecurityGuard` 0.4.0 installation, use the [case correction](case-correction.md) instead of the steps below.

## Existing installations of 0.1–0.3

This is a new Shopware plugin identity, so uploading the renamed ZIP does not update the old `Sw64SecurityGuard` entry in place. Test the handover on staging and put the shop in maintenance before changing the active plugin. Do not activate both identities together: container compilation rejects that combination with a migration instruction.

1. Back up files/database and existing configuration. Upload/extract the new ZIP so both directories exist, then install the new identity **without activating it**.
2. Shopware writes new boolean defaults during installation. Before activation, review the old boolean choices and copy any required non-default choices into the new plugin configuration through Administration. Installer-created new values also take precedence over the fallback. Then, in maintenance, deactivate the old identity and activate the new one. Use the normal deployment user:

```sh
php bin/console plugin:refresh
php bin/console plugin:install StPiGhShopware64SecurityGuard
php bin/console plugin:deactivate Sw64SecurityGuard
php bin/console plugin:activate StPiGhShopware64SecurityGuard
php bin/console cache:clear
php bin/console messenger:stop-workers
```

3. Restart supervised message workers, verify checkout, Administration and reviewed webhook delivery, then leave maintenance. Keep the old plugin installed/inactive for a possible rollback until verification is complete. Do not uninstall it with data deletion while relying on its old configuration.

The new plugin reads `Sw64SecurityGuard.config.*` only when the corresponding new setting is absent. New values take precedence, including `false` and empty strings. Standard webhook transports use the old global approved-ID value only if the new configuration row is absent; an explicit empty, null, malformed or false new value suppresses delivery. No accounts, tokens or configuration rows are migrated or deleted automatically.

Review/copy boolean choices before activation as described above; do not assume installer defaults preserve old choices. Old values remain a read-only fallback only where the new setting is absent. Existing internal diagnostic codes and the browser guard marker remain stable. Prior release archives/tags retain their original identities and checksums.

If activation fails, keep maintenance enabled, deactivate the new identity if necessary, reactivate `Sw64SecurityGuard`, clear cache and restart workers. Never run both active versions as a workaround.

---

**Stefan Pilz · Stefan Pilz Ltd.** — Shopware updates, plugin adaptations and maintenance: [post@stefanpilz.ltd](mailto:post@stefanpilz.ltd) · [WhatsApp +49 1590 6787569](https://wa.me/4915906787569) · [stefanpilz.ltd](https://stefanpilz.ltd) · [Contact](../CONTACT.md).
