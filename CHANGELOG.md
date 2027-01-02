# Changelog

All notable changes to Magna Docs are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.4.0] - 2027-01-02

### Added

- **Private spaces.** A host application can give each of its tenants a private knowledge
  base at `/docs/s/{space}`, with JSON endpoints to manage it. Access is decided entirely by a
  `Magna\Docs\Contracts\SpaceAccessPolicy` the host registers; with none, spaces are closed.
  See [Private spaces](docs/12-docs-spaces.md).

### Changed

- The migration adds `space_id` to collections and pages (NULL means public docs, so nothing
  existing changes) and makes slugs unique per space instead of per install. Run migrations
  with this update.

## [1.3.5] - 2026-12-26

### Security

- **Collection visibility is enforced on every public route.** Pages, search, the sitemap,
  feedback and the delivery API all read through one `visible` scope: a page is shown only when
  it is published and either uncategorised or in a public collection. Pages in a private
  collection were reachable by address.
- **Editor roles are honoured.** Creating, editing and deleting docs content requires the
  `docs.pages.manage` permission and, when roles are chosen under Docs settings, one of those roles.

### Changed

- The collection and page admin resources share one authorization concern.

## [1.3.4] - 2026-12-19

### Added

- **Docs pages are in the site's sitemap.** With Magna SEO installed, published docs pages are an SEO
  subject source: `/sitemap.xml` lists a `sitemap-docs.xml` child with every page at its own address and
  its languages as hreflang alternates (`?lang=xx`), and llms.txt and the site scan cover the docs too.
  Before, docs pages were only in `/docs/sitemap.xml`, which nothing pointed crawlers to.
- With Magna SEO installed, its default social image is the share image of last resort for docs pages
  that have no featured image and no docs-wide share image.


## [1.3.3] - 2026-12-09

### Fixed

- The "Was this helpful?" vote works for readers served a cached docs page. Behind a CDN or page cache the page's CSRF token belongs to a session the reader never received, so every vote was refused with a 419; the anonymous, throttled feedback endpoint no longer runs the forgery check.

## [1.3.2] - 2026-11-24

### Changed

- Bengali shows the Indian flag in the language menu, alongside the other Indian languages.

## [1.3.1] - 2026-11-24

### Added

- **The site's own labels in eight Indian languages.** Hindi, Bengali, Gujarati, Kannada,
  Malayalam, Marathi, Tamil and Telugu now carry real translations of every public docs label
  ("On this page", search, Previous/Next, "Was this page helpful?", the footer…) instead of the
  English placeholders 1.3.0 shipped.

## [1.3.0] - 2026-11-24

### Added

- **The whole docs site follows the reader's language.** A reader who picks a language now
  gets everything in it, not just the page body: the sidebar (page titles and collection
  names), breadcrumb, Previous/Next, the browser tab title, meta tags, search results and the
  site's own labels ("On this page", "Was this page helpful?", copy buttons, the footer…).
  Anything not translated falls back to English.
- **The language choice is remembered.** Picking a language (`?lang=xx`) sets a `docs_lang`
  cookie for a year, so plain sidebar, Previous/Next and search links stay in that language.
  The menu's English item links to `?lang=en`, which switches back. A page is only shown in a
  language it has; otherwise it falls back to English.
- **Language names in their own script** in the public menu: हिन्दी, বাংলা, ગુજરાતી, ಕನ್ನಡ,
  മലയാളം, मराठी, தமிழ், తెలుగు, English (and so on for every supported language). The admin
  shows both names, e.g. "മലയാളം (Malayalam)", and its language search matches either.
- **Translated summary and SEO.** A page translation can have its own excerpt, meta title and
  meta description (a new "Translation summary & SEO" section in the page editor while a
  translation is open). A translated page never shows the English excerpt.
- **Translated collection names** — a new Translations section on the collection form.
- **Share image.** A new "Share image" upload in Docs settings (Branding; PNG, JPG or WebP,
  1200×630 recommended) is used as `og:image` / `twitter:image` for pages without a featured
  image of their own. Pages with an image get a large Twitter card. The setting travels with a
  settings export and import.
- **Multilingual SEO tags:** `<link rel="alternate" hreflang>` for every language a page has
  plus `x-default`, `og:locale` / `og:locale:alternate`, and a translated view's canonical is its
  own `?lang=xx` address. `<html lang>` is the language the page renders in.
- **UI strings are translatable** through a `docs::` translation namespace
  (`resources/lang/<locale>/docs.php`). English ships complete; `hi`, `bn`, `gu`, `kn`, `ml`,
  `mr`, `ta` and `te` ship with every key, still in English, ready to translate.

### Import / export

- Still `magna-docs-export` version 1, and older archives import unchanged. New, optional:
  page `translations[]` entries carry `excerpt`, `meta_title` and `meta_description`;
  `collections.ndjson` lines carry `translations: [{locale, title, description}]` (`name` is
  accepted for `title`), upserted on (collection, locale). The exporter writes both, and the
  manifest counts `collection_translations`.

### Fixed

- Reading time counts words in any script (a Malayalam or Hindi page always read "1 min").
- An archive translation in a three-letter locale (`fil`, which the editor offers) was
  rejected on import.
- An archive listing the same locale twice for one page no longer fails its upsert batch.

### Changed

- The sidebar tree is cached per language and is no longer rebuilt several times per request;
  building it is linear in the number of pages (it was quadratic).
- Docs pages send `Vary: Cookie`, since the `docs_lang` cookie decides their language. Nothing
  in Magna caches them (they leave as `private, no-cache`); this keeps a CDN in front of a docs
  site from serving one reader's language to another.
- The featured image is not used as the share image when the page hides it.

## [1.2.0] - 2026-11-23

### Added

- **The footer credit can be turned off.** A new "Show the Made with Magna Docs credit"
  switch in Docs settings (Footer) controls the link on the right of every public docs
  page's footer. It is on by default, so existing sites look the same after updating; turn it
  off and the footer keeps only your own copyright text. The setting (`show_credit`) also
  travels with a settings export and import.
