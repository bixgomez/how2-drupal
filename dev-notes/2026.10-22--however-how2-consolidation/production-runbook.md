# Production run: checklist (draft, 2026.10.25)

Draft from what we built and rehearsed locally. Not yet rehearsed on a copy of
the live database. Commands run with Drush by Richard. Replace `ddev drush`
with the production Drush call. Verify scripts are run as:

    drush ev "$(tail -n +2 <path to the script in test-scripts/>)"

Stop at any step that reports a problem. Every stage has a rollback; the legacy
nodes are never changed or deleted by any step.

## A. Before the day

- [ ] Commit and deploy-ready: code repo committed; config exported (`cex`); the
      module, theme, and `config/` are what will be deployed.
- [ ] Rehearsal on a copy of the live database (restore it locally, then run
      sections C to F). Record counts and timings; fix anything found.
- [ ] Decide what the live deploy does about `jquery_ui`, its three
      sub-modules, and `tour` (a full import would uninstall them if they are not
      enabled there); check before importing.
- [ ] Check the unused views (article_section, metadata_reference_list,
      section_links_reference, section_reference_for_article_node) and delete or
      update them.
- [ ] Check that unpublished nodes are hidden from search (Entity status
      processor on the index); add it if not.
- [ ] Answer the editorial questions (see TO_DO.md): How2 section bodies; a
      section in several issues; the 3 dropped deleted-node entries; the 22 empty
      piece references; article 1207 with a URL as its title (after cutover).
- [ ] Build the validation command and the map export (not built yet).
- [ ] Tell the editors the date and the content freeze window.

- [ ] Ask who has been editing live directly (live-only content types
      `external_link` and `pdf_archive`, fields `field_legacy_html_archive` and
      `field_journal_pdf`, the main menu, all created or changed in July 2026),
      and ask them to stop until cutover. Their config is now carried in the repo
      (see the log, "Live drift found by the first production attempt").

## B. The day: preparation

- [ ] Content freeze: editors stop editing.
- [ ] Maintenance mode on.
- [ ] Back up the whole site on the live server, after maintenance mode and the
      freeze are on. Rehearsed 2026-10-25 (archive 356M, database.sql 116M,
      verified): `drush archive:dump` exists on the live server (Drush 13.7.4).
      Work from `/var/www/html/drupal`. With no part flags it packs code, files,
      and the database into one `.tar.gz`. Not included: `.git`, `vendor`,
      composer-installed packages; the files part skips the generated css, js,
      styles, and php folders. A restore therefore needs a `composer install`.

      Three things went wrong on the rehearsal; the command below handles them:

      1. Drush refuses to archive `web/sites/default/settings.php` because it
         holds the database credentials, so exclude it with
         `--exclude-code-paths=web/sites/default/settings.php` and copy it
         separately (below).
      2. PHP's command-line memory limit (128M) is too small; Drush loads the
         database dump into memory and dies. Raise the limit for this one
         command. `vendor/bin/drush` and `vendor/drush/drush/drush` are shell
         wrappers, so `php -d` only works on `vendor/drush/drush/drush.php`.
      3. The `mysqldump` message about the PROCESS privilege is harmless.

      Do not write the archive to `..` (that is `/var/www/html`, root-owned and
      possibly web-served). Use the home directory; check `df -h ~` first (32G
      was free), and note the site files are about 353M.

          cp -p web/sites/default/settings.php ~/DATE--settings.php.bak && chmod 600 ~/DATE--settings.php.bak
          php -d memory_limit=2G ./vendor/drush/drush/drush.php archive:dump --destination=$HOME/DATE--pre-migration.tar.gz --exclude-code-paths=web/sites/default/settings.php --description="Full backup before the How2 and HOW(ever) consolidation" --tags=pre-migration
          chmod 600 ~/DATE--pre-migration.tar.gz

      Verify before going on: the archive lists `MANIFEST.yml`,
      `database/database.sql` (tens of MB, not KB) and `files/`:

          tar -tzvf ~/DATE--pre-migration.tar.gz | grep -Ei 'manifest|\.sql'
          tar -xzOf ~/DATE--pre-migration.tar.gz MANIFEST.yml | head -30

      Then copy the archive and the settings backup off the server (scp from the
      Mac, to a folder outside the project, since the archive holds the
      database), and compare the local file size. Test one restore
      (`drush archive:restore`, on a local copy) before relying on it. If the
      restore test fails, fall back to `drush sql:dump --gzip --result-file=...`
      plus a tar of `web/sites/default/files`.
- [ ] Note the starting counts (legacy volumes, issues, sections, articles).

## C. Deploy

- [ ] Deploy the code (module, theme, config).
- [ ] `drush cr` after the deploy; if Drush cannot boot after new services,
      clear the cached container first (`TRUNCATE TABLE cache_container;`).
- [ ] `drush cim -y` (new bundles, fields, displays, pathauto patterns with the
      `/old` prefix for the legacy types, search index, editor permissions,
      `however_customizations.settings`, with `redirect_old_nids: false`).
- [ ] `drush cr`.

## D. Migrate (each stage: dry run, then execute, then verify)

Order matters. After each stage run its verify script.

1. Volumes
   - [ ] `drush how-migrate-volumes --dryrun`
   - [ ] `drush how-migrate-volumes --execute`
   - [ ] verify: `step4_verify_volumes.php`
2. Issues (also copies the facsimile pages)
   - [ ] `drush how-migrate-issues --dryrun`
   - [ ] `drush how-migrate-issues --execute`
   - [ ] verify: `step5_verify_issues.php`
3. Sections
   - [ ] `drush how-migrate-sections --dryrun`
   - [ ] `drush how-migrate-sections --execute`
   - [ ] verify: `step6_verify_sections.php`
4. Articles
   - [ ] `drush how-migrate-articles --dryrun`
   - [ ] `drush how-migrate-articles --execute`
   - [ ] verify: `step7_verify_articles.php`
5. Aliases
   - [ ] verify: `step8_verify_aliases.php` (legacy nodes under `/old`, unified
         nodes carry the original aliases); expect the 2 articles with the
         pathauto "keep" state (How(ever) 1141 and 1142).

## E. Links

- [ ] `drush how-migrate-links --dryrun`, then `--execute`
- [ ] verify: `step8_verify_links.php`
- [ ] `drush how-migrate-textlinks --dryrun`, then `--execute`; a second
      dry run must report 0 links to rewrite and 0 unmapped.

## F. Search and checks

- [ ] `drush sapi-c` then `drush sapi-i` (clear and rebuild the search index).
- [ ] Run the parity script (`presentation_render_parity.php`) and review
      the differences.
- [ ] Look at a sample by eye: a volume, an issue, a section with a
      subsection, an article, a How(ever) page, the main menu, search.
- [ ] Optional: `drush queue:run entity_reference_revisions_orphan_purger`
      (after any rollback).

## G. Switch over

- [ ] Redirects: `drush cset however_customizations.settings redirect_old_nids 1 -y`
      and `drush cset however_customizations.settings redirect_status 301 -y`.
      (A `cim` resets these to the repo file, so set them after the last import.)
- [ ] Fix the main menu (rehearsal 2026-10-25 found it changed by hand on live
      on 23 and 24 July 2026, by someone not yet identified). The volume dropdown
      is added by `hook_preprocess_menu()` only under main-menu items that link to
      a node of type `journal`. Live now has HOW(ever) pointing at `/` and How2
      pointing at node 1472 (the External Link node), plus two stop-gap children
      under HOW(ever) ("HOW(ever) Main Archive Page" and "Legacy Archive (1999)").
      At `/admin/structure/menu/manage/main`: point HOW(ever) at node 1290 and
      How2 at node 1291, then remove or disable the two children. Confirm with
      whoever built the stop-gap first. Check the dropdown lists each volume once
      after the legacy nodes are unpublished.
- [ ] Import the config that retires the legacy types for editors: `content_editor`
      loses create, edit, delete and revision permissions on the eight legacy types
      (how2_article, how2_issue, how2_section, how2_volume, however_volume,
      how_ever_article, how_ever_section, journal_issue), and those types are
      relabelled "Legacy: ...". The types themselves stay (nodes at `/old` and the
      rollbacks depend on them). Not hidden for administrators; an access hook
      would be needed for that. The same role change also removes `bypass node
      access` and `administer content types` from `content_editor` (they overruled
      every per-type permission, and the second one gave editors the Content types
      page); `create`, `edit`, `delete` and revision permissions for `journal` and
      `page_facsimiles` are added so editors keep working on those. Side effect:
      editors can view only their own unpublished nodes. The import should show 9
      updates (the role and the eight node types). Answer the prompt by hand.
- [ ] Unpublish the legacy nodes (they stay at `/old`). There is no command for
      this (one was written and dropped on 2026-10-28). Editors already cannot
      open, edit, or delete legacy nodes through the node access rule in the
      module, but anonymous visitors can still see published ones. Decide how to
      do it: bulk unpublish at `/admin/content` (filter by the eight "Legacy:"
      types, 50 per page), or write a command later. Then `drush sapi-c` and
      `drush sapi-i`. The search index has no "Entity status" processor, so
      confirm that unpublished legacy nodes do not appear in search results.
      Check the main menu
      no longer lists volumes twice and that search hides them.
- [ ] `drush cr`.
- [ ] Maintenance mode off.
- [ ] Spot check as an anonymous visitor: public URLs, `/node/N` redirects,
      search, menus; as an editor: edit a unified node, the tabs bar.
- [ ] Lift the content freeze.

## H. After

- [ ] Keep the migration map table (the redirects use it).
- [ ] Commit the notes; record the final counts and any problems in the log.
- [ ] Later: retire the legacy content types once everyone is sure.

## Rollback

- Whole migration: `drush how-migrate-articles --rollback`, then sections,
  issues, volumes (each asks to confirm; each restores the legacy aliases).
  Then turn the redirect flag off. Restore the backup if anything else is wrong.
- Links only: `drush how-migrate-textlinks --rollback`,
  `drush how-migrate-links --rollback`.
