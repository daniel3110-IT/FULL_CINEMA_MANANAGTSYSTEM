# CINEHAUS simulation bundle image (Rev. 112) — Python 3 stdlib only, no pip.
# One container serves several simulator functions in parallel (bundle).
FROM python:3.12-alpine
WORKDIR /app
COPY server.py /app/server.py
ENV PYTHONDONTWRITEBYTECODE=1
HEALTHCHECK --interval=15s --timeout=3s --start-period=5s --retries=3 \
    CMD wget -qO- "http://localhost:${SIM_HEALTH_PORT:-9001}/health" >/dev/null || exit 1
CMD ["python3", "/app/server.py"]
