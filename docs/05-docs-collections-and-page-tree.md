# Collections and page tree

The public sidebar is built automatically from two things: **collections**, which group pages under a heading, and **parent pages**, which nest pages inside other pages. You never edit a menu by hand.

## Collections

Manage collections under **Magna Docs** → **Collections**. Creating, editing and deleting collections needs the `docs.pages.manage` permission.

### Collection fields

| Field | Description |
|---|---|
| **Title** | The sidebar heading. |
| **Slug** | Unique identifier for the collection. It is generated from the title and is used to pick collections in exports (`--collection`), imports and Markdown sync. Collection slugs do not appear in page addresses. |
| **Description** | Optional text. |
| **Icon** | The name of a Heroicons outline icon, such as `book-open` or `code-bracket`. Unknown names are rejected. Defaults to `book-open`. |
| **Color** | Accent colour for the collection. Defaults to `#6366f1`. |
| **Order** | Position of the collection in the sidebar. Lower numbers appear first. |
| **Publicly visible** | When off, the collection is left out of the sidebar and the delivery API tree. |
| **Translations** | The collection's name and description in other languages. See [Translations](/docs/docs-translations). |

You can also create a collection without leaving the page editor: open the **Collection** field in the **Organisation** section and use its create option.

### Collection order

Collection order is kept as a gapless sequence (0, 1, 2, …). When you give a collection a new order number, the other collections shift to make room, as in a reordered list. You can also drag rows in the collection list to reorder them.

### Hidden collections

Turning off **Publicly visible** removes the collection and its pages from the sidebar, which also takes those pages out of the Previous / Next sequence. The pages themselves stay published: they are still reachable at `/docs/{slug}`, appear in search results and the sitemap, and are listed by the delivery API's page list. To take a page offline, change its status to Draft or Archived.

### Deleting a collection

Deleting a collection does not delete its pages. They become uncategorised and appear at the top level of the sidebar, after all collections. The collection's translations are deleted.

## Pages in the tree

Each page has three organisation fields, in the **Organisation** section of the editor sidebar:

| Field | Effect |
|---|---|
| **Collection** | Which collection the page belongs to. Leave it as "uncategorised" to place the page at the top level of the sidebar. |
| **Parent page** | Nests the page under another page. Leave it as "top level" to place the page directly under its collection. Nesting depth is unlimited. |
| **Order** | Position among the page's siblings. Lower numbers appear first. |

You can also drag rows in **All Pages** to change the order. Unlike collections, page order numbers are not renumbered automatically, so two siblings can share the same number.

## How the sidebar is built

1. Public collections are listed in their order. A collection with no published pages is not shown.
2. Under each collection come its published top-level pages (no parent), in page order, each followed by its published children, nested to any depth.
3. Uncategorised top-level pages come last, after all collections.

The sidebar is cached and refreshed automatically whenever a page, collection or translation changes, including changes made by drag-to-reorder and by imports.

Previous / Next links at the bottom of each page follow this same order, and the first page in this order is the docs home page at `/docs`.

### Pages that do not appear in the sidebar

A published page is left out of the sidebar, though still reachable by its address, when:

- its collection is not publicly visible;
- its parent page is not published, so the branch below that parent is hidden;
- it has a parent in a different collection. A child page only appears under its parent when both pages belong to the same collection.

The **Parent page** list in the editor offers every page, whatever its collection or status, so check these rules when you nest pages.

## Deleting pages

Deleting a page moves its child pages to the top level and deletes the page's translations.

## Breadcrumbs

Each page shows a breadcrumb trail of its parent pages, built from the **Parent page** links. The collection is not part of the trail.
