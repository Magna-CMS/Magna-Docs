# Delivery API

Magna Docs exposes a read-only JSON API so you can render the docs in your own front end, a mobile app or a static-site build, or feed a search index. It only ever returns **published** pages.

The routes are mounted under Magna's plugin API prefix, `/api/v1/docs`.

| Endpoint | Returns |
|---|---|
| `GET /api/v1/docs/tree` | The sidebar tree: collections and nested pages |
| `GET /api/v1/docs/pages` | A flat list of published pages |
| `GET /api/v1/docs/pages/{slug}` | One page's Markdown content and breadcrumb |

## Authentication

Every request needs a Magna API key, sent as a bearer token:

```bash
curl -H "Authorization: Bearer <your-api-key>" \
  https://your-site.example/api/v1/docs/tree
```

Create a key in the admin panel under **API Keys**. A read-only delivery key (these start with `mag_del_`) is enough. A management key also works.

| Problem | Response |
|---|---|
| Missing or invalid key | `401`, `{"message": "Missing or invalid API token."}` |
| Expired key | `401`, `{"message": "API token has expired."}` |
| Too many requests | `429`. Requests are rate limited per key. |

> **Note:** Keep API keys on your server or in your build environment. Do not embed them in JavaScript that runs in visitors' browsers.

## GET /api/v1/docs/tree

The navigation tree, in the same order and with the same rules as the public sidebar: public collections in their order, each with its published pages nested by parent, followed by uncategorised pages. See [Collections and page tree](/docs/docs-collections-and-page-tree#how-the-sidebar-is-built).

```json
{
  "data": [
    {
      "title": "Getting Started",
      "icon": "book-open",
      "color": "#6366f1",
      "children": [
        { "title": "Installation", "slug": "installation", "children": [] },
        { "title": "Configuration", "slug": "configuration", "children": [] }
      ]
    },
    { "title": "Changelog", "slug": "changelog", "children": [] }
  ]
}
```

| Node | Fields |
|---|---|
| Collection | `title`, `icon`, `color`, `children` (no `slug`) |
| Page | `title`, `slug`, `children` |

## GET /api/v1/docs/pages

Every published page, sorted by its **Order** value. Pages in collections that are not publicly visible are included.

```json
{
  "data": [
    {
      "id": 12,
      "parent_id": null,
      "title": "Installation",
      "slug": "installation",
      "excerpt": "How to install the plugin from the admin panel.",
      "updated_at": "2026-01-15T09:30:00.000000Z"
    }
  ]
}
```

The list is not paginated.

## GET /api/v1/docs/pages/{slug}

One published page. A draft, archived or unknown slug returns `404`.

```json
{
  "data": {
    "title": "Installation",
    "slug": "installation",
    "excerpt": "How to install the plugin from the admin panel.",
    "content": "# Installation\n\nMarkdown source of the page…",
    "breadcrumb": [
      { "title": "Getting Started", "slug": "getting-started" },
      { "title": "Installation", "slug": "installation" }
    ],
    "updated_at": "2026-01-15T09:30:00.000000Z"
  }
}
```

| Field | Description |
|---|---|
| `content` | The page's raw Markdown. Render it yourself. |
| `breadcrumb` | The page's ancestors followed by the page itself. Collections are not included. |

## Limits

- The API returns English titles and content only. Translations are not exposed through it.
- It returns no SEO fields, featured images or collection descriptions.
- It has no write operations. Pages are edited in the admin panel, or moved in bulk with [import and export](/docs/docs-import-export).
