<?php

declare(strict_types=1);

use Core\Admin\AdminRoutes;
use Core\Request;
use Core\Response;
use Core\Router;
use Core\View;

/*
 * URL → page. Each handler returns a Response; pages live in app/pages/<name>.php.
 * {name} matches one path segment and arrives in $params['name'].
 */

return static function (Router $router): void {
    $router->get('/', static fn (): Response => View::page('home'));

    // A page backed by the database, e.g.:
    // $router->get('/products/{slug}', static function (Request $request, array $params): Response {
    //     $product = product_by_slug($params['slug']);
    //     return $product === null ? Response::notFound() : View::page('product', ['product' => $product]);
    // });

    // The admin portal at /admin, defined in app/admin/ (remove if site.json says "admin": false).
    (require __DIR__ . '/admin/routes.php')(new AdminRoutes($router));
};
