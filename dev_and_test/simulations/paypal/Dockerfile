FROM python:3.12-alpine
# CINEHAUS PayPal-Simulator (Rev. 24) — dependency-frei (nur Python-Stdlib).
# Build-Kontext ist das simulations/-Verzeichnis:
#   docker build -f paypal/Dockerfile -t cinehaus-sim-paypal .
WORKDIR /app
COPY _common/ /app/_common/
COPY paypal/ /app/paypal/
ENV SIM_PORT=8081
EXPOSE 8081
CMD ["python", "/app/paypal/server.py"]