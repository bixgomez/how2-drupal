# however_customizations Module Refactoring Plan

## Context

The however_customizations module (~1800 lines of PHP) currently implements all functionality through hard-coded bundle names and duplicated logic blocks. As the site consolidates 8 legacy bundles (however_volume, how2_volume, journal_issue, how2_issue, how_ever_article, how2_article, how_ever_section, how2_section) into 4 unified bundles (volume, issue, article, section), the module needs refactoring to:

1. Support both legacy and new unified bundles without code duplication
2. Make functions generic and reusable rather than bundle-specific
3. Centralize bundle configuration in one place
4. Enable future expansion (adding a third journal should require minimal changes)

**Current State:** ~6 location clusters with duplicated logic (content mappings array defined 4+ times, bundle type arrays in multiple places, identical form alteration code for articles/sections, etc.)

**Target State:** Generic functions parametrized by bundle type, with bundle relationships defined in a centralized configuration.

---

## Refactoring Strategy

### Phase 1: Create Bundle Configuration Service

**Files to Create:**
- `src/Service/BundleConfiguration.php`

**Responsibility:** Centralize all bundle relationships and configuration

**What it Defines:**
```php
- getVolumeTypes(): array  // ['however_volume', 'how2_volume', 'volume']
- getIssueTypes(): array   // ['journal_issue', 'how2_issue', 'issue']
- getArticleTypes(): array // ['how_ever_article', 'how2_article', 'article']
- getSectionTypes(): array // ['how_ever_section', 'how2_section', 'section']
- getContentMappings(): array  // Unified mappings for field sync (currently defined 4 places)
- getTitlePatterns(): array    // Title generation rules
- getJournalFromBundle(string $bundle): string // Determines 'however' or 'how2' from bundle
- isVolumeBundle(string $bundle): bool
- isIssueBundle(string $bundle): bool
- isArticleBundle(string $bundle): bool
- isSectionBundle(string $bundle): bool
```

**Source of Truth:** This replaces the scattered definitions currently at:
- `however_customizations.module` line 141-216 (presave hook content mappings)
- `HoweverCustomizationsCommands.php` line 926-962 (updateVolumeNumbers content mappings)
- `HoweverCustomizationsCommands.php` line 1048-1064 (updateTitles content mappings)
- `HoweverCustomizationsCommands.php` line 1143-1150 (createMastheadArticles issue mapping)
- `PublicationNavigationService.php` line 45, 118 (bundle type arrays)

---

### Phase 2: Extract Generic Business Logic Functions

**File:** `however_customizations.module`

**Extract and Rename:**

1. **Title Auto-Generation** → `_however_customizations_generate_title(NodeInterface $node, string $bundle_type, BundleConfiguration $config)`
   - Currently: Lines 148-173 (duplicated for volumes and issues)
   - New: Generic function that accepts bundle type and uses config to get title pattern
   - Called from: `hook_entity_presave()` for any title-generatable bundle

2. **Field Synchronization** → `_however_customizations_sync_fields(NodeInterface $node, string $bundle_type, BundleConfiguration $config)`
   - Currently: Lines 179-216 (field copying for articles/sections)
   - New: Generic function that uses BundleConfiguration::getContentMappings() to sync fields
   - Handles: Both copy_fields and number_field mappings generically

3. **Number Population** → `_however_customizations_populate_numbers(NodeInterface $node, string $bundle_type, BundleConfiguration $config)`
   - Currently: Lines 158-175 (duplicate logic for volume/issue number population)
   - New: Generic function for any bundle needing hierarchical number population

**Refactored hook_entity_presave():**
```php
hook_entity_presave(EntityInterface $entity) {
  if (!$entity instanceof NodeInterface) return;
  
  $config = \Drupal::service('however_customizations.bundle_config');
  $bundle = $entity->bundle();
  
  // Single dispatch point for all bundles
  if ($config->isVolumeBundle($bundle)) {
    _however_customizations_generate_title($entity, 'volume', $config);
  } elseif ($config->isIssueBundle($bundle)) {
    _however_customizations_generate_title($entity, 'issue', $config);
    _however_customizations_populate_numbers($entity, 'issue', $config);
  } elseif ($config->isArticleBundle($bundle) || $config->isSectionBundle($bundle)) {
    _however_customizations_sync_fields($entity, $bundle, $config);
  }
}
```

---

### Phase 3: Refactor Form Alteration

**File:** `however_customizations.module`, `hook_form_alter()` (lines 26-118)

**Current Problem:** 
- Lines 50-68: Volume form handling (duplicated for 2 bundles)
- Lines 71-80: Article form handling (duplicated for 2 bundles)
- Lines 83-92: Section form handling (duplicated for 2 bundles)
- Lines 95-117: Issue form handling (duplicated for 2 bundles)

**Refactored Approach:**

1. **Create:** `_however_customizations_get_bundle_type_from_form_id(string $form_id): ?string`
   - Maps form IDs to bundle types
   - Handles: node_volume_form, node_however_volume_form, node_how2_volume_form, etc.
   - Returns: 'volume', 'issue', 'section', 'article', or NULL

2. **Create:** `_however_customizations_alter_form_for_bundle(array &$form, string $bundle_type, BundleConfiguration $config)`
   - Generic form alteration based on bundle type
   - Disables appropriate fields based on config
   - Adds descriptions based on bundle type

3. **New hook_form_alter():**
```php
hook_form_alter(&$form, FormStateInterface $form_state, $form_id) {
  $config = \Drupal::service('however_customizations.bundle_config');
  $bundle_type = _however_customizations_get_bundle_type_from_form_id($form_id);
  
  if ($bundle_type) {
    _however_customizations_alter_form_for_bundle($form, $bundle_type, $config);
  }
}
```

---

### Phase 4: Refactor Drush Commands

**File:** `src/Drush/Commands/HoweverCustomizationsCommands.php`

**Extract Helper Methods:**

1. **Content Sync Helper:** `syncContentFields(NodeInterface $entity, string $bundle_type, BundleConfiguration $config)`
   - Consolidates logic from updateVolumeNumbers(), updateTitles(), createMastheadArticles()
   - Used by multiple commands with different inputs

2. **Query Builder:** `queryBundlesByType(string $bundle_type, BundleConfiguration $config): QueryInterface`
   - Generic entity query that works with any bundle type
   - Currently duplicated in updateVolumeNumbers(), updateTitles(), createPageFacsimiles()
   - Returns: Executable query object

3. **Batch Processor:** `createBatchOperation(array $entity_ids, string $operation, array $context)`
   - Generic batch handler for any content operation
   - Currently duplicated logic pattern across all commands

**Refactored Command Structure:**
```php
// All commands follow this pattern:
1. Use queryBundlesByType() to get entity IDs
2. Create batch using createBatchOperation()
3. Specify operation callback (title generation, field sync, etc.)
4. Use generic helpers to process each entity
```

---

### Phase 5: Refactor Services

**PublicationNavigationService.php**

**Current State:** Already partially parametric (accepts bundle as parameter) but has hardcoded bundle lists

**Changes:**
1. Inject BundleConfiguration service
2. Remove hardcoded `$volume_types` and `$issue_types` arrays
3. Query using `$config->getVolumeTypes()`, etc.
4. Rest of the logic remains unchanged (it's already bundle-agnostic in implementation)

**EntityAutocompleteMatcher.php**

**Current State:** Already bundle-agnostic; no changes needed

---

### Phase 6: Hook for Node Lifecycle Events

**File:** `however_customizations.module`

**Current:** Lines 341-379 (hook_node_insert, hook_node_update, hook_node_delete)

**Refactor:**
```php
hook_node_insert/update/delete(NodeInterface $node) {
  $config = \Drupal::service('however_customizations.bundle_config');
  
  if ($config->isIssueBundle($node->bundle())) {
    // Create/delete page facsimiles
    _however_customizations_manage_page_facsimiles($node, $operation, $config);
  }
}

// Helper function:
_however_customizations_manage_page_facsimiles(NodeInterface $issue, string $operation, BundleConfiguration $config) {
  // Generic logic that handles any issue bundle type
}
```

---

### Phase 7: Menu Preprocessing

**File:** `however_customizations.module`, lines 390-429

**Current Issue:** Hardcodes issue type checks at line 402

**Refactor:**
```php
hook_preprocess_menu(&$variables) {
  $config = \Drupal::service('however_customizations.bundle_config');
  
  // Use $config->getIssueTypes() instead of hardcoded array
  // Rest of logic unchanged
}
```

---

## Implementation Sequence

1. **Step 1:** Create BundleConfiguration service with all bundle/field mappings
2. **Step 2:** Extract generic helper functions (title generation, field sync, number population)
3. **Step 3:** Refactor hook_entity_presave() to use helpers
4. **Step 4:** Refactor hook_form_alter() to use bundle type detection and generic alteration
5. **Step 5:** Refactor Drush commands with extracted helpers
6. **Step 6:** Update PublicationNavigationService to use BundleConfiguration
7. **Step 7:** Update hook_node_insert/update/delete lifecycle hooks
8. **Step 8:** Update hook_preprocess_menu()
9. **Step 9:** Service registration in however_customizations.services.yml

---

## Key Design Principles

1. **One Source of Truth:** All bundle relationships defined in BundleConfiguration
2. **Generic Functions:** Helper functions don't check bundle names; they accept bundle type as parameter
3. **Parametric Approach:** Functions like `_however_customizations_generate_title()` work with ANY bundle
4. **Minimal Duplication:** Same logic blocks eliminated; YAML/service config replaces hardcoded arrays
5. **Backward Compatibility:** Legacy bundle handling stays, new bundles automatically supported

---

## Critical Files to Modify

- `web/modules/custom/however_customizations/however_customizations.module` (extract functions, refactor hooks)
- `web/modules/custom/however_customizations/src/Service/BundleConfiguration.php` (NEW)
- `web/modules/custom/however_customizations/src/Drush/Commands/HoweverCustomizationsCommands.php` (extract helpers, refactor commands)
- `web/modules/custom/however_customizations/src/PublicationNavigationService.php` (inject config service, remove hardcoded arrays)
- `web/modules/custom/however_customizations/src/EntityAutocompleteMatcher.php` (no changes needed)
- `web/modules/custom/however_customizations/however_customizations.services.yml` (add BundleConfiguration service registration)

---

## Verification Strategy

### Unit Testing
- Test BundleConfiguration methods return correct bundle types/mappings
- Test generic helper functions (title generation, field sync) with different bundle types
- Test form ID parsing returns correct bundle types

### Integration Testing
1. Create test content in both legacy and new bundles
2. Verify title auto-generation works for volumes (legacy and new)
3. Verify field synchronization works for articles/sections (legacy and new)
4. Verify form alteration disables correct fields across all bundles
5. Run existing Drush commands on mixed legacy/new content

### Manual Testing
1. Edit a volume node (legacy bundle) - verify title generation
2. Edit a volume node (new unified bundle) - verify title generation
3. Edit an article node (legacy) - verify field disabling
4. Edit an article node (new) - verify field disabling
5. Run `drush however-customizations:update-volume-numbers` on mixed bundles
6. Run `drush however-customizations:update-titles` on mixed bundles
7. Verify navigation service works with both legacy and new issues

### Data Integrity Check
- Verify no data is lost during field sync operations
- Confirm page facsimiles are created/deleted correctly for all issue types
- Test volume/issue/article parity is maintained with mixed content

---

## Notes

- This refactoring maintains full backward compatibility with legacy bundles
- New unified bundles are automatically supported once added to BundleConfiguration
- The approach scales: adding a third journal variant requires only updating BundleConfiguration, not touching business logic functions
- All existing Drush commands continue to work without modification after refactoring
