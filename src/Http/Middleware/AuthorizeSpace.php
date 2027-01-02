<?php

declare(strict_types=1);

namespace Magna\Docs\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Magna\Docs\Models\DocSpace;
use Magna\Docs\Spaces\SpaceGate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves {space} and applies the access policy before the controller (and
 * its validation) runs. A space the caller may not read is indistinguishable
 * from one that does not exist: both are the same 404. Only a reader who asks
 * to edit is told 403.
 *
 * The space is handed on as a request attribute, not a bound model, so route
 * model binding cannot answer differently for a missing space.
 */
final class AuthorizeSpace
{
    public const ATTRIBUTE = 'docs.space';

    public function __construct(private readonly SpaceGate $gate) {}

    public function handle(Request $request, Closure $next, string $ability = 'view'): Response
    {
        $space = DocSpace::query()->where('slug', (string) $request->route('space'))->first();

        abort_if($space === null, 404);

        if ($ability === 'edit') {
            if (! $this->gate->canEdit($space, $request)) {
                abort($this->gate->canView($space, $request) ? 403 : 404);
            }
        } else {
            abort_unless($this->gate->canView($space, $request), 404);
        }

        $request->attributes->set(self::ATTRIBUTE, $space);

        /** @var Response $response */
        $response = $next($request);

        // Private content: no shared cache, no index.
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }

    public static function space(Request $request): DocSpace
    {
        $space = $request->attributes->get(self::ATTRIBUTE);

        abort_unless($space instanceof DocSpace, 404);

        return $space;
    }
}
