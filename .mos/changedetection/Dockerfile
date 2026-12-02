# The upstream image, pinned by its multi-architecture index digest
# (changedetection.io 0.71.1, linux/amd64 and linux/arm64).
FROM ghcr.io/dgtlmoon/changedetection.io@sha256:abac7e59b7dd891e25b4f9aba264335fc382c4bfd0fea57c33b0aca336784351

# The diff page loads two scripts from cdn.jsdelivr.net; serve checksum-pinned copies from the app instead.
RUN python - <<'PY'
import hashlib, pathlib, urllib.request
static = pathlib.Path("/app/changedetectionio/static/js")
pins = {
    "html2canvas.min.js": ("https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js", "e87e550794322e574a1fda0c1549a3c70dae5a93d9113417a429016838eab8cb"),
    "piexif.min.js": ("https://cdn.jsdelivr.net/npm/piexifjs@1.0.6/piexif.min.js", "a8dee328107ea4c55b30d5fb9e00bdde6dd9b2328864b0c925d297239d69e380"),
}
for name, (url, digest) in pins.items():
    body = urllib.request.urlopen(url, timeout=60).read()
    assert hashlib.sha256(body).hexdigest() == digest, f"{name} does not match its pinned checksum"
    (static / name).write_bytes(body)
template = pathlib.Path("/app/changedetectionio/blueprint/ui/templates/diff.html")
html = template.read_text()
for name, (url, _) in pins.items():
    assert url in html, f"{url} is no longer in diff.html"
    html = html.replace(url, "{{url_for('static_content', group='js', filename='%s')}}" % name)
template.write_text(html)
PY

COPY entrypoint.sh /usr/local/bin/mos-entrypoint
COPY mos-account /usr/local/bin/mos-account
RUN sed -i 's/\r$//' /usr/local/bin/mos-entrypoint /usr/local/bin/mos-account \
    && chmod 0755 /usr/local/bin/mos-entrypoint /usr/local/bin/mos-account

ENTRYPOINT ["/usr/local/bin/mos-entrypoint"]
CMD ["/docker-entrypoint.sh", "python", "./changedetection.py", "-d", "/datastore"]
