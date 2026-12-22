# however (HOW(ever) / How2 archive)

Drupal site for the digital archive of two feminist literary journals: HOW(ever) and its successor How2.  Facts below were checked against the code and notes on 2026-12-21 unless marked otherwise.

## Status

- The new site has not launched.  Visitors to `howeverhow2archive.org` see a "coming soon" maintenance page (HTTP 503) that links to the legacy archive.  This is deliberate.
- Editorial target: a basic public iteration of the HOW(ever) archive by the end of January 2027.
- The content-type consolidation is finished, per the notes: eight per-journal types became four shared ones.
- Production deployment of the 2026-12-04 core and module updates and the 2026-12-15 missing-PDF fix is not confirmed in the notes.  Check before assuming either is live.

## Platform and local development

- Platform: Drupal 11.  `composer.lock` has core 11.4.14; treat that file as the source of truth.
- Local environment: DDEV, project name `however-drupal`.  PHP 8.4, MySQL 8.0, nginx-fpm.
- DDEV project type in `.ddev/config.yaml` is still `drupal10`.
- Project root: `/Users/gilbert/Projects/SUNY Buffalo/however/`.  Web root: `web/`.
- Run Drupal commands through DDEV (`ddev drush`, `ddev composer`).
- The local site has often been left in maintenance mode, so anonymous local requests may return 503.
- Git: `origin` is `bixgomez/how2-drupal`; the default branch is `main`.  The `old` remote is the previous developer's repository; do not push to it.
- Branch names follow `YYYY.MM.DD--short-name`.
- Lando and Pantheon files are leftovers.  The site no longer uses either.

## Environments

- Production: `howeverhow2archive.org`, on a University at Buffalo library server, reached through the university VPN.  Project root there: `/var/www/html/drupal`.  There is no sudo access.
- Legacy archive: `archive.howeverhow2archive.org`, the original HTML site.
- Staging: none.  `however.osmarea.com` no longer exists (confirmed by Richard, 2026-12-21).  Older notes and the reconcile commands still mention it.
- Each environment keeps its own `settings.php` and `settings.local.php`.  Never track them in Git: a pull once overwrote production's copy and took the site down.

## Content model

Hierarchy: `journal`, `volume`, `issue`, `section`, `article`.

- Use the unified types: `volume`, `issue`, `section`, `article`.  Each carries `field_journal` (a reference to a `journal` node) and `field_journal_name` (`however` or `how2`).
- Eight legacy types remain, labelled "Legacy: ...", for administrators only: `however_volume`, `journal_issue`, `how_ever_section`, `how_ever_article`, `how2_volume`, `how2_issue`, `how2_section`, `how2_article`.  Do not build on them or delete them; the redirects and rollbacks depend on their nodes.
- Also in use: `page_facsimiles` (one per issue), `person`, `photo`, `page`.
- Unified paragraph types: `section_links`, `subsection`.  Shared types include `body_sections`, `references`, `person_bio`, `photo_caption`, `link_section_title`, `open_title_text`, and `journal_toc`.
- Public URLs: `/[journal]/v[volume]/n[issue]/[section]/[article]`.  Legacy nodes sit under `/old/...`.
- A contributor's bio belongs to the individual piece.  Never fill a blank one from the person page.
- Issue PDFs are in `field_issue_pdf` on `issue`; most issues have none, so templates must handle an empty value.

## Code locations

- Custom module: `web/modules/custom/however_customizations`.  It handles generated titles, number and journal syncing, previous and next navigation, facsimile pages, menu dropdowns, legacy access and redirects, and the `how-*` Drush commands.
- `src/Service/BundleConfiguration.php` in that module is the single source of truth for content-type relationships and field maps.
- The module's kernel and unit tests are in its `tests/` folder.
- `prf_ckeditor_footnotes` and `prf_references` are not enabled in the exported config.
- Custom theme: `web/themes/custom/however`.  Unified node templates are in `templates/content/unified/`; reusable pieces are in `components/`; preprocess code is in `however.theme`.
- Theme build: `npm run build`, or `npm run dev` for live reload, run in the theme folder.  It uses Tailwind CSS 4 and plain CSS, not Sass.  The output in `dist/` is committed.
- The module and theme READMEs are partly out of date: they describe the legacy content types, and the theme README still mentions Sass and Slick.
- `../original site/how2/` is a separate Git repository holding the original How2 HTML site.

## Configuration

- The config export and sync directory is `config/` in the project root.
- Before a full import on production, compare it with a fresh production export.  Production has been edited by hand before, and an import would have deleted live fields.
- `however_customizations.settings.yml` in `config/` has the old-node redirects off, with status 302.  A full import resets them to that, so check the production values first.
- Copy data before removing a field, and deploy the two steps separately.  On 2026-12-01 a removal reached production before its copy command had run; the text was recovered.

## Deployment

Used previously on production, from the project root, once `composer.lock` is committed and pushed:

1. `git pull`
2. `composer install` (never `composer update` there)
3. `./vendor/bin/drush updb -y`
4. `./vendor/bin/drush cim`, only when the release includes config, and only after reviewing the list of changes
5. `./vendor/bin/drush cr`

Back up the database first.

## Working rules for this project

- Ask before running Git, Composer, npm, or any linter or formatter.
- Richard normally runs Drush himself.  Commands that change the database or configuration (`updb`, `cim`, `cex`, `sql-*`, the `how-*` commands) need his approval, and agents never run them against production.
- Discuss new custom fields, content types, or user roles with Richard before creating them.
- Never commit database dumps or settings files.
- The GitHub repository is public.  Never write passwords, keys, hash salts, phone numbers, or email addresses in `dev-notes/`; use a placeholder such as `[REDACTED]`.  Before any commit, scan the changed notes for these and tell Richard what you find.

## Notes

- Site notes and branch logs are in `dev-notes/` in this folder.  This is the only copy; keep it up to date.  It is meant to be tracked in Git; `dev-notes/.gitignore` allows only Markdown, plain text, and Python files.  This site's old folder in the shared `/Users/gilbert/Projects/dev-notes/` repository no longer exists.
- Start with `PROJECT_OVERVIEW.md`, then `PROJECT_HISTORY.md`, `TO_DO.md`, and `OPEN_QUESTIONS.md`.
- `TO_DO.md` is partly stale: it still lists finished consolidation work.  Check the dated logs and the code before acting on an item.
- `2026.10.22a--enhancements/` covers the editorial team's August 2026 requests; `2026.10-22--however-how2-consolidation/` covers the content merge.
