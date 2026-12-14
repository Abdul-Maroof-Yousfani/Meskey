<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HtmlResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the browser's own header and footer (date, title, URL) off every printed page
 * by adding a small snippet to the <head> of each full HTML page.
 */
class HidePrintHeaderFooter
{
    // Only a real page start: AJAX fragments can hold "<head>" inside their JavaScript
    private const HEAD = '/\A(?:\xEF\xBB\xBF)?\s*(?:<!--.*?-->\s*)*(?:<!doctype[^>]*>\s*)?(?:<!--.*?-->\s*)*<html\b[^>]*>\s*(?:<!--.*?-->\s*)*<head\b[^>]*>/is';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (!$response instanceof HtmlResponse
            || !str_contains((string) $response->headers->get('Content-Type', 'text/html'), 'text/html')
            || !preg_match(self::HEAD, (string) $response->getContent(), $match)) {
            return $response;
        }

        $original = $response->original;
        $response->setContent(substr_replace(
            $response->getContent(),
            view('management.partials.hide-print-header-footer')->render(),
            strlen($match[0]),
            0
        ));
        $response->original = $original;

        return $response;
    }
}
