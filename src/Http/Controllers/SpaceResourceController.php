<?php

declare(strict_types=1);

namespace Magna\Docs\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Magna\Docs\Http\Middleware\AuthorizeSpace;
use Magna\Docs\Models\DocSpace;
use Magna\Docs\Spaces\SpaceContent;

/**
 * Reading and creating one kind of space record. Every route runs
 * AuthorizeSpace:edit first, and every lookup is limited to that space.
 *
 * @template TModel of Model
 */
abstract class SpaceResourceController
{
    public function __construct(protected readonly SpaceContent $content) {}

    public function show(Request $request): JsonResponse
    {
        return $this->resource($this->find($request));
    }

    public function store(Request $request): JsonResponse
    {
        $space = AuthorizeSpace::space($request);

        return $this->resource($this->create($space, $request->validate($this->rules($space))), 201);
    }

    /** @return Builder<TModel> */
    abstract protected function query(DocSpace $space): Builder;

    /** @return array<string, list<mixed>> */
    abstract protected function rules(DocSpace $space): array;

    /**
     * @param  array<string, mixed>  $data
     * @return TModel
     */
    abstract protected function create(DocSpace $space, array $data): Model;

    /**
     * @param  TModel  $model
     * @return array<string, mixed>
     */
    abstract protected function present(Model $model): array;

    /** @return TModel */
    protected function find(Request $request): Model
    {
        // The route's last parameter is the record id; {space} comes before it.
        $parameters = array_values($request->route()?->parameters() ?? []);
        $model = $this->query(AuthorizeSpace::space($request))->whereKey((int) end($parameters))->first();

        abort_if($model === null, 404);

        return $model;
    }

    /** @param  TModel  $model */
    protected function resource(Model $model, int $status = 200): JsonResponse
    {
        return response()->json(['data' => $this->present($model->refresh())], $status);
    }
}
