# AGENTS.md

## Agent skills

### Issue tracker

Issues tracked in GitHub Issues via the `gh` CLI. See `docs/agents/issue-tracker.md`.

### Domain docs

Single-context: root `GLOSSARY.md` and `docs/adr/`. See `docs/agents/domain.md`. Neither exists yet; proceed silently until created.

## Repo shape

Docs-only repo (no application code yet). Active docs, written in Indonesian:

- `docs/srs.md` — single source of truth for **what** the system must do (requirements, defaults, business rules, acceptance criteria).
- `docs/sdd.md` — **how** it is designed (architecture, data, routes, tests, decision log E1–E60).
- `docs/CHANGELOG.md` — history of doc/design changes (D.1–D.12) and architecture decisions; not binding.

Do not duplicate content between docs. SRS §1.6 lists which doc owns each topic and the canonical ID map (one rule defined at one ID; everything else references that ID). When docs conflict: SRS wins on **what**, SDD wins on **how**.

## Editing requirements

- Write requirements in controlled Indonesian: **harus** (must), **boleh** (may), **tidak boleh** (must not); conditional uses EARS: *"Bila [kondisi], sistem harus [respons]."*
- Every ID must be defined before anything references it: table first cell (`FR-*`, `NFR-*`, `BR-*`, `AC-*`, `TBD-*`, `E*`) or numbered heading (`### 1.2 ...`). Ranges like `FR-AUTH-01–09` expand to each ID.
- New/changed requirement: update SRS first, then SDD, then add a CHANGELOG entry and link it in SDD §10 traceability matrix.
- Bump version refs together: `docs/srs.md` header + §1.6, `docs/sdd.md` header, CHANGELOG entry (currently SRS v2.0 ↔ SDD v0.11).

## Verification

From repo root (Node 22, same command as `.github/workflows/docs.yml`):

```
node docs/scripts/check-doc-refs.mjs
```

Checks ID and `§` references in `docs/srs.md` and `docs/sdd.md` resolve to definitions; pass file paths to narrow.
