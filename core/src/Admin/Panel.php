<?php

declare(strict_types=1);

namespace Core\Admin;

use Core\Auth;
use Core\Csrf;
use Core\Request;
use Core\Response;
use Core\Router;
use Core\Session;
use Core\View;

/**
 * The admin portal at /admin. Core provides login, logout, password change, admin users and the
 * audit log; a site adds its own screens through app/admin/routes.php, which returns:
 *
 *   ['nav' => ['Products' => '/admin/products'], 'routes' => function (AdminRoutes $admin): void { ... }]
 *
 * Every admin route (core or site) requires a logged-in admin, checks CSRF on POST, and is sent
 * with X-Robots-Tag: noindex and Cache-Control: no-store.
 */
final class Panel
{
    /** @var array<string, string> */
    private static array $siteNav = [];

    private const ASSETS = [
        'admin.css' => 'text/css; charset=UTF-8',
        'admin.js' => 'application/javascript; charset=UTF-8',
    ];

    /** @param array{nav?: array<string, string>, routes?: callable(AdminRoutes): void} $site */
    public static function mount(Router $router, array $site = []): void
    {
        self::$siteNav = $site['nav'] ?? [];
        $admin = new AdminRoutes($router);

        $router->get('/admin/assets/{file}', [self::class, 'asset']);
        $admin->get('/login', [CoreScreens::class, 'loginForm'], public: true);
        $admin->post('/login', [CoreScreens::class, 'login'], public: true);
        $admin->post('/logout', [CoreScreens::class, 'logout']);
        $admin->get('', [CoreScreens::class, 'dashboard']);
        $admin->get('/password', [CoreScreens::class, 'passwordForm']);
        $admin->post('/password', [CoreScreens::class, 'password']);
        $admin->get('/users', [CoreScreens::class, 'users']);
        $admin->post('/users', [CoreScreens::class, 'addUser']);
        $admin->post('/users/{id}/delete', [CoreScreens::class, 'deleteUser']);
        $admin->get('/audit', [CoreScreens::class, 'audit']);

        if (isset($site['routes'])) {
            ($site['routes'])($admin);
        }
    }

    /** Wraps a handler with the session, login check, CSRF check and admin headers. */
    public static function guard(callable $handler, bool $public = false): callable
    {
        return static function (Request $request, array $params) use ($handler, $public): Response {
            Session::start();
            if (!$public && Auth::user() === null) {
                $response = $request->method === 'GET'
                    ? Response::redirect('/admin/login', 302)
                    : Response::text('Your session has ended. Please log in again.', 401);
            } elseif ($request->isPost() && $request->post === [] && $request->files === [] && (int) ($request->server['CONTENT_LENGTH'] ?? 0) > 0) {
                // PHP drops the whole body when it exceeds post_max_size.
                $response = Response::text('That upload was larger than the server accepts (' . ini_get('post_max_size') . ' in total). Go back and upload fewer or smaller files.', 413);
            } elseif ($request->isPost() && !Csrf::verify($request)) {
                $response = Response::text('This form has expired. Go back, reload the page and try again.', 400);
            } else {
                $response = $handler($request, $params);
            }
            return $response
                ->header('X-Robots-Tag', 'noindex, nofollow')
                ->header('Cache-Control', 'no-store');
        };
    }

    /**
     * Render an admin screen inside the admin layout.
     * $view is "core:name" for core/admin/views/name.php, or "name" for app/admin/views/name.php.
     * @param array<string, mixed> $data
     */
    public static function render(string $view, array $data = [], string $title = 'Admin', int $status = 200): Response
    {
        $file = str_starts_with($view, 'core:')
            ? BASE_PATH . '/core/admin/views/' . substr($view, 5) . '.php'
            : BASE_PATH . '/app/admin/views/' . $view . '.php';
        if (!preg_match('~^[a-z0-9_/-]+$~', str_replace('core:', '', $view))) {
            throw new \InvalidArgumentException('Bad admin view name');
        }
        $content = View::render($file, $data);
        $html = View::render(BASE_PATH . '/core/admin/views/layout.php', [
            'title' => $title,
            'content' => $content,
            'user' => Auth::user(),
            'nav' => self::$siteNav,
            'flash' => Session::takeFlash(),
            'siteName' => (string) \Core\Config::get('app.name', 'Site'),
        ]);
        return Response::html($html, $status);
    }

    /** POST-redirect-GET with a one-time message. */
    public static function back(string $to, string $message = '', string $type = 'ok'): Response
    {
        if ($message !== '') {
            Session::flash($type, $message);
        }
        return Response::redirect($to, 303);
    }

    /** Serves whitelisted files from core/admin/assets/. @param array<string, string> $params */
    public static function asset(Request $request, array $params): Response
    {
        $file = $params['file'] ?? '';
        if (!isset(self::ASSETS[$file])) {
            return Response::notFound();
        }
        return (new Response((string) file_get_contents(BASE_PATH . '/core/admin/assets/' . $file)))
            ->header('Content-Type', self::ASSETS[$file])
            ->header('Cache-Control', 'public, max-age=86400');
    }

    public static function assetUrl(string $file): string
    {
        $path = BASE_PATH . '/core/admin/assets/' . $file;
        return '/admin/assets/' . rawurlencode($file) . (is_file($path) ? '?v=' . filemtime($path) : '');
    }
}
