<?php

declare(strict_types=1);

use Magna\Docs\Models\DocPage;
use Magna\Docs\Support\SearchTerms;
use Magna\Testing\PluginTestCase;

uses(PluginTestCase::class);

beforeEach(function (): void {
    $this->enablePlugin('magna-cms/docs');
    app('router')->getRoutes()->refreshNameLookups();
});

function searchPage(string $title, string $slug, string $content = 'body', ?string $excerpt = null, string $status = 'published'): DocPage
{
    static $order = 0;

    return DocPage::create([
        'title' => $title,
        'slug' => $slug,
        'excerpt' => $excerpt,
        'content' => $content,
        'status' => $status,
        'order' => $order++,
    ]);
}

/** @return list<string> */
function searchSlugs(object $test, string $query): array
{
    return collect($test->getJson('/docs/search?'.http_build_query(['q' => $query]))->assertOk()->json())
        ->pluck('slug')
        ->all();
}

it('ignores letter case in the query and in the page', function (): void {
    searchPage('Install Lekha on Android', 'install-android');

    expect(searchSlugs($this, 'android'))->toBe(['install-android'])
        ->and(searchSlugs($this, 'ANDROID'))->toBe(['install-android'])
        ->and(searchSlugs($this, 'Android'))->toBe(['install-android']);
});

it('finds the right guide for a full question', function (): void {
    searchPage('Install Lekha on Android', 'install-android');
    searchPage('Reset your password', 'reset-password');

    expect(searchSlugs($this, 'how to install lekha on android?'))->toBe(['install-android']);
});

it('ranks title matches above excerpt matches above content matches', function (): void {
    searchPage('Content hit', 'content-hit', content: 'all about invoices here');
    searchPage('Excerpt hit', 'excerpt-hit', excerpt: 'covers invoices');
    searchPage('Invoices', 'title-hit');

    expect(searchSlugs($this, 'invoices'))->toBe(['title-hit', 'excerpt-hit', 'content-hit']);
});

it('ranks the page matching more of the words first', function (): void {
    searchPage('Billing overview', 'billing');
    searchPage('Billing invoices', 'billing-invoices');

    expect(searchSlugs($this, 'billing invoices')[0])->toBe('billing-invoices');
});

it('treats percent and underscore as plain characters', function (): void {
    searchPage('Discount of 50% off', 'percent');
    searchPage('Discount of 500 off', 'plain-number');
    searchPage('Use the my_field setting', 'underscore');
    searchPage('Use the myxfield setting', 'no-underscore');

    expect(searchSlugs($this, '50%'))->toBe(['percent'])
        ->and(searchSlugs($this, 'my_field'))->toBe(['underscore'])
        ->and(searchSlugs($this, '%%'))->toBe([]);
});

it('searches only published pages, at most eight, in the usual shape', function (): void {
    searchPage('Draft widget', 'draft', status: 'draft');

    foreach (range(1, 10) as $number) {
        searchPage("Widget {$number}", "widget-{$number}");
    }

    $results = $this->getJson('/docs/search?q=widget')->assertOk()->json();

    expect($results)->toHaveCount(8)
        ->and(array_keys($results[0]))->toBe(['title', 'slug', 'excerpt', 'url'])
        ->and(collect($results)->pluck('slug'))->not->toContain('draft');
});

it('still answers a single word and a too-short query', function (): void {
    searchPage('Android', 'android');

    expect(searchSlugs($this, 'android'))->toBe(['android'])
        ->and($this->getJson('/docs/search?q=a')->assertOk()->json())->toBe([])
        ->and($this->getJson('/docs/search?q=')->assertOk()->json())->toBe([]);
});

it('searches the reader language and ranks its titles first', function (): void {
    $english = searchPage('Installation', 'installation', content: 'steps');
    $english->translations()->create(['locale' => 'ml', 'title' => 'ഇൻസ്റ്റാളേഷൻ ഗൈഡ്', 'content' => 'ഇൻസ്റ്റാൾ ചെയ്യുക']);
    $other = searchPage('Setup', 'setup', content: 'steps');
    $other->translations()->create(['locale' => 'ml', 'title' => 'സജ്ജീകരണം', 'content' => 'ഗൈഡ് വായിക്കുക']);

    $results = collect($this->getJson('/docs/search?'.http_build_query(['q' => 'ഗൈഡ്', 'lang' => 'ml']))->assertOk()->json());

    expect($results->pluck('slug')->all())->toBe(['installation', 'setup'])
        ->and($results->first()['title'])->toBe('ഇൻസ്റ്റാളേഷൻ ഗൈഡ്')
        ->and(searchSlugs($this, 'ഗൈഡ്'))->toBe([]);
});

it('splits a question into words without the filler', function (): void {
    expect(SearchTerms::from('How do I install Lekha on Android?')->words())->toBe(['install', 'lekha', 'android'])
        ->and(SearchTerms::from('how to')->words())->toBe(['how', 'to'])
        ->and(SearchTerms::pattern('50%_!'))->toBe('%50!%!_!!%');
});
