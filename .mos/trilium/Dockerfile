# The upstream image, pinned by its multi-architecture index digest
# (Trilium Notes v0.108.0 from TriliumNext, linux/amd64 and linux/arm64).
FROM triliumnext/trilium@sha256:2d4031c311d6395efddd29a006f2c4fab6b785aea35773ad0357d74c5fe90c43

COPY mos-account /usr/local/bin/mos-account
RUN sed -i 's/\r$//' /usr/local/bin/mos-account && chmod 0755 /usr/local/bin/mos-account
