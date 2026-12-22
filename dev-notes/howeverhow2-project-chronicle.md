# HOW(ever) & HOW2 Journal Archive Project Chronicle
*A comprehensive record of accomplishments and development work for the University at Buffalo Department of English*

---

## Project Overview

The How2/How(ever) journal archive project is a Drupal 10 website hosted at **howeverhow2archive.org** that serves as the digital archive for two influential feminist literary journals from the 1990s and 2000s.  The project involves extensive content migration, custom module development, and site architecture designed to preserve and make accessible these important works.

**Key Collaborators:**
- Richard Gilbert (Lead Developer)  
- Judith (Project Stakeholder)
- Bianca (Project Stakeholder)
- University IT Services

**Infrastructure:**
- Production server: ulib-howarchive.lib.buffalo.edu
- GitHub repository: bixgomez/how2-drupal
- Access via Cisco AnyConnect VPN
- Server path: `/var/www/html/drupal`

---

## Major Accomplishments

### 1. Custom Module Development: however_customizations

Created a comprehensive custom Drupal module that automates content management and enhances editorial workflows:

#### **Automatic Title Generation**
- Volumes auto-title as "How(ever) Volume X" or "How2 Volume X"
- Issues auto-title based on parent volume ("Journal Volume X Issue Y")
- Articles and sections inherit proper naming conventions

#### **Field Synchronization System**
- Volume numbers cascade from volumes → issues → articles/sections
- Issue numbers propagate through entity references automatically  
- Bi-directional field syncing maintains data integrity across content relationships
- Custom `hook_entity_presave()` implementations prevent circular updates

#### **Enhanced Navigation Service**
- `PublicationNavigationService` provides previous/next navigation for volumes and issues
- Navigation variables automatically available in templates via `hook_preprocess_node()`
- Smart sorting by volume/issue numbers for chronological browsing

#### **Drush Command Suite**
Created powerful maintenance commands with batch processing:
- `drush how-vol` - Syncs all volume numbers across content
- `drush how-titles` - Regenerates auto-titles system-wide
- `drush how-urls` - Converts absolute URLs to relative (migration cleanup)
- `drush how-masthead` - Extracts masthead content into dedicated articles
- `drush how-pages` - Creates page facsimile nodes for existing issues

#### **Autocomplete Enhancement**
- Custom EntityAutocompleteMatcher adds contextual information to reference fields
- Shows volume/issue numbers in autocomplete results for easier content selection
- Example: "Article Title [how2_article - Vol: How2 Volume 1, Issue: How2 Volume 1 Issue 2]"

### 2. Content Architecture Refinement

#### **Content Types**
While initially working with 8 separate content types (duplicated for each journal), we identified this as a future refactoring opportunity:
- Current: `however_volume`, `how2_volume`, `journal_issue`, `how2_issue`, etc.
- Future goal: Consolidate to 4 types with `field_journal` to distinguish

#### **Page Facsimiles System**
Developed an innovative solution for displaying journal page images:
- New `page_facsimiles` content type references issues
- Clean URLs: `/however/v1/n1/page-facsimiles`
- Custom routing via `however_customizations.routing.yml`
- Controller extracts images from parent issue dynamically
- Auto-creation/deletion hooks maintain referential integrity

#### **Dynamic Menu Generation**  
Implemented hook-based submenu creation:
- Journal landing pages automatically show volume dropdowns
- Volumes listed chronologically by volume number
- CSS classes added for proper hover styling

### 3. Theme Development

#### **Modern Build System**
Created custom Node.js build pipeline:
- Hybrid Tailwind CSS + Sass architecture
- Single-pass compilation for both utility and component styles
- CSS custom properties for consistent color theming
- Watch mode with BrowserSync integration

#### **Component Architecture**
- Single Directory Components (SDC) for reusable patterns
- Separate folders for each component (issue, volume, section-teaser, etc.)
- Each component has dedicated CSS, Twig, and JS files
- Clean separation between Drupal templates and presentation components

#### **Template Organization**
Structured template hierarchy:
- `/content/how2/` - How2 journal-specific templates
- `/content/however/` - How(ever) journal-specific templates  
- Shared components for cross-journal consistency
- View modes: full, teaser, teaser-card, cross-post-teaser-card, toc

#### **Accessibility & Performance**
- Proper link contrast ratios (4.6:1 without underlines)
- Optimized CSS delivery with minification
- Responsive layouts using container queries
- Print-friendly styling considerations

### 4. Production Deployment & Crisis Management

#### **Critical Production Outage Resolution**
Successfully recovered from a complete site outage caused by:
- Git repository synchronization failures due to permission restrictions
- Missing Drupal core files (autoload.php, index.php)
- Tracked settings.php creating deployment conflicts

**Recovery Process:**
1. Diagnosed apache:webdev ownership preventing git operations
2. Worked around permission restrictions using selective git checkout
3. Submitted urgent IT request with clear business impact
4. Coordinated with IT to receive necessary file ownership changes
5. Ran `composer install` to restore Drupal installation
6. Site restored to full functionality

#### **Git Repository Management**
- Migrated from sffitzpatrick/how2-drupal to bixgomez/how2-drupal as primary origin
- Resolved branch divergence issues from force pushes
- Implemented workarounds for sites/default permission restrictions
- Established deployment workflow despite server constraints

### 5. Content Migration & Cleanup

#### **URL Standardization**
- Converted all absolute links from old domain to relative paths
- Processed both regular node fields and paragraph entities
- Batch processing prevents memory issues on large datasets
- Detailed progress reporting during migration

#### **Circular Reference Prevention**
- Identified and resolved infinite rendering loops
- Issues referencing sections that referenced back to issues
- Implemented safeguards in templates to prevent self-references
- Significant performance improvements after resolution

#### **Database Management**
- Regular exports using DDEV tooling
- Import procedures accounting for collation differences
- Synchronization between development and production environments

### 6. Configuration Management

#### **Layout Builder Cleanup**
- Identified and removed duplicate block configurations
- Fixed double-rendering issues on article pages
- Proper weight sequencing for content display
- Clean config exports for version control

#### **Text Editor Enhancement**
- CKEditor 5 configuration with Source editing capability
- Custom text format settings for editorial flexibility
- WYSIWYG improvements for content editors

#### **Field Display Management**
- Conditional rendering logic for empty fields
- Clean data passing from Drupal to components
- Hidden field configurations for streamlined forms

### 7. Developer Experience Improvements

#### **Documentation**
- Comprehensive README for however_customizations module
- Inline documentation for complex logic
- Clear examples of hook implementations
- Troubleshooting guides for common issues

#### **Error Handling**
- Graceful handling of missing entity references
- Batch processing for memory-intensive operations
- Detailed logging for debugging
- User-friendly error messages

#### **Code Quality**
- Consistent naming conventions
- Separation of concerns between modules and themes
- Reusable service architecture
- Unit tests for critical functionality

---

## Technical Stack

### Core Technologies
- **Drupal 10** - Content management system
- **PHP 7.4+** - Server-side programming
- **Composer** - Dependency management  
- **Git** - Version control

### Frontend Technologies
- **Twig** - Template engine
- **Tailwind CSS v4** - Utility-first CSS framework
- **Sass** - CSS preprocessing for complex components
- **Node.js** - Build tooling
- **BrowserSync** - Development server

### Infrastructure
- **Ubuntu Linux** - Server operating system
- **Apache** - Web server
- **MySQL** - Database
- **DDEV** - Local development environment
- **Cisco AnyConnect VPN** - Secure server access

### Custom Development
- **however_customizations module** - Core functionality
- **however theme** - Presentation layer
- **PublicationNavigationService** - Navigation logic
- **EntityAutocompleteMatcher** - Enhanced autocomplete

---

## Key Challenges Overcome

### 1. **Permission Restrictions**
Server environment with strict file ownership prevented standard deployment workflows.  Developed creative workarounds and coordinated with IT for permanent solutions.

### 2. **Content Relationships**
Complex bi-directional references between volumes, issues, and articles required sophisticated logic to maintain consistency without infinite loops.

### 3. **Performance Optimization**
Circular entity references caused severe performance degradation.  Implemented defensive coding practices to prevent recursive rendering.

### 4. **Migration Complexity**
Standardizing content from two different journals with varying structures required flexible automation tools and careful data mapping.

### 5. **Deployment Pipeline**
Production environment constraints required non-standard git workflows and careful coordination between development and server environments.

---

## Future Roadmap

### Planned Improvements
1. **Content Type Consolidation** - Reduce from 8 to 4 content types using field_journal
2. **Enhanced Search** - Implement faceted search across journal contents
3. **API Development** - RESTful endpoints for external researchers
4. **Performance Caching** - Redis integration for improved response times

### Technical Debt
1. Remove node_modules from git tracking
2. Refactor duplicate content type logic
3. Improve error handling in edge cases
4. Expand test coverage

---

## Project Impact

This digital archive preserves and makes accessible two decades of influential feminist literary work.  The automated systems reduce editorial burden while maintaining data integrity.  The clean URL structure and navigation enhance discoverability for researchers and readers.

The project demonstrates excellence in:
- **Custom Drupal development** with sophisticated automation
- **Crisis management** during production outages
- **Collaborative problem-solving** with stakeholders and IT
- **Sustainable architecture** for long-term maintenance

---

## Conclusion

The How2/How(ever) journal archive represents a significant technical achievement in digital humanities.  Through careful planning, robust development, and responsive crisis management, the project successfully modernizes access to important literary works while respecting their original structure and relationships.

The combination of automated content management, thoughtful user experience, and maintainable architecture ensures these journals will remain accessible to future generations of scholars and readers.

---

## Session Log

### 2026-01-16

- Richard provided refined narrative for resume
- Updated `richard_gilbert_resume.json` with new summary

**Final Summary (now in resume):**
"For this digital humanities archive, I built the however_customizations module to handle their content workflows. The module automates title generation for volumes, issues, and articles, keeps volume and issue numbers synced across entity references, and provides previous/next navigation for browsing through journal issues. I also put together a suite of Drush commands for batch operations—syncing volume numbers, regenerating titles, cleaning up URLs from migrations, extracting masthead content. The site needed a page facsimiles system with clean URLs that dynamically pull journal page images, so I built that with custom routing. On the theme side, I implemented a modern build pipeline using Tailwind and Sass with Single Directory Components so the team has a solid, maintainable front-end setup."

---

*Document compiled: January 2026*
*Project Status: Active Development*
*Next Review: Q2 2026*
