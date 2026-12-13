# Levels

Personal lab for practising AI-driven development levels, for learning and testing only.
Each level is delivered as its own pull request with measured evidence.

| Level | Focus | PR | Evidence |
|---|---|---|---|
| L0 | Lab scaffold + secret baseline | #1 | 16 tests green, phpstan L8 clean, gitleaks hook + CI |
| L1 | Basic setup | #2 | CLAUDE.md (init, trimmed 48 → 20 lines), 3 scoped rules, 3 skills |
| L2 | Advanced setup | #3, #4 | Dev Container on the CI image; first green build in sandbox 176 s setup + 11 s checks; Context7 MCP (remote, no key, usage rules in CLAUDE.md), used twice for library docs with only library names sent; lessons log started |
| L3 | Plan-first | #5 | Plan-first rules in CLAUDE.md, PR template records approval and drift; tracking below |
| L4 | Isolation | in progress | worktree-new/remove scripts (own worktree, branch, schema, port, Redis prefix; max 3), sandbox config; sandbox run not measured yet (host disk full) |

## L3 tracking
One row per multi-file PR from L3 on. Targets: 100% with an approved plan, under 10% needing a second design round.

| PR | Task | Plan approved before code | Design rounds |
|---|---|---|---|
| #5 | Reject duplicate emails in the import | Yes, plan mode, approved 2026-12-13 | 1 |
| level/l4-isolation | One isolated worktree per task | Yes, plan mode, approved 2026-12-13 | 2 (re-approved once: root .env is shared with the host) |
