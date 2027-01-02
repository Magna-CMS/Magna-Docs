# Private spaces

A space is a private knowledge base belonging to one tenant of a host
application. It has its own collections and pages, rendered with the same
templates as the public docs, and closed to everyone until the host says
otherwise. This page is the integration guide for host plugins.

Docs has no tenants, sign-in or tokens of its own. The host supplies three
things: spaces, an access policy, and a session the policy can recognise.

## 1. Declare an access policy

Implement `Magna\Docs\Contracts\SpaceAccessPolicy`:

```php
use Illuminate\Http\Request;
use Magna\Docs\Contracts\SpaceAccessPolicy;
use Magna\Docs\Models\DocSpace;

final class TeamSpaceAccess implements SpaceAccessPolicy
{
    public function ownerType(): string
    {
        return 'acme.team';
    }

    public function canView(DocSpace $space, Request $request): bool
    {
        return $request->user()?->teams->contains($space->owner_id) ?? false;
    }

    public function canEdit(DocSpace $space, Request $request): bool
    {
        return $request->user()?->administers($space->owner_id) ?? false;
    }
}
```

Tag it in your plugin's `register()`:

```php
$this->app->tag([TeamSpaceAccess::class], SpaceAccessPolicy::TAG);
```

Rules:

- A policy is asked only about spaces whose `owner_type` equals its
  `ownerType()`. Pick a string namespaced to your plugin.
- No policy for an owner type, or more than one, means the space is closed.
- A user who can open the admin panel also needs the `docs.pages.manage`
  permission (and a docs editor role, when roles are set) to edit. The
  permission alone never opens a space, and super admins have no bypass.
- If your plugin can run without Docs, guard the tag with
  `interface_exists(SpaceAccessPolicy::class)`.

## 2. Create spaces

```php
use Magna\Docs\Spaces\Spaces;

$spaces = app(Spaces::class);

$space = $spaces->create('acme.team', (string) $team->id, $team->name);
$spaces->forOwner('acme.team', (string) $team->id);
$spaces->delete($space); // with every collection and page in it
```

`create()` also takes a slug (the space's URL, unique across the install; a
random one is made when omitted) and a visibility: `SpaceVisibility::Private`
(default) or `Unlisted`. Visibility is a hint your policy may read. Neither
value opens anything by itself.

There is no HTTP endpoint for creating or deleting spaces.

## 3. Reading

| Route | Name | Needs |
|---|---|---|
| `GET /docs/s/{space}` | `docs.space.index` | `canView` |
| `GET /docs/s/{space}/search?q=` | `docs.space.search` | `canView` |
| `GET /docs/s/{space}/{slug}` | `docs.space.show` | `canView` |

`{space}` is the space slug. Only published pages are shown. A space the
policy refuses answers exactly like one that does not exist (404). Responses
carry `Cache-Control: private, no-store` and `X-Robots-Tag: noindex, nofollow`.
The "was this helpful?" widget and sitemap link are left out.

Links inside a space are plain URLs, so the policy has to recognise the reader
on every request. If you hand readers a signed URL, have your own route verify
it, start a session, and redirect into the space.

Space routes are served under `/docs` only, never on a custom docs domain.

## 4. Editing (JSON)

All under `/docs/s/{space}/manage`, all needing `canEdit`:

| Route | Action |
|---|---|
| `GET collections` | list |
| `POST collections` | create |
| `GET collections/{id}` | read |
| `PATCH collections/{id}` | update |
| `DELETE collections/{id}` | delete, with its pages |
| `GET pages?collection_id=` | list, drafts included, without content |
| `POST pages` | create |
| `GET pages/{id}` | read, with Markdown content |
| `PATCH pages/{id}` | update |
| `DELETE pages/{id}` | delete |

Collection fields: `title` (required), `slug`, `description`, `icon` (a
Heroicon name), `color` (`#rrggbb`), `order`.

Page fields: `collection_id` and `title` (required), `parent_id`, `slug`,
`content` (Markdown), `excerpt`, `status` (`draft`, the default, or
`published`), `order`.

Responses are `{"data": …}`; create answers 201, delete 204, validation 422.
A request that may read but not edit gets 403, anything else 404. Slugs are
unique within a space, so two spaces can both have `onboarding`.

These routes use the `web` middleware group: they work with a browser session
and require the CSRF token (`X-CSRF-TOKEN` or `X-XSRF-TOKEN`). Requests are
limited to 120 a minute.

Raw HTML in Markdown is stripped, as on the public docs.

## What keeps spaces private

`DocPage` and `DocCollection` carry a global scope that hides space content, so
public routes, search, sitemaps, the delivery API, Magna SEO, the admin panel,
import/export and your own queries see public docs only. Reaching a space takes
`DocPage::inSpace($space)`. Content cannot be moved between spaces or into the
public docs. Raw `DB::table()` queries bypass all of this; filter on
`space_id` yourself.

Not covered yet: translations, media uploads, and export/import of spaces.

**Downgrading:** a release older than 1.4.0 does not know about `space_id` and
would publish space content. Roll the migration back first
(it deletes all space content), or take a backup and remove the spaces.
