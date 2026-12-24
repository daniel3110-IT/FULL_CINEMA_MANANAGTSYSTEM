<!-- tier: opt,T2,T3,T4 | deps: - | load-when: repo with history | acceptance: commit-msg hook enforces format; changelog generated -->

# Blueprint — Commit Conventions & Changelog

> **Problem it solves:** unscannable history (`fixes`, `changes`) and revision markers
> (`// Rev. NN`) scattered in code instead of a readable changelog. **Rule:**
> Conventional Commits + an auto-generated CHANGELOG; history lives in git, not comments.

## 1. Commit message format

```
<type>(<scope>): <subject>

[optional body]

[optional footer(s)]
```

| Type | Use |
|---|---|
| `feat` | new feature |
| `fix` | bug fix |
| `refactor` | no behaviour change |
| `perf` | performance |
| `test` | tests only |
| `docs` | documentation |
| `build` | build/deps |
| `ci` | pipeline |
| `chore` | maintenance |

**Breaking change**: add `!` after type/scope (`feat(api)!: …`) and a
`BREAKING CHANGE:` footer.

## 2. Subject rules
- Imperative mood ("add", not "added").
- ≤ 72 characters.
- One logical change per commit (mirrors the vertical-slice — one green slice = one commit).

## 3. Enforcement
- `commit-msg` hook validates the format (commitlint or a small script).
- CI fails on non-conforming messages (at least on `main`).

## 4. CHANGELOG
- Auto-generate from commit types (`feat`→Added, `fix`→Fixed, `BREAKING`→Changed).
- Keep-a-Changelog format; version the releases (SemVer).
- **No revision markers in source comments** — the changelog + git log are the history.

## 5. Versioning
- SemVer: `MAJOR.MINOR.PATCH`.
- Breaking → MAJOR; feature → MINOR; fix → PATCH.
- Tag releases (`vX.Y.Z`); release notes generated from the changelog.

## 6. Anti-patterns (source-project lessons)
- Messages like `fixes`, `changes`, `update` (no signal).
- `// Rev. 44:` markers in nearly every source line (clutter, unmaintainable).
- Mixing several concerns in one commit (unrevertable).

## 7. Acceptance
- [ ] `commit-msg` hook enforces the type/scope/subject format.
- [ ] Breaking changes marked with `!` + `BREAKING CHANGE:` footer.
- [ ] CHANGELOG auto-generated; releases tagged SemVer.
- [ ] No revision markers in source; history is in git + changelog.
- [ ] One logical change per commit.
