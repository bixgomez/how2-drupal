<?php

namespace Drupal\however_customizations\Drush\Commands;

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
 * section from the old pair. The old fields are left as they are, so the
 * command can be checked before they are removed.
 */
class ReferencesMigrationCommands extends DrushCommands {

  /**
   * Constructs a ReferencesMigrationCommands object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager.
   * @param \Drupal\Core\Entity\EntityFieldManagerInterface $entityFieldManager
   *   The entity field manager.
   */
  public function __construct(
    protected EntityTypeManagerInterface $entityTypeManager,
    protected EntityFieldManagerInterface $entityFieldManager,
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
   * @usage drush how-migrate-references --dryrun
   *   List the body sections whose references would be copied.
   * @usage drush how-migrate-references --execute
   *   Copy them.
   */
  public function migrateReferences(array $options = ['dryrun' => FALSE, 'execute' => FALSE]): void {
    if ($options['dryrun'] === $options['execute']) {
      $this->logger()->error('Choose exactly one mode: --dryrun or --execute.');
      return;
    }
    $execute = (bool) $options['execute'];

    // Once the old pair is removed from body sections there is nothing to copy.
    $definitions = $this->entityFieldManager->getFieldDefinitions('paragraph', 'body_sections');
    if (!isset($definitions['field_references'], $definitions['field_reference_blocks'])) {
      $this->io()->writeln('Nothing to copy: body sections no longer have the old references field.');
      return;
    }

    $storage = $this->entityTypeManager->getStorage('paragraph');
    // A command-line migration: no user context, so access is not checked.
    $ids = $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('type', 'body_sections')
      ->exists('field_references.value')
      ->sort('id')
      ->execute();

    $counts = ['copy' => 0, 'already' => 0, 'empty' => 0, 'not_current' => 0];
    $rows = [];
    foreach ($storage->loadMultiple($ids) as $section) {
      $text = (string) $section->get('field_references')->value;
      if (trim(strip_tags($text)) === '') {
        $counts['empty']++;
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

      $title = trim((string) $section->get('field_references_title')->value);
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
            'value' => $text,
            'format' => $section->get('field_references')->format,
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
      '%s %d. Skipped: %d already have a References block, %d are not the current value on a host, %d have only empty markup.',
      $verb,
      $counts['copy'],
      $counts['already'],
      $counts['not_current'],
      $counts['empty'],
    ));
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
