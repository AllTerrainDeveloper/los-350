FROM alpine:3.24
RUN apk add --no-cache ca-certificates curl openssh-client python3 tzdata bash bubblewrap \
 && curl -fsSL --retry 3 https://github.com/openai/codex/releases/download/rust-v0.178.0-alpha.5/codex-aarch64-unknown-linux-musl.tar.gz -o /tmp/codex.tar.gz \
 && echo '238e60f6a045232b5c910f01d53b469fae80b21ba73622ef8322cc166408459b  /tmp/codex.tar.gz' | sha256sum -c - \
 && tar -xzf /tmp/codex.tar.gz -C /tmp \
 && install -m 755 "$(find /tmp -type f -name 'codex*linux*musl' -print -quit)" /usr/local/bin/codex \
 && rm -f /tmp/codex.tar.gz /tmp/codex-aarch64-unknown-linux-musl
RUN curl -fsSL --retry 3 https://github.com/openai/codex/releases/download/rust-v0.178.0-alpha.5/codex-code-mode-host-aarch64-unknown-linux-musl.tar.gz -o /tmp/code-mode.tar.gz \
 && echo '4b96dd6374fb578ebac244aa4e2316eed9fdf85467f00bdfe7ad438f93504432  /tmp/code-mode.tar.gz' | sha256sum -c - \
 && tar -xzf /tmp/code-mode.tar.gz -C /tmp \
 && install -m 755 "$(find /tmp -type f -name 'codex-code-mode-host*linux*musl' -print -quit)" /usr/local/bin/codex-code-mode-host \
 && rm -f /tmp/code-mode.tar.gz /tmp/codex-code-mode-host-aarch64-unknown-linux-musl
RUN apk add --no-cache chromium-headless-shell libseccomp tini \
 && adduser -D -H -u 17850 lector
ENV HOME=/data
WORKDIR /data
COPY lector.py /opt/los350/
COPY prensa.py rastreador.py clasificador.py decisions.py runner.py conexion.json known_hosts /opt/los350/
COPY skills/seguimiento-partidos/SKILL.md /opt/los350/skills/seguimiento-partidos/SKILL.md
COPY skills/clasificador-editorial/SKILL.md /opt/los350/skills/clasificador-editorial/SKILL.md
RUN chmod 644 /opt/los350/lector.py && chmod 600 /opt/los350/conexion.json
CMD ["/sbin/tini", "--", "python3", "/opt/los350/runner.py"]
