# Agent lessons

Mistakes the agent made, and the rule or skill change that now prevents them.
Reviewed every sprint: remove entries whose fix is no longer needed.

| Date | What happened | Fix |
|---|---|---|
| 2026-12-12 | Asked to add "name must not contain digits", the agent used the `add-row-rule` skill but invented the reason code `name_contains_digit` instead of asking. | `add-row-rule` step 1 now says to stop and ask before editing, and never invent a reason code. |
