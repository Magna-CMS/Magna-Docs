# Configuring Magna Docs

Magna Docs works with no configuration. The **Docs Settings** page lets you give the docs site its own branding. These settings only affect the `/docs` site, not the rest of your Magna site.

Open it from **Magna Docs** → **Settings** in the admin navigation, or from the **Settings** link next to Magna Docs on the Plugins page. You need the core `settings.manage` permission. Click **Save settings** at the top of the page to apply your changes.

## Domain

| Field | Description |
|---|---|
| **Custom domain** | Stores a domain such as `docs.yoursite.com`. |

> **Note:** The public docs routes do not use this value yet. The docs are always served at `/docs` on your Magna site, so serving them from a separate domain is not supported out of the box. The value is never included in an export archive.

## Branding

| Field | Description | When empty |
|---|---|---|
| **Docs site name** | Shown in the docs header, the browser tab and the `og:site_name` tag. Up to 100 characters. | Your application's name is used. |
| **Logo** | Shown in the docs header. You can upload and crop an image, or click **Browse media library** to pick an existing one. | The default logo is shown. |
| **Favicon** | The browser-tab icon for docs pages. 32 × 32 or 64 × 64 px ICO, PNG or SVG is recommended. Upload one or click **Browse media library**. | The site's default favicon is used. |
| **Share image** | The image shown when a docs link is shared on social media or in a chat app (`og:image` and `twitter:image`). PNG, JPG or WebP; 1200 × 630 is recommended. | Pages without a featured image share as a plain summary card. |

A page's own featured image takes precedence over the share image, as long as **Show featured image on the page** is on for that page.

To remove an image, use the **Remove current logo**, **Remove current favicon** or **Remove current share image** link under it. Removal takes effect immediately.

Uploaded branding images are added to the Magna media library.

## Footer

| Field | Description |
|---|---|
| **Copyright text** | Shown on the left of the docs footer. Up to 200 characters. Leave it empty to hide it. |
| **Show the "Made with Magna Docs" credit** | Shows a link to the Magna Docs project on the right of the footer. On by default. Turn it off to keep the footer to your own text. |

## Permissions

| Field | Description |
|---|---|
| **Who can create / edit pages** | A list of roles, saved with the docs settings. |

> **Note:** Access to the docs admin screens is decided by the `docs.pages.view` and `docs.pages.manage` permissions that you grant under **Access** → **Roles** (see [Installation](/docs/docs-installation#permissions)). Use those permissions to control who can edit documentation. The role list on this page is never included in an export archive.

## Interface language

The labels on the public docs site (search box, table of contents heading, "last updated", and so on) follow the reader's chosen docs language. They ship translated into Hindi, Bengali, Gujarati, Kannada, Malayalam, Marathi, Tamil and Telugu. Any other language shows the English labels. See [Translations](/docs/docs-translations).
