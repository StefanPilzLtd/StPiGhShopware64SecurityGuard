#!/usr/bin/env python3
"""Prepare a disposable full-platform fixture; never run against an existing shop."""
import argparse
import json
from pathlib import Path
import subprocess
import sys
import zipfile

root = Path(__file__).resolve().parents[1]
parser = argparse.ArgumentParser()
parser.add_argument('--directory', default='.kernel-runtime')
args = parser.parse_args()
project = Path(args.directory).resolve()
if (project / 'composer.json').exists():
    raise SystemExit('Refusing to overwrite an existing project. Use a fresh fixture directory.')
project.mkdir(parents=True, exist_ok=True)
subprocess.run([sys.executable, str(root / 'bin/test-dependencies.py'), '6.4.16.0', '--platform', '--directory', str(project)], check=True)
(project / 'config/packages').mkdir(parents=True, exist_ok=True)
(project / 'config/jwt').mkdir(parents=True, exist_ok=True)
(project / 'var').mkdir(exist_ok=True)
(project / 'custom/plugins').mkdir(parents=True, exist_ok=True)
(project / 'config/bundles.php').write_text("<?php return [\nSymfony\\Bundle\\FrameworkBundle\\FrameworkBundle::class => ['all' => true],\nSymfony\\Bundle\\MonologBundle\\MonologBundle::class => ['all' => true],\nSensio\\Bundle\\FrameworkExtraBundle\\SensioFrameworkExtraBundle::class => ['all' => true],\nSymfony\\Bundle\\TwigBundle\\TwigBundle::class => ['all' => true],\nEnqueue\\Bundle\\EnqueueBundle::class => ['all' => true],\nEnqueue\\MessengerAdapter\\Bundle\\EnqueueAdapterBundle::class => ['all' => true],\nShopware\\Core\\Framework\\Framework::class => ['all' => true],\nShopware\\Core\\System\\System::class => ['all' => true],\nShopware\\Core\\Content\\Content::class => ['all' => true],\nShopware\\Core\\Checkout\\Checkout::class => ['all' => true],\nShopware\\Core\\Maintenance\\Maintenance::class => ['all' => true],\nShopware\\Administration\\Administration::class => ['all' => true],\nShopware\\Storefront\\Storefront::class => ['all' => true],\nShopware\\Elasticsearch\\Elasticsearch::class => ['all' => true],\n];\n")
(project / 'config/services.yaml').write_text('# Isolated test aliases only. Never part of the plugin ZIP.\nservices:\n    sw64_test.webhook_handler:\n        alias: Shopware\\Core\\Framework\\Webhook\\Handler\\WebhookEventMessageHandler\n        public: true\n    sw64_test.webhook_dispatcher:\n        alias: Shopware\\Core\\Framework\\Webhook\\WebhookDispatcher\n        public: true\n    sw64_test.plugin_extractor:\n        alias: Shopware\\Core\\Framework\\Plugin\\PluginExtractor\n        public: true\n    sw64_test.seo_twig:\n        alias: shopware.seo_url.twig\n        public: true\n    sw64_test.sql_handler:\n        alias: Shopware\\Core\\Framework\\Log\\Monolog\\DoctrineSQLHandler\n        public: true\n    sw64_test.cart_validator:\n        alias: Shopware\\Core\\Checkout\\Cart\\Validator\n        public: true\n')
(project / 'config/packages/fixture.yaml').write_text("framework:\n    secret: 'synthetic-fixture-only'\n    session:\n        handler_id: null\n    router:\n        utf8: true\n    http_method_override: true\nmonolog:\n    handlers:\n        main:\n            type: stream\n            path: '%kernel.logs_dir%/fixture.log'\n            level: warning\n")
subprocess.run(['openssl', 'genrsa', '-out', str(project / 'config/jwt/private.pem'), '2048'], capture_output=True, check=True)
subprocess.run(['openssl', 'rsa', '-in', str(project / 'config/jwt/private.pem'), '-pubout', '-out', str(project / 'config/jwt/public.pem')], capture_output=True, check=True)
for name in ['private.pem', 'public.pem']:
    (project / ('config/jwt/' + name)).chmod(0o600)
version = json.loads((root / 'composer.json').read_text())['version']
with zipfile.ZipFile(root / ('dist/STPiGhShopware64SecurityGuard-' + version + '.zip')) as archive:
    archive.extractall(project / 'custom/plugins')
print('Prepared isolated full-platform fixture:', project)
