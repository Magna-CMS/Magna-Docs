<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Private, tenanted "spaces". Additive for the public docs: every existing
 * collection and page keeps space_id NULL, which means "public site docs".
 *
 * Slugs become unique per space instead of per install, through space_scope
 * (the space id, 0 for the public docs). A unique index over the nullable
 * space_id would not do: NULLs never collide, on MySQL or Postgres, so the
 * public docs would lose their uniqueness.
 *
 * Every step checks the schema first, so a half-run migration can be re-run.
 * Runs outside a transaction because SQLite rebuilds a table to add a foreign
 * key, and can only switch foreign keys off outside one.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    /** @var array<string, string> table => index name prefix */
    private const TABLES = ['doc_collections' => 'docs_coll', 'docs_pages' => 'docs_page'];

    public function up(): void
    {
        if (! Schema::hasTable('docs_spaces')) {
            Schema::create('docs_spaces', function (Blueprint $table): void {
                $table->id();
                $table->string('slug', 100)->unique('docs_spaces_slug_uq');
                $table->string('name');
                $table->string('owner_type', 100);
                $table->string('owner_id', 100);
                $table->string('visibility', 20)->default('private');
                $table->dateTime('created_at')->nullable();
                $table->dateTime('updated_at')->nullable();

                $table->index(['owner_type', 'owner_id'], 'docs_spaces_owner_idx');
            });
        }

        foreach (self::TABLES as $name => $prefix) {
            $this->addSpaceColumns($name, $prefix);
        }
    }

    /**
     * Space content is deleted, not kept: without space_id it would read as
     * public docs, which would publish every tenant's private pages.
     */
    public function down(): void
    {
        foreach (['docs_pages', 'doc_collections'] as $name) {
            if (Schema::hasColumn($name, 'space_id')) {
                DB::table($name)->whereNotNull('space_id')->delete();
            }
        }

        foreach (self::TABLES as $name => $prefix) {
            $this->dropSpaceColumns($name, $prefix);
        }

        Schema::dropIfExists('docs_spaces');
    }

    private function addSpaceColumns(string $name, string $prefix): void
    {
        if (! Schema::hasColumn($name, 'space_id')) {
            Schema::table($name, function (Blueprint $table): void {
                $table->unsignedBigInteger('space_id')->nullable();
            });
        }

        if (! Schema::hasColumn($name, 'space_scope')) {
            Schema::table($name, function (Blueprint $table): void {
                $table->unsignedBigInteger('space_scope')->default(0);
            });
        }

        if (! Schema::hasIndex($name, $prefix.'_space_idx')) {
            Schema::table($name, fn (Blueprint $table) => $table->index('space_id', $prefix.'_space_idx'));
        }

        if (! $this->hasSpaceForeignKey($name)) {
            Schema::table($name, function (Blueprint $table) use ($prefix): void {
                $table->foreign('space_id', $prefix.'_space_fk')->references('id')->on('docs_spaces')->cascadeOnDelete();
            });
        }

        if (! Schema::hasIndex($name, $prefix.'_scope_slug_uq')) {
            Schema::table($name, fn (Blueprint $table) => $table->unique(['space_scope', 'slug'], $prefix.'_scope_slug_uq'));
        }

        if (Schema::hasIndex($name, $name.'_slug_unique')) {
            Schema::table($name, fn (Blueprint $table) => $table->dropUnique($name.'_slug_unique'));
        }
    }

    private function dropSpaceColumns(string $name, string $prefix): void
    {
        if (! Schema::hasIndex($name, $name.'_slug_unique')) {
            Schema::table($name, fn (Blueprint $table) => $table->unique('slug', $name.'_slug_unique'));
        }

        if (Schema::hasIndex($name, $prefix.'_scope_slug_uq')) {
            Schema::table($name, fn (Blueprint $table) => $table->dropUnique($prefix.'_scope_slug_uq'));
        }

        if ($this->hasSpaceForeignKey($name)) {
            // By column, not name: SQLite has no named foreign keys to drop.
            Schema::table($name, fn (Blueprint $table) => $table->dropForeign(
                DB::getDriverName() === 'sqlite' ? ['space_id'] : $prefix.'_space_fk',
            ));
        }

        if (Schema::hasIndex($name, $prefix.'_space_idx')) {
            Schema::table($name, fn (Blueprint $table) => $table->dropIndex($prefix.'_space_idx'));
        }

        foreach (['space_id', 'space_scope'] as $column) {
            if (Schema::hasColumn($name, $column)) {
                Schema::table($name, fn (Blueprint $table) => $table->dropColumn($column));
            }
        }
    }

    private function hasSpaceForeignKey(string $name): bool
    {
        foreach (Schema::getForeignKeys($name) as $key) {
            if ($key['columns'] === ['space_id']) {
                return true;
            }
        }

        return false;
    }
};
