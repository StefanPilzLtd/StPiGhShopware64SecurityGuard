#!/usr/bin/env python3
"""Local synthetic receiver: record only request count/size, never event bodies."""
from http.server import BaseHTTPRequestHandler, HTTPServer
import json
import os
from pathlib import Path

project = Path(os.environ.get('SW64_KERNEL_PROJECT', '.kernel-runtime'))
output = Path(os.environ.get('SW64_CAPTURE_PATH', project / 'var/webhooks.jsonl'))
output.parent.mkdir(parents=True, exist_ok=True)
class Capture(BaseHTTPRequestHandler):
    def do_POST(self):
        length = int(self.headers.get('Content-Length', '0'))
        self.rfile.read(length)
        with output.open('a') as stream:
            stream.write(json.dumps({'path': self.path, 'bytes': length}) + '\n')
        self.send_response(204)
        self.end_headers()
    def log_message(self, *args):
        pass
HTTPServer(('127.0.0.1', 8765), Capture).serve_forever()
