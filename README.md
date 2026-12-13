# Plain FAQ

A WordPress block for frequently asked questions. The server renders each question as a native `<details>` element. It ships no front-end JavaScript and has an optional, off-by-default FAQPage structured data setting.

![The FAQ block on the front end, first question open](docs/front-end.png)

It is deliberately small. I built it the way I would build a block that an agency has to look after for years, on client sites it did not choose. This README covers what the block does, and also why it is built this way, what each choice costs, and how changes reach a live site safely. That reasoning is most of what a maintenance client pays for.

- [What it does](#what-it-does)
- [Install and use](#install-and-use)
- [Decisions, and what they cost](#decisions-and-what-they-cost)
- [Maintaining it](#maintaining-it)
- [How work moves through this repo](#how-work-moves-through-this-repo)
- [Development](#development)
- [Left out on purpose](#left-out-on-purpose)

## What it does

- Questions and answers are edited in place in the block editor, with add, reorder and remove controls on each item.
- The settings panel offers: the heading level for questions (h2 to h6, or none), whether the first question starts open, and whether only one question can be open at a time.
- Block supports: wide and full alignment, text, background and link colour, margin and padding, font size and line height.
- The front end is one `<details>` per question, about 0.5 KB of gzipped CSS, and no JavaScript.
- Structured data is optional: one schema.org `FAQPage` per page, built from every FAQ block that has it switched on.
- Every string is translatable. A `.pot` template ships in `languages/`, and the editor's JavaScript strings load from the same folder.

![The block in the editor, with the FAQ settings and Structured data panels open](docs/editor.png)

Requires WordPress 6.6 or later and PHP 7.4 or later. Tested on WordPress 6.6 with PHP 7.4, and on WordPress 7.2 with PHP 8.3.

## Install and use

Download `plain-faq.zip` from the [latest release](https://github.com/0xfemi/plain-faq/releases/latest), then go to **Plugins → Add New → Upload Plugin**. Add the **FAQ** block to any post or page.

Building from source instead: `npm ci && npm run build`, then copy the folder into `wp-content/plugins/`.

## Decisions, and what they cost

Every choice below has a cost, and I have tried to name it. A future maintainer needs both halves to judge whether the decision still holds.

### 1. A dynamic block: the markup lives in PHP, not in post content

The editor saves attributes only (`save` returns `null`). [`src/faq/render.php`](src/faq/render.php) builds the HTML on each request.

**Why.** A static block writes its HTML into every post that uses it. Change that HTML later and every existing copy fails block validation, so each markup change needs a `deprecated` entry, kept for as long as an old post might exist. With a dynamic block, a fix to the markup (an accessibility fix, a class a theme needs) is one edit to one PHP file. It reaches every FAQ on the site on the next page load, and editors see no "This block contains unexpected content" warnings.

**Cost.** A little PHP runs on each render, which page caching makes negligible. The markup also exists only on the server, so if the plugin is deactivated the FAQs disappear from the front end instead of leaving static HTML behind. For a site that depends on its FAQ that is a real trade-off. I chose it because the plugin is the thing being maintained, not something meant to be removed.

### 2. Native `<details>` and `<summary>`, no JavaScript

**Why.** The browser handles opening, closing, keyboard access (Tab, then Enter or Space) and the expanded or collapsed state that screen readers announce. There is no script to load, no ARIA wiring to get wrong, and nothing to break when a theme or another plugin changes its JavaScript. It also works when JavaScript fails to load. In Chromium browsers, find-in-page opens a closed answer when the text matches.

**Cost.** Animating the open and close needs newer CSS that not every browser supports yet, so items open instantly. Only the chevron turns, and it respects `prefers-reduced-motion`.

### 3. Questions and answers stored as attributes, not inner blocks

**Why.** Each item has a fixed shape: question, answer. That makes the content easy to sanitise, easy to turn into structured data, and easy to restyle from one template. Editors cannot drop a gallery into an answer and break the layout.

**Cost.** Answers are rich text: bold, italic, links, line breaks. Lists, images and embeds are not available. When a client needs those, WordPress core's own **Details** block takes any blocks inside it, one disclosure at a time. This block is for the common case: a list of questions with short answers, kept consistent.

### 4. Attributes are treated as untrusted on every render

Block attributes are stored as JSON inside the post. Anyone who can edit the post can change them in the code editor, so the editor's own restrictions prove nothing. On every render, questions pass through `wp_kses` with only `strong`, `em` and `code` allowed, and answers through `wp_kses_post`. The output is escaped again where it is printed, as WordPress coding standards ask. Items missing a question or an answer are skipped rather than rendered as an empty toggle.

### 5. Questions can't contain links

`<summary>` is the click target that opens the item. A link inside it competes with that click: users who meant to open the answer get taken somewhere else. The editor offers only bold, italic and code for questions, and the server enforces the same list. Links belong in the answer.

### 6. Structured data is off by default, and printed once per page

Since August 2023, Google shows FAQ rich results only for well-known government and health sites. For most clients the markup changes nothing in Google's results. Many sites also already output FAQ data through Yoast or Rank Math. Switching it on by default would add duplicate data without anyone deciding to.

When it is on:

- Google expects one `FAQPage` per page. Each block therefore adds its items to one list, printed once in `wp_footer`, instead of each block printing its own script tag.
- Items are de-duplicated by question text, so a theme or plugin that renders the content twice does not double them.
- Only the post being viewed contributes. An archive or query loop that shows other posts' FAQs prints no structured data for them.
- `JSON_HEX_TAG` encodes `<` and `>`, so an answer containing `</script>` cannot end the script element early.
- The `plain_faq_schema` filter can change the data, or switch it off for a whole site:

```php
add_filter( 'plain_faq_schema', '__return_empty_array' );
```

### 7. "One open at a time" uses the HTML `name` attribute

Giving `<details>` elements the same `name` makes the browser close the others when one opens. This works in current Chrome, Edge, Safari and Firefox. Older browsers ignore the attribute and let several answers stay open, which is a harmless fallback. Writing JavaScript to force the behaviour everywhere would undo decision 2.

### 8. A small set of block supports

Each support is something a theme's design has to accommodate, and something to retest after every WordPress update. I included the ones an FAQ needs in practice: colour, spacing, font size, line height, alignment. Borders, shadows and custom font families are left out until a client asks for them. Adding a support later is a one-line, non-breaking change. Removing one could break pages already using it, so the cheap direction is to start small.

### 9. The editor is not a pixel-perfect preview

The editor shows every answer open, inside ordinary `<div>`s. Inside a real `<summary>`, the space bar toggles the item, so you could not type a space into a question. It looks close to the front end, but it is an editing surface, not a preview. **View Post** shows the real thing.

## Maintaining it

### Changing the markup

Edit [`src/faq/render.php`](src/faq/render.php) and run `npm run build`. No deprecation is needed. That convenience is also the risk: **the change reaches every published FAQ on the next page load**. Themes or custom CSS may target the current class names (`wp-block-plain-faq-faq__item`, `__question`, `__heading`, `__answer`), so treat renaming one as a breaking change (see [versioning](#versioning)).

### Adding a setting

1. Add the attribute to [`src/faq/block.json`](src/faq/block.json) **with a default** that reproduces today's output. Existing blocks don't store the new attribute, so they get the default and do not change.
2. Add the control in [`src/faq/edit.js`](src/faq/edit.js) and use the value in `render.php`.
3. Run `npm run make-pot` so translators get the new strings.

### Renaming or removing an attribute

Avoid it. Existing posts keep the old name in their stored JSON, and the editor discards attributes it no longer recognises the next time the post is saved. A rename quietly loses saved settings, one post at a time. If it has to happen, read both names in `render.php` (`$attributes['new'] ?? $attributes['old'] ?? default`) for at least one major version, and note it in the changelog.

### Supported versions

The plugin header (`Requires at least: 6.6`, `Requires PHP: 7.4`) is a promise to every site that installs it. CI checks what it can:

- PHPCompatibilityWP checks every PHP file against PHP 7.4 and up.
- `php -l` runs on PHP 7.4 and 8.4.
- PHPCS is told the minimum is WordPress 6.6, so it flags anything WordPress had already deprecated by then.

Linters can't check the rest, so before a release I run the plugin on the minimum version itself. wp-env does this with a git-ignored `.wp-env.override.json`:

```json
{ "core": "https://wordpress.org/wordpress-6.6.zip", "phpVersion": "7.4" }
```

This is not a formality. This plugin first claimed 6.5. On a real 6.5 install, the front end rendered but **the block never appeared in the editor**. The build depends on the `react-jsx-runtime` script, which WordPress added in 6.6, and WordPress silently skips a script whose dependency is missing. Every linter passed. [Pull request #6](https://github.com/0xfemi/plain-faq/pull/6) has the details and the reason I raised the minimum instead of working around the toolchain.

Raising a minimum is a minor release with a changelog note, never a silent change.

### Dependencies

`@wordpress/*` packages are pinned to exact versions. A fresh `npm ci` builds the same bundle that was tested, and an update is a deliberate pull request whose build CI checks, not something that happens on someone's laptop. WordPress provides the editor packages at runtime (they are externals in the build), so updating them changes linting and the build, not what ships, apart from `@wordpress/icons`, which is bundled.

## How work moves through this repo

Gitflow, kept light.

| Branch | Purpose |
| --- | --- |
| `main` | What is released. Every commit here is tagged and has a GitHub release with an installable zip. |
| `develop` | The next release. Feature and fix branches merge here through pull requests. |
| `feature/*` | One change each, branched from `develop`. |
| `fix/*` | A bug in unreleased work on `develop`. |
| `release/x.y.z` | Freezes a release: version numbers and changelog date. Merges to `main` by pull request, then back to `develop` by a second pull request. |
| `hotfix/x.y.z` | A bug in a released version. Branches from `main`, then merges to `main` and `develop`, each by pull request. |

**Branch protection.** `main` and `develop` reject direct pushes, force pushes and deletion, and the rules apply to the repository owner too. A change merges only through a pull request whose four CI checks have passed against the latest target branch, with every review conversation resolved. Approving reviews aren't required, because this is a one-person repository and GitHub doesn't let you approve your own pull request. On a team I would require one approval on both branches.

The merged feature branches are left on GitHub on purpose, so the history in this sample can be read. On a client project I delete them after merging.

**Pull requests.** Every change arrives through a pull request into `develop`, using [the template](.github/pull_request_template.md). It asks what changed, how it was checked, and what live pages will look like after the merge. That last question matters more than usual for a dynamic block, because merged markup changes reach every page at once. See [the closed pull requests](https://github.com/0xfemi/plain-faq/pulls?q=is%3Apr+is%3Aclosed) for examples, including [#5](https://github.com/0xfemi/plain-faq/pull/5), a bug I found while taking the screenshots in this README.

**CI.** [`lint.yml`](.github/workflows/lint.yml) runs on every pull request and on pushes to `main` and `develop`:

- PHPCS with WordPress Coding Standards and PHPCompatibilityWP, with results shown inline on the pull request
- `php -l` on the oldest and newest supported PHP versions
- ESLint and Stylelint through `@wordpress/scripts`
- a production build

**Releases.** Pushing a `v*` tag runs [`release.yml`](.github/workflows/release.yml), which builds the zip and publishes a GitHub release with notes copied from [`CHANGELOG.md`](CHANGELOG.md). The workflow fails if the changelog has no entry for that version, so a release can't ship without notes.

### Versioning

[Semantic Versioning](https://semver.org/), with what "breaking" means for a block made explicit:

- **Major:** removing or renaming an attribute, renaming a CSS class, or changing markup in a way existing styles depend on.
- **Minor:** a new setting or block support with a default that keeps current output, or raising the minimum WordPress or PHP version.
- **Patch:** fixes that leave the markup's structure as it is.

## Development

Requires Node 20 or later, plus Docker for the local WordPress. PHP and Composer are optional locally, because PHPCS also runs in Docker or in CI.

```sh
npm ci                # JS tooling
composer install      # PHPCS and standards (or see the Docker line below)

npm start             # rebuild on change
npm run build         # production build into build/
npx wp-env start      # WordPress at http://localhost:8888 (admin / password)

npm run lint:js
npm run lint:css
composer run lint     # PHPCS
# without local PHP:
docker run --rm -v "$PWD":/app -w /app composer:2 sh -c "composer install -q && vendor/bin/phpcs"

npm run make-pot      # regenerate languages/plain-faq.pot (needs wp-env running)
npm run plugin-zip    # the same zip the release workflow builds
```

```
plain-faq.php          plugin header, registers the block, loads translations
includes/functions.php sanitising, heading level, structured data
src/faq/block.json     attributes, supports, assets: the source of truth
src/faq/edit.js        editor UI and the settings panel
src/faq/render.php     front-end markup, the only place it is defined
src/faq/style.scss     front end and editor
src/faq/editor.scss    editor only
languages/             translation template
```

## Left out on purpose

Each of these is a reasonable next step, held back until a real client needs it rather than built on speculation:

- **Automated tests.** I checked behaviour by hand in wp-env: hostile attribute values, empty items, duplicate questions across blocks, archive pages, keyboard use, and the editor in a headless browser. The next step is PHPUnit for `includes/functions.php` through wp-env's test site, plus one Playwright test that inserts the block and checks the front end. Of everything in this list, this is the one I would add first.
- **Reusable FAQs.** Some sites repeat the same questions on several pages. That calls for a custom post type, with the block choosing which FAQs to show. It is a different data model, and not worth the extra moving parts for a site with one FAQ page.
- **Rich answers.** See decision 3: core's Details block covers this.
- **wordpress.org listing.** Doing it properly means a `readme.txt`, a banner and icon, SVN deploys and a support forum to answer. That is worth doing only if other people will use the plugin.

## License

[GPL-2.0-or-later](LICENSE), like WordPress.
