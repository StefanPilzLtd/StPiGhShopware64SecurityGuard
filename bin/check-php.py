#!/usr/bin/env python3
"""Lint only versioned plugin/test PHP, never installed vendor projects."""
from pathlib import Path
import subprocess

root = Path(__file__).resolve().parents[1]
files = sorted((root / 'src').rglob('*.php')) + sorted((root / 'tests').rglob('*.php'))
for path in files:
    result = subprocess.run(['php', '-l', str(path)], text=True, capture_output=True)
    if result.returncode:
        raise SystemExit(result.stdout + result.stderr)
print('PHP syntax OK: %d files' % len(files))
