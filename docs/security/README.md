# Security specifications

These rules are already in use. Add a file here for each site or feature that needs more.

## Code

- Sanitize input and escape output.
- Check nonces and capabilities on every action that changes data.

## Secrets and data

- Never commit credentials, database dumps or `uploads/`. `.gitignore` leaves out the usual files, such as `.env`, `*.key` and `*.sql`, but check each commit.
- Scripts read logins from environment variables, never from a file in the repository.

## Deployment

There is none: this repository uploads nothing. Work is local only until a staging site is agreed.
