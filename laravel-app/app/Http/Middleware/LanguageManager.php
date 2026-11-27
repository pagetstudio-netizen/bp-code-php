<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

class LanguageManager
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        App::setLocale('fr');

        $response = $next($request);

        if (
            !$request->is('admin*')
            && !$response->isRedirection()
            && str_contains(strtolower((string) $response->headers->get('Content-Type')), 'text/html')
        ) {
            $content = $response->getContent();

            if (is_string($content) && stripos($content, '</body>') !== false) {
                $content = preg_replace_callback('/<html\b([^>]*)>/i', function ($matches) {
                    $attributes = preg_replace(
                        '/\s+lang\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i',
                        '',
                        $matches[1]
                    );

                    return '<html' . $attributes . ' lang="fr">';
                }, $content, 1);

                if (stripos($content, 'french-site.js') === false) {
                    $content = str_ireplace(
                        '</body>',
                        '<script defer src="/public/site/js/french-site.js"></script></body>',
                        $content
                    );
                }

                $response->setContent($content);
                $response->headers->remove('Content-Length');
            }
        }

        return $response;
    }
}
