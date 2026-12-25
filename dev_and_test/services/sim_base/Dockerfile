# CINEHAUS simulator base image (Rev. 71) — Python 3 stdlib only, no pip.
# Shared by all sim-* containers in dev_and_test/docker_containers/docker-compose.sim.yml.
# Contract: GET /health + /state, POST /event + /reset (see server.py).
FROM python:3.12-alpine
WORKDIR /app
COPY server.py /app/server.py
ENV SIM_PORT=9000 PYTHONDONTWRITEBYTECODE=1
EXPOSE 9000
HEALTHCHECK --interval=15s --timeout=3s --start-period=5s --retries=3 \
    CMD wget -qO- "http://localhost:${SIM_PORT}/health" >/dev/null || exit 1
CMD ["python3", "/app/server.py"]
