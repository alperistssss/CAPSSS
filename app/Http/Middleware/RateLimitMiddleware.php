<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Cache\RateLimiter;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class RateLimitMiddleware
{
    /**
     * The rate limiter instance.
     *
     * @var \Illuminate\Cache\RateLimiter
     */
    protected $limiter;

    /**
     * Create a new middleware instance.
     *
     * @param  \Illuminate\Cache\RateLimiter  $limiter
     * @return void
     */
    public function __construct(RateLimiter $limiter)
    {
        $this->limiter = $limiter;
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @param  string  $type
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next, string $type = 'default')
    {
        $key = $this->resolveRequestSignature($request, $type);
        $maxAttempts = $this->getMaxAttempts($type);
        $decayMinutes = $this->getDecayMinutes($type);

        if ($this->limiter->tooManyAttempts($key, $maxAttempts)) {
            $this->logRateLimitExceeded($request, $key, $type);
            return $this->buildRateLimitResponse($key, $maxAttempts, $type);
        }

        $this->limiter->hit($key, $decayMinutes * 60);

        $response = $next($request);

        if ($response instanceof SymfonyResponse) {
            $this->addRateLimitHeaders($response, $key, $maxAttempts, $type);
        }

        return $response;
    }

    /**
     * Resolve the request signature for rate limiting
     */
    protected function resolveRequestSignature(Request $request, string $type): string
    {
        $identifier = $this->getIdentifier($request, $type);
        $route = $request->route();
        $routeName = $route ? $route->getName() : 'unknown';

        return sha1($identifier . '|' . $routeName . '|' . $type);
    }

    /**
     * Get the identifier for rate limiting
     */
    protected function getIdentifier(Request $request, string $type): string
    {
        // For login attempts, use email
        if ($type === 'login' && $request->has('email')) {
            return 'login:' . $request->input('email');
        }

        // For API requests, use API key or user ID
        if ($type === 'api') {
            if ($request->bearerToken()) {
                return 'api:' . $request->bearerToken();
            }
            if (auth()->check()) {
                return 'api:' . auth()->id();
            }
        }

        // For general requests, use IP address
        return 'ip:' . $request->ip();
    }

    /**
     * Get maximum attempts for the given type
     */
    protected function getMaxAttempts(string $type): int
    {
        $config = config('security.rate_limiting');

        return match ($type) {
            'login' => $config['login']['max_attempts'],
            'api' => $config['api']['max_attempts'],
            'password_reset' => $config['password_reset']['max_attempts'],
            default => 60,
        };
    }

    /**
     * Get decay minutes for the given type
     */
    protected function getDecayMinutes(string $type): int
    {
        $config = config('security.rate_limiting');

        return match ($type) {
            'login' => $config['login']['decay_minutes'],
            'api' => $config['api']['decay_minutes'],
            'password_reset' => $config['password_reset']['decay_minutes'],
            default => 1,
        };
    }

    /**
     * Log rate limit exceeded event
     */
    protected function logRateLimitExceeded(Request $request, string $key, string $type): void
    {
        $identifier = $this->getIdentifier($request, $type);
        $ip = $request->ip();
        $userAgent = $request->userAgent();
        $route = $request->route();

        Log::warning('Rate limit exceeded', [
            'type' => $type,
            'identifier' => $identifier,
            'ip_address' => $ip,
            'user_agent' => $userAgent,
            'route' => $route ? $route->getName() : 'unknown',
            'url' => $request->fullUrl(),
            'method' => $request->method(),
            'timestamp' => now(),
        ]);

        // Log security event for audit
        activity()
            ->withProperties([
                'type' => $type,
                'identifier' => $identifier,
                'ip_address' => $ip,
                'user_agent' => $userAgent,
                'route' => $route ? $route->getName() : 'unknown',
                'url' => $request->fullUrl(),
                'method' => $request->method(),
            ])
            ->log('Rate limit exceeded');
    }

    /**
     * Build rate limit response
     */
    protected function buildRateLimitResponse(string $key, int $maxAttempts, string $type): Response
    {
        $retryAfter = $this->limiter->availableIn($key);
        $message = $this->getRateLimitMessage($type);

        if (request()->expectsJson()) {
            return response()->json([
                'error' => 'Too Many Requests',
                'message' => $message,
                'retry_after' => $retryAfter,
                'max_attempts' => $maxAttempts,
            ], 429);
        }

        return response($message, 429)
            ->header('Retry-After', $retryAfter)
            ->header('X-RateLimit-Limit', $maxAttempts)
            ->header('X-RateLimit-Remaining', 0);
    }

    /**
     * Get rate limit message for the given type
     */
    protected function getRateLimitMessage(string $type): string
    {
        return match ($type) {
            'login' => 'Too many login attempts. Please try again later.',
            'api' => 'API rate limit exceeded. Please try again later.',
            'password_reset' => 'Too many password reset attempts. Please try again later.',
            default => 'Too many requests. Please try again later.',
        };
    }

    /**
     * Add rate limit headers to response
     */
    protected function addRateLimitHeaders(SymfonyResponse $response, string $key, int $maxAttempts, string $type): void
    {
        $remaining = $this->limiter->remaining($key, $maxAttempts);
        $retryAfter = $this->limiter->availableIn($key);

        $response->headers->set('X-RateLimit-Limit', $maxAttempts);
        $response->headers->set('X-RateLimit-Remaining', $remaining);
        $response->headers->set('X-RateLimit-Reset', time() + $retryAfter);
        $response->headers->set('X-RateLimit-Type', $type);
    }

    /**
     * Check if request is from a trusted source
     */
    protected function isTrustedSource(Request $request): bool
    {
        $trustedIps = config('security.trusted_ips', []);
        $trustedNetworks = config('security.trusted_networks', []);

        $clientIp = $request->ip();

        // Check trusted IPs
        if (in_array($clientIp, $trustedIps)) {
            return true;
        }

        // Check trusted networks
        foreach ($trustedNetworks as $network) {
            if ($this->ipInRange($clientIp, $network)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if IP is in range
     */
    protected function ipInRange(string $ip, string $range): bool
    {
        if (str_contains($range, '/')) {
            // CIDR notation
            list($subnet, $mask) = explode('/', $range);
            $ipLong = ip2long($ip);
            $subnetLong = ip2long($subnet);
            $maskLong = -1 << (32 - $mask);
            $subnetLong &= $maskLong;
            return ($ipLong & $maskLong) == $subnetLong;
        }

        return $ip === $range;
    }
}