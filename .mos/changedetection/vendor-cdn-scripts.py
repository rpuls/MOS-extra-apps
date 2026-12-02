"""Build step: serve the two scripts the diff page loads from cdn.jsdelivr.net from the app itself, checksum-pinned."""
import hashlib
import pathlib
import urllib.request

STATIC = pathlib.Path("/app/changedetectionio/static/js")
TEMPLATE = pathlib.Path("/app/changedetectionio/blueprint/ui/templates/diff.html")
PINS = {
    "html2canvas.min.js": ("https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js", "e87e550794322e574a1fda0c1549a3c70dae5a93d9113417a429016838eab8cb"),
    "piexif.min.js": ("https://cdn.jsdelivr.net/npm/piexifjs@1.0.6/piexif.min.js", "a8dee328107ea4c55b30d5fb9e00bdde6dd9b2328864b0c925d297239d69e380"),
}

html = TEMPLATE.read_text()
for name, (url, digest) in PINS.items():
    body = urllib.request.urlopen(url, timeout=60).read()
    if hashlib.sha256(body).hexdigest() != digest:
        raise SystemExit(f"{name} does not match its pinned checksum")
    (STATIC / name).write_bytes(body)
    if url not in html:
        raise SystemExit(f"{url} is no longer in diff.html")
    html = html.replace(url, "{{url_for('static_content', group='js', filename='%s')}}" % name)
TEMPLATE.write_text(html)
print("vendored", ", ".join(PINS))
