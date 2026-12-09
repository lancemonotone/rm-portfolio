# Secure theme deployment

The current workflow uses plain FTP on port 21. Public DNS for rusmiller.com
delegates to iFastNet nameservers. iFastNet documents SSH and SFTP on its VPS
plans and cPanel on several hosted plans. The site's plan, deployment hostname,
and enabled services require confirmation through the hosting account or iFastNet
support. [iFastNet VPS plans](https://ifastnet.com/portal/vpshosting.php)
[Hosting control panels](https://ifastnet.com/ThirdPartyDataProcessors.pdf)

Local VS Code transfer profiles use port 21 and provide no evidence of TLS
or SSH support. The GitHub workflow reads credentials from repository secrets.

## Explicit FTPS

In cPanel, open **Files → FTP Accounts → Configure FTP Client** for the
deployment account. Ask iFastNet support whether that account accepts explicit
TLS on its control and passive data connections and which hostname matches the
certificate. Confirm that GitHub-hosted runners can reach the passive port range.

Confirm the provider's TLS hostname, port, passive data connectivity from GitHub
runners, and whether the theme-scoped FTP account can use TLS. cPanel documents
using the hosting server's hostname for certificate validation. With approval,
set the existing action to `protocol: ftps` and `security: strict`. Use the
provider-specified port. If the service requires implicit FTPS, use
`ftps-legacy` with its separately confirmed port.
[cPanel FTP accounts](https://docs.cpanel.net/cpanel/files/ftp-accounts/)
[FTP Deploy Action configuration](https://github.com/SamKirkland/FTP-Deploy-Action/blob/v4.4.0/README.md)

## SSH or SFTP

In cPanel, check **Security → SSH Access → Manage SSH Keys**. If the
menu is absent, ask support whether the current plan can enable jailed SSH or
SFTP and whether it can restrict access to the theme directory. Ask for the
SSH port, host key fingerprint, and whether key-only login and rsync are available.

Confirm SSH access for this plan, the login, the port, and whether a restricted
deployment user can write the theme directory. Authorize a dedicated key and
verify the host key fingerprint through the provider before pinning it in the
workflow's known_hosts. Store the private key in GitHub Secrets. Use SFTP on an
SFTP-only account or rsync over SSH if shell access and rsync are available.
cPanel's SFTP service uses an SSH account.
[cPanel SFTP configuration](https://docs.cpanel.net/knowledge-base/ftp/how-to-configure-your-sftp-client/)

Test the file list and transfers in an isolated staging directory. Check
permissions, deletion scope, and the existing FTP sync state before switching
production. Verify PHP can write assets/build or serve its source fallback,
retain a rollback copy, and rotate the credentials previously used for plain FTP.
