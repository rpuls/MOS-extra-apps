# The upstream image, pinned by its multi-architecture index digest
# (Audiobookshelf 2.38.0, linux/amd64 and linux/arm64).
FROM ghcr.io/advplyr/audiobookshelf@sha256:60064c23f32fd9099fd39e82c5132c51701d1221135bbca04cd099b589e1edc3

COPY mos-account /usr/local/bin/mos-account
RUN sed -i 's/\r$//' /usr/local/bin/mos-account && chmod 0755 /usr/local/bin/mos-account \
    && mkdir -p /audiobooks /podcasts
