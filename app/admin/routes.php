<?php

declare(strict_types=1);

use Core\Admin\AdminRoutes;

/*
 * This site's admin screens, added to the core admin at /admin: one screen per table the site manages.
 * Every route registered here requires a logged-in admin and a valid CSRF token on POST (core enforces both).
 * Handlers go in app/admin/<topic>.php, their views in app/admin/views/, rendered with Panel::render('<view>').
 */

// require __DIR__ . '/products.php';

return [
    'nav' => [
        // 'Products' => '/admin/products',
    ],
    'routes' => static function (AdminRoutes $admin): void {
        // $admin->get('/products', 'admin_products_index');
        // $admin->get('/products/{id}', 'admin_product_edit');
        // $admin->post('/products/{id}', 'admin_product_update');
    },
];
