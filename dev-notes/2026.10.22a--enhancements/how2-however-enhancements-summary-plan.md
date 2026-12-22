# How(ever)/How2 Enhancements: Master Plan

**Meeting:** August 14, 2026  
**Plan updated:** October 22, 2026  
**Status:** None of the seven requested enhancements has been started since the meeting.  
**Role of this file:** Master plan for branch `2026.10.22a--enhancements`. `TO_DO.md`, `OPEN_QUESTIONS.md`, and `PROJECT_HISTORY.md` in the notes folder point here. If this file and the call summary differ, this file governs.  
**Source:** August 14 Zoom transcript (approximately 59 minutes), `2026.08.14--enhancements-conversation-transcript.txt`, and the call record `2026.08.14--enhancements-conversation-summary.md` (same folder), which carries timestamps for each request.

## Project context and milestone

The current Drupal implementation has been maintained and substantially enhanced by Richard for more than a year. This plan addresses the **new requests made by the editorial team in August 2026**, not a general audit of earlier development.

The editorial team's stated target is **the end of January 2027** for a basic public iteration of the finite **However** Drupal archive. The much larger **How2** archive is expected to be presented in its original or repaired HTML form at the same time. This plan does **not** assume that migrating How2 into Drupal is part of the January milestone.

Participants included Richard (developer), Judith (leads the call and agenda), Heather (enters content and biographies), and Bianca (editorial team, present but says little). Automatic speaker attribution in the transcript is imperfect, and most editorial speech is labeled Judith, including Heather's turns. Requests should be attributed to the editorial team unless independently clear.

## Call references

Transcript timestamps for each request (details in the call record):

| Item | Transcript position |
| --- | --- |
| 1. Volume images | 00:09 to 00:20 |
| 2. PDF links | 00:14 to 00:20 |
| 3. Biographies | 00:20 to 00:31 |
| 4. Page facsimiles | 00:31 to 00:39 |
| 5. References | 00:39 to 00:44 |
| 6. Prose block quotes | 00:44 to 00:52 |
| 7. Article navigation | 00:52 to 00:55 |

## Agreed enhancements

### 1. Add volume images to the archive landing page

**Decision:** Add an image field to the Drupal volume content type and render the selected image beside each volume on the archive landing page. Refine spacing and positioning by testing the actual layout.

**Implementation:** Confirm the existing volume entity and archive view/template; add/configure the image field; render it per volume; check responsive layout and missing-image behavior.

**Editorial dependency:** The editors must choose or create an image representing each volume. An issue's first-page scan may not be an appropriate image for the entire volume.

**Acceptance:** Each volume can have its own editable representative image, which appears alongside the correct volume on the landing page.

### 2. Add issue-level PDF links on the existing archive landing page

**Decision:** Do **not** build a separate PDF archive page. Add a visible PDF link/button next to each issue in the existing archive listing, pointing to the same facsimile PDF already linked from that issue's detail page. Preserve the existing issue-page PDF download.

**Layout decision (Richard, 2026-11-04):** Use the editorial team's table idea from the call (00:16:47): each issue row shows the issue title, then two links, "Digital" (the issue page) and "PDF" (the facsimile PDF), in table columns.

**Implementation:** Reuse the issue's existing PDF field/link; add the landing-page control; ensure the button is labeled accessibly and handles issues without a PDF gracefully.

**Editorial dependency:** Inventory the 24 original print-newsletter issue PDFs. Some complete PDFs were missing at the meeting and may need to be supplied or assembled from page images.

**Acceptance:** Where a facsimile PDF exists, visitors can reach it directly from the archive landing page and from the issue page. Missing files are identified rather than linked incorrectly.

**Not in scope:** A third, standalone PDF browsing interface. The team also floated explanatory/intermediate archive pages, but did not approve them.

### 3. Correct contributor biographies and person pages

**Decision:** Preserve the **historical biography associated with each individual contribution**. If the original article has no biography, show none; do not fill the blank using the person-page biography. On person pages, display all historical biographies together, rather than generating a new synthesized biography. The team explicitly rejected AI-written biographies.

**Implementation:** Trace and remove the fallback that pushes a person-page bio into an article with no per-article bio. Preserve the article-specific bio field (renaming “override bio” may improve clarity). Verify person-page presentation and article/person links. Investigate the unusual editor navigation/preview behavior observed during the meeting.

**Editorial workflow:** Heather can manually compile and enter historical biographies on person pages for the finite However archive. No automatic aggregation feature is required for this milestone. Automatic compilation might be useful later for the much larger How2 archive, but is not an approved task here.

**Open question:** A newly written general biography appearing before chronological historical bios was suggested, **not definitively agreed**. Confirm only if implementation requires a choice.

**Acceptance:** Articles show only their own historical bios, when present; empty historical bios stay empty; person pages can show the collected historical bios without fabricating or overwriting historical text.

### 4. Improve page-facsimile layout and navigation

**Decision:** Display original scanned page facsimiles in a column alongside article text, preferably on the **right**. Keep each page visually distinct with space between images. Precise alignment between the text and scans is unnecessary. On narrow screens, the facsimile column should move below the text.

**Navigation requirements:** Always-visible, static previous/next controls **outside** the image, previous on the left and next on the right. Disable previous on the first page and next on the last; do **not** wrap from the first page to the last. Remove dependence on hover-only controls.

**Labeling:** Rename “article images” to “page facsimiles,” or omit the heading if the presentation is self-explanatory.

**Section-level decision:** The team debated whether section-level facsimiles were redundant, then **decided to keep them**, also in the right column. Do not remove them as part of this work.

**Implementation:** Inspect existing article/section display templates and the page-image component; implement the two-column responsive layout and navigation states; test first, middle, and last page cases, including touch and keyboard use.

**Acceptance:** Article and section pages preserve their facsimiles; navigation is visible, correctly bounded, and usable without hover; layout adapts to smaller screens.

### 5. Make reference blocks repeatable in both content structures

**Decision:** Keep the existing references presentation and editable title (such as “References,” “Notes,” or “Works Cited”). Allow multiple independently titled reference blocks in a body section. Add the same **repeatable** references capability to the article's main body, for pieces that do not use body sections.

**Implementation:** Inspect the existing references field/paragraph/entity setup; permit multiple blocks on body sections; add equivalent repeatable blocks to the article body; preserve their order and titles in display. Do not conflate these blocks with footnotes, which already work separately.

**Acceptance:** Editors can add two or more distinct, correctly formatted references blocks to a section or to an article's main body without manual heading workarounds.

### 6. Add a proper prose block-quote control to the editor

**Decision:** Provide a block-quote option in the Drupal WYSIWYG toolbar for **prose** quotations. Quoted text must wrap naturally at an inset margin on all screen sizes, without hard line breaks used to simulate indentation. Its line spacing should harmonize with existing poetry quotations; poetry's intentional hard returns must continue to work.

**Implementation:** Identify the current editor/text format and permitted markup; enable/configure a semantic block-quote tool; style its frontend output responsively; test editing, saving, and rendering. Use the volume-three Honor Johnson article about Barbara Guest as a regression example (names may be mistranscribed in the recording).

**Acceptance:** An editor can format a multi-line prose quotation once and it remains properly indented as viewport width changes; poetry lineation is unaffected.

**Additional guidance:** Editors should flag any other formatting workaround they encounter. This is an invitation to investigate, not approval for an unlimited editor redesign.

### 7. Fix article navigation button order and missing author links

**Decision:** Navigation controls should consistently appear in this order: **Issue table of contents, then author name, then HTML archive**. The author link/name should appear where expected rather than disappearing on some article pages.

**Implementation:** Compare article records where the author control appears and disappears; inspect relationships, nesting, and rendering conditions; correct the underlying cause; enforce the agreed order. The meeting considered whether direct issue attachment versus nesting under a section caused the discrepancy, but that explanation was **not confirmed**.

**Acceptance:** Applicable article pages show the correct author link and the same button order, regardless of the content's nesting arrangement.

## Unresolved decisions and dependencies

- **Volume imagery:** Editors select or create the representative image for each volume.
- **PDF completeness:** Confirm which of the 24 issue PDFs are available, missing, or need compilation; obtain the missing assets.
- **Person-page bio ordering:** Decide whether a contemporary general biography belongs above historical bios, if relevant to the final display.
- **Editor preview/navigation anomaly:** Reproduce and determine whether it is a separate bug or a side effect of biography editing.
- **Archive introductions:** Intermediate/explanatory pages were mentioned but never agreed; do not treat them as required.

## Suggested execution plan

**Phase A — Inspect and establish baseline.** Review the current Drupal content model, templates, and editor configuration for the seven specific requests. Capture representative URLs and examples, especially article-versus-section differences. Confirm which content and PDFs the editors must supply.

**Phase B — Small, self-contained changes.** Implement volume images (item 1), PDF links (item 2), and navigation button fixes (item 7), subject to investigation. These offer visible improvements without requiring a broad content migration.

**Phase C — Editorial content structure.** Implement biography behavior (item 3) and repeatable references (item 5). Test against actual historical records, including deliberately empty bios and articles with no body sections.

**Phase D — Presentation and editor behavior.** Implement facsimile layout/navigation (item 4) and prose block quotes (item 6). Test desktop/mobile, keyboard/touch, and content rendering.

**Phase E — Editorial review and release.** Ask Judith, Heather, and Bianca to review representative examples; reconcile open decisions and missing PDFs; fix regressions; prepare the basic However release ahead of the January 2027 target.

The phases are **a proposed working order**, not commitments made during the Zoom call. Reorder based on actual code dependencies and editorial readiness.

## Working checklist

- [ ] 1. Volume image field and landing-page display
- [ ] 2. Issue PDF buttons on archive landing page
- [ ] 3. Historical article bios and person-page presentation
- [ ] 4. Responsive facsimile columns and bounded navigation
- [ ] 5. Repeatable references for body sections and article bodies
- [ ] 6. Prose block-quote editor control and frontend styling
- [ ] 7. Consistent article navigation links and order
- [ ] Editorial selection of volume images
- [ ] Inventory and obtain/assemble missing issue PDFs
- [ ] Investigate editor preview/navigation oddity
- [ ] Editorial acceptance testing

## Out of scope / contextual notes

The meeting also covered Cisco VPN installation, payment correspondence, and Judith's offer to turn the agenda into a short task list. These are administrative follow-ups, not enhancements. The January milestone describes a **basic However Drupal release plus the legacy/repaired How2 HTML archive**, not a complete rebuild of both publications.

## Transcript quality notes

- Name spellings vary and are uncertain: Joanna Jordahl ("Jordal"), Kathleen Frazier, Gail Scher, Maureen Owen, Laura Riding Jackson, Honor Johnson, Barbara Guest ("Gast").
- "NS care" near the end of the call (00:58) is probably a mishearing of an IT team name; not resolved.
- Screen-sharing trouble and small talk (00:06 to 00:11) carry no project content.

## Source integrity

This plan reconciles the August 14 transcript with the existing summary. It distinguishes **decided requirements**, **suggestions**, **editorial dependencies**, and **items needing investigation**. The transcript's automatic speaker labels and some proper-name spellings are unreliable; technical decisions are stated without relying on uncertain attribution.
