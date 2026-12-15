# civique

A free, open-source WordPress theme that allows non-profit organizations to maintain a professional and easy-to-use online presence, plus an optional companion plugin for fundraiser widgets.

## Repository layout

```
src/themes/civique/              the Civique theme
src/plugins/civique-fundraiser/  Civique Fundraiser plugin (fundraiser + Bloomerang widgets)
src/lib/github-updater/          shared GitHub Releases updater (copied into each package)
build/, esbuild.*.mjs            build tooling
tests/                           PHP tests for the updater logic
```

# Installation

Download the zips from the [GitHub releases](https://github.com/uwacwy/civique/releases) and upload them under Appearance → Themes / Plugins → Add New → Upload.

- **Theme:** `civique-{version}.zip`, then activate it and use the customizer to adjust colors, etc.
- **Fundraiser widgets (optional):** `civique-fundraiser-{version}.zip`. The plugin works with any theme. Sites that used the fundraiser widgets from the theme should install and activate it; existing widget placements are kept.

Both packages update automatically from GitHub Releases through the normal WordPress update screens.

## Development

Install dependencies once:

```bash
npm install
composer install --no-dev
```

Run Prettier or ESLint:

```bash
npm run format
npm run lint
```

Compile the stylesheets and TypeScript bundle for both packages:

```bash
npm run build
```

Rebuild automatically on changes (compiled in place, so the mounted packages update immediately):

```bash
npm run watch
```

### Local WordPress via Docker

Spin up a disposable WordPress instance with the theme mounted from the repository:

```bash
docker compose up
```

The first run will download the images and initialize the database. Then visit http://localhost:8080 and complete the standard WordPress install flow using the following database settings (pre-configured in the container):

- Host: db
- Database: wordpress
- Username: wordpress
- Password: wordpress

Any changes you make in `src/themes/civique` and `src/plugins/civique-fundraiser` reflect immediately inside the container at `wp-content/themes/civique` and `wp-content/plugins/civique-fundraiser`. Run `npm run watch` to compile the stylesheets in place. The source packages carry their release versions, so a dev site may offer an update once a newer release exists. Stop the stack with docker compose down. Database content persists between runs in the db-data volume.

## Build & Release

Create the distributable zips (written to `dist/`):

```bash
npm run build           # theme and plugin
npm run build:theme
npm run build:plugin
```

Releases are published per package by pushing a tag. The tag version must match the package version (`version` in `package.json` for the theme, the `Version:` header in `civique-fundraiser.php` for the plugin):

| Package | Tag                         | Release asset                  |
| ------- | --------------------------- | ------------------------------ |
| Theme   | `civique-v1.2.0`            | `civique-1.2.0.zip`            |
| Plugin  | `civique-fundraiser-v1.0.0` | `civique-fundraiser-1.0.0.zip` |

The `Build Release` workflow builds only the tagged package and attaches the zip to a new GitHub release. Versions containing a hyphen (for example `1.0.0-beta.2`) are published as pre-releases.

To allow WordPress sites to download private release assets, define the optional constant in `wp-config.php`:

```php
define("CIVIQUE_GITHUB_TOKEN", "ghp_xxx");
```

## Updates from GitHub Releases

Both packages declare `Update URI: https://github.com/uwacwy/civique` and use the shared updater in `src/lib/github-updater/`, so WordPress offers updates from GitHub Releases instead of the wordpress.org directory. For each package the updater picks the highest version among releases whose tag is `{slug}-v{version}` and which contain an asset named exactly `{slug}-{version}.zip`. Drafts are ignored, and pre-releases are only offered to sites already running a pre-release (or that define `CIVIQUE_GITHUB_PRERELEASES` as `true`). Release lookups are cached for six hours; use Dashboard → Updates → Check Again to refresh.

The updater is copied into each package (`lib/`) so each zip is self-contained. After editing `src/lib/github-updater/`, run `npm run sync:updater` (the build does this automatically; CI fails on drift via `npm run check:updater`). Run the updater tests with `npm run test:updater` (requires Docker).
