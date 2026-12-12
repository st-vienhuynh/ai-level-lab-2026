---
name: new-migration
description: Create a new database migration in this lab repo (new table, new column, index or status enum). Use when the user asks to add or change a table or column.
---

# New migration

1. Confirm the table and columns with the user if the request does not name types, nullability and indexes.
2. Create the file with `php artisan make:migration <verb>_<thing>_table`. Never edit a migration already on `main`.
3. Follow `.claude/rules/migrations.md` (index filtered columns, int-enum status, working `down()`).
4. If a status column is added or changed, add or update the enum in `app/Enums` and the model cast in the same change.
5. Verify:
   ```bash
   php artisan migrate:fresh && php artisan migrate:rollback && php artisan migrate
   ./vendor/bin/pest
   ```
6. Report the migration file, the columns added and the verify output.
