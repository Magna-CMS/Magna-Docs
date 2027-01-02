<?php

declare(strict_types=1);

namespace Magna\Docs\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Magna\Docs\Http\Middleware\AuthorizeSpace;
use Magna\Docs\Models\DocCollection;
use Magna\Docs\Models\DocSpace;
use Magna\Docs\Spaces\SpaceRules;

/**
 * JSON management of a space's collections.
 *
 * @extends SpaceResourceController<DocCollection>
 */
class SpaceCollectionController extends SpaceResourceController
{
    private const FIELDS = ['id', 'title', 'slug', 'description', 'icon', 'color', 'order', 'created_at', 'updated_at'];

    public function index(Request $request): JsonResponse
    {
        $collections = $this->query(AuthorizeSpace::space($request))->orderBy('order')->orderBy('id')->get(self::FIELDS);

        return response()->json(['data' => $collections]);
    }

    public function update(Request $request): JsonResponse
    {
        $collection = $this->find($request);
        $collection->update($request->validate(SpaceRules::collection(AuthorizeSpace::space($request), $collection->id)));

        return $this->resource($collection);
    }

    public function destroy(Request $request): Response
    {
        $this->content->deleteCollection(AuthorizeSpace::space($request), $this->find($request));

        return response()->noContent();
    }

    protected function query(DocSpace $space): Builder
    {
        return DocCollection::inSpace($space);
    }

    protected function rules(DocSpace $space): array
    {
        return SpaceRules::collection($space);
    }

    protected function create(DocSpace $space, array $data): Model
    {
        return $this->content->createCollection($space, $data);
    }

    protected function present(Model $model): array
    {
        return $model->only(self::FIELDS);
    }
}
