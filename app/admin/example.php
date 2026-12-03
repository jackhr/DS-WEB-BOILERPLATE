<?php

declare(strict_types=1);

use Core\Audit;
use Core\Request;
use Core\Response;

/*
 * An example screen showing the pattern every admin screen follows. Copy it for each table the site
 * manages (app/admin/<topic>.php + app/admin/views/<topic>/...), then delete this file, its view and its
 * routes and menu link.
 *
 *   GET  shows the screen:   admin_render('<view>', [data], '<title>')
 *   POST changes data, then redirects back with a message:   admin_back('<url>', '<message>', 'ok'|'error')
 *   Every change is recorded with Audit::log(). Data queries live in app/data/, not here.
 */

function admin_example(Request $request): Response
{
    return admin_render('example', ['rows' => [['id' => 1, 'name' => 'First record'], ['id' => 2, 'name' => 'Second record']]], 'Example');
}

function admin_example_update(Request $request): Response
{
    $name = $request->input('name');
    if ($name === '' || mb_strlen($name) > 191) {
        return admin_back('/admin/example', 'Please enter a name (191 characters at most).', 'error');
    }
    // e.g. product_update($id, ['name' => $name]);
    Audit::log('example_saved', 'example', null, ['name' => $name]);
    return admin_back('/admin/example', 'Saved ' . $name . '.');
}
