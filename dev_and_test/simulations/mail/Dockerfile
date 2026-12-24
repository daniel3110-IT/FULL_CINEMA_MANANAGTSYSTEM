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
CMD ["python", "/app/mail/server.py"]