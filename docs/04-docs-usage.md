# Using Magna Docs

This page covers day-to-day writing and publishing. You need the `docs.pages.manage` permission to create or change pages.

## Create a page

1. Go to **Magna Docs** → **Pages** → **Create page**. The full-screen editor opens.
2. Type the title in the **Add Title** field. The slug is generated from the title as you type.
3. Write the content in Markdown in the editor below the title.
4. Optionally set the collection, parent page and order in the **Organisation** section of the sidebar.
5. Click **Save Draft** to keep the page private, or **Publish page** to make it live.

A published page is available at `/docs/{slug}` immediately.

## The editor

The editor fills the screen. The top bar has:

| Control | What it does |
|---|---|
| Back arrow | Returns to the page list. |
| Preview | Opens the page on the public site in a new tab (existing pages only). A page that is not published returns "not found" there. |
| Dark / light toggle | Switches the editor theme. The choice is remembered in your browser. |
| **Delete** | Deletes the page (existing pages only). |
| **Save Draft** | Saves the page with the **Draft** status. A draft is not visible to readers. |
| **Publish page** / **Update** | Saves the page with the **Published** status. The button reads **Update** once the page is already published. |

The Markdown toolbar offers bold, italic, strikethrough, links, headings, bullet and numbered lists, blockquotes, code blocks, tables, file attachments, undo and redo. Attached files are uploaded with the page.

### Sidebar sections

| Section | Fields |
|---|---|
| **Language** | The language you are editing. See [Translations](/docs/docs-translations). |
| **Summary** | **Status** (Draft, Published, Archived (unpublished)), **Publish date** (shown for published pages), and the page's visibility and author. |
| **Permalink** | The slug. The page's address is `/docs/` followed by the slug. |
| **Featured Image** | Upload an image (cropped to 16:9) or click **Browse media library**. **Show featured image on the page** controls whether it appears below the title. |
| **Organisation** | **Collection**, **Parent page** and **Order**. See [Collections and page tree](/docs/docs-collections-and-page-tree). |
| **SEO** | **Meta title** (up to 70 characters) and **Meta description** (up to 160 characters). |

Changing the **Status** field on an existing page saves the new status straight away.

> **Note:** Changing the slug breaks existing links to the page. Slugs are unique across the whole docs site, not per collection.

Uploaded featured images are added to the Magna media library.

## Page statuses

| Status | Visible to readers |
|---|---|
| Draft | No |
| Published | Yes, at `/docs/{slug}`, in the sidebar, search, sitemap and delivery API |
| Archived (unpublished) | No |

The first time a page is published, its publish date is recorded.

## Writing content

Content is Markdown (CommonMark) with tables. Some rules to know:

- Raw HTML in the Markdown is stripped, and unsafe links such as `javascript:` links are removed.
- Every heading gets a `#` link so readers can link to a section.
- Level-2 and level-3 headings (`##` and `###`) build the "On this page" table of contents.
- Fenced code blocks are syntax highlighted, and readers get a copy button.
- The reading time shown on the page is estimated from the word count.

## Find and manage pages

**Magna Docs** → **Pages** → **All Pages** lists every page with its collection, parent, slug, status, order and last update. You can:

- Filter by **Status** or **Collection**. **Pages** → **Drafts** opens the list filtered to drafts, and shows the number of drafts as a badge.
- Search by title.
- Drag rows to reorder them (this sets the **Order** value).
- Use **preview** to open a published page on the public site.
- Edit or delete a page, or delete several at once.

When you delete a page, its translations are deleted with it, and any child pages move to the top level.

## The public site

Readers reach the docs at `/docs`, which shows the first page in sidebar order. Each page shows the sidebar, breadcrumbs, the table of contents, Previous / Next links, the reading time, the last-updated date, and a "Was this page helpful?" vote. Vote counts are kept in your application's cache, and votes are only accepted for published pages.

The header has a search box (see [Search](/docs/docs-search)), a theme toggle, and a language menu on translated pages.

## Dashboard widget

Users with the `docs.pages.view` permission see a Magna Docs widget on the admin dashboard with the number of collections, published pages and drafts. Each number links to the matching list.
