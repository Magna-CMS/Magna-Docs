# Installing Magna Docs

Magna Docs is a plugin for Magna CMS, not a standalone application. You need a running Magna site.

## Install from the admin panel

1. In the admin panel, open the **Plugins** page.
2. Switch to the **Add New Plugin** tab. It lists the official plugin catalog.
3. Find **Magna Docs** and click **Install**. The install runs in the background, with an inline fallback, so you do not need a terminal.
4. When the install finishes, go to the **Installed Plugins** tab and click **Enable** next to Magna Docs.

Enabling the plugin creates its database tables and registers its routes, admin screens and permissions. You do not need to run `php artisan migrate`.

After enabling, a **Magna Docs** group appears in the admin navigation with these entries:

| Entry | What it opens |
|---|---|
| **Collections** → **All Collections** / **New collection** | The collection list and the create form |
| **Pages** → **All Pages** / **Create page** / **Drafts** | The page list, the editor, and the page list filtered to drafts |
| **Import / Export** | The archive export and import screen |
| **Settings** | The Docs Settings page |

The public site is available at `/docs` as soon as you publish your first page.

The **Settings** link next to Magna Docs on the **Installed Plugins** tab also opens the Docs Settings page.

## Permissions

The plugin declares two permissions. Grant them to roles under **Access** → **Roles** in the admin panel, in the role's **Permissions** list.

| Permission | Allows |
|---|---|
| `docs.pages.view` | Seeing the Collections and Pages screens and the dashboard widget |
| `docs.pages.manage` | Creating, editing and deleting pages and collections, and using **Import / Export** |

The **Docs Settings** page is a system settings screen. It requires the core `settings.manage` permission, the same permission as the core settings screens, rather than a docs permission.

Readers of the public site do not need an account or any permission.

## Disabling and uninstalling

You can disable Magna Docs from the **Installed Plugins** tab. Disabling takes the `/docs` site and the admin screens offline but keeps your data, so enabling the plugin again brings everything back.

Purging the plugin from the Plugins page removes the plugin and drops its tables: `docs_page_translations`, `docs_collection_translations`, `docs_pages` and `doc_collections`. Export your docs first (see [Import and export](/docs/docs-import-export)) if you might want the content later.

## Next steps

- Set the docs branding: [Configuration](/docs/docs-configuration).
- Write your first page: [Everyday use](/docs/docs-usage).
