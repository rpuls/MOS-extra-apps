# Penpot's web frontend (nginx), pinned by its multi-architecture index digest (2.19.5, linux/amd64 and linux/arm64).
FROM penpotapp/frontend@sha256:5b7ad570f137162b0c4cae300e42a376c15e05cb6ec89404f67e43a0996d0107

# Uploaded files live in the backend's own volume, so the frontend fetches them from the backend's
# file server instead of reading a volume shared between the two containers.
USER root
RUN grep -q '            alias /opt/data/assets;' /tmp/nginx.conf.template \
    && sed -i 's#^            alias /opt/data/assets;#            rewrite ^/internal/assets/(.*)$ /$1 break;\n            proxy_pass http://backend:6070;#' /tmp/nginx.conf.template \
    && grep -q 'proxy_pass http://backend:6070;' /tmp/nginx.conf.template
USER penpot
