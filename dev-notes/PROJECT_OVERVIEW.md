# however project overview

## Files here

- `PROJECT_OVERVIEW.md`: this file; structure, stack, environments, locations.
- `PROJECT_HISTORY.md`: dated milestones and decisions across branches.
- `OPEN_QUESTIONS.md`: items waiting on someone else.
- `TO_DO.md`: actions that are ours to take.
- Dated branch folders (`YYYY.MM.DD--name/`): detailed logs, one per branch.
- `2025.11.25--however-how2-project-summary/`: overview and conversation history for March 2025 through February 2026.
- `2026.03.20--accomplishments-summary/`: summary of module, theme, and infrastructure work from November 2025 to March 2026.
- `2026.10.22a--enhancements/`: master plan (`how2-however-enhancements-summary-plan.md`), call summary, and transcript for the August 14 enhancements conversation.
- `2026.06.02b--however-how2-consolidation/`: strategy, game plan, refactoring plan, and module-change documents for the content-type consolidation.
- `original site/how2/`: archive of the original How2 site.

## What the project is

A Drupal site that preserves two literary journals, How(ever) and its successor How2. It presents volumes, issues, sections, articles, and page facsimiles with clean, navigable URLs. Stakeholders on the editorial side are Judith and Bianca; Richard is the lead web developer.

## Stack

- Drupal core 11.3.x (see `composer.lock`), PHP 8.4, MySQL 8.0.
- Local development in DDEV (project `however-drupal`, docroot `web/`).
- Custom theme `however` using Twig components, Tailwind CSS 4, Sass/SCSS, and PostCSS, built with a custom `process-css.js` script.
- Contrib modules in use include Paragraphs, Layout Builder, Pathauto, Search API with Facets, Field Group, Components, and Footnotes.

## Environments

- Local: DDEV, project root `/Users/gilbert/Projects/SUNY Buffalo/however/`.
- Public site: `howeverhow2archive.org`, on a university library server (project root `/var/www/html/drupal`).
- Staging copy: `however.osmarea.com` (project root `/var/www/html/however`, web root `/var/www/html/however/web`).
- `settings.php` is not tracked by Git; each environment keeps its own.

## Where things live

- Site instructions: `AGENTS.md` in the project root.
- Custom module: `web/modules/custom/however_customizations`, with its own `README.md`.
- Other custom modules: `prf_ckeditor_footnotes`, `prf_references`.
- Theme: `web/themes/custom/however`, with its own `README.md`.
- Config export: `config/` in the project root. The sync directory setting differs between `settings.ddev.php` and `settings.local.php`; see `TO_DO.md`.

## Content model

- Journal landing pages use the `journal` content type.
- Hierarchy: journal, volume, issue, section, article.
- Unified bundles: `volume`, `issue`, `section`, `article`, with a shared set of unified paragraph types (`section_links`, `subsection`) and shared keepers (`body_sections`, `link_section_title`, `open_title_text`, `person_bio`, `photo_caption`).
- Legacy per-journal bundles: `however_volume`, `journal_issue`, `how_ever_section`, `how_ever_article`, `how2_volume`, `how2_issue`, `how2_section`, `how2_article`. Their descriptions in config name the unified bundle that replaces each.
- Other keepers: `page_facsimiles`, `person`, `photo`.
- URL pattern: `/[journal]/v[volume]/n[issue]/...`

## Key systems

- `however_customizations` module: auto-generated titles, volume and issue number sync, navigation (previous and next across volumes and issues), enhanced entity autocomplete, automatic `page_facsimiles` management, dynamic volume submenus, and Drush commands (`how-vol`, `how-titles`, `how-masthead`, `how-pages`, `how-urls`, `how-reconcile-export`, `how-reconcile-import`).
- `BundleConfiguration` service: single source of truth for bundle relationships, field mappings, and title patterns.
- Page facsimile routes: custom route and controller at `/[journal]/[volume]/[issue]/page-facsimiles`.
- Theme: Twig templates pass clean data into reusable components; Drupal-specific field checks happen in the node templates and preprocess functions.

## People

- Richard: lead web developer.
- Judith and Bianca: editorial stakeholders.
- University library IT: manages the public server.
