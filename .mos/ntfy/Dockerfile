# The upstream image, pinned by its multi-architecture index digest
# (ntfy v2.38.3, linux/amd64 and linux/arm64).
FROM binwiederhier/ntfy@sha256:874299b207a9815e7a0cf551b3a094241db7604fa2d274bbd86f569154b6ea51

COPY mos-account /usr/local/bin/mos-account
RUN sed -i 's/\r$//' /usr/local/bin/mos-account && chmod 0755 /usr/local/bin/mos-account

CMD ["serve"]
