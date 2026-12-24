# PLAN: Drupal 11 / PHP 8.4 upgrade for `media_source_namecoach`

> Generated 2026-12-24 from the scans in the workspace's `INPROGRESS/scans/media_source_namecoach/` (phpstan level 2 + deprecations, phpcs Drupal/DrupalPractice/PHPCompatibility, rector dry-run, PHP 8.4 lint, Composer resolution and a Kernel install/uninstall smoke test on Drupal 11.5.1; 10.6.24 results are kept for reference only). **Target: Drupal `^11.5` only, released as `v3.0.0`.** This file is a plan only. No code was changed. Overall programme: `INPROGRESS/D11 UPGRADE TRACKER.md`.

## 1. Summary

- **What it does:** Media source and media type for the namecoach API.
- **Size:** ~713 lines of PHP (excluding tests) → **M**
- **Risk:** High
- **Execution wave:** Wave 3 (contrib-heavy)

## 2. Current state

| Item | Value |
|---|---|
| `core_version_requirement` | `^9 || ^10` |
| info.yml `version:` | `v1.4.6` (becomes `v3.0.0`) |
| Latest git tag | `v1.4.6` |
| composer.json `require` | `{}` |
| info.yml dependencies | `drupal:media` |
| Composer resolve on D11.5 | resolves |
| Composer resolve on D10.6 (reference only) | resolves |
| Install smoke `media_source_namecoach` D11.5 / D10.6 (reference) | **FAIL** / FAIL |
| Uncommitted in working tree | none (ignoring `.DS_Store`) |

Smoke-test failures (the harness forces `core_incompatible: FALSE`, so these are code/config problems, not the version constraint; a failure on both cores is pre-existing):

- `media_source_namecoach` on D11.5: `Drupal\Core\Config\UnmetDependenciesException: Configuration objects provided by media_source_namecoach have unmet dependencies: auto_entitylabel.settings.media.nc_remote (auto_entitylabel), core.entity_form_display.media.nc_remote.default (link, path), core.entity_form_display.media.nc_remote.ief_a`
- `media_source_namecoach` on D10.6: `Drupal\Core\Config\UnmetDependenciesException: Configuration objects provided by media_source_namecoach have unmet dependencies: auto_entitylabel.settings.media.nc_remote (auto_entitylabel), core.entity_form_display.media.nc_remote.default (link, path), core.entity_form_display.media.nc_remote.ief_a`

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

- **Install fails on D10.6 and D11.5** (pre-existing): `config/install` depends on modules not declared: `auto_entitylabel`, `link`, `path`, `language` and the `media_library` form/view modes.

## 5. Required changes

### 5.1 `info.yml` and `composer.json`

- [ ] `core_version_requirement: ^11.5`
- [ ] `version: v3.0.0` (set by hand; replaces the tagbump step)
- [ ] Add `drupal:link`, `drupal:path`, `drupal:media_library`; move `auto_entitylabel.settings.*` and `language.content_settings.*` to `config/optional/` (or declare `auto_entitylabel:auto_entitylabel` ^3.4 / `drupal:language`).
- [ ] composer.json `require`: `"drupal/core": "^11.5"`; `"php": ">=8.3"`; (if declared) "drupal/auto_entitylabel": "^3.4"  (3.4.0 supports ^11.2)
- [ ] composer.json currently has an empty `require`, so add the entries above (the type stays `drupal-custom-module`).

### 5.2 Deprecations (Drupal core / contrib)

phpstan reports:

```
media_source_namecoach.install:29:Fetching deprecated class constant EXISTS_ERROR of interface Drupal\Core\File\FileSystemInterface:
```

### 5.3 PHP 8.4

```
PHP Deprecated:  Drupal\media_source_namecoach\Plugin\Action\AssociateNamecoachRecordAction::access(): Implicitly marking parameter $account as nullable is deprecated, the explicit nullable type must be used instead in src/Plugin/Action/AssociateNamecoachRecordAction.php on line 134
src/Plugin/Action/AssociateNamecoachRecordAction.php:134:Deprecated in PHP 8.4: Parameter #2 $account (Drupal\Core\Session\AccountInterface) is implicitly nullable via default value null. [identifier=parameter.implicitlyNullable]
```

### 5.4 Repo-specific fixes (manual)

- [ ] **PHP 8.4:** implicit nullable `AccountInterface $account = NULL` in `AssociateNamecoachRecordAction::access()` (src/Plugin/Action/AssociateNamecoachRecordAction.php:134) → `?AccountInterface $account = NULL`. (Also emitted as a PHP 8.4 lint deprecation.)
- [ ] `FileSystemInterface::EXISTS_ERROR` deprecated in 10.3 → `\Drupal\Core\File\FileExists::Error` (media_source_namecoach.install:29). Rector does this.
- [ ] **Bug:** `catch (Exception $e)` in a namespaced file without `use Exception;` (AssociateNamecoachRecordAction.php:116) never matches; use `\Exception`.
- [ ] Docblock FQCNs lack the leading backslash (AssociateNamecoachRecordAction.php:69,91; NamecoachConstraintValidator.php:20) so types resolve to nonsense namespaces.
- [ ] Constraint validator: add typed `validate(mixed $value, Constraint $constraint): void` (rector `AddSymfonyConstraintValidatorTypeDeclarationsRector`) and type `$constraint` as `NamecoachConstraint` so `noKeyMessage` etc. resolve.
- [ ] phpcs: 146 errors (whitespace, doc alignment, 11 unused `use`).

### 5.5 Other phpstan findings

Total **21** at level 2: 1 deprecation, 1 PHP 8.4, 7 unknown class/function or wrong arg count, 4 type-narrowing (undefined method/property on an interface, possibly undefined variable), 8 DI style (`\Drupal` in classes, `new static`), 0 other.

Unknown class/function or wrong argument count (fix all of these):

```
src/Plugin/Action/AssociateNamecoachRecordAction.php:69:PHPDoc tag @var for variable $source contains unknown class Drupal\media_source_namecoach\Plugin\Action\Drupal\media_source_namecoach\Plugin\media\Source\Namecoach. [identifier=class.notFound]
src/Plugin/Action/AssociateNamecoachRecordAction.php:91:PHPDoc tag @var for variable $source contains unknown class Drupal\media_source_namecoach\Plugin\Action\Drupal\media_source_namecoach\Plugin\media\Source\Namecoach. [identifier=class.notFound]
src/Plugin/Action/AssociateNamecoachRecordAction.php:116:Caught class Drupal\media_source_namecoach\Plugin\Action\Exception not found. [identifier=class.notFound]
src/Plugin/Action/AssociateNamecoachRecordAction.php:117:Call to method getMessage() on an unknown class Drupal\media_source_namecoach\Plugin\Action\Exception. [identifier=class.notFound]
src/Plugin/Validation/Constraint/NamecoachConstraintValidator.php:20:PHPDoc tag @var for variable $source contains unknown class Drupal\media_source_namecoach\Plugin\Validation\Constraint\Drupal\media_source_namecoach\Plugin\media\Source. [identifier=class.notFound]
src/Plugin/Validation/Constraint/NamecoachConstraintValidator.php:25:Call to method getSourceFieldValue() on an unknown class Drupal\media_source_namecoach\Plugin\Validation\Constraint\Drupal\media_source_namecoach\Plugin\media\Source. [identifier=class.notFound]
src/Plugin/Validation/Constraint/NamecoachConstraintValidator.php:32:Call to method getMetadata() on an unknown class Drupal\media_source_namecoach\Plugin\Validation\Constraint\Drupal\media_source_namecoach\Plugin\media\Source. [identifier=class.notFound]
```

- [ ] Fix type-narrowing findings with `instanceof` guards or `@var` tags; don't widen signatures.
- [ ] DI-style findings (`\Drupal` calls in classes, `new static()`): inject services where cheap, otherwise accept and list in `phpstan.neon` ignoreErrors with a reason.

### 5.6 Coding standards (phpcs)

**146 errors, 26 warnings**; phpcbf can fix **145** automatically. Top sniffs:

| Count | Sniff |
|---:|---|
| 18 | `Squiz.WhiteSpace.SuperfluousWhitespace.EndLine` |
| 18 | `Drupal.WhiteSpace.ScopeIndent.IncorrectExact` |
| 17 | `Drupal.Commenting.DocCommentAlignment.SpaceBeforeStar` |
| 11 | `SlevomatCodingStandard.Namespaces.UnusedUses.UnusedUse` |
| 7 | `Drupal.ControlStructures.ControlSignature.SpaceAfterCloseParenthesis` |
| 5 | `DrupalPractice.General.OptionsT.OptionsValue` |
| 5 | `Drupal.Files.LineLength.TooLong` |
| 5 | `Drupal.Files.EndFileNewline.TooMany` |
| 5 | `Drupal.ControlStructures.ControlSignature.NewlineAfterCloseBrace` |
| 5 | `Drupal.Commenting.InlineComment.NotCapital` |

- [ ] Run `phpcbf` first, then fix the rest by hand.
- [ ] `Drupal.InfoFiles.AutoAddedKeys.Version` (if reported) is an **accepted exception**: the `version:` key is kept on purpose (`v3.0.0` now; `tagbump.sh` uses it for later patch releases).
- [ ] `Drupal.Files.TxtFileLineLength` hits in `.md` files are low priority; wrap README/docs at 80 chars when convenient.

### 5.7 Rector (dry run)

Would change **4** file(s): `media_source_namecoach.install:4`, `src/Plugin/Action/AssociateNamecoachRecordAction.php:63`, `src/Plugin/Field/FieldFormatter/NamecoachPlayer.php:2`, `src/Plugin/Validation/Constraint/NamecoachConstraintValidator.php:12`.
Rules applied: `AddSymfonyConstraintValidatorTypeDeclarationsRector`, `ClassConstantToClassConstantRector`.

- [ ] Apply with the shared config (D11.5 minimum, 11.1–11.4 breaking sets on, BC wrappers off), then review every hunk.

## 6. Verification

Run from the harness root (`~/d11-harness`); the shared configs live in the workspace's `INPROGRESS/qa/`.

```bash
/workspace/INPROGRESS/qa/scan.sh media_source_namecoach     # re-runs lint, phpstan, phpcs, rector into INPROGRESS/scans/media_source_namecoach/
/opt/qa/stan/vendor/bin/phpstan analyse -c /workspace/INPROGRESS/qa/phpstan.neon --autoload-file vendor/autoload.php web/modules/custom/media_source_namecoach
/opt/qa/coder/vendor/bin/phpcs --standard=/workspace/INPROGRESS/qa/phpcs.xml /workspace/media_source_namecoach
SMOKE_MODULES=media_source_namecoach vendor/bin/phpunit -c phpunit.xml web/modules/smoke_harness/tests
```

- [ ] phpstan: 0 errors; phpcs: 0 errors; `php -l` clean on 8.4
- [ ] Composer resolves `slattery/media_source_namecoach:dev-d11` in the D11 harness
- [ ] Smoke install/uninstall passes on D11.5
- [ ] Manual check: Create a NameCoach media item from a key, run the *Associate NameCoach record* action, and render the player formatter.

Harness caveat: the container's SQLite is 3.40.1, below D11's 3.45 minimum, so the D11 harness has a **harness-only** patch to `SQLITE_MINIMUM_VERSION`. Do the final manual check on a real D11 site (MySQL/MariaDB).

## 7. Release

1. Do the code changes above on this `d11` branch (this PLAN.md is its first commit), including `version: v3.0.0` in info.yml.
2. From the host: `git push -u origin d11`, open a PR against `main`, review, and merge.
3. **Do not run `tagbump.sh` for this release** (it only bumps the patch number). Tag by hand on `main` after the merge: `git tag -a v3.0.0 -m "version v3.0.0: Drupal ^11.5" && git push origin v3.0.0`.
4. `tagbump.sh` resumes for later fixes (`v3.0.0` → `v3.0.1`, …). Sites still on Drupal 10 must stay on the v1.4.6 line.
