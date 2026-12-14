# HTML Page Publisher

> Publish HTML pages made with Claude or ChatGPT, or any static HTML page, at a clean URL on your own WordPress site. Or let your AI assistant publish them for you.

A WordPress plugin for rapidly publishing static HTML landing pages without embedding them in a theme. Built for the "I made this page with an AI tool, now how do I get it onto my site?" moment: it cleans up the markup Claude adds to its exports (Claude Design included) and works with any self-contained HTML page (ChatGPT, Gemini, hand-written). Tools that export React/Vite projects (v0, Bolt) need to be built to static HTML first.

[![WordPress.org](https://img.shields.io/wordpress/plugin/v/html-page-publisher.svg)](https://wordpress.org/plugins/html-page-publisher/)
[![Active installs](https://img.shields.io/wordpress/plugin/installs/html-page-publisher.svg)](https://wordpress.org/plugins/html-page-publisher/)
[![Lint](https://github.com/HosseinKarami/html-page-publisher/actions/workflows/lint.yml/badge.svg)](https://github.com/HosseinKarami/html-page-publisher/actions/workflows/lint.yml)

![All pages: every page with a thumbnail, its address, status and who changed it last](./.wordpress-org/screenshot-1.png)

## Features

- **New page**: drop a single `.html` file or a whole ZIP bundle (index.html + css/js/images/fonts). The plugin reads it in the browser, takes the address from the page's title, lists the files the page uses so missing ones can be added first (each stored at the exact path the page expects), and previews the page before it goes live
- **All pages**: thumbnails, addresses, status and who changed each page last, with Live/Draft filters and search; drop a file anywhere on the screen to publish
- **AI assistants can publish for you** (WordPress 6.9+): page actions are registered as WordPress abilities, so MCP plugins (the official MCP Adapter, WPVibe, Easy MCP AI) offer them to Claude, ChatGPT, Cursor and others. No delete ability is offered
- **Drafts & previews**: hidden from visitors and search engines, shareable preview link with a secret token
- **Custom paths / front page**: serve a page at `/promo/` or as the site's homepage
- **Global snippets**: GA4/GTM/pixels/fonts injected at serve time on every page, per-page opt-out
- **SEO**: core XML sitemap provider, per-page noindex, canonical link; **rename** (301 from the old slug) and **duplicate** (as draft)
- **Link previews**: per-page title, description and image for search results and shared links (og/twitter tags), applied at serve time so the HTML file is untouched; pages without preview tags get them from their own `<title>` and description
- **Missing-files check**: lists the files a page (or its stylesheets) refers to that aren't in its folder, uploads each to the exact path the page expects, or repoints a reference at a file that's already there; AI assistants, REST and WP-CLI get the same list
- **REST API + WP-CLI**: `POST /wp-json/htmlpp/v1/pages` with an application password, or `wp htmlpp publish`; a Claude Code skill (`skills/publish-to-wordpress`) lets Claude publish what it just built
- **Editor in tabs**: Preview, HTML, Files, Link preview and History, with status, address, slug and search settings in a sidebar and one Save for all of it. The HTML tab uses the native WordPress code editor (large/minified files fall back to a plain editor automatically)
- **Version history that says who**: every change snapshots the previous version and records who made it: you, an upload, an AI assistant (named after its application password), the REST API or WP-CLI. Compare any version with the current one (just the changed lines) and restore it with one click (restoring is itself undoable; retention filterable via `htmlpp_max_backups`)
- **File management**: add, replace, or delete a page's images, CSS, JS, fonts and other files in place — Replace keeps the original filename so existing references keep working
- **Clean Claude exports**: strips the export-time runtime wrappers Claude adds to its HTML exports (Claude Design included); rules are named and filterable (`htmlpp_sanitizer_rules`)
- Configurable URL prefix (default `/pages/your-slug/`), optional subdomain routing (`sales.example.com/your-slug/`), subdirectory installs supported
- **Cache-friendly**: `ETag` / `Last-Modified`, conditional `304`, `HEAD`; canonical trailing-slash redirect
- **Works on WordPress.com**: on hosts whose web server answers CSS/JS/image requests itself, the plugin detects it and has pages load their files from the uploads folder (Apple Keynote exports included); every other host is unaffected
- **Protected storage**: pages are only reachable at their public URL — the uploads and version-history folders deny direct access, and Settings shows whether your server honours it (with an nginx snippet if not)
- Nonce-protected forms, capability checks, path-traversal guards, strict extension filtering, no silent overwrites; editing respects `DISALLOW_FILE_EDIT` / `DISALLOW_FILE_MODS`
- Actions and filters for add-ons (see below)

## Installation

**From the WordPress plugin directory:**

1. Plugins → Add New → search "HTML Page Publisher"
2. Install and activate
3. Go to **HTML Pages** in the admin sidebar

**From this repository:**

1. Download the latest release ZIP from [Releases](https://github.com/HosseinKarami/html-page-publisher/releases)
2. Plugins → Add New → Upload Plugin → select the ZIP
3. Install and activate

## Usage

Full user documentation lives in [`readme.txt`](./readme.txt) (WordPress.org format) or on the plugin's [WordPress.org page](https://wordpress.org/plugins/html-page-publisher/).

Quick start:

1. Activate the plugin → a new **HTML Pages** menu appears (a site with no pages can start from a sample page)
2. Open **New page**, drop your HTML file or ZIP, check the address and add any files the page uses that weren't in it → **Publish page** (live now, or as a draft with a private preview link)
3. Your page is live at `example.com/pages/your-slug/`
4. Open any page to change its HTML, manage its files, set its link preview, give it a custom path or switch it between draft and live; **History** shows who changed what and restores any earlier version
5. To let Claude, ChatGPT or another AI app publish for you, open **HTML Pages → AI assistants**
6. To change the URL prefix, enable subdomain routing, add global analytics snippets, or check storage protection, open **HTML Pages → Settings**

## REST API

Base: `https://example.com/wp-json/htmlpp/v1` — authenticate with an [application password](https://make.wordpress.org/core/2020/11/05/application-passwords-integration-guide/) for an administrator (`-u "user:xxxx xxxx xxxx xxxx"`), or a logged-in cookie plus `X-WP-Nonce`.

| Method | Route | Body |
| --- | --- | --- |
| `GET` | `/pages` | — |
| `POST` | `/pages` | multipart `slug`, `file` (.html/.zip), `files[]`, `status`, `overwrite` — or JSON `{slug, html, status, overwrite}`; both also take `seo_title`, `seo_description`, `seo_image` |
| `GET` | `/pages/{slug}?html=1` | — |
| `PUT` | `/pages/{slug}` | JSON any of `html` or `edits`, `status`, `path`, `noindex`, `no_snippets`, `seo_title`, `seo_description`, `seo_image`, `new_slug` |
| `DELETE` | `/pages/{slug}` | — |
| `POST` | `/pages/{slug}/duplicate` | `{new_slug}` |
| `GET` / `DELETE` | `/pages/{slug}/preview-link` | get / reset the draft preview link |
| `GET` / `POST` | `/pages/{slug}/files` | list / multipart `files[]` |
| `DELETE` | `/pages/{slug}/files?reference=assets/hero.png` | or JSON `{reference}` |
| `GET` | `/pages/{slug}/versions` | — |
| `POST` | `/pages/{slug}/versions/{name}/restore` | — |

```bash
curl -u "admin:xxxx xxxx xxxx xxxx" -F slug=spring-promo -F file=@site.zip -F status=draft \
  https://example.com/wp-json/htmlpp/v1/pages
```

`POST /pages` returns `201` for a new page and `200` when `overwrite=true`
replaces one (`created` is `false` then). A duplicate slug without `overwrite`
returns `409 htmlpp_exists`; validation errors return `400`/`409` with a `code`
(`htmlpp_bad_path`, `htmlpp_path_taken`, …) in the standard WP REST error shape.
`files[]` can only be sent as multipart, not JSON.

`POST` and `PUT` responses include `missing_files`: the files the page or its
stylesheets refer to that aren't in its folder, each as `{reference, raw,
found_in, suggestion}` (`suggestion` names an existing file it probably meant).
`seo_image` is one of the page's image files by reference
(`assets/share.png`) or a full `https://` URL; anything else returns
`400 htmlpp_bad_image`.

`edits` changes part of a page without resending it: a list of exact
find-and-replace pairs, `{"edits":[{"find":"Old headline","replace":"New headline"}]}`.
Each `find` must occur exactly once in the HTML as it stands after the pairs
before it. If one doesn't match (`htmlpp_edit_not_found`) or matches more than
once (`htmlpp_edit_ambiguous`), nothing is changed. Sending both `html` and
`edits` returns `400 htmlpp_edits_and_html`.

## AI assistants (Abilities API + MCP)

On WordPress 6.9+ the plugin registers these [abilities](https://developer.wordpress.org/apis/abilities-api/)
in the `html-page-publisher` category. They're marked public (`meta.public`,
`meta.show_in_rest` and `meta.mcp.public`), so the [MCP Adapter](https://wordpress.org/plugins/mcp-adapter/)
and other MCP plugins offer them to AI assistants, and core serves them at
`/wp-json/wp-abilities/v1`.

| Ability | Does | Hints |
| --- | --- | --- |
| `html-page-publisher/list-pages` | List pages, optionally by `status` | read-only |
| `html-page-publisher/get-page` | One page; `include_html`, `include_files` (also returns `missing_files`) | read-only |
| `html-page-publisher/publish-page` | New page from an HTML document, with `status`, `path`, `noindex`, `seo_title`, `seo_description`, `seo_image` and up to 20 `files` (text or base64). Never overwrites. Returns `missing_files` | additive |
| `html-page-publisher/update-page` | `edits` or `html`, plus `status`, `path`, `noindex`, `no_snippets`, `seo_title`, `seo_description`, `seo_image`, `new_slug`. Returns `missing_files` | destructive (previous version kept) |
| `html-page-publisher/duplicate-page` | Copy to a new slug as a draft | additive |
| `html-page-publisher/list-versions` | Saved versions, newest first | read-only |
| `html-page-publisher/restore-version` | Restore a version (the current one is saved first) | destructive (undoable) |
| `html-page-publisher/add-page-file` | One file into `assets/`, or at an exact `path` such as `images/hero.png` (must be free), text or base64; returns the stored reference and `missing_files` | additive |

Reads need the plugin's capability (`manage_options`); writes also need
`unfiltered_html`, as in the REST API. Deleting pages or files isn't
offered. **HTML Pages → AI assistants** walks a site owner through
connecting an app (it checks the Abilities API and MCP plugins, creates an
application password and fills in the setup text), and has a switch that stops
registering the abilities. `htmlpp_register_abilities` defaults to that switch.

```php
// Turn the abilities off entirely.
add_filter( 'htmlpp_register_abilities', '__return_false' );

// Keep one ability for PHP use only (hidden from MCP and REST clients).
add_filter( 'htmlpp_abilities_public', function ( $public, $name ) {
	return 'html-page-publisher/publish-page' === $name ? false : $public;
}, 10, 2 );
```

Core's `wp_register_ability_args` filter can change anything else about them.

## WP-CLI

```bash
wp htmlpp list
wp htmlpp publish spring-promo ./index.html --asset=./hero.png
wp htmlpp publish spring-promo ./site.zip --overwrite --porcelain
wp htmlpp update spring-promo --status=published --url-path=promo
wp htmlpp update spring-promo --seo-title="Spring sale" --seo-image=assets/share.png
wp htmlpp update spring-promo --rename=spring-sale
wp htmlpp missing spring-promo
wp htmlpp preview spring-promo --reset
wp htmlpp versions spring-promo && wp htmlpp restore spring-promo 20260827-171521-ab12cd34.html
```

## Claude Code

The repository is a Claude Code plugin (`.claude-plugin/plugin.json`) with one skill, `publish-to-wordpress`, that walks Claude through publishing a generated page via the REST API with an application password. To use it, copy `skills/publish-to-wordpress` into your project's `.claude/skills/`. If the site has an MCP plugin connected to Claude, the abilities above do the same without the skill.

## Add-ons

- [HTML Page Publisher Pro](https://plugins.hosseinkarami.com/html-page-publisher) (paid, by the same author) adds A/B tests, visitor stats without cookies, password-protected pages with expiring share links, and scheduling. It's built only on the public [hooks](#hooks) below; nothing in the free plugin is locked.
- [Forms Converter Add-on For HTML Page Publisher](https://wordpress.org/plugins/forms-converter-add-on-for-html-page-publisher/) by Xavier Castañeda ([GitHub](https://github.com/xcast3d/forms-for-html-page-publisher)) turns forms in uploaded pages into Gravity Forms, Contact Form 7 or WPForms forms. It's independent and supported by its author.

Building your own? Start with the [PHP API](#php-api) and [Hooks](#hooks).

## PHP API

`htmlpp()->pages` is an `HTMLPP_Page_Service` with `list_pages()`, `get()`, `create()`, `update_html()`, `edit_html()`, `set_meta()`, `rename()`, `duplicate()`, `delete()`, `store_file()`, `store_file_at()`, `delete_file()`, `missing_files()`, `fix_reference()`, `versions()`, `restore()`, `reset_preview()`. Methods return arrays or `WP_Error`.

`HTMLPP_History::versions( $slug )` returns a page's versions with who made each one, and `HTMLPP_History::last_change( $slug )` the latest author. The log is `history.json` in the page's version-history folder. `HTMLPP_References::referenced( $html, $existing, $read_css )` lists the files in a page's folder that its HTML and stylesheets use.

## Hooks

| Hook | Type | Purpose |
| --- | --- | --- |
| `htmlpp_loaded` | action | Plugin bootstrapped; receives the `HTMLPP_Plugin` instance (also available via `htmlpp()`) |
| `htmlpp_upgraded` | action | Version changed; `( $from, $to )` |
| `htmlpp_page_published` | action | New page written; `( $slug, $html )` |
| `htmlpp_page_updated` | action | Existing page overwritten, edited or restored; `( $slug, $html )` |
| `htmlpp_page_deleted` | action | Page removed; `( $slug )` |
| `htmlpp_before_serve` | action | About to stream a file; `( $slug, $file, $rel )` — exit here to gate access |
| `htmlpp_serve_headers` | action | Standard headers sent, body not yet; add `X-Robots-Tag`, CSP, … |
| `htmlpp_serve_priority` | filter | `init` priority pages are served at (default `0`). Raise it when an add-on needs another plugin's `init` code first, e.g. above `10` for form plugins. Add it on `htmlpp_loaded` or earlier |
| `htmlpp_sanitizer_rules` | filter | Named PCRE cleanup rules applied on upload/save; `( $rules, $slug, $context )` |
| `htmlpp_sanitize_html` | filter | Final HTML before it is written; `( $html, $slug, $context )` |
| `htmlpp_allow_overwrite` | filter | Let an upload replace an existing slug without the checkbox; `( $allowed, $slug )` |
| `htmlpp_home_path_candidates` | filter | Home-path prefixes tried when routing (subdirectory / multilingual installs) |
| `htmlpp_cache_max_age` | filter | Seconds browsers/CDNs may cache a file (`0` for HTML, `3600` for assets by default) |
| `htmlpp_cache_control` | filter | Full `Cache-Control` header value |
| `htmlpp_mime_map` | filter | Extension → Content-Type map |
| `htmlpp_allowed_asset_mimes` | filter | MIME whitelist for asset uploads |
| `htmlpp_editing_disabled` | filter | Lock down in-dashboard editing |
| `htmlpp_htaccess_rules` | filter | Contents of the protective `.htaccess` |
| `htmlpp_file_delivery` | filter | `'page'` (files served at the page URL, the default) or `'uploads'` (pages load files straight from the uploads folder, for hosts such as WordPress.com that answer static-file requests themselves); `( $mode, $choice, $check )` |
| `htmlpp_max_backups` | filter | Version-history retention per page |
| `htmlpp_page_meta` | filter | A page's metadata record; `( $record, $slug )` |
| `htmlpp_page_meta_defaults` | filter | Register extra per-page fields an add-on wants persisted. Write them with `htmlpp()->pages->set_meta()`; `get()`, `list_pages()` and REST return them. Prefix your keys and don't store secrets |
| `htmlpp_page_meta_updated` | action | Metadata saved; `( $slug, $record, $before )` |
| `htmlpp_page_status_changed` | action | Draft ↔ published; `( $slug, $from, $to )` |
| `htmlpp_page_created` | action | New page (draft or published); `( $slug, $html, $status )` |
| `htmlpp_page_renamed` | action | Files moved to a new slug; `( $old, $new )` |
| `htmlpp_page_copied` / `htmlpp_page_duplicated` | action | Files copied / duplicate draft created; `( $from, $to )` |
| `htmlpp_zip_imported` | action | ZIP unpacked; `( $slug, $import_result )` |
| `htmlpp_assets_uploaded` / `htmlpp_asset_replaced` / `htmlpp_asset_deleted` | action | File changes; `( $slug, … )` |
| `htmlpp_page_html` | filter | Final page HTML before it is sent; `( $html, $slug, $meta, $preview )` |
| `htmlpp_link_preview_tags` | filter | Link preview tags added to a page's head (og:*, twitter:card, and title/description when those fields are set); return `''` for none; `( $tags, $slug, $meta, $preview )` |
| `htmlpp_missing_files` | filter | Files a page refers to that are missing from its folder; return `[]` to turn the check off; `( $missing, $slug )` |
| `htmlpp_can_preview` | filter | Who may view a draft; `( $allowed, $slug )` |
| `htmlpp_sitemap_entries` | filter | Entries for the XML sitemap |
| `htmlpp_reserved_paths` / `htmlpp_path_collides` | filter | Custom-path validation |
| `htmlpp_home_reserved_query_vars` | filter | Query vars that bypass a front-page mapping |
| `htmlpp_zip_allowed_extensions` / `htmlpp_zip_max_bytes` / `htmlpp_zip_max_files` | filter | ZIP import limits |
| `htmlpp_svg_allowed_elements` | filter | SVG elements that survive sanitizing (`script`, `foreignObject` and friends can never be re-allowed) |
| `htmlpp_svg_max_bytes` / `htmlpp_svg_csp` | filter | SVG size limit / Content-Security-Policy sent with every SVG |
| `htmlpp_register_abilities` | filter | Return `false` to register no abilities (WordPress 6.9+) |
| `htmlpp_abilities_public` | filter | Whether an ability is offered to MCP and REST clients; `( $public, $name )` |
| `htmlpp_show_pro_link` | filter | Return `false` to hide every link and tip about Pro (header, Plugins screen, editor, notices) |
| `htmlpp_show_view_count` | filter | Return `false` to hide the free view counts in the pages list and editor (counting continues); off by default when Pro's stats are active |
| `htmlpp_count_view` | filter | Whether a request counts as a page view; `( $counts, $slug )` |
| `htmlpp_page_source` | filter | A page's own HTML before anything is added to it (link preview tags, site-wide code), e.g. to serve an A/B variant; `( $html, $slug, $meta, $preview )` |
| `htmlpp_page_is_public` | filter | Hide a live page from visitors for now (it behaves like a draft) without changing its saved status; `( $public, $meta )` |
| `htmlpp_editor_tabs` / `htmlpp_editor_panels` | filter / action | Add a tab to the page editor and draw its `<section class="hp-panel" data-hp-panel="key">` |
| `htmlpp_editor_sidebar` / `htmlpp_save_page` | action / filter | Add sidebar sections to the editor (fields with `form="hp-save"` and `data-hp-track`) and save them with its one Save; return messages or a `WP_Error` |
| `htmlpp_status_badge` | filter | A page's status badge in the list and editor; `( $html, $slug, $meta, $public )` |
| `htmlpp_list_columns` / `htmlpp_list_cell` | filter / action | Extra columns in the pages list, after Status |
| `htmlpp_list_filters` / `htmlpp_list_row_tags` | filter | Extra filter tabs in the pages list, and the keys each row matches |
| `htmlpp_list_before_table` | action | Draw above the pages list (summaries) |
| `htmlpp_settings_before` | action | Draw a card above the settings form |
| `htmlpp_history_describe` | filter | How History labels a version an add-on made; `( $description, $entry )` |

## Development

**Requirements:** WordPress 5.9+, PHP 7.4+ (ZIP import needs the ZipArchive extension). Tested up to WordPress 7.2.

### Running locally

Drop this repository into `wp-content/plugins/html-page-publisher/` on a local WordPress install. No build step required.

Try it without installing anything: the plugin ships a [WordPress Playground blueprint](./.wordpress-org/blueprints/blueprint.json).

### Lint and tests

```bash
composer install
composer lint   # WordPress Coding Standards + PHPCompatibility
composer test   # PHPUnit (WordPress-free unit tests: sanitizer, router, page service, abilities, history)
WP_CORE_DIR=/path/to/wordpress composer test   # also runs the History diff tests against core's diff classes
```

GitHub Actions runs `php -l` on PHP 7.4–8.4, phpcs, and the unit tests on every push and pull request.

### Building the distribution ZIP

```bash
./build-zip.sh
```

Produces `html-page-publisher.zip` in the repo root, excluding dev files per [`.distignore`](./.distignore). Upload this ZIP at <https://wordpress.org/plugins/developers/add> (first release) or to your SVN `tags/` directory (subsequent releases). Screenshots, the icon, the banners and the Playground blueprint live in [`.wordpress-org/`](./.wordpress-org/) and go to the SVN `assets/` directory.

## Contributing

Issues and pull requests welcome. Please open an issue before starting on non-trivial changes so we can align on direction.

## License

[GPL-2.0-or-later](./LICENSE).

HTML Page Publisher is an independent project, not affiliated with or endorsed by Anthropic, OpenAI, Google, Vercel, or StackBlitz.

## Author

[Hossein Karami](https://hosseinkarami.com) · [@HosseinKarami](https://github.com/HosseinKarami)
