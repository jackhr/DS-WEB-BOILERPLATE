<?php

declare(strict_types=1);

use Core\Admin\AdminRoutes;

/*
 * Every URL of this site's admin portal at /admin. Each route registered on $admin requires a logged-in admin
 * and a valid CSRF token on POST (core enforces both); only routes marked public: true skip the login check.
 * Handlers: app/admin/<topic>.php. Views: app/admin/views/. Menu: views/layout.php.
 */

require __DIR__ . '/admin.php';
require __DIR__ . '/account.php';
require __DIR__ . '/example.php';

return static function (AdminRoutes $admin): void {
    // Account screens (keep these on every site).
    $admin->get('/login', 'admin_login_form', public: true);
    $admin->post('/login', 'admin_login', public: true);
    $admin->post('/logout', 'admin_logout');
    $admin->get('', 'admin_dashboard');
    $admin->get('/password', 'admin_password_form');
    $admin->post('/password', 'admin_password');
    $admin->get('/users', 'admin_users');
    $admin->post('/users', 'admin_user_add');
    $admin->post('/users/{id}/delete', 'admin_user_delete');
    $admin->get('/audit', 'admin_audit');

    // This site's screens: one group per table it manages.
    $admin->get('/example', 'admin_example');
    $admin->post('/example', 'admin_example_update');
};
