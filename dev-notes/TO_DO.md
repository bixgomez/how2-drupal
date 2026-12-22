# however to do

Actions that are ours to take. Delete done items. Seeded on 2026-10-22 from the existing branch logs; confirm each against current state.

## Enhancements from the 2026-08-14 call

Master plan (decisions, implementation notes, acceptance criteria, phases): `2026.10.22a--enhancements/how2-however-enhancements-summary-plan.md`. Call record with timestamps: `2026.10.22a--enhancements/2026.08.14--enhancements-conversation-summary.md`.

Suggested order from the plan: Phase A inspect and baseline; B items 1, 2, 7; C items 3, 5; D items 4, 6; E editorial review and release. Reorder by code dependencies.

- [ ] Inventory which of the 24 issue PDFs exist; list the missing ones for the editorial team.
- [ ] Editorial acceptance testing with Judith, Heather, and Bianca before the January 2027 target.

- [ ] Editorial (Heather): convert the fake-indent quotes in "Barbara Guest and Lyric Atmospheres" (node 1883) to Block quote, and remove the typed leading spaces in the 13 double-indented quotes on 7 pages (list in the 2026-12-01 item 6 log entry).
- [ ] Facsimiles (item 4): deployed 2026-12-01; confirm the viewer in a browser (first, middle, last page; keyboard; touch).
- [ ] Article navigation: button order done (Issue TOC, section, html archive at far right). Author name on articles with no section: on hold; the 2026-12-02 update email asked the editors to choose between showing every contributor in the row or leaving the row as is (see the 2026-11-04 item 7 entry).

## Fixes

- [ ] Commit and deploy the issue page PDF guard (`2026.12.13a--issue-pdf-guard/`), then confirm `/however/v1/n3` loads on the public site.

## Content-type consolidation

Status and verified counts: `2026.10-22--however-how2-consolidation/2026.10-22--however-how2-consolidation.md`.

- [ ] Confirm the draft Drush-only migration plan in the 2026.10-22 log, then decide before building: how existing `page_facsimiles` nodes relate to migrated issues; hook side effects during migration; how legacy URL aliases carry over; the mapping from legacy bundle to the two `journal` nodes for `field_journal` on volumes; content freeze during the production run.
- [x] Step 4 volumes: dry run, `--apply` (9 created, nids 1365 to 1373) and read-only verification done locally on 2026-10-22.
- [ ] Optionally test `ddev drush how-migrate-rollback volume` (dry run, then `--apply` and a re-run of `how-migrate-volumes --apply`) on the local site before building the issue stage; Claude does not run Drush commands.
- [x] Step 5 (issues): done locally 2026-10-22 (40 issues, 39 facsimile pages copied, verified). Code is not committed. Confirm the verify script's closing line.
- [ ] Optional: normalize the capitals in the copied facsimile titles ("however", "how2" vs "However").
- [x] Facsimile approach decided 2026-10-22: every migrated issue keeps the facsimile page its legacy issue has; copied inside `how-migrate-issues`.
- [ ] Step 8 prerequisite: compare `field_section` with `field_sections_however` (10 and 24 issues) and `field_how_2_sections` with `field_sections_how2` (12 and 15) before deciding what fills the unified `field_sections`.
- [x] Step 6 (sections): done locally 2026-10-22 (195 created, verified, no problems). Code is not committed; config for `section_links.field_unit` was imported (cim) before the dry run.
- [ ] Optional: run `ddev drush queue:run entity_reference_revisions_orphan_purger` to delete paragraphs orphaned by the issue rollback; do the same after any rollback.
- [ ] Links pass (step 8): one How2 piece paragraph points at a deleted node, and 22 pieces have an empty reference (2 How(ever), 20 How2); decide how to report them.
- [x] Step 7 (articles): done locally 2026-10-23 (525 created, verified, no problems). Code is not committed.
- [ ] Presentation layer for the unified types (see the 2026-10-23 entries in the log). Done in code: preprocess functions, `get_article_sections()`, journal_toc, 25 unified view displays, 13 unified content templates and 3 field templates, render-parity script. To do: Richard imports the config and checks the pages; the links pass (step 8) so that pieces, volumes and issues are filled; run the parity script; the six views that name legacy bundles; the Search API configuration; unpublish the legacy nodes at cutover; decide whether How2 section bodies should show.
- [ ] The main menu volume dropdown lists each volume twice while legacy and unified volumes are both published.
- [x] Alias swap inside each stage: built, tested, and rehearsed locally 2026-10-23 (all four stages rolled back and rerun; 806 alias sets swapped, no problems). Code and config are not committed.
- [x] The 2 unified articles with pathauto state 'keep' are How(ever) articles 1141 and 1142 (unified 2932 and 2933): their deleted section 'about' is dropped, so the pattern would now give `/however/v1/n1/editorial-notes`, but they keep the original `/however/v1/n1/about/editorial-notes` form. Expected; the URLs are preserved. Revisit only if those two should lose the `about` segment.
- [ ] Plan a second pass for forward references (`volume.field_issues`, `issue.field_sections`, the `subsection` paragraph's section reference) and for recreating embedded paragraphs with remapped targets.
- [ ] Migrate content from the legacy paragraph types into `section_links` and `subsection`.
- [ ] Migrate content from the legacy node types into `volume`, `issue`, `section`, and `article`.
- [ ] Migrate `field_journal_name` data to the unified nodes; do not drop the field from the unified types until the migration is verified.
- [ ] Refactor `HoweverCustomizationsCommands.php` to use shared helpers (`syncContentFields()`, `queryBundlesByType()`, batch handler); the other refactoring steps are done.
- [ ] Facsimile decision must also cover rollback: deleting an issue deletes the facsimiles that reference it, so a rollback of re-pointed facsimiles has to re-point them back first (see the 2026.10-22 log, step 3).
- [ ] The 39 existing `page_facsimiles` have no `field_journal` until they are saved again or re-pointed in the migration (a save fills it; verified).
- [ ] Migration: map `field_journal_pdf` to `field_issue_pdf` for issues; the unified issue's templates should read `field_issue_pdf`.
- [ ] Import the config that adds the unified `issue` to the target bundles of `field_issue_reference` on `page_facsimiles` (written 2026-10-22, not yet imported) before migrating issues.
- [ ] Decide whether `field_journal_page_images_media` should also be renamed on the unified types (module code reads it; see the 2026.10-22 log).
- [ ] Before deploying the config to staging or production, check whether `jquery_ui`, its three sub-modules, and `tour` are still enabled and on disk there; a full import would uninstall them. (Locally they were enabled in the database without code on disk; the 2026-10-22 import removed those entries.)
- [ ] Migration: set `field_journal` on every migrated node from its legacy bundle, including nodes with no parent.
- [ ] Add `#[RunTestsInSeparateProcesses]` to the existing navigation test, and a legacy-bundle facsimile test.
- [ ] Ask the editors whether a section can belong to several issues (recurring sections such as "alerts(" appear to), which decides whether an article's issue comes from its own field or its section.
- [ ] Decide what to do before migrating with: 19 issues with custom titles, 28 nodes with no parent, 16 articles pointing at deleted sections, 28 articles whose issue differs from their section's issue, and 3 articles with an issue but no volume (list: `2026.10-22--however-how2-consolidation/premigration-exceptions.csv`).

- [ ] Editorial, after cutover: How2 article 1207 (unified 2964) has a URL as its title, so its alias is `/how2/v1/n1/alerts/httpsarchivehoweverhow2archiveorgarchiveonlinearchivev111999egadadhtml`. Kept as is by the migration (public URLs preserved). Ask the editors for a real title; then give the article a new alias and keep the old one as a redirect.

## Content reconciliation

- [ ] Run the production dry run with `--create-missing`, then apply, so the 9 missing nodes are created.

## Environment

- [ ] Run a full `ddev drush cex` so `config/` matches the 2026-10-28 module updates and the media thumbnail fix, then commit; production needs the thumbnail fix too.
- [ ] Deploy the 2026-10-28 Drupal updates (core 11.4.11, `symfony/runtime` allowed as a Composer plugin) to staging and production; check production's current core version first, since the local audit included a critical core advisory (SA-CORE-2026-014).
- [ ] Fix the Footnotes filter config schema errors on the `basic_html`, `plain_text`, and `restricted_html` text formats.
- [ ] Investigate the 2026-10-26 PHP error: `getTitlePatterns()` on null in `_however_customizations_generate_title()`.
- [ ] Update the DDEV project type in `.ddev/config.yaml` (`drupal10`) to match Drupal 11 core, if appropriate.
- [ ] Record the Git remote and default branch in `AGENTS.md`.
- [x] Step 8 links pass: built, tested, and run locally 2026-10-23 (123 nodes linked, verified, no problems). Not committed.
- [ ] Compare the unified pages with their /old twins (volume, issue, articles, How(ever) pages), then run the render-parity script (`presentation_render_parity.php`) and fix differences. Subsection teasers and the admin tabs bar are already fixed (2026-10-24).
- [x] Text links: 110 `/node/N` links in 19 unified nodes rewritten to unified nodes (`how-migrate-textlinks`, 2026-10-24). Not committed.
- [x] Redirect subscriber for `/node/OLD` to the unified twin, and `/node/N` of unified nodes to their alias: built, tested, switched on locally at 302 (2026-10-24). Not committed.
- [ ] Cutover: switch `redirect_status` to 301 (`ddev drush cset however_customizations.settings redirect_status 301 -y`), keep the migration map table after cutover, and import `config/however_customizations.settings.yml` with the rest.
- [ ] If the comparison shows a difference: add a journal class (however or how2) to unified nodes and key the How(ever)-only CSS rules (full-mode section and article widths, page-image widths) on it.
- [ ] Check the `issue.full` view display: disabled for How2 legacy only, enabled in the unified display.
- [ ] Commit the code repo (last commit 53fdad40; tabs fix, redirect subscriber, text link rewriter, tests are uncommitted).
