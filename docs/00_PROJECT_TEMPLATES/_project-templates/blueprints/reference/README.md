# blueprints/reference/ — Carried-over assets from AI_CINEHAUS_Cinemasystem

Raw, proven material from the source project, kept for direct reuse. These are
**references**, not active blueprints — the generalized blueprints govern; these
supply copy-ready content.

| Item | What it is | Use |
|---|---|---|
| `php-templates/` | 19 copy-ready files (PHP/PDO, Compose, Dockerfile, vhost, phpcs, ruff, editorconfig, gitignore, env.template, ci.yml, Makefile, `core/` skeleton) | scaffold a PHP reference project (`language-stacks/php-reference.md`) |
| `agent-md-full-template.md` | the full AGENTS.md template with placeholder checklist + self-evolution protocol | start a project `AGENTS.md`; fill the `«…»` slots |
| `lessons-from-cinehaus.md` | the 10 design principles + 20 optimization lessons extracted from the source | rationale + checklist in one page |

## Notes
- File names without a leading dot (`editorconfig`, `gitignore`, `env.template`) are
  intentional so they stay visible in the template repo; the `bootstrap.sh` renames
  them on copy.
- These assets are PHP-flavored. For other stacks, follow
  `language-stacks/stack-agnostic-core.md` and adapt the shapes, not the syntax.
- The template repo's **own** structure (roles/tiers/workflows/finops/skills) is the
  generalization of what these assets proved in practice.
