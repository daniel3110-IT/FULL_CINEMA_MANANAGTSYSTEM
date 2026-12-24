# CINEHAUS POS Payment Simulator (Rev. 61) — Dev/Test only.
# First-class Compose service (profile "sim") for the standalone Kassensystem.
# Hardening: non-root user, no package installs, stdlib-only Python, healthcheck.
FROM python:3.12-alpine

RUN addgroup -S possim && adduser -S possim -G possim
WORKDIR /app

COPY --chown=possim:possim server.py ./

USER possim
EXPOSE 9090

HEALTHCHECK --interval=10s --timeout=3s --retries=3 --start-period=5s \
  CMD wget -qO- http://127.0.0.1:9090/health >/dev/null || exit 1

CMD ["python", "-u", "server.py"]
