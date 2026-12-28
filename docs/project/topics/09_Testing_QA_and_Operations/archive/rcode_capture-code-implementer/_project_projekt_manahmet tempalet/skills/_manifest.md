# skills/_manifest.md — Machine-readable skill index

> Format: `path | tier | trigger | outputs | acceptance`. Keep in sync with `README.md`.

```
spec-writing/SKILL.md  | all        | new feature / vague idea        | spec with ACs                  | every AC verifiable; sign-off recorded
report-audit/SKILL.md  | opt,T2,T3,T4 | audit / pre-release review    | findings register              | every finding has evidence+owner+severity
refactor/SKILL.md      | opt,T2,T3,T4 | code smell / structure change | behaviour-preserving diff+tests | full suite zero new failures; behaviour identical
testing/SKILL.md       | opt,T2,T3,T4 | need tests for a change       | unit/contract/integration tests | full suite green; new logic covered
debugging/SKILL.md     | all        | something broke                 | root cause + regression test   | regression test fails-before/passes-after; no side effects
finops/SKILL.md        | opt,T2,T3,T4 | cost concern / new AI feature | routing + budget + ledger      | ceiling set; ledger updated; routing documented
```

## Validate coverage (bash)

```bash
S="_project-templates/skills"
while IFS='|' read -r path tier trigger outputs accept; do
  case "$path" in \#*|"") continue;; esac
  p="$S/$(echo "$path" | xargs)"
  [ -f "$p" ] || echo "MISSING: $p"
done < <(grep '^[a-z]' "$S/_manifest.md")
echo "skills manifest check done"
```

Expected: `skills manifest check done` with no `MISSING:` lines.
