# Search

The docs header has a search box that shows results as the reader types. On desktop, pressing `/` focuses it. A smaller search box is shown on mobile.

The search box is powered by a public JSON endpoint that you can also call from your own code.

## What search matches

- Only **published** pages are searched.
- A page matches when the search text appears anywhere in its title, excerpt or Markdown content. Matching is a plain substring match, not a ranked full-text search.
- When the reader has chosen a language other than English, the page's translation in that language is searched as well (title, excerpt and content).
- Search needs at least 2 characters. Shorter queries return no results.
- At most 8 results are returned.

Results are ordered so that pages whose title matches come first. For a reader using a translated language, pages whose translated title matches come before everything else.

Pages in collections that are not publicly visible are still searchable, because they are still published. See [Collections and page tree](/docs/docs-collections-and-page-tree#hidden-collections).

## The search endpoint

```
GET /docs/search?q={text}&lang={code}
```

| Parameter | Required | Description |
|---|---|---|
| `q` | Yes | The search text. Fewer than 2 characters returns an empty list. |
| `lang` | No | The language to search and title results in. Without it, the reader's `docs_lang` cookie is used, and then English. The search endpoint reads the language preference but never changes it. |

No API key or login is needed.

The response is a JSON array:

```json
[
  {
    "title": "Installation",
    "slug": "installation",
    "excerpt": "How to install the plugin from the admin panel.",
    "url": "https://your-site.example/docs/installation"
  }
]
```

| Field | Description |
|---|---|
| `title` | The page title, translated when a translation in the requested language has one. |
| `slug` | The page slug. |
| `excerpt` | The page excerpt, cut to 100 characters, or `null`. For a translated page, the translation's own excerpt or `null`. |
| `url` | The page's public address. |

When nothing matches, the response is an empty array `[]`.
