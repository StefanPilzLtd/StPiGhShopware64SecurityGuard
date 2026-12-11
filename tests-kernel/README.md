# Disposable kernel regression fixture

This fixture **creates synthetic customers, orders, document metadata and local offline-invoice payment attempts**. It also creates synthetic administrator/role fixtures, checks denied clone/config actions, and creates/removes a synthetic webhook and tests the actual core sync/queue transports against an owned local receiver. Never use an existing shop or production database. The bootstrap accepts only explicitly selected `sw64_guard_fixture`/`sw64_guard_kernel` database names. No live payment provider is used.

The fixture aliases expose otherwise private services only in the disposable project's configuration. They are not shipped in the plugin ZIP. Core 6.4.16.0/PHP 8.3 is used as an additional plugin regression environment; it does not establish upstream support for that PHP/core combination.

With PHP/extensions, Composer 2.2, Python, OpenSSL and an isolated MySQL 8 instance available:

```sh
python3 bin/build.py
python3 bin/prepare-kernel.py
composer --working-dir=.kernel-runtime update --no-plugins --no-scripts --prefer-dist
export SW64_KERNEL_PROJECT="$PWD/.kernel-runtime"
export SW64_KERNEL_DATABASE_URL='mysql://root@127.0.0.1:3306/sw64_guard_fixture'
php tests-kernel/console.php --static-loader system:install --create-database --force --basic-setup --no-assign-theme --no-interaction
php tests-kernel/console.php plugin:refresh
php tests-kernel/console.php plugin:install --activate STPiGhShopware64SecurityGuard
php tests-kernel/console.php cache:clear
```

Start `python3 tests-kernel/capture.py` in a second terminal, then run `php tests-kernel/smoke.php`. The receiver binds only to localhost. The report is `.kernel-runtime/var/kernel-checks.json`; it contains check names/statuses, not tokens or fixture records. The test deliberately forces the core synchronous dispatch branch and also invokes the actual core queued-message handler. See the GitHub workflow for automated setup and cleanup.

Remove the disposable database, project (including generated JWT keys), and receiver process when finished. Do not copy fixture vendor files, keys, cache or logs into a release.
