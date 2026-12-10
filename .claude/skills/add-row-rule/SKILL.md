---
name: add-row-rule
description: Add or change a CSV row validation rule for the contact import (for example a new required column, length limit or format check). Use when the user asks to reject or accept certain CSV rows differently.
---

# Add a row rule

1. Ask for the exact rule if it is not stated: which column, what is valid, and the snake_case reason code for rejected rows.
2. Put fixed values (lengths, patterns, header columns) in `App\Support\ContactCsvSchema`; never inline them in the validator or service.
3. Implement the check in `App\Services\ContactRowValidator::rejectReason()` as one small early return, keeping the existing order unless the user asks otherwise.
4. A header change also updates `ContactCsvSchema::HEADER`, the row mapping in `CsvImportService`, the migration (via the `new-migration` skill) and README usage.
5. Tests: a unit case in `tests/Unit/ContactRowValidatorTest.php` for the new reason, and a feature case showing the row lands in `metadata.errors` with its line number.
6. Run pint, phpstan and pest; report the rule, the reason code and the results.
