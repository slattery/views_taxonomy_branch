<?php

declare(strict_types=1);

namespace Drupal\Tests\views_taxonomy_branch\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests installing and uninstalling the module.
 */
#[Group('views_taxonomy_branch')]
#[RunTestsInSeparateProcesses]
class TaxonomyBranchInstallTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user'];

  /**
   * Tests that the module installs with its dependencies and uninstalls cleanly.
   */
  public function testInstallUninstall(): void {
    $this->installEntitySchema('user');
    $this->installSchema('user', ['users_data']);

    $this->container->get('module_installer')->install(['views_taxonomy_branch']);
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('views_taxonomy_branch'));
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('taxonomy'));
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('views'));

    \Drupal::service('module_installer')->uninstall(['views_taxonomy_branch']);
    $this->assertFalse(\Drupal::moduleHandler()->moduleExists('views_taxonomy_branch'));
  }

}
