# Command-line tools

Magna Docs adds three Artisan commands. Run them from the root of your Magna installation.

| Command | Purpose |
|---|---|
| `magna:docs:sync` | Load a folder of Markdown files into the docs site |
| `magna:docs:export` | Export the docs site to a `.zip` archive |
| `magna:docs:import` | Import a `.zip` archive produced by an export |

The export and import commands produce and read the same archive as the **Import / Export** admin screen (see [Import and export](/docs/docs-import-export)), without a web request's time limit. Use them for large sites, scheduled backups and scripted migrations.

## magna:docs:sync

Keeps the docs site in step with a folder of Markdown files, for example documentation kept in a Git repository.

```
php artisan magna:docs:sync
    {--source= : Markdown source directory (defaults to the sibling magna-plugin-sdk/docs)}
    {--collection=sdk : Collection slug for top-level (non-subdirectory) markdown files}
    {--dry-run : Report what would change without writing}
```

Always pass `--source` with the path to your Markdown folder. Without it, the command looks for a `magna-plugin-sdk/docs` folder next to your application's root directory.

```bash
php artisan magna:docs:sync --source=/path/to/markdown --dry-run
php artisan magna:docs:sync --source=/path/to/markdown
```

### How the folder maps to the docs site

```
markdown/
├── 01-getting-started/        → collection "getting-started", order 1
│   ├── 10-installation.md     → page "installation", order 10
│   └── 20-configuration.md    → page "configuration", order 20
├── 02-guides/                 → collection "guides", order 2
│   └── deploying.md           → page "deploying", order after existing pages
└── changelog.md               → page "changelog" in the --collection collection
```

- **Each subfolder is a collection.** The folder name, without its numeric prefix, is the collection slug. The collection title is made from the slug (`getting-started` becomes "Getting Started").
- **Each `.md` file in a subfolder is a page** in that collection. Subfolders inside a collection folder are not read, and a folder with no `.md` files is ignored.
- **Markdown files at the top level** of the source folder go into the collection named by `--collection` (default `sdk`).
- **A numeric prefix sets the order.** A prefix of digits followed by `-` or `_` (`01-getting-started`, `20-installation.md`) sets the collection's or page's order and is removed from the slug, so addresses stay clean.
- **The filename is the page slug.** `20-installation.md` is published at `/docs/installation`.
- **The page title** is taken from the first line in the file that starts with `# `. If there is none, it is made from the slug.
- **The whole file is the page content**, including that first heading.
- Pages created or updated by sync are set to **Published**.

> **Note:** Page slugs are unique across the whole docs site, not per collection. Two files with the same name in different folders are the same page: the one processed last wins and the page moves to its collection. Give every file a name that is unique across the whole source folder, for example by prefixing it with the collection's topic.

### Running it again

Sync is idempotent and never deletes anything:

- Pages are matched by slug. A file whose content and collection are unchanged is reported as `unchanged` and not written. A changed file updates the existing page, keeping its address, so a page is never duplicated.
- A page's order is only overwritten when its filename has a numeric prefix. Without one, any order you set in the admin panel is kept. New pages without a prefix are added after the collection's existing pages.
- A collection is created the first time its folder is seen and then left alone. Later runs do not change its title, order, icon or visibility, so you can adjust those in the admin panel.
- Removing a file from the folder does not remove the page. Delete or unpublish it in the admin panel.
- The file is the source of truth for a synced page. If you edit the page's content in the admin panel, it no longer matches its file, and the next sync run overwrites it (title, content, collection and status). Edit the file instead.

The command prints a table of every page with its collection and result (`created`, `updated` or `unchanged`). With `--dry-run` it shows what would happen and writes nothing.

## magna:docs:export

```
php artisan magna:docs:export
    {--o|output= : Write the archive to this path instead of storage/app/magna-docs-exports}
    {--collection=* : Only export these collection slugs (repeatable); default is everything}
    {--no-drafts : Export published pages only}
    {--no-media : Skip images and other media files}
    {--settings : Include the docs branding settings}
```

Examples:

```bash
# Everything, written to the default export folder
php artisan magna:docs:export

# Two collections, published pages only, to a chosen folder
php artisan magna:docs:export --collection=getting-started --collection=guides --no-drafts -o /backups
```

By default the archive is written to the `magna-docs-exports` folder of the application's private `local` storage disk. The command prints the full path when it finishes. With `--output` (`-o`), pass a folder to keep the generated filename, or a full file path. If the archive cannot be moved there, the command warns you and leaves it in the default folder.

When it finishes, the command prints the number of collections, pages, translations and media files exported, and the archive size.

## magna:docs:import

```
php artisan magna:docs:import
    {archive : Path to a .zip produced by magna:docs:export}
    {--conflict=update : What to do with slugs that already exist: update, skip or duplicate}
    {--dry-run : Report what would change without writing}
    {--no-media : Do not restore media files}
    {--settings : Also apply the archive's docs branding settings}
```

Examples:

```bash
# See what would happen first
php artisan magna:docs:import /backups/magna-docs-20260115-093000.zip --dry-run

# Then import, leaving existing pages untouched
php artisan magna:docs:import /backups/magna-docs-20260115-093000.zip --conflict=skip
```

| `--conflict` | Same as the admin option |
|---|---|
| `update` (default) | **Update existing** |
| `skip` | **Skip existing** |
| `duplicate` | **Keep both** |

See [Conflict strategies](/docs/docs-import-export#conflict-strategies) for what each one does. Any other value stops the command with an error.

The command prints a table of counts (created, updated, skipped, translations, media), lists any items that needed attention, and ends with a one-line summary. A missing archive file or an archive that cannot be read stops the command with an error and a failing exit code.
