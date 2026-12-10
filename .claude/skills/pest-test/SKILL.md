---
name: pest-test
description: Write or extend Pest tests for this lab repo (feature tests for lab:import-csv, unit tests for validators and services). Use when the user asks for tests, coverage of a case, or a regression test for a bug.
---

# Pest test

1. Pick the level: pure logic → `tests/Unit/`; command, job, DB or storage → `tests/Feature/`.
2. Follow `.claude/rules/tests.md`. Reuse the helpers in `tests/Feature/Import/ImportCsvCommandTest.php` (`putImport`, `lastJob`) instead of copying them.
3. For a bug: write the failing test first, run it and show it fails for the right reason, then fix.
4. Group variants of one rule into a dataset (`->with([...])`) with a readable key per case.
5. Run `./vendor/bin/pest` and `./vendor/bin/pint --test tests`; report the new test names and the result line.
