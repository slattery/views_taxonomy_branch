<?php

namespace Drupal\views_taxonomy_branch\Plugin\views\argument;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\taxonomy\TermInterface;
use Drupal\views\Attribute\ViewsArgument;
use Drupal\views\Plugin\views\argument\ArgumentPluginBase;

/**
 * Argument handler to limit a taxonomy term view to a branch.
 *
 * Accepts a root term ID (tid) and expands it to include all descendant
 * terms, then filters the view's taxonomy_term_field_data.tid accordingly.
 *
 * Attach this as a contextual filter on any View whose base table is
 * taxonomy_term_field_data (i.e. a Taxonomy Term view).
 * Point it at the "Term ID" (tid) field.
 *
 * @ingroup views_argument_handlers
 */
#[ViewsArgument(
  id: 'taxonomy_branch_tid',
)]
class TaxonomyBranchArgument extends ArgumentPluginBase {

  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    protected EntityTypeManagerInterface $entityTypeManager,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  protected function defineOptions() {
    $options = parent::defineOptions();

    $options['vocabulary']         = ['default' => ''];
    $options['include_root']       = ['default' => TRUE];

    return $options;
  }

  /**
   * {@inheritdoc}
   */
  public function buildOptionsForm(&$form, FormStateInterface $form_state) {
    // Vocabulary selector -------------------------------------------------- //
    $vocabularies = $this->entityTypeManager->getStorage('taxonomy_vocabulary')->loadMultiple();
    $vocab_options = ['' => $this->t('- Any / auto-detect -')];
    foreach ($vocabularies as $machine_name => $vocabulary) {
      $vocab_options[$machine_name] = $vocabulary->label();
    }

    $form['vocabulary'] = [
      '#type'          => 'select',
      '#title'         => $this->t('Vocabulary'),
      '#options'       => $vocab_options,
      '#default_value' => $this->options['vocabulary'],
      '#description'   => $this->t(
        'Restrict the tree walk to a specific vocabulary. '
        . 'Leave blank to auto-detect from the root term (recommended).'
      ),
    ];

    // Include root toggle -------------------------------------------------- //
    $form['include_root'] = [
      '#type'          => 'checkbox',
      '#title'         => $this->t('Include the root term itself'),
      '#default_value' => $this->options['include_root'],
      '#description'   => $this->t(
        'When checked, the root term passed as the argument will appear in '
        . 'the view alongside its descendants. Uncheck to show only children.'
      ),
    ];

    parent::buildOptionsForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitOptionsForm(&$form, FormStateInterface $form_state) {
    parent::submitOptionsForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  protected function defaultActions($which = NULL) {
    // A summary makes no sense for a branch filter. It stays in the full list
    // because the parent's options form needs its settings when it is submitted.
    if ($which === 'summary') {
      return FALSE;
    }
    return parent::defaultActions($which);
  }

  /**
   * {@inheritdoc}
   */
  public function query($group_by = FALSE) {
    $this->ensureMyTable();

    // An empty branch must match nothing, and no term has the ID 0.
    $tids = $this->getBranchTids((int) $this->argument) ?: [0];

    /** @var \Drupal\views\Plugin\views\query\Sql $query */
    $query = $this->query;
    $query->addWhere(0, "$this->tableAlias.$this->realField", $tids, 'IN');
  }

  /**
   * {@inheritdoc}
   *
   * Sets the page/block title to the root term name.
   */
  public function title() {
    return $this->loadTerm((int) $this->argument)?->label() ?? $this->t('Unknown term');
  }

  /**
   * Gets the IDs of the terms in a branch.
   *
   * @param int $root_tid
   *   The ID of the root term.
   *
   * @return int[]
   *   The term IDs, or an empty array if the vocabulary can't be determined.
   */
  protected function getBranchTids(int $root_tid): array {
    if (!$root_tid) {
      return [];
    }

    $vocabulary = $this->options['vocabulary'] ?: $this->loadTerm($root_tid)?->bundle();
    if (!$vocabulary) {
      return [];
    }

    // This returns a flat list of all descendants at any depth.
    /** @var \Drupal\taxonomy\TermStorageInterface $term_storage */
    $term_storage = $this->entityTypeManager->getStorage('taxonomy_term');
    $tree = $term_storage->loadTree($vocabulary, $root_tid);
    $tids = array_map(static fn ($term) => (int) $term->tid, $tree);

    if ($this->options['include_root']) {
      array_unshift($tids, $root_tid);
    }
    return $tids;
  }

  /**
   * Loads a term.
   */
  protected function loadTerm(int $tid): ?TermInterface {
    $term = $this->entityTypeManager->getStorage('taxonomy_term')->load($tid);
    return $term instanceof TermInterface ? $term : NULL;
  }

}
