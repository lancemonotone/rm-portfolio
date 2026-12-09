## Agent skills

### Deploy / production files

Theme files deploy to rusmiller.com via GitHub Actions on push to `main` (`.github/workflows/deploy.yml`). Do not FTP or curl-upload this theme. `rm-blocks` deploys from its own repo the same way. Remaining `wp-content` still uses VS Code SFTP. For prod **content** only, use wp-admin / browser. After a merged task, check out `main` and pull in both repos so local matches GitHub.

### Issue tracker

Issues live in GitHub Issues on `lancemonotone/rm-portfolio` (via `gh`). See `docs/agents/issue-tracker.md`.

### Triage labels

Canonical defaults (`needs-triage`, `needs-info`, `ready-for-agent`, `ready-for-human`, `wontfix`). See `docs/agents/triage-labels.md`.

### Domain docs

Single-context: root `CONTEXT.md` + `docs/adr/`. See `docs/agents/domain.md`.

### Writing

Write PR descriptions, commit messages, documentation, and code comments in plain, natural developer language. Explain what changed, why it changed, and how it was tested. Keep it concise; avoid jargon, elaborate risk frameworks, unnecessary headings, and boilerplate. Include deployment considerations when relevant, and distinguish verified results from assumptions. Prefer straightforward terms such as "rollback" and "affected areas" over labels such as "Merge Danger", "Door", or "Blast Radius".
