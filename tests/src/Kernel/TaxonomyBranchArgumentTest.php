<?php

declare(strict_types=1);

namespace Drupal\Tests\views_taxonomy_branch\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\KernelTests\KernelTestBase;
use Drupal\taxonomy\Entity\Term;
use Drupal\taxonomy\Entity\Vocabulary;
use Drupal\taxonomy\TermInterface;
use Drupal\views\Entity\View;
use Drupal\views\ViewExecutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the Taxonomy Branch contextual filter.
 */
#[Group('views_taxonomy_branch')]
#[RunTestsInSeparateProcesses]
class TaxonomyBranchArgumentTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'filter',
    'text',
    'path_alias',
    'taxonomy',
    'views',
    'views_taxonomy_branch',
  ];

  /**
   * The test terms, keyed by name.
   *
   * @var \Drupal\taxonomy\TermInterface[]
   */
  protected array $terms = [];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('taxonomy_term');
    $this->installConfig(['filter']);

    Vocabulary::create(['vid' => 'animals', 'name' => 'Animals'])->save();
    Vocabulary::create(['vid' => 'plants', 'name' => 'Plants'])->save();

    // Mammals > Dogs > Terriers, Mammals > Cats, Birds, and Trees.
    $this->createTerm('Mammals', 'animals');
    $this->createTerm('Dogs', 'animals', 'Mammals');
    $this->createTerm('Terriers', 'animals', 'Dogs');
    $this->createTerm('Cats', 'animals', 'Mammals');
    $this->createTerm('Birds', 'animals');
    $this->createTerm('Trees', 'plants');
  }

  /**
   * Creates a term and stores it under its name.
   */
  protected function createTerm(string $name, string $vid, ?string $parent = NULL): TermInterface {
    $term = Term::create([
      'name' => $name,
      'vid' => $vid,
      'parent' => $parent ? $this->terms[$parent]->id() : 0,
    ]);
    $term->save();
    return $this->terms[$name] = $term;
  }

  /**
   * Builds an unsaved term view that uses the contextual filter.
   *
   * @param array $options
   *   Options for the contextual filter.
   * @param string $field
   *   The Views field that provides the filter.
   */
  protected function createView(array $options = [], string $field = 'taxonomy_branch_tid'): ViewExecutable {
    $view = View::create([
      'id' => 'test_branch',
      'label' => 'Test branch',
      'base_table' => 'taxonomy_term_field_data',
      'base_field' => 'tid',
    ]);
    $display = &$view->getDisplay('default');
    $display['display_options']['arguments'][$field] = $options + [
      'id' => $field,
      'table' => 'taxonomy_term_field_data',
      'field' => $field,
    ];
    return $view->getExecutable();
  }

  /**
   * Runs the view and returns the names of the terms it lists, sorted.
   *
   * @param \Drupal\views\ViewExecutable $view
   *   The view.
   * @param string|null $argument
   *   The contextual filter value, or the name of a test term to use its ID.
   *   NULL passes no value.
   *
   * @return string[]
   *   The term names.
   */
  protected function getResultNames(ViewExecutable $view, ?string $argument): array {
    $argument = isset($this->terms[$argument ?? '']) ? $this->terms[$argument]->id() : $argument;
    $view->setDisplay();
    $view->preExecute($argument === NULL ? [] : [$argument]);
    $view->execute();
    $names = array_map(static fn ($row) => $row->_entity->label(), $view->result);
    sort($names);
    return $names;
  }

  /**
   * Tests which terms are listed.
   */
  #[DataProvider('providerResults')]
  public function testResults(array $options, ?string $argument, array $expected): void {
    $this->assertSame($expected, $this->getResultNames($this->createView($options), $argument));
  }

  /**
   * Provides filter options, a filter value and the expected terms.
   */
  public static function providerResults(): array {
    $all = ['Birds', 'Cats', 'Dogs', 'Mammals', 'Terriers', 'Trees'];
    return [
      'root and all descendants' => [[], 'Mammals', ['Cats', 'Dogs', 'Mammals', 'Terriers']],
      'branch below the top level' => [[], 'Dogs', ['Dogs', 'Terriers']],
      'term without children' => [[], 'Birds', ['Birds']],
      'other vocabulary is detected' => [[], 'Trees', ['Trees']],
      'without the root' => [['include_root' => FALSE], 'Mammals', ['Cats', 'Dogs', 'Terriers']],
      'without the root, no children' => [['include_root' => FALSE], 'Birds', []],
      'matching vocabulary' => [['vocabulary' => 'animals'], 'Dogs', ['Dogs', 'Terriers']],
      // The vocabulary limits the descendants, not the root term itself.
      'wrong vocabulary' => [['vocabulary' => 'plants'], 'Dogs', ['Dogs']],
      'wrong vocabulary, without the root' => [
        ['vocabulary' => 'plants', 'include_root' => FALSE],
        'Dogs',
        [],
      ],
      'unknown term ID' => [[], '9999', []],
      'zero' => [[], '0', []],
      'text' => [[], 'mammals', []],
      'multiple values, only the first is used' => [[], '5+6', ['Birds']],
      'no value, display all' => [[], NULL, $all],
      'no value, hide view' => [['default_action' => 'not found'], NULL, []],
    ];
  }

  /**
   * Tests that the core Term ID contextual filter also lists the branch.
   */
  public function testCoreTermIdFilterIsReplaced(): void {
    $this->assertSame(
      ['Cats', 'Dogs', 'Mammals', 'Terriers'],
      $this->getResultNames($this->createView([], 'tid'), 'Mammals'),
    );
  }

  /**
   * Tests that the filter title is the name of the root term.
   */
  public function testTitle(): void {
    $view = $this->createView(['title_enable' => TRUE, 'title' => '{{ arguments.taxonomy_branch_tid }}']);
    $this->getResultNames($view, 'Mammals');
    $this->assertSame('Mammals', (string) $view->getTitle());
    $this->assertSame('Mammals', (string) $view->argument['taxonomy_branch_tid']->title());

    $view = $this->createView();
    $this->getResultNames($view, '9999');
    $this->assertSame('Unknown term', (string) $view->argument['taxonomy_branch_tid']->title());
  }

  /**
   * Tests that the "Access Denied" action denies access to the view.
   */
  public function testAccessDeniedAction(): void {
    $view = $this->createView(['default_action' => 'access denied']);
    $this->assertSame([], $this->getResultNames($view, NULL));
    $this->assertTrue($view->build_info['denied']);
  }

  /**
   * Tests that the unsupported summary action lists nothing.
   */
  public function testSummaryAction(): void {
    $view = $this->createView(['default_action' => 'summary']);
    $this->assertSame([], $this->getResultNames($view, NULL));
  }

  /**
   * Tests that the filter's options can be saved and match its config schema.
   */
  public function testSavedOptions(): void {
    $view = $this->createView([
      'plugin_id' => 'taxonomy_branch_tid',
      'vocabulary' => 'animals',
      // Views UI submits checkboxes as integers.
      'include_root' => 0,
    ]);
    // Saving fails if an option has no schema.
    $view->storage->save();

    $options = $this->config('views.view.test_branch')
      ->get('display.default.display_options.arguments.taxonomy_branch_tid');
    $this->assertSame('animals', $options['vocabulary']);
    $this->assertFalse($options['include_root']);
  }

  /**
   * Tests the options form.
   */
  public function testOptionsForm(): void {
    $view = $this->createView(['vocabulary' => 'plants']);
    $view->setDisplay();
    $view->initHandlers();
    $form = [];
    $view->argument['taxonomy_branch_tid']->buildOptionsForm($form, new FormState());

    $this->assertSame(['', 'animals', 'plants'], array_keys($form['vocabulary']['#options']));
    $this->assertSame('plants', $form['vocabulary']['#default_value']);
    $this->assertTrue($form['include_root']['#default_value']);
  }

}
