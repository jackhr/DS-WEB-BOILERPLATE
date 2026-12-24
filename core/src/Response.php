<?php

declare(strict_types=1);

namespace Core;

/** An HTTP response. Build one, then send() it. */
final class Response
{
    /** Security headers sent with every PHP response (public/.htaccess sends the same for static files). */
    public const SECURITY_HEADERS = [
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'X-Frame-Options' => 'SAMEORIGIN',
        'Content-Security-Policy' => "default-src 'self'; script-src 'self'; style-src 'self'; font-src 'self'; "
            . "img-src 'self' data:; media-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; "
            . "form-action 'self'; frame-ancestors 'self'",
    ];

    /**
     * Directives a site may add sources to, through config/config.php:
     *   'csp' => ['script-src' => ['https://www.googletagmanager.com'], 'frame-src' => ['https://book.example.com']]
     * Only https:// sources (a host, optionally with a leading *. and a path) are accepted: never keywords such as
     * 'unsafe-inline', so a site can widen the policy only by naming outside services. Declare each one in
     * site.json "exceptions" as well.
     */
    public const CSP_EXTENDABLE = ['script-src', 'style-src', 'font-src', 'img-src', 'media-src', 'connect-src', 'frame-src', 'form-action'];

    /** @var array<string, string> */
    private array $headers = [];

    /** The security headers for this site: SECURITY_HEADERS, with the sources from config "csp" added. */
    public static function securityHeaders(): array
    {
        $extra = Config::get('csp', []);
        if (!is_array($extra) || $extra === []) {
            return self::SECURITY_HEADERS;
        }
        $directives = [];
        foreach (explode(';', self::SECURITY_HEADERS['Content-Security-Policy']) as $part) {
            $words = preg_split('/\s+/', trim($part)) ?: [];
            if ($words !== [] && $words[0] !== '') {
                $directives[array_shift($words)] = $words;
            }
        }
        foreach ($extra as $directive => $sources) {
            if (!in_array($directive, self::CSP_EXTENDABLE, true) || !is_array($sources)) {
                throw new \RuntimeException("config csp: \"$directive\" cannot be extended (allowed: " . implode(', ', self::CSP_EXTENDABLE) . ')');
            }
            foreach ($sources as $source) {
                if (!is_string($source) || !preg_match('#^https://(\*\.)?[a-z0-9-]+(\.[a-z0-9-]+)+(:\d+)?(/[A-Za-z0-9._~/-]*)?$#', $source)) {
                    throw new \RuntimeException('config csp: "' . (is_string($source) ? $source : gettype($source)) . "\" in $directive must be an https:// source");
                }
                $directives[$directive] ??= ["'self'"];
                if (!in_array($source, $directives[$directive], true)) {
                    $directives[$directive][] = $source;
                }
            }
        }
        $policy = [];
        foreach ($directives as $name => $sources) {
            $policy[] = trim($name . ' ' . implode(' ', $sources));
        }
        return ['Content-Security-Policy' => implode('; ', $policy)] + self::SECURITY_HEADERS;
    }

    public function __construct(private string $body = '', private int $status = 200)
    {
    }

    public static function html(string $body, int $status = 200): self
    {
        return (new self($body, $status))->header('Content-Type', 'text/html; charset=UTF-8');
    }

    public static function text(string $body, int $status = 200): self
    {
        return (new self($body, $status))->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    /** @param array<mixed>|object $data */
    public static function json(array|object $data, int $status = 200): self
    {
        $body = json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return (new self($body, $status))->header('Content-Type', 'application/json');
    }

    /** Redirect to a site-relative path ("/faq") or a full URL. 301 = permanent, 303 = after a form POST. */
    public static function redirect(string $location, int $status = 302): self
    {
        return (new self('', $status))->header('Location', $location);
    }

    /** The site's 404 page (rendered by the handler that App registers), or plain text. */
    public static function notFound(): self
    {
        return App::notFound();
    }

    public function header(string $name, string $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }

    public function status(): int
    {
        return $this->status;
    }

    public function body(): string
    {
        return $this->body;
    }

    public function getHeader(string $name): ?string
    {
        return $this->headers[$name] ?? null;
    }

    public function send(bool $withBody = true): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);
            foreach (self::securityHeaders() + $this->headers as $name => $value) {
                header($name . ': ' . $value);
            }
        }
        if ($withBody) {
            echo $this->body;
        }
    }
}
