# CINEHAUS map transit simulator (Rev. 111) — sim-map-transit.
# Python 3 stdlib only, no pip. Bus & shuttle state machine for the interactive
# site map (galerie → Lageplan). Contract: GET /health + /state, POST /event + /reset.
FROM python:3.12-alpine
WORKDIR /app
COPY server.py /app/server.py
ENV SIM_PORT=9034 PYTHONDONTWRITEBYTECODE=1
EXPOSE 9034
HEALTHCHECK --interval=15s --timeout=3s --start-period=5s --retries=3 \
    CMD wget -qO- "http://localhost:${SIM_PORT}/health" >/dev/null || exit 1
CMD ["python3", "/app/server.py"]
