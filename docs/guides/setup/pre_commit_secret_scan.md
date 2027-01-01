# Pre-commit secret scan (Dev setup, F-153)

> The quality gate (`dev_and_test/tests/quality_gate.sh`) runs
> `python3 dev_and_test/tools_dev/secret_scan.py` on every change. For local
> protection a human operator can enable the same check as a git pre-commit
> hook. The AI never writes git hooks (AGENT.md §11c).

## Enable locally (human action, Dev/Test only)

```bash
cat > .git/hooks/pre-commit <<'EOF'
#!/usr/bin/env bash
set -euo pipefail
cd "$(git rev-parse --show-toplevel)"
python3 dev_and_test/tools_dev/secret_scan.py
EOF
chmod +x .git/hooks/pre-commit
```

## What the scanner checks

- Cloud/API token shapes (AWS key ids, GitHub tokens, Slack tokens,
  OpenAI-style keys, PEM private-key blocks).
- Generic `password` / `secret` / `api_key` literal assignments, with a
  placeholder + environment-lookup allowlist (`REPLACE`, `changeme`,
  `example`, `getenv`, `${…}`, …).
- `.gitignore` carries the `.env` guard (`.env` never lands in the repo).

Fictional demo credentials remain in `test_credentials.md` (exempt by design).
Real secrets live only in `.env` / the environment (`.env.example` documents
the variable names).
