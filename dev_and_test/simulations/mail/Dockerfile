FROM python:3.12-alpine
# CINEHAUS Mail-Simulator (Rev. 24) — dependency-frei (nur Python-Stdlib).
# Build-Kontext ist das simulations/-Verzeichnis:
#   docker build -f mail/Dockerfile -t cinehaus-sim-mail .
WORKDIR /app
COPY _common/ /app/_common/
COPY mail/ /app/mail/
ENV SIM_MAIL_HTTP=8084
ENV SIM_MAIL_SMTP=2525
EXPOSE 8084 2525
# Phase II S1-014 (FM-18): healthcheck against the mail sim's /api/health.
HEALTHCHECK --interval=15s --timeout=3s --start-period=5s --retries=3 \
    CMD wget -qO- "http://127.0.0.1:8084/api/health" >/dev/null || exit 1
CMD ["python", "/app/mail/server.py"]