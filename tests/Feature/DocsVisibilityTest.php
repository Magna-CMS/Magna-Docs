<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Magna\Auth\Role;
use Magna\Docs\Filament\Resources\DocPageResource;
use Magna\Docs\Http\Controllers\DeliveryController;
use Magna\Docs\Models\DocCollection;
use Magna\Docs\Models\DocPage;
use Magna\Docs\Settings\DocsSettings;
use Magna\Testing\PluginTestCase;
use Magna\Users\User;

uses(PluginTestCase::class);

beforeEach(function (): void {
    $this->enablePlugin('magna-cms/docs');
    app('router')->getRoutes()->refreshNameLookups();

    $public = DocCollection::create(['title' => 'Guides', 'slug' => 'guides', 'is_public' => true]);
    $hidden = DocCollection::create(['title' => 'Internal', 'slug' => 'internal', 'is_public' => false]);

    DocPage::create(['collection_id' => $public->id, 'title' => 'Open guide', 'slug' => 'open-guide', 'content' => 'findable words', 'status' => 'published', 'order' => 0]);
    DocPage::create(['collection_id' => $hidden->id, 'title' => 'Secret runbook', 'slug' => 'secret-runbook', 'content' => 'findable words', 'status' => 'published', 'order' => 1]);
    DocPage::create(['title' => 'Loose page', 'slug' => 'loose-page', 'content' => 'findable words', 'status' => 'published', 'order' => 2]);
});

it('serves a page of a public or uncategorised collection', function (): void {
    $this->get('/docs/open-guide')->assertOk();
    $this->get('/docs/loose-page')->assertOk();
});

it('does not serve a page of a non-public collection', function (): void {
    $this->get('/docs/secret-runbook')->assertNotFound();
});

it('keeps non-public pages out of search and the sitemap', function (): void {
    $slugs = collect($this->getJson('/docs/search?q=findable')->assertOk()->json())->pluck('slug')->all();

    expect($slugs)->toContain('open-guide')->not->toContain('secret-runbook');

    expect((string) $this->get('/docs/sitemap.xml')->assertOk()->getContent())
        ->toContain('/docs/open-guide')
        ->not->toContain('secret-runbook');
});

it('keeps non-public pages out of the delivery API', function (): void {
    $controller = app(DeliveryController::class);

    $listed = collect($controller->index()->getData(true)['data'])->pluck('slug')->all();
    expect($listed)->toContain('open-guide')->not->toContain('secret-runbook');

    expect(fn () => $controller->show('secret-runbook'))
        ->toThrow(ModelNotFoundException::class);
});

it('limits editing to the chosen editor roles', function (): void {
    $editorRole = Role::factory()->create(['handle' => 'docs-editor']);
    $editorRole->grant('docs.pages.manage');
    $otherRole = Role::factory()->create(['handle' => 'other']);
    $otherRole->grant('docs.pages.manage');

    $editor = User::factory()->create();
    $editor->assignRole($editorRole);
    $other = User::factory()->create();
    $other->assignRole($otherRole);

    $this->actingAs($other);
    expect(DocPageResource::canCreate())->toBeTrue();

    $settings = DocsSettings::get();
    $settings->editor_roles = ['docs-editor'];
    $settings->save();

    expect(DocPageResource::canCreate())->toBeFalse();

    $this->actingAs($editor);
    expect(DocPageResource::canCreate())->toBeTrue();
});
