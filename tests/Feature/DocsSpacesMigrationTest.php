<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

/*
 * On a database file of its own, through the real migrator: the spaces
 * migration must run outside a transaction, as it does on an install.
 */
it('leaves existing rows untouched, and rolls back without publishing space content', function (): void {
    $file = tempnam(sys_get_temp_dir(), 'docs-spaces');
    config(['database.connections.docs_migration' => [...config('database.connections.sqlite'), 'database' => $file]]);
    $previous = DB::getDefaultConnection();
    DB::setDefaultConnection('docs_migration');

    $directory = dirname(__DIR__, 2).'/database/migrations';
    $spaces = $directory.'/2027_01_02_000000_add_spaces_to_docs.php';
    $migrate = function (string $path, string $command = 'migrate'): void {
        expect(Artisan::call($command, ['--database' => 'docs_migration', '--path' => $path, '--realpath' => true, '--force' => true]))->toBe(0);
    };

    try {
        foreach (glob($directory.'/*.php') ?: [] as $migration) {
            if ($migration !== $spaces) {
                $migrate($migration);
            }
        }

        DB::table('doc_collections')->insert(['id' => 1, 'title' => 'Guides', 'slug' => 'guides', 'order' => 0]);
        DB::table('docs_pages')->insert(['id' => 1, 'collection_id' => 1, 'title' => 'Parent', 'slug' => 'parent']);
        DB::table('docs_pages')->insert(['id' => 2, 'collection_id' => 1, 'parent_id' => 1, 'title' => 'Child', 'slug' => 'child']);
        DB::table('docs_page_translations')->insert(['doc_page_id' => 1, 'locale' => 'ml', 'title' => 't', 'content' => 'c']);
        $snapshot = fn (): array => [
            DB::table('doc_collections')->orderBy('id')->get(['id', 'title', 'slug', 'order'])->toJson(),
            DB::table('docs_pages')->orderBy('id')->get(['id', 'collection_id', 'parent_id', 'title', 'slug'])->toJson(),
            DB::table('docs_page_translations')->count(),
        ];
        $before = $snapshot();

        $migrate($spaces);

        expect($snapshot())->toBe($before)
            ->and(DB::table('docs_pages')->whereNotNull('space_id')->count())->toBe(0)
            ->and(DB::table('doc_collections')->value('space_id'))->toBeNull();

        // Re-running a finished migration changes nothing.
        (require $spaces)->up();

        DB::table('docs_spaces')->insert(['id' => 7, 'slug' => 'a', 'name' => 'A', 'owner_type' => 't', 'owner_id' => '1']);
        DB::table('docs_pages')->insert(['id' => 3, 'space_id' => 7, 'space_scope' => 7, 'title' => 'Private', 'slug' => 'parent']);

        $migrate($spaces, 'migrate:rollback');

        expect($snapshot())->toBe($before)
            ->and(Schema::hasTable('docs_spaces'))->toBeFalse()
            ->and(Schema::hasColumn('docs_pages', 'space_id'))->toBeFalse()
            ->and(Schema::hasIndex('docs_pages', 'docs_pages_slug_unique'))->toBeTrue();

        $migrate($spaces);

        expect($snapshot())->toBe($before);
    } finally {
        DB::setDefaultConnection($previous);
        DB::purge('docs_migration');
        @unlink($file);
    }
});
