#!/usr/bin/env python3
"""Build a reproducible Shopware upload archive from an explicit source allowlist."""
import hashlib
import json
from pathlib import Path
import zipfile

ROOT = Path(__file__).resolve().parents[1]
VERSION = json.loads((ROOT / 'composer.json').read_text())['version']
DIST = ROOT / 'dist'
DIST.mkdir(exist_ok=True)
archive = DIST / ('StPiGhShopware64SecurityGuard-' + VERSION + '.zip')
files = [ROOT / name for name in ('composer.json', 'LICENSE', 'README.md', 'README.de.md', 'SECURITY.md', 'CHANGELOG.md', 'THIRD_PARTY_NOTICES.md', 'CONTACT.md')]
files += sorted((ROOT / 'src').rglob('*'))
files += sorted((ROOT / 'docs').rglob('*.md'))
files += [ROOT / 'docs/validation-kernel.json', ROOT / 'docs/validation-matrix.json']
with zipfile.ZipFile(archive, 'w', compression=zipfile.ZIP_DEFLATED, compresslevel=9) as output:
    directories = {'StPiGhShopware64SecurityGuard/'}
    for path in files:
        for parent in path.relative_to(ROOT).parents:
            if str(parent) != '.':
                directories.add('StPiGhShopware64SecurityGuard/' + parent.as_posix() + '/')
    for directory in sorted(directories):
        info = zipfile.ZipInfo(directory, date_time=(2026, 1, 1, 0, 0, 0))
        info.create_system = 3
        info.external_attr = (0o40755 << 16) | 0x10
        output.writestr(info, b'')
    for path in sorted(files):
        if not path.is_file() or path.is_symlink():
            continue
        info = zipfile.ZipInfo('StPiGhShopware64SecurityGuard/' + path.relative_to(ROOT).as_posix(), date_time=(2026, 1, 1, 0, 0, 0))
        info.compress_type = zipfile.ZIP_DEFLATED
        info.create_system = 3
        info.external_attr = 0o100644 << 16
        output.writestr(info, path.read_bytes(), compress_type=zipfile.ZIP_DEFLATED, compresslevel=9)
digest = hashlib.sha256(archive.read_bytes()).hexdigest()
(DIST / 'SHA256SUMS').write_text(digest + '  ' + archive.name + '\n')
print(archive.name + ': ' + digest)
