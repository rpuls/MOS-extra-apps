# Serves the backend's uploaded files to the frontend's nginx on port 6070, read-only and without listings.
# Penpot normally shares one volume between the two containers; this package gives each its own.
# Stored files have no extension, so the type comes from their first bytes, as the backend's own header would.
import http.server
import os

ROOT = '/opt/data/assets'
SIGNATURES = [
    (b'\x89PNG\r\n\x1a\n', 'image/png'),
    (b'\xff\xd8\xff', 'image/jpeg'),
    (b'GIF8', 'image/gif'),
    (b'wOFF', 'font/woff'),
    (b'wOF2', 'font/woff2'),
    (b'OTTO', 'font/otf'),
    (b'\x00\x01\x00\x00', 'font/ttf'),
    (b'%PDF', 'application/pdf'),
]


def sniff(path):
    with open(path, 'rb') as f:
        head = f.read(512)
    if head[:4] == b'RIFF' and head[8:12] == b'WEBP':
        return 'image/webp'
    for magic, mtype in SIGNATURES:
        if head.startswith(magic):
            return mtype
    if b'<svg' in head.lower():
        return 'image/svg+xml'
    return 'application/octet-stream'


class AssetHandler(http.server.SimpleHTTPRequestHandler):
    def __init__(self, *args, **kwargs):
        super().__init__(*args, directory=ROOT, **kwargs)

    def list_directory(self, path):
        self.send_error(404)
        return None

    def guess_type(self, path):
        try:
            return sniff(path)
        except OSError:
            return 'application/octet-stream'

    def log_message(self, format, *args):
        pass


os.makedirs(ROOT, exist_ok=True)
http.server.ThreadingHTTPServer(('0.0.0.0', 6070), AssetHandler).serve_forever()
