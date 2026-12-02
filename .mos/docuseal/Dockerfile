# The official DocuSeal image, pinned by its multi-architecture index digest (3.4.1, linux/amd64 and linux/arm64).
FROM docuseal/docuseal@sha256:a04d43bf6367d92f4e056c5fa289d315170f48cf48e1066979e0b12d4085188d

COPY mos-start /usr/local/bin/mos-start
COPY mos-account /usr/local/bin/mos-account
COPY mos-account.rb /usr/local/lib/mos-account.rb
RUN sed -i 's/\r$//' /usr/local/bin/mos-start /usr/local/bin/mos-account /usr/local/lib/mos-account.rb \
    && chmod 0755 /usr/local/bin/mos-start /usr/local/bin/mos-account \
    && chmod 0644 /usr/local/lib/mos-account.rb

ENTRYPOINT ["/usr/local/bin/mos-start"]
CMD ["/app/bin/bundle", "exec", "puma", "-C", "/app/config/puma.rb", "--dir", "/app"]
