# Views Taxonomy Branch

## Introduction

This module adds a Views contextual filter, **Taxonomy Branch (tid)**, for
views of taxonomy terms. Give it a term ID and the view lists that term and
every term below it, at any depth.

Before you use it:

- Core's own **Term ID** contextual filter is not affected: it lists one term.
- The value must be a single term ID. With several IDs, such as `1+2`, only the
  first is used.
- *Display a summary* is not supported. The view is empty if you choose it.

## Requirements

- Drupal 11.5 or later, with the core Views and Taxonomy modules
- PHP 8.3 or later

Sites on Drupal 10 should stay on version 0.1.2.

## Installation

Install as you would any custom Drupal module. If this repository is listed in
your project's `composer.json`:

```bash
composer require slattery/views_taxonomy_branch:^3.0
drush pm:install views_taxonomy_branch
```

### Upgrading from 0.1.x

**Check your views before updating a site to 3.0.0.**

Version 0.1.x also changed core's **Term ID** contextual filter to list the
whole branch. Version 3.0.0 no longer does, so a view of taxonomy terms that
uses *Term ID* to get a branch will list a single term instead. Nothing converts
these views automatically, because the module can't tell which ones relied on
the old behavior.

1. Export the site's configuration, then search it for the filter's ID. Replace
   `config/sync` with your own configuration folder:

   ```bash
   drush config:export
   grep -rn "plugin_id: taxonomy_branch_tid" config/sync/views.view.*.yml
   ```

2. In each match, look at the `field:` line of the same filter:
   - `field: tid` is core's *Term ID* filter. The view needs changing if it is
     meant to list a branch.
   - `field: taxonomy_branch_tid` is this module's own filter. Nothing to do.
3. Also check any other views of taxonomy terms that use *Term ID*. The search
   can miss views last saved before the module was installed.
4. Note the options of each *Term ID* filter that should list a branch. Then
   remove it, add **Taxonomy Branch (tid)** in its place, set the same options
   and save the view. If the view has several contextual filters, keep them in
   the same order.
5. If the view uses the filter's value in a title or other text, change
   `arguments.tid` to `arguments.taxonomy_branch_tid`, and `raw_arguments.tid`
   to `raw_arguments.taxonomy_branch_tid`.
6. After updating, visit each changed view and check that it lists the branch.

## Configuration

1. Create or edit a view that shows **Taxonomy terms**.
2. Under **Advanced > Contextual filters**, add **Taxonomy Branch (tid)** from
   the *Taxonomy term* category.
3. Set its options:
   - **Vocabulary**: leave on *Any / auto-detect* unless you need to fix it to
     one vocabulary.
   - **Include the root term itself**: uncheck to list only the terms below it.
4. Choose what happens when the filter value is not available, then save.

For a page with the path `topics/%`, visiting `/topics/42` lists the branch that
starts at term 42.

With the core Help module installed, these steps are also at
`/admin/help/topic/views_taxonomy_branch.filtering_by_branch`.

### Listing content tagged with a branch

This filter lists terms, not content. For content, use core's **Has taxonomy
term ID (with depth)** contextual filter in a view of content. From code:

```php
$tree = \Drupal::entityTypeManager()
  ->getStorage('taxonomy_term')
  ->loadTree('my_vocabulary', $root_tid);
$tids = array_column($tree, 'tid');
$tids[] = $root_tid;

$nids = \Drupal::entityQuery('node')
  ->accessCheck(TRUE)
  ->condition('status', 1)
  ->condition('field_my_term_reference', $tids, 'IN')
  ->execute();
```

## Maintainers

- [slattery](https://github.com/slattery)
