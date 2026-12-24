# PLAN: Drupal 11 / PHP 8.4 upgrade for `views_taxonomy_branch`

> Generated 2026-12-24 from the scans in the workspace's `INPROGRESS/scans/views_taxonomy_branch/` (phpstan level 2 + deprecations, phpcs Drupal/DrupalPractice/PHPCompatibility, rector dry-run, PHP 8.4 lint, Composer resolution and a Kernel install/uninstall smoke test on Drupal 11.5.1; 10.6.24 results are kept for reference only). **Target: Drupal `^11.5` only, released as `v3.0.0`.** This file is a plan only. No code was changed. Overall programme: `INPROGRESS/D11 UPGRADE TRACKER.md`.

## 1. Summary

- **What it does:** Provides a Views argument handler that filters a taxonomy term view to a branch (root term + all descendants).
- **Size:** ~251 lines of PHP (excluding tests) → **S**
- **Risk:** Low
- **Execution wave:** Wave 1 (pilot)

## 2. Current state

| Item | Value |
|---|---|
| `core_version_requirement` | `^10 || ^11` |
| info.yml `version:` | `(none)` (becomes `v3.0.0`) |
| Latest git tag | `v0.1.2` |
| composer.json `require` | `{"php": ">=8.1", "drupal/core": "^10 || ^11"}` |
| info.yml dependencies | `drupal:views`, `drupal:taxonomy` |
| Composer resolve on D11.5 | resolves |
| Composer resolve on D10.6 (reference only) | resolves (only after disabling Composer's security-advisory block: core 10.6.24 is itself flagged by PKSA-jny8-frgs-hf8q) |
| Install smoke `views_taxonomy_branch` D11.5 / D10.6 (reference) | **pass** / pass |
| Uncommitted in working tree | none (ignoring `.DS_Store`) |

## 3. Target

- `core_version_requirement: ^11.5`
- PHP 8.3 and 8.4: no deprecations under `php -l` / PHPCompatibility `testVersion 8.3-`
- phpstan level 2 with deprecation rules: **0 errors** (other than justified ignores)
- phpcs `Drupal,DrupalPractice`: **0 errors**; remaining warnings listed and justified
- info.yml `version: v3.0.0`; released as tag `v3.0.0`
- Installs and uninstalls cleanly on D11.5; existing tests pass
- Drupal 10 is **out of scope**: no `DeprecationHelper` BC wrappers; call the D11 APIs directly
- Hooks may stay procedural; converting to `#[Hook]` classes is optional and not required for 3.0.0

## 4. Blockers

- None found. All dependencies resolve on D11.5, and the module installs on it.

## 5. Required changes

### 5.1 `info.yml` and `composer.json`

- [ ] `core_version_requirement: ^11.5`
- [ ] `version: v3.0.0` (set by hand; replaces the tagbump step)
- [ ] composer.json `require`: `"drupal/core": "^11.5"`; `"php": ">=8.3"`

### 5.2 Deprecations (Drupal core / contrib)

phpstan reports no deprecated API usage.

### 5.3 PHP 8.4

No PHP 8.4 deprecations found by `php -l` (8.4.29), phpstan or PHPCompatibility.

### 5.4 Repo-specific fixes (manual)

- [ ] phpstan `method.notFound` on `QueryPluginBase::addWhere()` (src/Plugin/views/argument/TaxonomyBranchArgument.php:150,162,177,181): narrow `$this->query` with `assert($this->query instanceof \Drupal\views\Plugin\views\query\Sql)` or a typed local var; runtime is fine on SQL views.
- [ ] `loadTree()` on `EntityStorageInterface` (line 169): type the storage as `\Drupal\taxonomy\TermStorageInterface`.

### 5.5 Other phpstan findings

Total **8** at level 2: 0 deprecation, 0 PHP 8.4, 0 unknown class/function or wrong arg count, 5 type-narrowing (undefined method/property on an interface, possibly undefined variable), 1 DI style (`\Drupal` in classes, `new static`), 2 other.

- [ ] Fix type-narrowing findings with `instanceof` guards or `@var` tags; don't widen signatures.
- [ ] DI-style findings (`\Drupal` calls in classes, `new static()`): inject services where cheap, otherwise accept and list in `phpstan.neon` ignoreErrors with a reason.

### 5.6 Coding standards (phpcs)

**10 errors, 9 warnings**; phpcbf can fix **8** automatically. Top sniffs:

| Count | Sniff |
|---:|---|
| 3 | `Drupal.Files.TxtFileLineLength.TooLong` |
| 3 | `Drupal.Commenting.InlineComment.InvalidEndChar` |
| 2 | `Drupal.Semantics.FunctionT.WhiteSpace` |
| 2 | `Drupal.Semantics.FunctionT.Concat` |
| 2 | `Drupal.Functions.MultiLineFunctionDeclaration.MissingTrailingComma` |
| 2 | `Drupal.Formatting.MultipleStatementAlignment.NotSame` |
| 2 | `Drupal.Files.LineLength.TooLong` |
| 1 | `Generic.CodeAnalysis.UselessOverridingMethod.Found` |
| 1 | `DrupalPractice.Commenting.CommentEmptyLine.SpacingAfter` |
| 1 | `Drupal.Files.EndFileNewline.NoneFound` |

- [ ] Run `phpcbf` first, then fix the rest by hand.
- [ ] `Drupal.InfoFiles.AutoAddedKeys.Version` (if reported) is an **accepted exception**: the `version:` key is kept on purpose (`v3.0.0` now; `tagbump.sh` uses it for later patch releases).
- [ ] `Drupal.Files.TxtFileLineLength` hits in `.md` files are low priority; wrap README/docs at 80 chars when convenient.

### 5.7 Rector (dry run)

No changes proposed.

## 6. Verification

Run from the harness root (`~/d11-harness`); the shared configs live in the workspace's `INPROGRESS/qa/`.

```bash
/workspace/INPROGRESS/qa/scan.sh views_taxonomy_branch     # re-runs lint, phpstan, phpcs, rector into INPROGRESS/scans/views_taxonomy_branch/
/opt/qa/stan/vendor/bin/phpstan analyse -c /workspace/INPROGRESS/qa/phpstan.neon --autoload-file vendor/autoload.php web/modules/custom/views_taxonomy_branch
/opt/qa/coder/vendor/bin/phpcs --standard=/workspace/INPROGRESS/qa/phpcs.xml /workspace/views_taxonomy_branch
SMOKE_MODULES=views_taxonomy_branch vendor/bin/phpunit -c phpunit.xml web/modules/smoke_harness/tests
```

- [ ] phpstan: 0 errors; phpcs: 0 errors; `php -l` clean on 8.4
- [ ] Composer resolves `slattery/views_taxonomy_branch:dev-d11` in the D11 harness
- [ ] Smoke install/uninstall passes on D11.5
- [ ] Manual check: Build a taxonomy term view with the *Taxonomy branch* contextual filter; pass a parent tid and confirm root + all descendants are returned.

Harness caveat: the container's SQLite is 3.40.1, below D11's 3.45 minimum, so the D11 harness has a **harness-only** patch to `SQLITE_MINIMUM_VERSION`. Do the final manual check on a real D11 site (MySQL/MariaDB).

## 7. Release

1. Do the code changes above on this `d11` branch (this PLAN.md is its first commit), including `version: v3.0.0` in info.yml.
2. From the host: `git push -u origin d11`, open a PR against `main`, review, and merge.
3. **Do not run `tagbump.sh` for this release** (it only bumps the patch number). Tag by hand on `main` after the merge: `git tag -a v3.0.0 -m "version v3.0.0: Drupal ^11.5" && git push origin v3.0.0`.
4. `tagbump.sh` resumes for later fixes (`v3.0.0` → `v3.0.1`, …). Sites still on Drupal 10 must stay on the v0.1.2 line.
