<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class SecurityHeaders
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
        $response = $next($request);

        if ($response instanceof SymfonyResponse) {
            $this->addSecurityHeaders($response);
        }

        return $response;
    }

    /**
     * Add security headers to the response
     */
    protected function addSecurityHeaders(SymfonyResponse $response): void
    {
        $config = config('security.headers');

        // HTTP Strict Transport Security (HSTS)
        if ($config['hsts']['enabled']) {
            $hstsValue = 'max-age=' . $config['hsts']['max_age'];
            
            if ($config['hsts']['include_subdomains']) {
                $hstsValue .= '; includeSubDomains';
            }
            
            if ($config['hsts']['preload']) {
                $hstsValue .= '; preload';
            }
            
            $response->headers->set('Strict-Transport-Security', $hstsValue);
        }

        // Content Security Policy (CSP)
        if ($config['csp']['enabled']) {
            $cspDirectives = $this->buildCSPDirectives($config['csp']);
            $response->headers->set('Content-Security-Policy', $cspDirectives);
        }

        // X-Frame-Options
        $response->headers->set('X-Frame-Options', $config['x_frame_options']);

        // X-Content-Type-Options
        $response->headers->set('X-Content-Type-Options', $config['x_content_type_options']);

        // X-XSS-Protection
        $response->headers->set('X-XSS-Protection', $config['x_xss_protection']);

        // Referrer Policy
        $response->headers->set('Referrer-Policy', $config['referrer_policy']);

        // Permissions Policy
        $response->headers->set('Permissions-Policy', $config['permissions_policy']);

        // Additional security headers
        $response->headers->set('X-Download-Options', 'noopen');
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none');
        $response->headers->set('X-DNS-Prefetch-Control', 'off');

        // Remove server information
        $response->headers->remove('Server');
        $response->headers->remove('X-Powered-By');

        // Cache control for sensitive pages
        if ($this->isSensitivePage($request)) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');
        }
    }

    /**
     * Build CSP directives string
     */
    protected function buildCSPDirectives(array $cspConfig): string
    {
        $directives = [];

        // Default source
        if (!empty($cspConfig['default_src'])) {
            $directives[] = "default-src " . implode(' ', $cspConfig['default_src']);
        }

        // Script source
        if (!empty($cspConfig['script_src'])) {
            $directives[] = "script-src " . implode(' ', $cspConfig['script_src']);
        }

        // Style source
        if (!empty($cspConfig['style_src'])) {
            $directives[] = "style-src " . implode(' ', $cspConfig['style_src']);
        }

        // Image source
        if (!empty($cspConfig['img_src'])) {
            $directives[] = "img-src " . implode(' ', $cspConfig['img_src']);
        }

        // Font source
        if (!empty($cspConfig['font_src'])) {
            $directives[] = "font-src " . implode(' ', $cspConfig['font_src']);
        }

        // Connect source
        if (!empty($cspConfig['connect_src'])) {
            $directives[] = "connect-src " . implode(' ', $cspConfig['connect_src']);
        }

        // Frame source
        if (!empty($cspConfig['frame_src'])) {
            $directives[] = "frame-src " . implode(' ', $cspConfig['frame_src']);
        }

        // Object source
        if (!empty($cspConfig['object_src'])) {
            $directives[] = "object-src " . implode(' ', $cspConfig['object_src']);
        }

        // Base URI
        if (!empty($cspConfig['base_uri'])) {
            $directives[] = "base-uri " . implode(' ', $cspConfig['base_uri']);
        }

        // Form action
        if (!empty($cspConfig['form_action'])) {
            $directives[] = "form-action " . implode(' ', $cspConfig['form_action']);
        }

        // Add nonce support for inline scripts/styles
        $nonce = base64_encode(random_bytes(16));
        $directives[] = "script-src 'nonce-{$nonce}'";
        $directives[] = "style-src 'nonce-{$nonce}'";

        // Add report-uri for CSP violations
        $directives[] = "report-uri " . route('csp.report');

        return implode('; ', $directives);
    }

    /**
     * Check if the current page is sensitive
     */
    protected function isSensitivePage(Request $request): bool
    {
        $sensitivePaths = [
            '/admin',
            '/dashboard',
            '/profile',
            '/settings',
            '/api/',
        ];

        $path = $request->path();

        foreach ($sensitivePaths as $sensitivePath) {
            if (str_starts_with($path, trim($sensitivePath, '/'))) {
                return true;
            }
        }

        return false;
    }
}