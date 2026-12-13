# Sitemap and SEO

Magna Docs generates an XML sitemap and adds search-engine metadata to every page without any setup.

## The sitemap

```
GET /docs/sitemap.xml
```

The sitemap is generated on each request, so it is always current. It lists every **published** page:

| Element | Value |
|---|---|
| `<loc>` | The page address, `/docs/{slug}` on your site. |
| `<lastmod>` | When the page was last updated. |

Things to know:

- Draft and archived pages are not listed.
- Published pages in collections that are not publicly visible are listed, because they are still published.
- Only the English address of each page is listed. Translated versions are announced to search engines through the `hreflang` tags on each page instead (see below).
- The docs home page at `/docs` shows the first page in sidebar order; that page is listed under its own `/docs/{slug}` address.

The plugin does not submit the sitemap anywhere. Add `https://your-site.example/docs/sitemap.xml` to your search engine's webmaster tools, or reference it from your site's `robots.txt`.

## Page metadata

Every published page includes:

| Tag | Value |
|---|---|
| `<title>` | The page's **Meta title** if set, otherwise the page title followed by "— Documentation" (in the reader's language where the label is translated). |
| `<meta name="description">` | The **Meta description** if set, otherwise the excerpt, otherwise the first 160 characters of the content. |
| `<link rel="canonical">` | The page address. The docs home page uses `/docs`. A translated version adds `?lang={code}`. |
| `<meta name="robots">` | `index, follow`. |
| Open Graph | `og:type` (`article`), `og:title`, `og:description`, `og:url`, `og:site_name` and `og:locale`. |
| Share image | `og:image` and `twitter:image` with a `summary_large_image` card when an image is available; otherwise a `summary` card. |
| `hreflang` alternates | On translated pages, one `<link rel="alternate">` per language plus `x-default`. |
| JSON-LD | A `TechArticle` with the headline, description, language, image, last-modified date and page address. |

The share image is the page's featured image, if it has one and **Show featured image on the page** is on. Otherwise it is the **Share image** from [Docs Settings](/docs/docs-configuration#branding). If neither is set, no image tag is sent.

Set **Meta title** and **Meta description** in the **SEO** section of the page editor. Translations have their own fields in the **Translation summary & SEO** section. See [Everyday use](/docs/docs-usage) and [Translations](/docs/docs-translations).
