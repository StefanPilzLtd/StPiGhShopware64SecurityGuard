#!/usr/bin/env python3
"""Check reproducibility and exact allowlisted package contents without executing an upload."""
import hashlib
import json
from pathlib import Path
import subprocess
import sys
import zipfile

root = Path(__file__).resolve().parents[1]
version = json.loads((root / 'composer.json').read_text())['version']
archive = root / 'dist' / ('STPiGhShopware64SecurityGuard-' + version + '.zip')
subprocess.run([sys.executable, str(root / 'bin/build.py')], check=True)
first = hashlib.sha256(archive.read_bytes()).hexdigest()
subprocess.run([sys.executable, str(root / 'bin/build.py')], check=True)
assert hashlib.sha256(archive.read_bytes()).hexdigest() == first
with zipfile.ZipFile(archive) as package:
    assert package.testzip() is None
    names = package.namelist()
    assert names and len(names) == len(set(names))
    assert names[0] == 'STPiGhShopware64SecurityGuard/'
    for name in names:
        parts = Path(name).parts
        assert parts[0] == 'STPiGhShopware64SecurityGuard' and '..' not in parts
        assert not any(part in ('vendor', 'tests', '.git', '.github') for part in parts)
        assert not name.endswith(('.sql', '.log', '.pem', '.env'))
        relative = Path(*parts[1:])
        if name.endswith('/'):
            continue
        assert (root / relative).is_file()
        assert package.read(name) == (root / relative).read_bytes()
    assert 'STPiGhShopware64SecurityGuard/src/STPiGhShopware64SecurityGuard.php' in names
    metadata = json.loads(package.read('STPiGhShopware64SecurityGuard/composer.json'))
    assert metadata['extra']['shopware-plugin-class'] == 'STPiGh\\Shopware64SecurityGuard\\STPiGhShopware64SecurityGuard'
print('Archive reproducible; %d allowlisted files; sha256=%s' % (len(names), first))
