<?php

declare(strict_types=1);

namespace Core\Admin;

use Core\Router;

/**
 * Registers routes under /admin. Every route added here is wrapped by Panel::guard, so a site
 * screen cannot forget the login or CSRF check.
 */
final class AdminRoutes
{
    public function __construct(private Router $router)
    {
    }

    public function get(string $path, callable $handler, bool $public = false): void
    {
        $this->router->get('/admin' . $path, Panel::guard($handler, $public));
    }

    public function post(string $path, callable $handler, bool $public = false): void
    {
        $this->router->post('/admin' . $path, Panel::guard($handler, $public));
    }
}
