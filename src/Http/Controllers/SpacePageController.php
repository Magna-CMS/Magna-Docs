<?php

declare(strict_types=1);

namespace Magna\Docs\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Magna\Docs\Http\Middleware\AuthorizeSpace;
use Magna\Docs\Models\DocPage;
use Magna\Docs\Models\DocSpace;
use Magna\Docs\Spaces\SpaceRules;

/**
 * JSON management of a space's pages, drafts included.
 *
 * @extends SpaceResourceController<DocPage>
 */
class SpacePageController extends SpaceResourceController
{
    private const FIELDS = ['id', 'collection_id', 'parent_id', 'title', 'slug', 'excerpt', 'status', 'order', 'published_at', 'created_at', 'updated_at'];

    /** The list leaves out content; read one page for its Markdown. */
    public function index(Request $request): JsonResponse
    {
        $request->validate(['collection_id' => ['sometimes', 'integer']]);

        $pages = $this->query(AuthorizeSpace::space($request))
            ->when($request->filled('collection_id'), fn (Builder $query) => $query->where('collection_id', $request->integer('collection_id')))
            ->orderBy('order')
            ->orderBy('id')
            ->get(self::FIELDS);

        return response()->json(['data' => $pages]);
    }

    public function update(Request $request): JsonResponse
    {
        $page = $this->find($request);
        $data = $request->validate(SpaceRules::page(AuthorizeSpace::space($request), $page->id));

        return $this->resource($this->content->updatePage($page, $data));
    }

    public function destroy(Request $request): Response
    {
        $this->find($request)->delete();

        return response()->noContent();
    }

    protected function query(DocSpace $space): Builder
    {
        return DocPage::inSpace($space);
    }

    protected function rules(DocSpace $space): array
    {
        return SpaceRules::page($space);
    }

    protected function create(DocSpace $space, array $data): Model
    {
        return $this->content->createPage($space, $data);
    }

    protected function present(Model $model): array
    {
        return [...$model->only(self::FIELDS), 'content' => $model->content];
    }
}
