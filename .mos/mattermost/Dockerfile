# The account command and the entrypoint, built with the Go standard library only (the server image has no shell).
FROM golang@sha256:1ae0735f00daffa3aaf1363a5184c0d2dc55c78e3db4ec70241cdac97bf84b59 AS helpers
WORKDIR /src
COPY mos-account.go mos-start.go ./
RUN CGO_ENABLED=0 go build -trimpath -ldflags="-s -w" -o /mos-account mos-account.go \
    && CGO_ENABLED=0 go build -trimpath -ldflags="-s -w" -o /mos-start mos-start.go

# Mattermost Team Edition (the MIT-licensed compiled build), pinned by digest (12.1.1, linux/amd64 only).
FROM mattermost/mattermost-team-edition@sha256:f27a03a3a2ef808fb9c82b95ee22a4b9fc6466b423812202f6831307e6336434
COPY --from=helpers /mos-account /mattermost/bin/mos-account
COPY --from=helpers /mos-start /mattermost/bin/mos-start
ENTRYPOINT ["/mattermost/bin/mos-start"]
CMD []
