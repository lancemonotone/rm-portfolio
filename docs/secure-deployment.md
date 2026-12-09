# Secure theme deployment

The deployment workflow uses explicit FTPS on port 21 at
`sv51.byethost51.org`, with strict certificate verification. Use the hosting
server hostname for TLS. The site-domain hostname in the local profiles failed
hostname verification. [cPanel FTP account settings](https://docs.cpanel.net/cpanel/files/ftp-accounts/)

On December 9, 2026, both local profiles using the shared account authenticated
over TLS 1.3 and listed files over an encrypted data channel. In a temporary
directory outside `public_html`, an 8 KiB upload matched its downloaded SHA-256.
Removing the test file preserved a sibling file, and the directory was removed.

## Cutover

- Check `FTP_USERNAME` and `FTP_PASSWORD` in both repositories. The verified
  local credentials still work. GitHub secret values cannot be compared locally,
  so replace them only if they differ or during a coordinated rotation.
  `FTP_SERVER` is no longer used by these workflows.
- Keep both existing deployment directories, exclusions, and the
  `.ftp-deploy-sync-state.json` file in each destination. Back up each state
  file before the first approved deployment. Review a dry-run file list
  separately before deploying if there is any doubt about what each state
  file tracks. The isolated transfer test did not read or alter either state file.
- Coordinate password rotation after the cutover because the previous connections
  used plain FTP. Update both repositories and any remaining local transfer
  profiles together. Rotation is separate from this workflow change.
- For remaining editor-managed files, switch the local profiles to the verified
  hostname on port 21 with explicit TLS and certificate verification. For
  VS Code SFTP, use `"protocol": "ftp"`, `"secure": true`, and
  `"secureOptions": {"rejectUnauthorized": true}`. Test a connection before
  re-enabling upload on save. Theme and plugin deployments use GitHub Actions.
  [VS Code SFTP configuration](https://github.com/Natizyskunk/vscode-sftp/wiki/configuration)

Only pushes to `main` and authorized manual runs from `main` can deploy.
The first runner-side FTPS connection remains to be verified through an approved
run. [FTP Deploy Action options](https://github.com/SamKirkland/FTP-Deploy-Action/blob/v4.4.0/README.md)
