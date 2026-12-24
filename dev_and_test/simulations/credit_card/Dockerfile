FROM python:3.12-alpine
# CINEHAUS Kreditkarten-Simulator (Rev. 24) — dependency-frei (nur Python-Stdlib).
# Build-Kontext ist das simulations/-Verzeichnis:
#   docker build -f credit_card/Dockerfile -t cinehaus-sim-credit_card .
WORKDIR /app
COPY _common/ /app/_common/
COPY credit_card/ /app/credit_card/
ENV SIM_PORT=8083
EXPOSE 8083
CMD ["python", "/app/credit_card/server.py"]