## Agent skills

### Deploy / production files

Theme files deploy to rusmiller.com via GitHub Actions on push to `main` (`.github/workflows/deploy.yml`). Do not FTP or curl-upload this theme. Remaining `wp-content` (plugins, other themes) still uses VS Code SFTP. For prod **content** only, use wp-admin / browser.

### Issue tracker

Issues live in GitHub Issues on `lancemonotone/rm-portfolio` (via `gh`). See `docs/agents/issue-tracker.md`.

### Triage labels

Canonical defaults (`needs-triage`, `needs-info`, `ready-for-agent`, `ready-for-human`, `wontfix`). See `docs/agents/triage-labels.md`.

### Domain docs

Single-context: root `CONTEXT.md` + `docs/adr/`. See `docs/agents/domain.md`.
