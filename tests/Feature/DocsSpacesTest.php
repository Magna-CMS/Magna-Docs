<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Magna\Auth\Role;
use Magna\Docs\Contracts\SpaceAccessPolicy;
use Magna\Docs\Models\DocCollection;
use Magna\Docs\Models\DocPage;
use Magna\Docs\Models\DocSpace;
use Magna\Docs\Seo\DocsSeoSource;
use Magna\Docs\Spaces\CrossSpaceException;
use Magna\Docs\Spaces\Spaces;
use Magna\Docs\Support\DocTree;
use Magna\Testing\PluginTestCase;
use Magna\Users\User;

uses(PluginTestCase::class);

/** Grants what the request's headers ask for, per space slug. */
final class HeaderSpacePolicy implements SpaceAccessPolicy
{
    public function ownerType(): string
    {
        return 'test.team';
    }

    public function canView(DocSpace $space, Request $request): bool
    {
        return $request->header('X-View') === $space->slug || $this->canEdit($space, $request);
    }

    public function canEdit(DocSpace $space, Request $request): bool
    {
        return $request->header('X-Edit') === $space->slug;
    }
}

beforeEach(function (): void {
    $this->enablePlugin('magna-cms/docs');
    app('router')->getRoutes()->refreshNameLookups();

    $guides = DocCollection::create(['title' => 'Guides', 'slug' => 'guides']);
    DocPage::create(['collection_id' => $guides->id, 'title' => 'Public guide', 'slug' => 'public-guide', 'content' => 'findable words', 'status' => 'published']);

    $spaces = app(Spaces::class);
    $this->alpha = $spaces->create('test.team', '1', 'Alpha', 'alpha');
    $this->beta = $spaces->create('test.team', '2', 'Beta', 'beta');
});

/** A published page in a collection of the given space. */
function spacePage(DocSpace $space, string $title, string $slug, array $attributes = []): DocPage
{
    $collection = DocCollection::inSpace($space)->first();

    if ($collection === null) {
        $collection = new DocCollection(['title' => $space->name.' handbook', 'slug' => 'handbook']);
        $collection->forceFill(['space_id' => $space->id])->save();
    }

    $page = new DocPage([
        'collection_id' => $collection->id, 'title' => $title, 'slug' => $slug,
        'content' => 'findable words', 'status' => 'published', ...$attributes,
    ]);
    $page->forceFill(['space_id' => $space->id])->save();

    return $page;
}

function usePolicy(): void
{
    app()->tag([HeaderSpacePolicy::class], SpaceAccessPolicy::TAG);
}

describe('the public docs', function (): void {
    beforeEach(function (): void {
        spacePage($this->alpha, 'Alpha secret', 'alpha-secret');
    });

    it('never serve, search, list or map a space page', function (): void {
        usePolicy();

        $this->get('/docs/public-guide')->assertOk()->assertDontSee('Alpha secret')->assertDontSee('Alpha handbook');
        $this->get('/docs/alpha-secret', ['X-View' => 'alpha'])->assertNotFound();

        expect(collect($this->getJson('/docs/search?q=findable')->json())->pluck('slug')->all())->toBe(['public-guide'])
            ->and($this->get('/docs/sitemap.xml')->getContent())->not->toContain('alpha-secret')
            ->and(DocTree::flatPageSlugs())->toBe(['public-guide'])
            ->and(DocPage::query()->pluck('slug')->all())->toBe(['public-guide'])
            ->and(DocCollection::query()->pluck('slug')->all())->toBe(['guides']);

        $this->postJson('/docs/feedback', ['slug' => 'alpha-secret', 'vote' => 'yes'])->assertStatus(422);
    });

    it('keep them out of the delivery API and Magna SEO', function (): void {
        expect(DocPage::query()->visible()->where('slug', 'alpha-secret')->exists())->toBeFalse();

        if (interface_exists('Magna\Seo\Contracts\SeoSubjectSource')) {
            $id = (string) DocPage::inSpace($this->alpha)->value('id');
            expect(app(DocsSeoSource::class)->resolve($id))->toBeNull();
        }
    });

    it('keep their collection order when a space collection is added', function (): void {
        $later = DocCollection::create(['title' => 'Later', 'slug' => 'later', 'order' => 1]);

        $collection = new DocCollection(['title' => 'First in beta', 'slug' => 'first', 'order' => 0]);
        $collection->forceFill(['space_id' => $this->beta->id])->save();

        expect(DocCollection::query()->orderBy('order')->pluck('slug', 'order')->all())->toBe([0 => 'guides', 1 => 'later'])
            ->and($later->fresh()?->order)->toBe(1);
    });

    it('let a space reuse a public slug', function (): void {
        spacePage($this->alpha, 'Our own guide', 'public-guide');

        $this->get('/docs/public-guide')->assertOk()->assertSee('Public guide')->assertDontSee('Our own guide');
    });
});

it('is closed while no policy is registered', function (): void {
    spacePage($this->alpha, 'Alpha secret', 'alpha-secret');
    $headers = ['X-View' => 'alpha', 'X-Edit' => 'alpha'];

    $this->get('/docs/s/alpha', $headers)->assertNotFound();
    $this->get('/docs/s/alpha/alpha-secret', $headers)->assertNotFound();
    $this->getJson('/docs/s/alpha/search?q=findable', $headers)->assertNotFound();
    $this->getJson('/docs/s/alpha/manage/pages', $headers)->assertNotFound();
    $this->postJson('/docs/s/alpha/manage/collections', ['title' => 'x'], $headers)->assertNotFound();
});

it('is closed when two policies claim the owner type', function (): void {
    usePolicy();
    app()->bind('second.policy', fn () => new HeaderSpacePolicy);
    app()->tag(['second.policy'], SpaceAccessPolicy::TAG);

    $this->get('/docs/s/alpha', ['X-View' => 'alpha'])->assertNotFound();
});

describe('reading a space', function (): void {
    beforeEach(function (): void {
        usePolicy();
        spacePage($this->alpha, 'Alpha secret', 'alpha-secret');
        spacePage($this->alpha, 'Alpha draft', 'alpha-draft', ['status' => 'draft']);
        spacePage($this->beta, 'Beta secret', 'beta-secret');
    });

    it('serves its published pages to a granted request, unindexed and uncached', function (): void {
        $response = $this->get('/docs/s/alpha/alpha-secret', ['X-View' => 'alpha'])
            ->assertOk()
            ->assertSee('Alpha secret')
            ->assertSee('Alpha handbook')
            ->assertSee('noindex, nofollow', false)
            ->assertSee('/docs/s/alpha/search', false)
            ->assertDontSee('Public guide')
            ->assertDontSee('Beta secret')
            ->assertDontSee('Alpha draft')
            ->assertDontSee('id="docsFeedback"', false)
            ->assertDontSee('sitemap.xml', false);

        expect($response->headers->get('Cache-Control'))->toContain('no-store')
            ->and($response->headers->get('X-Robots-Tag'))->toContain('noindex');

        $this->get('/docs/s/alpha', ['X-View' => 'alpha'])->assertOk()->assertSee('Alpha secret');
        $this->get('/docs/s/alpha/alpha-draft', ['X-View' => 'alpha'])->assertNotFound();
    });

    it('answers a denied space exactly like a missing one', function (): void {
        $denied = $this->getJson('/docs/s/beta/search?q=findable', ['X-View' => 'alpha'])->assertNotFound();
        $missing = $this->getJson('/docs/s/nope/search?q=findable', ['X-View' => 'alpha'])->assertNotFound();

        expect($denied->json('message'))->toBe($missing->json('message'));
        $this->get('/docs/s/beta/beta-secret', ['X-View' => 'alpha'])->assertNotFound();
    });

    it('never crosses from one space into another', function (): void {
        $this->get('/docs/s/alpha/beta-secret', ['X-View' => 'alpha'])->assertNotFound();

        expect(collect($this->getJson('/docs/s/alpha/search?q=findable', ['X-View' => 'alpha'])->json())->pluck('url')->all())
            ->toBe([route('docs.space.show', ['space' => 'alpha', 'slug' => 'alpha-secret'])]);
    });

    it('shows an empty space', function (): void {
        app(Spaces::class)->create('test.team', '3', 'Gamma', 'gamma');

        $this->get('/docs/s/gamma', ['X-View' => 'gamma'])->assertOk();
    });

    it('builds a breadcrumb from the space parents', function (): void {
        $parent = DocPage::inSpace($this->alpha)->where('slug', 'alpha-secret')->firstOrFail();
        $child = spacePage($this->alpha, 'Child', 'child', ['parent_id' => $parent->id]);

        expect(array_column($child->breadcrumb(), 'slug'))->toBe(['alpha-secret', 'child']);
    });
});

describe('managing a space', function (): void {
    beforeEach(fn () => usePolicy());

    it('creates, reads, updates and deletes collections and pages', function (): void {
        $edit = ['X-Edit' => 'alpha'];

        $collection = $this->postJson('/docs/s/alpha/manage/collections', ['title' => 'Handbook'], $edit)
            ->assertCreated()->assertJsonPath('data.slug', 'handbook')->json('data.id');

        $page = $this->postJson('/docs/s/alpha/manage/pages', ['collection_id' => $collection, 'title' => 'Filing GSTR 3B', 'content' => '# Steps <script>alert(1)</script>'], $edit)
            ->assertCreated()->assertJsonPath('data.status', 'draft')->json('data.id');

        $this->patchJson("/docs/s/alpha/manage/pages/{$page}", ['status' => 'published'], $edit)
            ->assertOk()->assertJsonPath('data.title', 'Filing GSTR 3B');
        $this->getJson("/docs/s/alpha/manage/pages/{$page}", $edit)->assertOk()->assertJsonPath('data.content', '# Steps <script>alert(1)</script>');
        $this->getJson('/docs/s/alpha/manage/pages', $edit)->assertOk()->assertJsonCount(1, 'data');
        $this->get('/docs/s/alpha/filing-gstr-3b', $edit)->assertOk()->assertDontSee('<script>alert(1)</script>', false);

        $this->patchJson("/docs/s/alpha/manage/collections/{$collection}", ['title' => 'SOPs'], $edit)->assertOk();
        $this->getJson('/docs/s/alpha/manage/collections', $edit)->assertOk()->assertJsonPath('data.0.title', 'SOPs');
        $this->deleteJson("/docs/s/alpha/manage/collections/{$collection}", [], $edit)->assertNoContent();

        expect(DocPage::inSpace($this->alpha)->count())->toBe(0)
            ->and(DocPage::query()->count())->toBe(1);
    });

    it('tells a reader 403 and a stranger 404', function (): void {
        $this->getJson('/docs/s/alpha/manage/pages', ['X-View' => 'alpha'])->assertForbidden();
        $this->getJson('/docs/s/alpha/manage/pages', ['X-View' => 'beta'])->assertNotFound();
        $this->getJson('/docs/s/alpha/manage/pages')->assertNotFound();
    });

    it('cannot reach or reference another space or the public site', function (): void {
        $theirs = spacePage($this->beta, 'Beta secret', 'beta-secret');
        $public = DocPage::query()->firstOrFail();
        $mine = spacePage($this->alpha, 'Mine', 'mine');
        $edit = ['X-Edit' => 'alpha'];

        foreach ([$theirs, $public] as $other) {
            $this->getJson("/docs/s/alpha/manage/pages/{$other->id}", $edit)->assertNotFound();
            $this->patchJson("/docs/s/alpha/manage/pages/{$other->id}", ['title' => 'x'], $edit)->assertNotFound();
            $this->deleteJson("/docs/s/alpha/manage/pages/{$other->id}", [], $edit)->assertNotFound();
            $this->getJson("/docs/s/alpha/manage/collections/{$other->collection_id}", $edit)->assertNotFound();

            $this->patchJson("/docs/s/alpha/manage/pages/{$mine->id}", ['collection_id' => $other->collection_id], $edit)
                ->assertJsonValidationErrorFor('collection_id');
            $this->patchJson("/docs/s/alpha/manage/pages/{$mine->id}", ['parent_id' => $other->id], $edit)
                ->assertJsonValidationErrorFor('parent_id');
        }

        // A slug taken elsewhere is free here, so nothing is revealed.
        $this->patchJson("/docs/s/alpha/manage/pages/{$mine->id}", ['slug' => 'beta-secret'], $edit)->assertOk();

        expect(DocPage::inSpace($this->beta)->count())->toBe(1);
    });

    it('needs the docs permission from an admin panel user, and that alone opens nothing', function (): void {
        $role = Role::factory()->create(['handle' => 'panel-reader']);
        $role->permissions()->create(['permission' => 'panel.access']);
        $user = User::factory()->create(['status' => 'active']);
        $user->assignRole($role);

        $this->actingAs($user)->getJson('/docs/s/alpha/manage/pages', ['X-Edit' => 'alpha'])->assertForbidden();

        $role->permissions()->create(['permission' => 'docs.pages.manage']);
        $user = $user->fresh();

        $this->actingAs($user)->getJson('/docs/s/alpha/manage/pages', ['X-Edit' => 'alpha'])->assertOk();
        $this->actingAs($user)->getJson('/docs/s/alpha/manage/pages')->assertNotFound();
    });
});

it('refuses to move content across a space boundary in code', function (): void {
    $page = spacePage($this->alpha, 'Mine', 'mine');
    $public = DocCollection::query()->firstOrFail();

    expect(fn () => $page->update(['collection_id' => $public->id]))->toThrow(CrossSpaceException::class)
        ->and(fn () => $page->forceFill(['space_id' => null])->save())->toThrow(CrossSpaceException::class);
});

it('deletes a space with everything in it', function (): void {
    spacePage($this->alpha, 'Mine', 'mine');

    app(Spaces::class)->delete($this->alpha);

    expect(DocSpace::query()->pluck('slug')->all())->toBe(['beta'])
        ->and(DB::table('docs_pages')->count())->toBe(1)
        ->and(DB::table('doc_collections')->count())->toBe(1);
});
