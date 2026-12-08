# Magna Docs overview

Magna Docs is a Magna CMS plugin for writing and publishing documentation from your admin panel. Pages are stored in your database, written in Markdown, and served by your Magna site at `/docs`. Publishing a page makes it live on the next page load; there is no separate build or deploy step.

Current published version: see the plugin catalog in your admin panel. The plugin requires Magna core 1.x and PHP 8.3 or newer.

## What you get

**For readers (the public site at `/docs`)**

- A sidebar built automatically from your collections and page hierarchy.
- The first page in sidebar order is the docs home page, served at `/docs`.
- A table of contents built from each page's level-2 and level-3 headings, with a `#` link on every heading.
- Breadcrumbs, Previous / Next links in sidebar order, an estimated reading time and a "last updated" date.
- Live search in the header.
- A light / dark theme switch, remembered in the browser.
- A language menu on pages that have translations.
- A "Was this page helpful?" vote at the end of each page.
- Search-engine metadata on every page: title, description, canonical URL, Open Graph and Twitter card tags, `hreflang` alternates for translated pages, and JSON-LD structured data. An XML sitemap is served at `/docs/sitemap.xml`.

**For editors (the admin panel)**

- A full-screen Markdown editor with a formatting toolbar, Save Draft and Publish buttons, and a sidebar for status, permalink, featured image, organisation and SEO fields.
- Collections to group pages, and parent pages for unlimited nesting.
- Draft, Published and Archived statuses. Only published pages are visible to readers.
- Per-page translations of the title, content, excerpt and SEO fields, and per-collection translations of the name and description.
- Docs-only branding: site name, logo, favicon, share image and footer text.
- One-click export of the whole docs site to a `.zip` archive, and import of such an archive on the same or another install.
- A dashboard widget with collection, published-page and draft counts.

**For developers**

- A read-only JSON delivery API (`/api/v1/docs/...`) for building your own front end or search index.
- Artisan commands to export, import, and sync a folder of Markdown files into the docs site.

## Safety of page content

Markdown is rendered with raw HTML stripped and unsafe links (such as `javascript:` links) rejected, so content typed into the editor cannot inject scripts into the public site.

> **Note:** Every published page is publicly readable at `/docs/{slug}`. There is no login-protected docs mode. Hiding a collection only removes it from the sidebar, so do not publish confidential content.

## Documentation pages

| Page | Covers |
|---|---|
| [Installation](/docs/docs-installation) | Installing from the plugin catalog, enabling, and permissions |
| [Configuration](/docs/docs-configuration) | The Docs Settings page |
| [Everyday use](/docs/docs-usage) | Writing, publishing and managing pages |
| [Collections and page tree](/docs/docs-collections-and-page-tree) | Hierarchy, ordering and visibility |
| [Translations](/docs/docs-translations) | Translating pages and collections, and how readers pick a language |
| [Search](/docs/docs-search) | The `/docs/search` endpoint |
| [Sitemap and SEO](/docs/docs-sitemap) | `/docs/sitemap.xml` and the page metadata |
| [Delivery API](/docs/docs-delivery-api) | The JSON API for headless front ends |
| [Import and export](/docs/docs-import-export) | Moving a docs site between installs |
| [Command-line tools](/docs/docs-cli) | `magna:docs:sync`, `magna:docs:export`, `magna:docs:import` |
