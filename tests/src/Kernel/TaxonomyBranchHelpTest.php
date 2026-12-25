<?php

declare(strict_types=1);

namespace Drupal\Tests\views_taxonomy_branch\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests the module's help page and help topic.
 */
#[Group('views_taxonomy_branch')]
#[RunTestsInSeparateProcesses]
class TaxonomyBranchHelpTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'help',
    'field',
    'filter',
    'text',
    'taxonomy',
    'views',
    'views_taxonomy_branch',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installConfig(['system', 'user']);
    $this->setUpCurrentUser([], ['access help pages']);
  }

  /**
   * Requests a page and returns its HTML.
   */
  protected function getPage(string $path): string {
    $response = $this->container->get('http_kernel')->handle(Request::create($path));
    $this->assertSame(200, $response->getStatusCode());
    return (string) $response->getContent();
  }

  /**
   * Tests that the help page links to the help topic.
   */
  public function testHelpPage(): void {
    $this->assertStringContainsString(
      'href="/admin/help/topic/views_taxonomy_branch.filtering_by_branch"',
      $this->getPage('/admin/help/views_taxonomy_branch'),
    );
  }

  /**
   * Tests that the help topic describes the filter by its name in Views.
   */
  public function testHelpTopic(): void {
    $html = $this->getPage('/admin/help/topic/views_taxonomy_branch.filtering_by_branch');
    $this->assertStringContainsString('Listing a branch of a vocabulary', $html);
    $data = $this->container->get('views.views_data')->get('taxonomy_term_field_data');
    $this->assertStringContainsString((string) $data['taxonomy_branch_tid']['title'], $html);
  }

}
