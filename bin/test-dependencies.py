#!/usr/bin/env python3
"""Create an isolated legacy-core regression-test project; never use in a live shop."""
import argparse
import json
from pathlib import Path

parser = argparse.ArgumentParser()
parser.add_argument('version', choices=['6.4.0.0', '6.4.16.0', '6.4.20.2'])
parser.add_argument('--directory', default='.test-runtime')
parser.add_argument('--platform', action='store_true', help='Full platform for disposable kernel tests')
args = parser.parse_args()
root = Path(args.directory)
root.mkdir(parents=True, exist_ok=True)
# Legacy Enqueue releases have overly broad PHP constraints; pin their last tested PHP 7.4 set.
requirements = {
    ('shopware/platform' if args.platform else 'shopware/core'): args.version,
    'phpunit/phpunit': '^9.6',
    'enqueue/enqueue': '0.10.15',
    'enqueue/dbal': '0.10.15',
    'enqueue/redis': '0.10.9',
    'enqueue/dsn': '0.10.8',
    'enqueue/null': '0.10.15',
    'enqueue/amqp-tools': '0.10.9',
    'enqueue/enqueue-bundle': '0.10.15',
}
if args.version == '6.4.0.0':
    requirements['enqueue/dbal'] = '0.10.0'
project = {
    'name': 'stpi/stpigh-security-regression-fixture',
    'type': 'project',
    'license': 'MIT',
    'require': requirements,
    'config': {'platform': {'php': '7.4.33'}, 'allow-plugins': {'*': False}},
}
(root / 'composer.json').write_text(json.dumps(project, indent=2) + '\n')
print(root / 'composer.json')
