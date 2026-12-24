FROM python:3.12-alpine
# CINEHAUS Stripe-Simulator (Rev. 24) — dependency-frei (nur Python-Stdlib).
# Build-Kontext ist das simulations/-Verzeichnis:
#   docker build -f stripe/Dockerfile -t cinehaus-sim-stripe .
WORKDIR /app
COPY _common/ /app/_common/
COPY stripe/ /app/stripe/
ENV SIM_PORT=8082
EXPOSE 8082
CMD ["python", "/app/stripe/server.py"]