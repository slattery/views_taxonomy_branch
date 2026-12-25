<?php

declare(strict_types=1);

namespace Drupal\views_taxonomy_branch\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;

/**
 * Hook implementations for views_taxonomy_branch.
 */
class ViewsTaxonomyBranchHooks {

  use StringTranslationTrait;

  /**
   * Implements hook_help().
   */
  #[Hook('help')]
  public function help(string $route_name, RouteMatchInterface $route_match): ?string {
    if ($route_name !== 'help.page.views_taxonomy_branch') {
      return NULL;
    }
    $topic = Url::fromRoute('help.help_topic', ['id' => 'views_taxonomy_branch.filtering_by_branch']);
    return '<h2>' . $this->t('About') . '</h2>'
      . '<p>' . $this->t('The Views Taxonomy Branch module provides a contextual filter that limits a view of taxonomy terms to one term and all the terms below it. See <a href=":topic">Listing a branch of a vocabulary</a> for how to set it up.', [':topic' => $topic->toString()]) . '</p>';
  }

}
