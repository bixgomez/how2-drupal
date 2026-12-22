# Server Troubleshooting Session

## 2026-02-11 Session Notes

### 2026-02-11 ~Afternoon

**Issues encountered and resolved:**

1. **Missing hash_salt in settings.php**
   - Running `drush cr` failed with error: "Missing $settings['hash_salt'] in settings.php"
   - Solution: Added hash_salt to settings.php on the server
   - Generated using: `php -r "echo bin2hex(random_bytes(32)) . PHP_EOL;"`

2. **Site unreachable - ERR_CONNECTION_REFUSED**
   - Initially thought it was a database or PHP issue
   - Tested static HTML vs PHP files to diagnose
   - Eventually discovered the site loaded fine on phone but not computer
   - **Root cause:** Cisco VPN connection to UB was blocking access to the site
   - **Solution:** Disconnecting and reconnecting VPN resolved the routing issue

3. **settings.php tracked in git**
   - settings.php should not be in version control (contains sensitive data)
   - Added `web/sites/default/settings.php` to .gitignore
   - Ran `git rm --cached web/sites/default/settings.php` to remove from tracking

4. **Merge conflict on server**
   - Pulling changes to server caused conflict in `config/system.maintenance.yml`
   - Richard resolved the conflict manually with nano
   - Committed and pushed resolution

5. **Maintenance mode**
   - Site was put into maintenance mode via Drupal config
   - Can be toggled at `/admin/config/development/maintenance` or via drush:
     - ON: `drush state:set system.maintenance_mode 1 && drush cr`
     - OFF: `drush state:set system.maintenance_mode 0 && drush cr`

**Cleanup performed:**
- Deleted temporary test files: `web/test.php`, `web/index_save01.html`

**Notes:**
- GitHub Dependabot flagged 6 vulnerabilities (4 high, 2 moderate) - to be addressed later
- Site is hosted on SUNY Buffalo server, not Linode
- Richard does not have sudo access on the server
- VPN quirk: May need to disconnect/reconnect VPN if site becomes unreachable again
