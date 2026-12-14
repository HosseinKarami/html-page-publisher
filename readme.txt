=== HTML Page Publisher – Publish AI Landing Pages from Claude & ChatGPT ===
Contributors: hosseinkarami
Tags: landing page, claude, claude design, ai, mcp
Requires at least: 5.9
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.9.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Publish HTML pages made with Claude or ChatGPT at a clean URL on your site, or let your AI assistant publish them for you.

== Description ==

HTML Page Publisher lets you drop a standalone HTML file into WordPress and have it served as a landing page at a clean address such as `https://example.com/pages/spring-sale/`. No theme changes, no FTP, no page builder: the page is served exactly as designed.

https://www.youtube.com/watch?v=0wulbNqgJjs

It is built for the "I made this page with an AI tool, now how do I get it onto my site?" moment. Pages made with Claude (including Claude Design exports, which are cleaned up automatically) and ChatGPT work as they are, and so does any self-contained HTML page from Gemini or written by hand. (Tools that export React or Vite projects, such as v0 and Bolt, first need to be built or exported to static HTML.)

Drop the file on **New page**, or paste its code: the plugin reads it, takes the address from the page's title, lists the images and files the page uses so you can add any that are missing, and shows you the page before it goes live. Once it's live, the pages list shows how many views it gets.

Your AI assistant can also do the publishing. On WordPress 6.9 or later, with an MCP plugin such as the official MCP Adapter, ask Claude or ChatGPT to "publish this page on my site at /spring-promo/" and it does, then changes the headline when you ask, and can undo its changes from the page's history.

**Key features**

* **Publish in one screen**: drop an HTML file or a ZIP of its folder, or paste the code, check the address (it comes from the page title) and see the page before it goes live. Files the page uses that weren't included are listed, and you can add each one before publishing
* **Page views**: see how many times each page was opened in the last 30 days, in the pages list and the editor, without cookies or outside services. Bots, link previews and your own visits aren't counted
* **See who changed what**: every version of a page says who made it (you, an upload, an AI assistant such as Claude Code, the REST API or WP-CLI) and how many lines changed, with a side-by-side compare before you restore
* **AI assistants can publish for you** (WordPress 6.9+): through an MCP plugin, Claude, ChatGPT, Cursor and other assistants can publish, edit and unpublish pages, add images, and restore earlier versions. They are never offered a way to delete anything
* **Drafts and previews**: save a page as a draft, share a preview link that works without logging in, publish when ready
* **Custom paths and front page**: serve a page at `/promo/` instead of `/pages/promo/`, or make it the site's front page
* **Global snippets**: add GA4/GTM/pixel, fonts or a consent banner to every page from Settings (pages can opt out)
* **SEO**: pages are listed in the WordPress XML sitemap, can be marked noindex, and get a canonical link
* **Link previews**: set the title, description and image a page shows in search results and when its link is shared on LinkedIn, Slack, WhatsApp and other apps. Pages without preview tags get them filled in from their own title and description
* **Missing-files check**: after you upload or edit a page, see which images, stylesheets, scripts and other files it refers to that were never uploaded, and upload each one exactly where the page looks for it
* **Rename and duplicate**: change a slug (the old URL redirects) or copy a page as a new draft
* **REST API and WP-CLI**: publish from scripts, CI, or an AI agent — `POST /wp-json/htmlpp/v1/pages` with an application password, or `wp htmlpp publish`. A Claude Code skill is included in the [GitHub repository](https://github.com/HosseinKarami/html-page-publisher).
* **One editor for everything**: preview the page, edit its HTML with the WordPress code editor, manage its files, set its link preview and browse its history in tabs, with its status, address and search settings beside them, and one Save
* **Version history**: every change keeps the previous version; restore any earlier version with one click (restoring is itself undoable). Upload a new version of a page without leaving it
* **File management**: add, replace, or delete a page's images, CSS, JS, fonts and other files in place — Replace keeps the original filename so existing references keep working
* **Safe SVG support**: SVG images are sanitized on upload and served in a sandbox, so logos and icons work without the security risk that makes WordPress block SVG by default
* **Clean Claude exports**: strips the runtime markup Claude Design adds to its exports, so the published page is pure static HTML; add rules for other tools with the `htmlpp_sanitizer_rules` filter
* **Configurable URL prefix**: default `/pages/your-slug/`, change to anything you like (e.g. `/resources/`, `/guides/`)
* **Optional subdomain routing**: point `sales.example.com` at your site and pages appear at `sales.example.com/your-slug/`
* **Works on subdirectory installs** (e.g. `example.com/blog/pages/your-slug/`)
* **Cache-friendly**: ETag and Last-Modified headers with conditional (304) and HEAD support, so browsers and CDNs revalidate cheaply while edits still show immediately
* **Protected storage**: pages are only served at their public URL; direct access to the uploads folder and to version-history snapshots is blocked, and Settings shows whether your web server honours the protection
* **Safe by default**: nonce-protected forms, capability checks, path-traversal guards, strict file-extension filtering, and no silent overwrites of live pages
* **Extensible**: actions and filters for add-ons (`htmlpp_loaded`, `htmlpp_page_published`, `htmlpp_before_serve`, `htmlpp_cache_max_age`, `htmlpp_allowed_asset_mimes`, `htmlpp_missing_files`, `htmlpp_link_preview_tags`, and more)

**Use cases**

* Publishing landing pages made with Claude, including Claude Design
* Publishing any AI-generated or hand-written static HTML page
* Sales collateral (rate cards, one-pagers, proposals)
* Campaign landing pages and microsites
* Rapidly publishing static HTML without touching the theme or FTP

**Pro**

[HTML Page Publisher Pro](https://plugins.hosseinkarami.com/html-page-publisher) is an optional paid add-on for measuring and controlling your pages: A/B tests that tell you when one version is clearly ahead, visitor stats without cookies, password-protected pages with expiring share links, and pages that go live and come down on a schedule. Everything in this plugin stays free and works without it.

HTML Page Publisher is an independent project. It is not affiliated with, endorsed by, or sponsored by Anthropic, OpenAI, Google, Vercel, or StackBlitz. Claude, ChatGPT, Gemini, v0 and Bolt are trademarks of their respective owners.

== Installation ==

1. Upload the `html-page-publisher` folder to `/wp-content/plugins/` (or install from Plugins → Add New).
2. Activate the plugin from the Plugins screen.
3. Go to **HTML Pages** in the admin sidebar and drop your first page on the screen, or open **New page**. Not ready yet? Try the sample page.
4. (Optional) Open **HTML Pages → AI assistants** to let Claude or ChatGPT publish for you, or **HTML Pages → Settings** to change the address prefix, add a subdomain or add code to every page.

== Frequently Asked Questions ==

= Can I upload a whole folder (CSS, JS, images) at once? =

Yes. Zip the exported folder — `index.html` at the top level (or inside a single folder), assets in subfolders — and upload the `.zip` instead of an `.html` file. Files keep their relative paths, so `css/site.css` and `img/hero.png` references work unchanged. Executable files (`.php` etc.), anything outside the allowed types, and any file containing PHP code are skipped and reported. ZIP import needs PHP's ZipArchive extension, which nearly every host provides; if yours does not, upload the HTML and its files separately.

= How do drafts and previews work? =

Choose **Draft** under **Publish as** when publishing a new page, or switch a page's **Status** to Draft in its editor. Drafts return a 404 to visitors and search engines; administrators can view them, and the editor gives you a preview link with a secret token you can share with anyone (**Make a new preview link** revokes the old one). Switch the status to Live when you are happy.

= Can I serve a page at the site root or a custom path? =

Yes. In the page's editor, under **Address**, choose **At its own path** and enter `promo` to serve it at `https://example.com/promo/`, or choose **As the front page**. If you later change the path, the old one redirects to the page. Paths that belong to existing WordPress pages or posts, core routes, category/tag/author bases and post-type archives are refused; other rewrite rules (e.g. from other plugins) are not checked, so choose a path you know is free. The front page keeps working for WordPress's own query-string routes (search, previews, REST, feeds).

= How do I add Google Analytics, GTM or a pixel to every page? =

**HTML Pages → Settings → Code on every page**. Paste the tags into the head or footer code; they are inserted into every published page when it is served (so re-uploading a page never loses them). Pages can opt out individually.

= Do forms on my pages work? =

A form that posts to an outside service (Formspree, HubSpot, Mailchimp and the like) keeps working as uploaded. Many AI-generated pages include a form that doesn't send submissions anywhere. The free [Forms Converter Add-on For HTML Page Publisher](https://wordpress.org/plugins/forms-converter-add-on-for-html-page-publisher/) by Xavier Castañeda finds those forms and turns them into Gravity Forms, Contact Form 7 or WPForms forms. It's an independent add-on, so please ask questions about it in [its support forum](https://wordpress.org/support/plugin/forms-converter-add-on-for-html-page-publisher/).

= Is there a Pro version? =

Yes. [HTML Page Publisher Pro](https://plugins.hosseinkarami.com/html-page-publisher) is a separate, paid add-on with A/B tests, visitor stats without cookies, password-protected pages with expiring share links, and scheduling. Nothing in this plugin is locked or limited, and it keeps working without Pro. Pro is sold and supported on its own site, so please ask questions about it there rather than in this plugin's support forum.

= How are page views counted? Is it GDPR-friendly? =

Views are counted on your own site, in a small database table that holds one number per page per day. No cookie is set, nothing is sent to another service, and nothing about the visitor (IP address, browser, location) is stored. Bots, link previews, prefetches, previews and logged-in administrators aren't counted, so the number is close to the number of times a person opened the page. Turn it off in Settings → Tracking & SEO. For where visitors come from and which version of a page works better, see HTML Page Publisher Pro.

= Are pages in my XML sitemap? =

Published pages that are not marked noindex are listed at `/wp-sitemap-htmlpp-1.xml`, which is linked from WordPress's built-in sitemap index. SEO plugins such as Yoast or Rank Math replace the core sitemap with their own; in that case use the `htmlpp_sitemap_entries` filter (or `HTMLPP_Sitemap::entries()`) to feed their sitemap.

= Can Claude or ChatGPT publish pages to my site for me? =

Yes, on WordPress 6.9 or later:

1. Open **HTML Pages → AI assistants** and pick your app: Claude Code, Claude Desktop, Cursor, Claude on the web, or ChatGPT.
2. Follow the steps it shows. For desktop and coding apps it installs the official [MCP Adapter](https://wordpress.org/plugins/mcp-adapter/), creates an application password and gives you the exact command or config to paste. Claude on the web and ChatGPT need a site on the internet and an MCP plugin with sign-in, such as Easy MCP AI or WPVibe.
3. Ask your assistant, for example: "Publish this landing page on my WordPress site at /spring-promo/, as a draft first."


The assistant can list your pages, read a page's HTML, publish new pages (as drafts with a preview link if you ask), change part of a page or replace it, publish or unpublish it, set a custom path or noindex, rename or duplicate it, add images and other files, and restore an earlier version. It can't delete pages or files, and every change to a page's HTML keeps the previous version in its history, which shows which assistant made it.

These tools are WordPress abilities named `html-page-publisher/…`. To turn them off, use the **Offer page tools** switch on the AI assistants screen, or `add_filter( 'htmlpp_register_abilities', '__return_false' );`. To keep one away from assistants while PHP code can still use it, return false from the `htmlpp_abilities_public` filter for its name.

= Can I publish from a script, CI, or Claude Code? =

Yes. The plugin exposes a REST API at `/wp-json/htmlpp/v1` (list, create/replace from an HTML file or ZIP, update HTML or settings, rename, duplicate, files, versions, preview links). Authenticate with an application password (Users → Profile → Application Passwords) for an administrator:

`curl -u "admin:xxxx xxxx xxxx xxxx" -F slug=spring-promo -F file=@index.html https://example.com/wp-json/htmlpp/v1/pages`

To change part of a page without resending it, send find-and-replace pairs: `PUT /wp-json/htmlpp/v1/pages/spring-promo` with JSON `{"edits":[{"find":"Old headline","replace":"New headline"}]}`. Each `find` must appear exactly once, and if one does not match, nothing is changed.

With shell access, `wp htmlpp publish spring-promo ./site.zip --overwrite` does the same. The [GitHub repository](https://github.com/HosseinKarami/html-page-publisher) ships a Claude Code skill (`skills/publish-to-wordpress`) so Claude can publish a page it just generated.

= Which AI tools does it work with? =

Any tool that gives you a self-contained HTML file, or a ZIP of a page's folder. Pages made with Claude work directly: download the page, design or artifact as HTML (or a Claude Design project as a ZIP), and the runtime markup Claude Design adds to its exports is removed automatically. Pages from ChatGPT, Gemini, or written by hand work as-is. Tools such as v0 and Bolt export React/Vite projects rather than static HTML, so you need to build or export those to plain HTML first.

= Can I see who changed a page? =

Yes. A page's **History** tab lists every version, newest first. Each one says what happened (first published, edited in the HTML tab, uploaded a new version, changed by an AI assistant, restored), who did it, when, and how many lines changed. **Compare** shows any earlier version side by side with the current one before you restore it. An assistant is named after the application password it signs in with, so one set up on the AI assistants screen shows as "Claude Code" or "ChatGPT". The plugin keeps the last 10 versions (the `htmlpp_max_backups` filter changes that); versions saved before 1.8.0 don't record who made them.

= Can I try it without a page of my own? =

Yes. On a site with no pages yet, **HTML Pages** offers a sample page. It's saved as a draft, so you can open it, change it, and delete it.

= Where are uploaded pages stored? =

In `wp-content/uploads/html-page-publisher/<slug>/`. Each page has its own directory containing an `index.html` and an `assets/` folder for images. Version-history snapshots are kept separately in `wp-content/uploads/html-page-publisher-backups/<slug>/`. Both folders contain an `.htaccess` that denies direct access, so pages are only reachable at their public URL.

= Does it work on WordPress.com? =

Yes, on plans that allow plugins. WordPress.com, like some other hosts, answers requests for CSS, JavaScript, image, font and PDF files in its web server, so they never reach WordPress, and a page's own files would show as missing (an unstyled page, or a blank or black screen). The plugin checks for this and, on those hosts, has pages load their files straight from the uploads folder. Nothing in your HTML is changed. You can see the result, or choose yourself, under **HTML Pages → Settings → Page files**. Apple Keynote HTML exports work too.

= I use nginx. Is my storage folder protected? =

nginx ignores `.htaccess`. Pages still work at their public URL, but the raw files could also be fetched from the uploads folder. **HTML Pages → Settings** shows whether direct access is blocked and gives you a ready-made `location` block to add to your nginx server configuration. The same applies to Apache or LiteSpeed configured with `AllowOverride None`.

= How do I edit a page or change its files after publishing? =

Open **HTML Pages** and click a page. Its editor has tabs: **Preview**, **HTML** (the WordPress code editor), **Files** (add, replace or delete the page's images, CSS, JS, fonts and other files, and see which ones the HTML uses), **Link preview** and **History**. Its status, address, slug and search settings sit beside them, and one **Save** saves everything. Use a file's replace button (rather than adding a new file) to swap it while keeping the same name, so existing references in your HTML keep working. **Upload new version** replaces the whole page and keeps the current one in History.

= My page shows broken images or no styles. What's wrong? =

Usually the page refers to files that weren't uploaded with it, or that were uploaded to a different folder. **New page** lists the files a page uses before you publish it, so you can add the missing ones there. Afterwards, the page's **Files** tab lists every image, stylesheet, script, font or linked file it uses that isn't in its folder. Add a file there and it is stored exactly where the page looks for it, so you don't have to change the HTML. If you already uploaded the file to `assets/` while the page asks for `images/hero.png`, the list says so, and one click points the page at the file you have. AI assistants get the same list when they publish or change a page.

= How do I control how my link looks when it's shared? =

Open the page's **Link preview** tab and fill in a title, a description and a preview image (pick one of the page's images; 1200 × 630 pixels works best). These are used in search results and when the link is shared on LinkedIn, Slack, WhatsApp, Facebook and other apps, and a filled-in field wins over the page's own tag. Your HTML file isn't changed. If you leave the fields empty, the page keeps its own tags, and any preview tags it lacks are filled in from its own title and description. Apps that have already shown your link may keep the old preview for a while.

= What happens if I upload a slug that already exists? =

**New page** tells you the address is taken before you publish, and publishing is refused unless you tick **Replace it**. Then the new HTML replaces the live page and the previous version is saved to its history. To replace a page on purpose, use **Upload new version** in its editor. Automated workflows can allow overwrites with the `htmlpp_allow_overwrite` filter.

= Can I lock down editing? =

Yes. The standard `DISALLOW_FILE_EDIT` (or `DISALLOW_FILE_MODS`) constant in `wp-config.php` disables in-dashboard HTML editing, file changes, renaming and replacing existing pages, the same way it disables WordPress's core file editor. Uploading new pages, duplicating and deleting remain available.

= How do I use the subdomain feature? =

Two steps:

1. **DNS**: Add an A or CNAME record pointing your subdomain (e.g. `sales.yourdomain.com`) at the same server as your WordPress site.
2. **Web server**: Configure your hosting to serve that subdomain from the same WordPress install. On shared hosting with cPanel this is typically an "addon domain" or "subdomain" option. On managed hosts, you may need to request it from support.

Then enter the hostname in **HTML Pages → Settings → Page addresses → Subdomain**. Pages will be served at `https://sales.yourdomain.com/your-slug/` in addition to the regular prefix URL.

= Can I use SVG files? Are they safe? =

Yes. WordPress blocks SVG uploads because an SVG is not a picture but a small program: it can contain JavaScript that runs if someone opens the file. HTML Page Publisher accepts SVGs for your pages and makes them safe in two independent ways:

1. **Sanitized on upload.** Every SVG — uploaded directly, replaced, sent through the REST API or WP-CLI, or inside a ZIP bundle — is rebuilt from an allowlist of drawing elements. Scripts, event handlers (`onload`, `onclick`, …), `foreignObject`, `javascript:` and other unsafe links, external references, and DOCTYPE/entity declarations are removed or rejected.
2. **Sandboxed when served.** Every SVG is sent with a `Content-Security-Policy` that blocks script outright, so even an SVG that somehow slipped through could not run anything. This also protects SVGs stored by earlier versions.

An SVG can use pictures and fonts that sit next to it in the page's folder, or that are embedded in the file itself. References to other sites are removed: browsers never load them for an SVG shown as an image anyway.

SVG support applies only to this plugin's pages; it does not enable SVG uploads in your Media Library. Uses PHP's built-in DOM extension — no extra library.

= Is it safe to upload arbitrary HTML? =

Only users with the `manage_options` capability (administrators by default) can upload pages. Uploaded HTML is served as-is, including any `<script>` tags it contains, so only upload HTML you trust.

= Will uninstalling delete my pages? =

No. Uninstalling removes the plugin's settings and its page view counts but leaves the uploaded pages in `wp-content/uploads/html-page-publisher/` (and their version-history snapshots in `wp-content/uploads/html-page-publisher-backups/`) intact, together with their metadata (draft status, custom paths, redirects) so a reinstall does not publish former drafts. Delete those folders and the `htmlpp_pages`, `htmlpp_redirects` and `htmlpp_path_redirects` options manually if you want everything gone.

= Does this work with caching plugins or a CDN? =

Yes. Pages are served before WordPress's main query runs, with `ETag` and `Last-Modified` headers; conditional requests get a `304 Not Modified` and `HEAD` requests are supported. The page HTML is sent with `max-age=0, must-revalidate` so edits show immediately; assets get one hour. To let a CDN cache the HTML itself, use the `htmlpp_cache_max_age` filter:

`add_filter( 'htmlpp_cache_max_age', function ( $seconds, $file, $ext, $is_page ) { return $is_page ? 600 : $seconds; }, 10, 4 );`

= Can I add cleanup rules for another export format? =

Yes. Rules are a named array of PCRE pattern/replacement pairs:

`add_filter( 'htmlpp_sanitizer_rules', function ( $rules, $slug, $context ) { $rules['my-tool-banner'] = array( 'pattern' => '/<div class="made-with">.*?<\/div>/is', 'replacement' => '' ); return $rules; }, 10, 3 );`

You can also `unset()` a built-in rule by its key (for example `claude-design-cfasync-script`) if it interferes with your markup.

== Screenshots ==

1. All pages: every page with a thumbnail, its address, its status and who changed it last, including AI assistants. Drop a file anywhere to publish a new page.
2. New page: drop an HTML file or a ZIP, check the address and the files the page uses, and see it before it goes live.
3. Published: the page is live at its address, with what to do next.
4. The editor: preview the page, with its status, address and search settings beside it.
5. Edit the HTML with the WordPress code editor. One Save for everything, and the previous version is always kept.
6. Files: every file of the page, which ones its HTML uses, and the ones it's missing.
7. Link preview: the title, description and image for search results and shared links, with live previews.
8. History: who made each version (you, an upload or an AI assistant), how many lines changed, and a side-by-side compare.
9. AI assistants: connect Claude Code, Claude Desktop, Claude, ChatGPT or Cursor in a few steps.
10. Settings: page addresses, how page files load, code on every page, and search engines.

== Changelog ==

= 1.9.0 =
* New: Page views. The pages list shows how many times each page was opened in the last 30 days, and the editor shows a chart of the last 30 days. Views are counted on your site with no cookies, nothing sent anywhere and nothing stored about visitors; bots, link previews, prefetches and your own visits aren't counted. Turn it off in Settings → Tracking & SEO.
* New: Paste a page's HTML code on New page instead of uploading a file.
* Changed: The Donate links are gone; the Plugins screen links to HTML Page Publisher Pro instead, and the dashboard footer asks for a review. A few short tips mention a Pro feature where it fits what you just did, for example after duplicating a page; each shows at most once a month, and one click turns them off. Sites updating from an earlier version see one notice about what's new, which goes away after 30 days or when dismissed.
* Developers: New filters `htmlpp_show_view_count` and `htmlpp_count_view`. `HTMLPP_Views::per_page( $days )` and `HTMLPP_Views::series( $slug, $days )` return the counts.

= 1.8.0 =
* New: A redesigned dashboard in the plugin's new look, built around your pages.
* New: New page. Drop an HTML file or a ZIP and the plugin reads it in your browser: the address comes from the page's title, the images and files the page uses are listed so you can add missing ones before publishing (each is stored exactly where the page looks for it), and you see the page before it goes live. If the address is taken, it says so before you publish.
* New: All pages shows a thumbnail of every page, its address, status and who changed it last, with Live and Draft filters and search. Drop a file anywhere on it to publish a new page.
* New: The editor puts Preview, HTML, Files, Link preview and History in tabs, with the page's status, address, slug and search settings in a sidebar. One Save saves them all. Upload a new version of a page from its editor.
* New: History says who made each version (you, an upload, an AI assistant named after its application password, the REST API or WP-CLI) and how many lines changed, and compares any version with the current one before you restore it, showing just the changed lines. Versions saved before 1.8.0 don't record who made them.
* New: The Files tab shows which files the page's HTML and stylesheets use.
* New: AI assistants has its own screen, and Settings is one page with one Save.
* New: Try a sample page on a site with no pages yet.
* Improved: Pages shown inside the dashboard (thumbnails and previews) leave out the site-wide head and footer code, so analytics never count your own visits.
* Fixed: A page's files are stored in its folder even when another plugin changes where WordPress saves uploads.
* Improved: Wording now says Claude rather than Claude Design. Claude Design exports are still cleaned up the same way, and the cleanup rules keep their names.
* Developers: New hooks for add-ons: `htmlpp_page_source`, `htmlpp_page_is_public`, `htmlpp_editor_tabs`, `htmlpp_editor_panels`, `htmlpp_editor_sidebar`, `htmlpp_save_page`, `htmlpp_status_badge`, `htmlpp_list_columns`, `htmlpp_list_cell`, `htmlpp_list_filters`, `htmlpp_list_row_tags`, `htmlpp_list_before_table`, `htmlpp_settings_before`, `htmlpp_history_describe` and `htmlpp_show_pro_link`. `HTMLPP_Admin::settings_url( 'ai' )` now points to the AI assistants screen. `HTMLPP_References::referenced()` lists the files a page uses.

= 1.7.0 =
* New: Missing-files check. After you upload or edit a page, its edit screen lists the images, stylesheets, scripts, fonts and linked files the page refers to that aren't in its folder, including those referenced from its stylesheets. Upload each one with one click and it is stored exactly where the page looks for it, so the HTML needs no change. When the file is already there under another folder or name (for example `assets/hero.png` while the page asks for `images/hero.png`), one click points the page at it, and the previous version is kept in its history.
* New: After an upload, a page with missing files opens on its edit screen with a warning, instead of looking published and fine.
* New: Link preview and search fields. Each page gets a title, description and preview image for search results and for links shared on LinkedIn, Slack, WhatsApp and other apps, with a live preview on the edit screen. A filled-in field replaces the page's own tag when the page is served; your HTML file isn't changed.
* New: Pages without link preview tags now get them (og:title, og:description, og:url, og:type, twitter:card), filled in from the page's own title and description. Tags a page already has are left alone, and a relative og:image is made absolute so apps can load it. The `htmlpp_link_preview_tags` filter changes or removes them.
* New: AI assistants can set the link preview (`seo_title`, `seo_description`, `seo_image` on publish-page and update-page), and get a `missing_files` list whenever they publish, update, read or add a file. add-page-file takes an optional `path` to store a file exactly where the HTML expects it.
* New: The REST API accepts the link preview fields and returns `missing_files`. WP-CLI has `wp htmlpp missing <slug>`, warns about missing files after `publish`, and takes `--seo-title`, `--seo-description` and `--seo-image` on `update`. Duplicating a page copies its link preview.
* Fixed: On WordPress.com and other hosts whose web server answers requests for CSS, JavaScript, image, font and PDF files itself, a page's own files never reached WordPress, so pages showed unstyled or as a blank screen. The plugin now checks for this and, on those hosts only, has pages load their files straight from the uploads folder. Links within a page keep working, and nothing in your HTML is changed. Every other host works exactly as before.
* Fixed: Apple Keynote HTML exports play on those hosts too. Keynote's built-in PDF reader gets a small fix so it finds the slides.
* New: HTML Pages → Settings → General → Page files shows what the check found, and lets you choose how files load if you ever need to. The `htmlpp_file_delivery` filter does the same in code.
* Improved: On those hosts, the storage notice no longer suggests blocking the uploads folder, since pages load their files from it.
* Security: In the dashboard, adding HTML, XML, SVG or JavaScript files to a page now needs the same permission as writing page HTML (`unfiltered_html`). On multisite, site administrators without it could previously add such files, which then ran on the site's address. Images, CSS, fonts and other files are not affected.

= 1.6.0 =
* New: AI assistants can publish and edit your pages. On WordPress 6.9 or later the plugin registers its page actions as WordPress abilities: list, get, publish, update, duplicate, list versions, restore a version, and add a file. MCP plugins such as the official MCP Adapter offer them to Claude, ChatGPT, Cursor and other assistants. Deleting is never offered, and every change to a page's HTML keeps the previous version.
* New: Change part of a page with exact find-and-replace pairs (`edits`) instead of resending all of its HTML. Available to assistants, in the REST API (`PUT /pages/{slug}`) and as `htmlpp()->pages->edit_html()`. All pairs apply, or none do.
* New: HTML Pages → Settings → AI assistants walks you through connecting Claude Code, Claude Desktop, Cursor, Claude or ChatGPT. It checks what's missing, creates an application password, and fills in the command or config for your app.
* New: A switch to stop offering the page tools to AI assistants, and the filters `htmlpp_register_abilities` and `htmlpp_abilities_public`.
* New: The pages screen shows whether an AI assistant can publish, with a link to set one up.
* Improved: Settings are split into General, Tracking & SEO and AI assistants tabs, with a cleaner layout. Saving one tab never changes another.
* Improved: The storage protection check moved to Tools → Site Health. Settings now shows it in full only when something needs fixing.
* Fixed: In the pages list, a long slug, title or URL made the table wider than its card, so you had to scroll sideways to reach Edit and Delete. Long text now shortens with an ellipsis, and the Files and Modified columns step aside when the card is narrow.
* Improved: The Edit and Delete buttons in the pages list say which page they act on, for screen reader users.

= 1.5.3 =
* Fixed: The plugin's screens were slightly wider than the browser window (20px on desktop, 10px on phones), so the right edge was cut off and the page could scroll sideways.
* New: FAQ entry on forms in uploaded pages.

= 1.5.2 =
* Fixed: WordPress's update-available notice, inline notices and other plugins' banners appeared above the plugin's header, squashed against it. On the plugin's screens every notice now appears below the header.
* New: `htmlpp_serve_priority` filter for the `init` priority pages are served at (default 0), for add-ons that need another plugin, such as a form plugin, loaded first. Set it on `htmlpp_loaded` or earlier.
* New: Page details from `htmlpp()->pages->get()`, `list_pages()` and the REST API include the per-page fields add-ons register with `htmlpp_page_meta_defaults`.

= 1.5.1 =
* New: SVG support. Every SVG is sanitized on upload with an allowlist of drawing elements — scripts, event handlers, foreignObject, unsafe links, off-site images, fonts and stylesheets, and DOCTYPE/entity declarations are removed or rejected (including when hidden behind CSS escapes or invisible characters) — and served with a sandboxing Content-Security-Policy. Works for uploads, replace, REST, WP-CLI and ZIP bundles. Scoped to this plugin's pages; the Media Library is unchanged.
* Security: SVGs stored by earlier versions (for example from a ZIP bundle) are served sandboxed too.
* Fixed: The request for a WordPress.org review only appeared after three new pages were published since installing or updating, so most sites never saw it. It now appears on the plugin's own screens once the site has a published page and has used the plugin for a few days. Still dismissible, never shown again once dismissed, and now styled to match the plugin's screens.
* New: Filters `htmlpp_svg_allowed_elements`, `htmlpp_svg_max_bytes`, `htmlpp_svg_csp`.

= 1.5.0 =
* New: REST API at `/wp-json/htmlpp/v1` — list, create/replace (JSON HTML or multipart HTML/ZIP + files), update HTML and settings, rename, duplicate, delete, files, version history and restore, preview links. Application-password or cookie+nonce auth; `manage_options` required.
* New: WP-CLI — `wp htmlpp list|get|publish|update|delete|duplicate|preview|files|versions|restore`.
* New: `HTMLPP_Page_Service` (`htmlpp()->pages`) — one API for every page operation, shared by the admin screens, REST and CLI. Add-ons should use it instead of the storage classes.
* New: Claude Code plugin manifest and `publish-to-wordpress` skill in the repository.
* Improved: Admin form handlers are thin wrappers over the service; sideloaded files (CLI) are validated exactly like uploads.

= 1.4.0 =
* New: Upload a ZIP bundle (index.html + css/js/images/fonts in subfolders). Files keep their relative paths; executables are skipped and reported.
* New: Any file type a page needs can be added in the Files & Assets panel — CSS, JS, fonts, video, PDF — not only images.
* New: Drafts with shareable preview links (secret token; no login needed). Save as draft on upload or switch status in Page settings.
* New: Custom paths — serve a page at `/promo/` or as the site's front page. Paths used by existing WordPress content are refused.
* New: Global head/footer snippets (GA4, GTM, pixels, fonts, consent banners) injected into every published page at serve time, with a per-page opt-out.
* New: SEO — pages are listed in the WordPress XML sitemap, can be marked noindex (X-Robots-Tag + meta), and get a canonical link when they lack one (toggle in Settings).
* New: Rename a page's slug (the old URL redirects with a 301) and duplicate a page as a new draft.
* New: Pages list shows Draft / noindex badges and has a search filter.
* New: Changing a page's custom path keeps the old path redirecting; preview links can be reset; the front page mapping leaves WordPress's own query-string routes (search, previews, REST, feeds) alone.
* New: Hooks — `htmlpp_page_meta`, `htmlpp_page_meta_defaults`, `htmlpp_page_meta_updated`, `htmlpp_page_status_changed`, `htmlpp_page_created`, `htmlpp_page_renamed`, `htmlpp_page_copied`, `htmlpp_page_duplicated`, `htmlpp_page_html`, `htmlpp_can_preview`, `htmlpp_zip_imported`, `htmlpp_assets_uploaded`, `htmlpp_asset_replaced`, `htmlpp_asset_deleted`, `htmlpp_sitemap_entries`, `htmlpp_reserved_paths`, `htmlpp_path_collides`, `htmlpp_home_reserved_query_vars`, `htmlpp_zip_allowed_extensions`, `htmlpp_zip_max_bytes`, `htmlpp_zip_max_files`.
* Security: ZIP entries are streamed under a size cap, names with executable intermediate extensions are refused, and every entry (not only text files) is scanned for PHP code. Blocked extensions now cover php3–php8, phtm, phps, phar, inc and shtml.
* Improved: Deleting a page also removes redirects that pointed at it; uninstall keeps page metadata so a reinstall never publishes former drafts.
* Improved: Links straight to `/wp-content/uploads/html-page-publisher/...` now redirect to the page’s real URL instead of breaking, and `/pages/your-slug` (no trailing slash) redirects only when your site’s permalinks use trailing slashes — otherwise the page is served with a `<base>` tag so its assets still resolve. Both are filterable (`htmlpp_canonical_redirect`).
* Security: Publishing raw HTML now also requires the `unfiltered_html` capability, so a multisite site administrator cannot inject scripts a network administrator has not allowed. Override with `htmlpp_require_unfiltered_html` on hardened single-site installs.

= 1.3.0 =
* Security: Pages are now only reachable at their public URL. The storage and version-history folders get an `.htaccess` that denies direct access, and Settings shows whether your web server honours it (with an nginx snippet if it does not).
* New: Real caching headers — `ETag`, `Last-Modified`, conditional `304` responses and `HEAD` support — replacing the previous no-cache headers. Filterable via `htmlpp_cache_max_age` / `htmlpp_cache_control`.
* New: `/pages/slug` now redirects to `/pages/slug/` so relative asset references always resolve, and the page has a single canonical URL.
* New: Uploading to an existing slug no longer silently overwrites the live page. Tick "Replace the existing page" to overwrite; the previous version is kept in the page's history.
* New: Pages list shows each page's `<title>`.
* New: Sanitizer rules are named and filterable (`htmlpp_sanitizer_rules`), and a rule that fails on very large exports can no longer blank the page.
* New: Extension points for add-ons: `htmlpp_loaded`, `htmlpp_upgraded`, `htmlpp_page_published`, `htmlpp_page_updated`, `htmlpp_page_deleted`, `htmlpp_before_serve`, `htmlpp_serve_headers`, `htmlpp_mime_map`, `htmlpp_allowed_asset_mimes`, `htmlpp_allow_overwrite`, `htmlpp_editing_disabled`, `htmlpp_htaccess_rules`, `htmlpp_home_path_candidates`, and an `htmlpp()` accessor. `htmlpp_sanitizer_rules` and `htmlpp_sanitize_html` now also receive the slug and context.
* New: The editor warns before you leave with unsaved changes.
* Security: Version-history snapshots get unguessable filenames and their own protected folder.
* Fixed: Pages are served on subdirectory WordPress installs (e.g. `example.com/blog/`).
* Fixed: Percent-encoded page and asset URLs resolve correctly.
* Fixed: Upload errors caused by PHP size limits are reported with the actual limit instead of a generic failure; per-image failures are listed instead of silently reported as success.
* Fixed: Uploads work on hosts where the WordPress filesystem method is not "direct", and on Windows servers.
* Fixed: Saving the editor after a browser refresh no longer re-submits the form (post/redirect/get).
* Fixed: An editor submission larger than `post_max_size` is refused instead of wiping the page.
* Improved: Admin previews of a page's images load from the main domain, so they work before a subdomain's DNS is live.
* Improved: Readme and admin copy now describe accurately which tools are supported.
* Compatibility: Tested up to WordPress 7.1.

= 1.2.1 =
* Fixed: Other plugins' admin notices no longer render inside the plugin's hero header; they now appear below it via a `.wp-header-end` marker.
* Compatibility: Tested up to WordPress 7.0.

= 1.2.0 =
* New: In-browser HTML editor for published pages, using the native WordPress code editor (syntax highlighting). No FTP required.
* New: Version history — every save snapshots the previous version; restore any earlier version with one click, and restoring is itself undoable. Retention is filterable via `htmlpp_max_backups` (default 10).
* New: Per-page image management — add, replace, or delete a page's images in place. Replace overwrites the original filename so existing HTML references keep working.
* New: Editing respects `DISALLOW_FILE_EDIT` / `DISALLOW_FILE_MODS`, mirroring WordPress's core file-editor lockdown.
* Improved: Large or minified files automatically fall back to a plain text editor so the browser stays responsive; the editor is a fixed-height box that scrolls internally.
* Security: Editing and image actions reuse the existing nonce, `manage_options`, MIME-whitelist, and realpath path-traversal protections; backups are stored outside the publicly served directory.

= 1.1.0 =
* New: A one-time, dismissible request for a WordPress.org review, shown only after you have published a few pages.
* New: Branded admin footer with author attribution, support, and donate links.
* New: Contextual Help tab on plugin admin pages (Overview, FAQ, Support).
* New: Settings and Donate links added to the WordPress plugins list (action links and row meta).
* Improved: Refreshed hero design with a custom plugin icon.
* Improved: Cleaner hero buttons with corner radius matching the rest of the admin UI.
* Improved: Settings page icon updated to a clearer sliders icon.
* Improved: Help / Screen Options bar repositioned below the hero for a cleaner layout.
* Improved: Admin footer now flows naturally below content and stays visible on small screens.
* Improved: Microcopy cleanup across admin strings.

= 1.0.0 =
* Initial release.
* Upload HTML + image assets via admin UI.
* Automatic stripping of AI-export runtime wrappers.
* Configurable URL prefix (default `/pages/`).
* Optional subdomain routing.

== Upgrade Notice ==

= 1.9.0 =
See how many views each page gets, with no cookies or outside services, and paste a page's code instead of uploading a file.

= 1.8.0 =
A redesigned dashboard: publish from one screen with a preview and a missing-files check, edit in tabs with one Save, and see who changed each version, including AI assistants.

= 1.7.0 =
Lists the files a page uses that were never uploaded, with a one-click fix, and lets you set how each page looks in search results and when its link is shared. Also fixes unstyled or blank pages on WordPress.com and similar hosts.

= 1.6.0 =
Claude, ChatGPT and other AI assistants can now publish and edit your pages through an MCP plugin (WordPress 6.9+). Also fixes Edit and Delete being pushed out of view in the pages list by long URLs.

= 1.5.3 =
Fixes the plugin's screens being slightly wider than the browser window, which cut off their right edge, most noticeably on phones.

= 1.5.2 =
Notices from WordPress and other plugins now appear below the plugin header instead of squashed above it. Adds two hooks for add-on developers.

= 1.5.1 =
SVG images now work: every SVG is sanitized on upload and served in a sandbox so it can never run script. Also fixes the review request most sites never saw.

= 1.5.0 =
Your pages keep their URLs. Coming from 1.2.x: replacing an existing page now needs an explicit checkbox, links into the uploads folder redirect to the page URL, and pages gain a canonical link (Settings). Adds ZIP bundles, drafts, custom paths, analytics snippets, sitemap and a REST API.

= 1.4.0 =
ZIP bundles, drafts with preview links, custom paths and front-page mapping, global analytics snippets, sitemap/noindex, rename and duplicate. Existing pages keep their URLs.

= 1.3.0 =
Storage folders are now protected from direct access, pages get real caching headers and a canonical URL. Existing pages keep their URLs. One behaviour change: re-uploading to an existing slug now requires ticking a Replace checkbox instead of overwriting silently.

= 1.2.0 =
Edit published pages and manage their images right in the dashboard, with version history and one-click restore. Fully backward-compatible.
