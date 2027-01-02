<?php

declare(strict_types=1);

namespace Magna\Docs\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Magna\Docs\Http\Middleware\AuthorizeSpace;
use Magna\Docs\Models\DocPage;
use Magna\Docs\Models\DocSpace;
use Magna\Docs\Support\DocSearch;
use Magna\Docs\Support\DocsUrls;
use Magna\Docs\Support\DocTree;
use Magna\Docs\Support\PagePresenter;
use Magna\Docs\Support\ReaderLocale;

/** The reader's side of a space. Every route runs AuthorizeSpace first. */
class SpaceDocsController
{
    public function index(Request $request): Response
    {
        $space = AuthorizeSpace::space($request);
        $first = DocTree::flatPages(DocTree::forSpace($space))[0]['slug'] ?? null;

        if ($first !== null) {
            return $this->render($request, $space, $first, isHome: true);
        }

        ReaderLocale::remember($request);
        $locale = ReaderLocale::preferred($request);

        return PagePresenter::respond(view('docs::pages.index', [
            'isSpace' => true,
            'tree' => [],
            'currentSlug' => null,
            'currentLocale' => $locale,
            'preferredLocale' => $locale,
            'title' => $space->name,
            'description' => $space->name,
            'canonical' => DocsUrls::here('index'),
        ]));
    }

    public function show(Request $request): Response
    {
        return $this->render(
            $request,
            AuthorizeSpace::space($request),
            (string) $request->route('slug'),
            isHome: false,
        );
    }

    public function search(Request $request): JsonResponse
    {
        $pages = DocPage::inSpace(AuthorizeSpace::space($request))->where('status', 'published');

        return response()->json(DocSearch::results($pages, $request));
    }

    private function render(Request $request, DocSpace $space, string $slug, bool $isHome): Response
    {
        $page = DocPage::inSpace($space)->where('slug', $slug)->where('status', 'published')->first();

        abort_if($page === null, 404);

        return PagePresenter::render(
            $request,
            $page,
            fn (string $locale): array => DocTree::forSpace($space, $locale),
            $isHome ? DocsUrls::here('index') : DocsUrls::here('show', $page->slug),
            $isHome,
            ['isSpace' => true],
        );
    }
}
