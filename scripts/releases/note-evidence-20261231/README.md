# Private attachments to customer notes

The account tab loads the owner's national ID inline through the existing guarded and audited POST. The card dialog and all other roles keep their access boundaries. Staff may add images or PDFs to a new note or to an editable text note. Adding files seals the note. Attach more files through a separate note. Read access requires the staff session and matching customer, note and attachment. The local private disk stores encrypted originals. Verify the SHA-256 digest after decryption. Keep the application encryption keys recoverable through the existing private recovery process and retain both the database and storage/app/private/note-evidence when restoring.

## Deployment

This application release covers exactly six files and one additional staff GET route. Run enroll.py check against a capsule built from the pinned Git content and guard.py verify. Check the original routes, private storage and the approved additive schema separately. Only with explicit owner authorization, apply exactly website/database/migrations/2026_12_31_060500_create_customer_note_attachments_table.php from the pinned source using the Laravel migrator with a single absolute file path. Its SHA-256 is 7fce3a9c0d37551f6b687519f8fc5e24465de6c717c57a48e6b772a069bfb73c. Never run other pending migrations. Confirm both restricted foreign keys and the ledger entry. Then enroll.py install with the checked capsule, guard.py install and activate.py for the recorded attempt. Check both pools, guest redirect and account UI without attaching any test records to production.

Run the account and role suites against synthetic data. Check model and database protections with a disposable MariaDB instance. Reject damaged originals and restore from verified backup if needed.

## Rollback

Inspect the journal first. Use guard.py rollback from the same private working directory and activate.py with --phase before. Preserve the table, encrypted originals and keys. If there are populated records do not restore an older, editable notes interface over them. Keep those notes protected and correct forward. No automatic schema rollback or data deletion.
