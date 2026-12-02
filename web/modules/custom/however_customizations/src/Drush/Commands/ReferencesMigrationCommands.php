<?php

namespace Drupal\however_customizations\Drush\Commands;

use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\paragraphs\ParagraphInterface;
use Drush\Commands\DrushCommands;

/**
 * Copies the single references pair on body sections into References blocks.
 *
 * Body sections used to carry one references title and one references text
 * (field_references_title, field_references). References now live in the
 * repeatable field_reference_blocks, which holds "references" paragraphs with
 * the same two fields. This command creates one References block per body
 * section from the old pair.
 *
 * Normally the old fields still exist and are read through the entity API.
 * If they were already removed, --from-deleted reads the values Drupal keeps,
 * marked deleted, until cron purges them.
 */
class ReferencesMigrationCommands extends DrushCommands {

  /**
   * Constructs a ReferencesMigrationCommands object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager.
   * @param \Drupal\Core\Entity\EntityFieldManagerInterface $entityFieldManager
   *   The entity field manager.
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   */
  public function __construct(
    protected EntityTypeManagerInterface $entityTypeManager,
    protected EntityFieldManagerInterface $entityFieldManager,
    protected Connection $database,
  ) {
    parent::__construct();
  }

  /**
   * Copies body section references into repeatable References blocks.
   *
   * Choose one mode: --dryrun reports what would be copied, --execute copies.
   * Only body sections that are the current value on their host are copied;
   * a section that already has a References block is skipped, so the command
   * can be run more than once.
   *
   * @command however-customizations:migrate-references
   * @aliases how-migrate-references
   * @option dryrun Report what would be copied; change nothing.
   * @option execute Create the References blocks.
   * @option from-deleted Read the old values from the rows Drupal kept, marked deleted, after the old fields were removed.
   * @usage drush how-migrate-references --dryrun
   *   List the body sections whose references would be copied.
   * @usage drush how-migrate-references --execute
   *   Copy them.
   * @usage drush how-migrate-references --from-deleted --dryrun
   *   After the old fields were removed: list what can be recovered.
   */
  public function migrateReferences(array $options = ['dryrun' => FALSE, 'execute' => FALSE, 'from-deleted' => FALSE]): void {
    if ($options['dryrun'] === $options['execute']) {
      $this->logger()->error('Choose exactly one mode: --dryrun or --execute.');
      return;
    }
    $execute = (bool) $options['execute'];

    $definitions = $this->entityFieldManager->getFieldDefinitions('paragraph', 'body_sections');
    if (!isset($definitions['field_reference_blocks'])) {
      $this->logger()->error('Body sections have no field_reference_blocks yet; import the configuration first.');
      return;
    }

    if ($options['from-deleted']) {
      $sources = $this->sourcesFromDeletedRows();
    }
    elseif (isset($definitions['field_references'])) {
      $sources = $this->sourcesFromFields();
    }
    else {
      $this->io()->writeln('Nothing to copy: body sections no longer have the old references field. To recover from the rows kept after removal, add --from-deleted.');
      return;
    }

    $storage = $this->entityTypeManager->getStorage('paragraph');
    $counts = ['copy' => 0, 'already' => 0, 'empty' => 0, 'not_current' => 0, 'missing' => 0];
    $rows = [];
    foreach ($sources as $id => $source) {
      if (trim(strip_tags($source['text'])) === '') {
        $counts['empty']++;
        continue;
      }
      $section = $storage->load($id);
      if (!$section instanceof ParagraphInterface || $section->bundle() !== 'body_sections') {
        $counts['missing']++;
        continue;
      }
      $host = $this->currentHost($section);
      if ($host === NULL) {
        $counts['not_current']++;
        continue;
      }
      if (!$section->get('field_reference_blocks')->isEmpty()) {
        $counts['already']++;
        continue;
      }

      $title = trim($source['title']);
      $rows[] = [
        $section->id(),
        $host->bundle() . ' ' . $host->id(),
        mb_strimwidth($host->label(), 0, 40, '...'),
        $title === '' ? '(no title)' : $title,
      ];
      $counts['copy']++;

      if ($execute) {
        $block = $storage->create([
          'type' => 'references',
          // An empty title stays empty rather than taking the "References" default.
          'field_references_title' => $title === '' ? [] : [['value' => $title]],
          'field_references' => [[
            'value' => $source['text'],
            'format' => $source['format'],
          ]],
        ]);
        $section->get('field_reference_blocks')->appendItem($block);
        // Keep the same revision, so the host's revision reference stays valid.
        $section->setNewRevision(FALSE);
        $section->save();
      }
    }

    if ($rows) {
      $this->io()->table(['Section', 'Host', 'Host title', 'References title'], $rows);
    }
    $verb = $execute ? 'Copied' : 'Would copy';
    $this->io()->writeln(sprintf(
      '%s %d. Skipped: %d already have a References block, %d are not the current value on a host, %d have only empty markup, %d sections no longer exist.',
      $verb,
      $counts['copy'],
      $counts['already'],
      $counts['not_current'],
      $counts['empty'],
      $counts['missing'],
    ));
  }

  /**
   * Reads the old pair through the entity API, while the fields still exist.
   *
   * @return array
   *   Source values keyed by body section ID: title, text, format.
   */
  protected function sourcesFromFields(): array {
    $storage = $this->entityTypeManager->getStorage('paragraph');
    // A command-line migration: no user context, so access is not checked.
    $ids = $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('type', 'body_sections')
      ->exists('field_references.value')
      ->sort('id')
      ->execute();

    $sources = [];
    foreach ($storage->loadMultiple($ids) as $section) {
      $sources[$section->id()] = [
        'title' => (string) $section->get('field_references_title')->value,
        'text' => (string) $section->get('field_references')->value,
        'format' => $section->get('field_references')->format,
      ];
    }
    return $sources;
  }

  /**
   * Reads the old pair from the rows kept after the fields were removed.
   *
   * Removing a field from a bundle marks its rows deleted = 1 in the field's
   * table; cron purges them later. Only rows of the body_sections bundle are
   * read, and only for the revision each section currently has.
   *
   * @return array
   *   Source values keyed by body section ID: title, text, format.
   */
  protected function sourcesFromDeletedRows(): array {
    $text = $this->database->select('paragraph__field_references', 'r')
      ->fields('r', ['entity_id', 'field_references_value', 'field_references_format'])
      ->condition('bundle', 'body_sections')
      ->condition('deleted', 1)
      ->condition('delta', 0)
      ->orderBy('entity_id')
      ->execute()
      ->fetchAllAssoc('entity_id');
    $titles = $this->database->select('paragraph__field_references_title', 't')
      ->fields('t', ['entity_id', 'field_references_title_value'])
      ->condition('bundle', 'body_sections')
      ->condition('deleted', 1)
      ->condition('delta', 0)
      ->execute()
      ->fetchAllKeyed();

    $sources = [];
    foreach ($text as $id => $row) {
      $sources[$id] = [
        'title' => (string) ($titles[$id] ?? ''),
        'text' => (string) $row->field_references_value,
        'format' => $row->field_references_format,
      ];
    }
    return $sources;
  }

  /**
   * Returns the node that currently shows this body section, if any.
   *
   * @param \Drupal\paragraphs\ParagraphInterface $section
   *   The body section paragraph.
   *
   * @return \Drupal\Core\Entity\ContentEntityInterface|null
   *   The host node, or NULL when the section is not its current value.
   */
  protected function currentHost(ParagraphInterface $section) {
    $host = $section->getParentEntity();
    $field = $section->get('parent_field_name')->value;
    if ($host === NULL || $host->getEntityTypeId() !== 'node' || !$field || !$host->hasField($field)) {
      return NULL;
    }
    $current = array_column($host->get($field)->getValue(), 'target_id');
    return in_array($section->id(), $current) ? $host : NULL;
  }

}
