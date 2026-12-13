---
name: plan-template
description: Write an implementation plan for this lab repo in the team format. Use whenever you are in plan mode, or are about to plan a multi-file or unclear task, before calling ExitPlanMode.
---

# Plan template

1. Read first: the files you expect to touch, the `.claude/rules/` that apply to them and their existing tests. Plan mode is read-only; only the plan file may be written.
2. Unclear requirement: ask the owner before writing the plan, one question per decision with a recommended option. Never guess a reason code, column name or behaviour.
3. Write the plan with exactly the template below, in English. One screen (about 40 lines); only the recommended approach, no list of alternatives.
4. Self-check before ExitPlanMode:
   - Could a reviewer predict the diff from it? Every file to change is listed.
   - Every new or changed interface is named: signatures, config keys, columns, metadata shape, reason codes.
   - Every visible behaviour change is listed, or "None".
   - Verification names the tests to add and the commands to run.
5. After approval: rename the plan file in `docs/plans/` to `<level>-<task>.md` (for example `l3-duplicate-email.md`) and copy it into the PR's Plan section. If the direction changes later, update this file first and get it re-approved.

## Template

```markdown
# Plan: <task in one line>

## Context
Why this change, what prompted it, the intended outcome. Decisions the owner already made.

## Approach
Numbered steps. Name the `.claude/rules/` rule a step follows where it matters.

## Files and interfaces
| File | Change |
|---|---|
| `path/to/File.php` | what changes; new signature if any |

## Behaviour changes
What a user or reviewer will see differently (stored data, statuses, errors, logs). "None" if none.

## Out of scope
What this plan deliberately does not do.

## Verification
- Tests to add, one line each.
- `./vendor/bin/pint --test`, `./vendor/bin/phpstan analyse --memory-limit=1G`, `./vendor/bin/pest`
```
