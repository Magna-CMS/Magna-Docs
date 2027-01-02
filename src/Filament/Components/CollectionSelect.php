<?php

declare(strict_types=1);

namespace Magna\Docs\Filament\Components;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Illuminate\Support\Str;
use Magna\Docs\Models\DocCollection;
use Magna\Docs\Support\PublicSlugRule;

/** The page editor's collection picker, with "create a new one" in place. */
final class CollectionSelect
{
    public static function make(): Select
    {
        return Select::make('collection_id')
            ->label('Collection')
            ->options(fn (): array => DocCollection::query()->orderBy('title')->pluck('title', 'id')->all())
            ->searchable()
            ->createOptionForm([
                TextInput::make('title')
                    ->required()
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (?string $state, callable $set) => $set('slug', Str::slug($state ?? ''))),
                TextInput::make('slug')
                    ->required()
                    ->unique('doc_collections', 'slug', modifyRuleUsing: PublicSlugRule::scope()),
                Textarea::make('description')->rows(2),
                Toggle::make('is_public')->default(true)->label('Publicly visible'),
            ])
            ->createOptionUsing(fn (array $data): int => DocCollection::create($data)->id)
            ->placeholder('— uncategorised —');
    }
}
