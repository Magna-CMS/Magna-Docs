# Import and export

You can export a whole docs site, or selected collections, to a single `.zip` archive and import it into the same site or another Magna install. Use it for backups, to move docs from a staging site to production, or to copy docs between projects.

Open **Magna Docs** → **Import / Export** in the admin panel. You need the `docs.pages.manage` permission. The page shows how many collections, pages and translations the site currently has, and has two buttons: **Export docs** and **Import docs**.

Both run directly in your browser request. They do not need a queue worker, so they work on any host. For very large sites, the same operations are available as Artisan commands without a request time limit; see [Command-line tools](/docs/docs-cli).

## Export

Click **Export docs**, choose your options, and click **Build & download**. When the archive is ready, a notification shows what it contains and the download starts.

| Option | Default | Description |
|---|---|---|
| **Collections** | Everything | Choose collections to export only those, with their pages. Leave empty to export the whole site, including uncategorised pages. |
| **Include drafts and archived pages** | On | Turn off to export published pages only. |
| **Include media files** | On | Includes featured images, and any file in your site's public storage that a page's (English) Markdown content embeds or links to. |
| **Include docs branding (site name, logo, favicon, footer)** | Off | Adds the Docs Settings branding: site name, logo, favicon, share image, copyright text and the credit-link setting. |

The custom domain and the editor role list from Docs Settings are never exported, because they belong to the install they were set on.

Archives are written to the application's private storage, not to a public folder, because they can contain unpublished drafts. Archives older than 24 hours are deleted the next time someone exports.

## What the archive contains

| Entry | Contents |
|---|---|
| `manifest.json` | Format name and version, export time, source site name and address, the options used, counts, and checksums |
| `collections.ndjson` | One collection per line, with its translations |
| `pages.ndjson` | One page per line: Markdown content, metadata, status, order, collection and parent, with its translations |
| `media.ndjson` | One line per media file |
| `settings.json` | The docs branding, only when you chose to include it |
| `media/` | The media files themselves, each stored once even if several pages use it |

Records refer to each other by **slug**, never by database id, so an archive imports cleanly into an install whose ids are different. Image addresses in page content are rewritten on import to wherever the files land on the target site.

## Import

Click **Import docs**, fill in the form, and click **Run import**.

| Option | Default | Description |
|---|---|---|
| **Docs archive (.zip)** | — | A `.zip` produced by Magna Docs export on any Magna install. Up to 2 GB, subject to your server's upload limits. |
| **When a slug already exists** | Update existing | What to do when a collection or page in the archive has the same slug as one on this site. See below. |
| **Restore media files** | On | Restores the archive's media files into the media library. |
| **Apply the archive's docs branding** | Off | Applies the archive's site name, logo, favicon, share image and footer settings. The custom domain is never imported. |
| **Preview only — do not write anything** | Off | Reports exactly what would be created, updated and skipped, without changing anything. |

The uploaded archive is deleted from the server once it has been read.

### Conflict strategies

Collections and pages are matched by slug.

| Choice | What happens to a matching collection or page |
|---|---|
| **Update existing (match by slug, overwrite content)** | The local record keeps its id and slug, and its content and settings are replaced by the archive's. Translations in the archive are added or updated; other local translations are kept. |
| **Skip existing (only import what is missing)** | The local record is left untouched, including its translations. Only collections and pages that do not exist yet are imported. |
| **Keep both (import conflicting pages under a new slug)** | The archive's record is imported alongside the local one under a suffixed slug, such as `intro-2`, then `intro-3`. This applies to collections as well as pages. |

Import never deletes anything. Pages and collections that are on your site but not in the archive are left alone.

> **Note:** If the site already has content, run the import with **Preview only** first. The result shows exactly what the real run would do.

### After an import

A notification summarises the result, and a **Last import** (or **Last preview**) section on the page lists the counts: collections and pages created, updated and skipped, translations imported, and media files imported or failed.

Problems with individual items are listed under "item(s) needed attention" and do not stop the import. For example:

- a page whose parent is neither in the archive nor on the site is imported at the top level;
- a line that is not valid JSON, or has a missing or invalid slug, is skipped;
- a slug that appears twice in the archive is imported once;
- a media file that is missing or rejected is skipped.

Pages keep the status they had in the archive, so drafts stay drafts.

The import is not wrapped in one all-or-nothing transaction. If an import stops part-way, run it again with **Update existing**; because everything is matched by slug, a repeated run updates what is already there instead of duplicating it.

### Media and security

An archive is treated as untrusted input. Before anything is extracted, the importer rejects:

- files that are not Magna Docs archives, or whose format version is newer than the installed plugin can read;
- archives with unexpected or unsafe entries, such as paths that try to leave the archive folder;
- archives larger than 4 GB uncompressed or with too many files.

Every media file goes through the Magna media library's normal upload checks, the same as a file uploaded in the admin panel. Imported images then appear in the media library like any other upload.
