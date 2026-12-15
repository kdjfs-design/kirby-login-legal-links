# Architecture

How the plugin gets links onto a Panel view that has no place for them, and why
it is built this way. For usage see the [README](README.md).

## The path of a link

1. `/panel/login` is requested. The Panel resolves a view of the area `login`.
   The plugin extends that area; Kirby merges the extension into the core area
   with `array_replace_recursive` (`kirby/src/Cms/Loader.php`, `areas()`), so
   only one view action is replaced. Which one depends on the Kirby version
   (`KirbyVersion`, `src/KirbyVersion.php`):

   | Kirby | view replaced | how |
   |---|---|---|
   | 5 | `login` | the action calls the original from `$kirby->core()->area('login')` and hands the result to `LoginView::extend()` |
   | 6 | `login.view` | the controller class is replaced by `LoginViewController` (`src/LoginViewController.php`), which extends the core controller and adds the props in `load()` |

   In Kirby 6 the view `login` only redirects to the first login method
   (`kirby/config/areas/login.php`); the form itself is the route `login.view`.
   Loading the core area goes without plugins (`kirby/src/Cms/Core.php`,
   `load()`), so there is no recursion.
3. `LegalLinks::resolve()` (`src/LegalLinks.php`) picks the source: the first
   field of type `login-legal-links` in the site blueprint if one of its rows
   has a link, otherwise the option `links`. Each entry is resolved into
   label and absolute URL or dropped with a warning.
4. `LoginView::props()` returns `legalLinks`, `legalLinksNewTab` and
   `legalLinksWarnings` (the latter only with `debug`); both paths add them to
   the props of the original view.
5. In the Panel, the extended `k-login-view` (`index.js`) appends a `<nav>` to
   its root element `k-panel-outside` once it is mounted. The DOM is built by
   hand because the inherited render function differs between the two Panels:
   Vue 2 passes `h`, Vue 3 the context of a compiled template.

## Files

| File | Responsibility |
|---|---|
| `index.php` | Registration only |
| `plugin/areas.php` | Replaces the login view action, one way per Kirby version |
| `src/LoginView.php` | Resolves the props; adds them to a Kirby 5 view and passes anything unexpected through |
| `src/LoginViewController.php` | Kirby 6 only: the core login controller plus the props |
| `src/KirbyVersion.php` | The one place that tells Kirby 5 from Kirby 6 |
| `plugin/fields.php` | Field type `login-legal-links`: array definition on Kirby 5, class on Kirby 6 |
| `src/LegalLinksField.php` | Kirby 6 only: `structure` with the presets as empty value |
| `src/LegalLinks.php` | Source selection, resolution, validation, warnings |
| `src/BlueprintFactory.php` | Field group `fields/login-legal-links` with presets and help |
| `index.js` | Wrapper around `k-login-view`, field component |
| `index.css` | Link list |
| `translations/` | Panel texts and warnings |
| `docs/images/` | README images: header, Buy Me a Coffee and PayPal buttons. Not in the dist archive (`.gitattributes`), so the installed README shows them only on GitHub and Packagist |

## Constraints the Panel imposes

- **No extension point on the login.** `k-login-view` renders a fixed
  template (`kirby/panel/dist/js/index.min.js`, search for `k-login-view`).
  The only ways in are replacing the component or injecting into the DOM.
- **No plugin areas before login.** Without a user, the Panel only loads the
  areas `login` and `logout` (`kirby/src/Panel/Panel.php`, `areas()`). Data
  for the login therefore has to come through the login area itself.
- **Kirby 6 knows field types only as classes.** An array definition with
  `extends` fails with `Cannot instantiate abstract class Kirby\Form\Field`;
  the type is registered as a class that extends `StructureField`.
- **Classes that exist on one Kirby version only are loaded lazily.**
  `LegalLinksField` and `LoginViewController` extend classes of Kirby 6. They
  are registered with `F::loadClasses()` and only referenced as `::class`
  strings on Kirby 6, so Kirby 5 never autoloads them.
- **Defaults do not apply to the site.** Kirby applies blueprint defaults only
  when a model is created (`kirby/src/Cms/ModelWithContent.php`); the site is
  never created. The Panel fills a missing content key through
  `Field::emptyValue()` (`kirby/src/Form/Fields.php`, `reset()`). On Kirby 5 it
  asks `methods.emptyValue` first (`kirby/src/Form/Field.php`); on Kirby 6
  `reset()` sets the value to `ValueField::emptyValue()`
  (`kirby/src/Form/Field/ValueField.php`), which the field class overrides. In
  both cases the field type returns its default rows there.
- **Unknown field types turn into `info`.** A blueprint field with an
  unregistered type is replaced by an info field. The field type has to be
  registered for `LegalLinks` to find the field by its type.
- **Help texts are templates.** A field's help runs through `toSafeString()`
  (query templates) and `kirbytext()` (KirbyTags, Markdown, HTML) before the
  Panel renders it as HTML (`kirby/src/Form/Field.php`, computed `help`).
  Configured values therefore lose their line breaks first – Markdown blocks
  such as headings, rules, lists or code start at the beginning of a line –
  are then HTML-escaped, and then each of these
  characters is turned into a numeric entity (`BlueprintFactory::escape()`,
  list in `BlueprintFactory::HELP_ENTITIES`):
  `{` `}` for query templates, `(` `)` for KirbyTags, `[` `]` `*` `_` `` ` ``
  `\` for Markdown, `~` for Markdown strikethrough, and `:` because Markdown
  (Parsedown) turns a bare `http://` or `https://` address into a link, which
  the escaped parentheses alone do not prevent.

## Decisions

- **Wrap, do not copy.** Both the server action and the render function call
  the original and add to it. Copying the core template would silently freeze
  it at one Kirby version.
- **Data with the view, no API route.** A route without authentication would
  mean an extra request, flickering links and one more public endpoint for
  data that the view can carry itself.
- **Panel list replaces the configuration as a whole.** Merging entry by entry
  would need a key; the label is none, because renaming it would duplicate the
  link.
- **Rows without link do not count.** The presets carry labels only; otherwise
  saving the site once would silently switch off the configuration.
- **Field found by type.** Developers name the field as they like.
- **Drop, never throw.** Every problem with an entry drops that entry. The
  whole resolution runs inside a `try` in `LoginView::extend()`; on failure
  the view goes out exactly as the core built it. A view without a props
  array passes through untouched. The class exists so this can be tested
  with any view, not only with the one the installed Kirby version builds.
- **Only http and https.** Anything else, including `javascript:` in any
  spelling and protocol-relative URLs, is dropped.
- **Text colour for the links.** `--color-text-dimmed` falls below 4.5:1
  contrast on the Panel background. `--color-text` reaches about 18:1 in the
  light and 16:1 in the dark theme, measured against the background of
  `<html>` – the Panel's `body` is transparent.

- **Version declared in `index.php`.** The Panel's update check compares
  against the installed version. Kirby takes it from Composer's
  `installed.php` first, then from the `version` argument of
  `Kirby::plugin()` (`Plugin/Plugin.php`, `::version()`). A copy or a ZIP download has no Composer metadata,
  so without the argument the Panel cannot check for updates. The release
  script in the development repository sets the number in the same step that
  creates the tag; the `version` job in `.github/workflows/tests.yml` fails
  when a pushed tag disagrees with it. `composer.json` carries no version,
  Packagist takes it from the tag.

## Verifying locally

### The test suite

```bash
cd site/plugins/login-legal-links
../../../vendor/bin/phpunit      # inside a Kirby project
composer install && composer test  # standalone repository
```

CI runs the suite on every supported PHP version with the newest
dependencies – Kirby 6 from PHP 8.3 on, Kirby 5 on PHP 8.2 – once more on
PHP 8.4 pinned to Kirby 5, and once on PHP 8.2 with the oldest dependencies
composer.json allows. That run checks that Kirby 5.2.0 is really installed – the minimum
the README promises, set by `Field::emptyValue()` (`@since 5.2.0`). To repeat
it locally, copy the plugin to a separate directory and run
`composer update --prefer-lowest --prefer-stable && composer test` there.

`AreaTest::testCoreLoginViewStillHasTheExpectedShape` and
`AreaTest::testAreaReplacesTheRouteKirbyActuallyServes` are the early warning
for Kirby updates: if one fails, read `kirby/config/areas/login.php` first.

`AreaTest::testBrokenResolutionLeavesTheViewUntouched` makes the resolution
fail with malformed YAML in the site field and `yaml.handler => symfony`. A
site blueprint that throws would not do: requesting one core area resolves all
of them, so it would already break `core()->area('login')` outside the
plugin's `try`.

### What the suite cannot answer

Rendering in the Panel. Start a local server **without OPcache** – otherwise
it keeps serving the config and plugin files from the first request until
`opcache.revalidate_freq` has passed. The built-in server follows
`opcache.enable`; `opcache.enable_cli=0` does not switch it off:

```bash
php -d opcache.enable=0 -S localhost:8765 kirby/router.php
```

Then check `/panel/login` in light and dark mode, with the login code form
(`'auth' => ['methods' => ['code']]`), with `newTab`, with nothing set, and
the presets in the site field of a site that never saved it.
