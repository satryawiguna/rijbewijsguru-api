<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * The supported locales.
     *
     * @var array<string>
     */
    protected array $supportedLocales = ['en', 'nl'];

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->detectLocale($request);

        if ($locale && $this->isLocaleSupported($locale)) {
            app()->setLocale($locale);
        }

        return $next($request);
    }

    /**
     * Detect the locale from the request.
     */
    protected function detectLocale(Request $request): ?string
    {
        // First priority: authenticated user's profile locale
        if ($request->user() && $request->user()->profile && $request->user()->profile->locale) {
            return $request->user()->profile->locale;
        }

        // Second priority: locale parameter in the request
        if ($request->has('locale') && $request->input('locale')) {
            return $this->parseLocale($request->input('locale'));
        }

        // Third priority: Accept-Language header
        if ($request->hasHeader('Accept-Language')) {
            return $this->parseLocale($request->header('Accept-Language'));
        }

        return null;
    }

    /**
     * Parse the locale string to extract the language code.
     */
    protected function parseLocale(?string $locale): ?string
    {
        if (!$locale) {
            return null;
        }

        // Handle locales like "en-US", "nl-NL", "en_US", or just "en"
        $locale = strtolower(trim($locale));
        
        // Extract the primary language from formats like "en-US;q=0.9,nl;q=0.8"
        if (str_contains($locale, ',')) {
            $locale = explode(',', $locale)[0];
        }
        
        // Remove quality values like ";q=0.9"
        if (str_contains($locale, ';')) {
            $locale = explode(';', $locale)[0];
        }
        
        // Extract the language code (first 2 characters)
        return substr($locale, 0, 2);
    }

    /**
     * Check if the locale is supported.
     */
    protected function isLocaleSupported(string $locale): bool
    {
        return in_array($locale, $this->supportedLocales, true);
    }
}
