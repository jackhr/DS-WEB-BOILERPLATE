<?php

declare(strict_types=1);

use Core\Audit;
use Core\Auth;
use Core\Db;
use Core\Request;
use Core\Response;

/*
 * The account screens every site keeps: log in/out, dashboard, change password, admin users, audit log.
 * Restyle or rearrange them freely; the checks themselves (password rules, throttling, hashing) are core's
 * (Core\Auth), so keep calling it rather than rewriting them.
 */

function admin_login_form(Request $request): Response
{
    if (Auth::user() !== null) {
        return Response::redirect('/admin', 302);
    }
    return admin_render('login', ['email' => '', 'error' => ''], 'Log in');
}

function admin_login(Request $request): Response
{
    $email = $request->input('email');
    $result = Auth::attempt($email, (string) ($request->post['password'] ?? ''), $request->ip());
    if ($result === 'ok') {
        return Response::redirect('/admin', 303);
    }
    $error = $result === 'throttled'
        ? 'Too many failed attempts. Please wait 15 minutes and try again.'
        : 'That email and password do not match an admin account.';
    return admin_render('login', ['email' => $email, 'error' => $error], 'Log in', $result === 'throttled' ? 429 : 200);
}

function admin_logout(Request $request): Response
{
    Auth::logout();
    return Response::redirect('/admin/login', 303);
}

function admin_dashboard(Request $request): Response
{
    return admin_render('dashboard', [], 'Admin');
}

function admin_password_form(Request $request): Response
{
    return admin_render('password', [], 'Change password');
}

function admin_password(Request $request): Response
{
    $id = (int) Auth::id();
    $current = (string) ($request->post['current_password'] ?? '');
    $new = (string) ($request->post['new_password'] ?? '');
    $confirm = (string) ($request->post['confirm_password'] ?? '');

    if (!Auth::checkPassword($id, $current)) {
        return admin_back('/admin/password', 'Your current password was not correct.', 'error');
    }
    if ($new !== $confirm) {
        return admin_back('/admin/password', 'The two new passwords do not match.', 'error');
    }
    if (($problem = Auth::passwordProblem($new)) !== null) {
        return admin_back('/admin/password', $problem, 'error');
    }
    Auth::setPassword($id, $new);
    Audit::log('password_changed', 'admin_user', $id);
    return admin_back('/admin/password', 'Your password has been changed.');
}

function admin_users(Request $request): Response
{
    $users = Db::all('SELECT id, email, name, created_at, last_login_at FROM admin_users ORDER BY name, email');
    return admin_render('users', ['users' => $users, 'currentId' => Auth::id()], 'Admin users');
}

function admin_user_add(Request $request): Response
{
    $email = mb_strtolower($request->input('email'));
    $name = $request->input('name');
    $password = (string) ($request->post['password'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 191) {
        return admin_back('/admin/users', 'Please enter a valid email address.', 'error');
    }
    if ($name === '' || mb_strlen($name) > 191) {
        return admin_back('/admin/users', 'Please enter a name.', 'error');
    }
    if (($problem = Auth::passwordProblem($password)) !== null) {
        return admin_back('/admin/users', $problem, 'error');
    }
    if (Db::value('SELECT id FROM admin_users WHERE email = ?', [$email]) !== null) {
        return admin_back('/admin/users', 'An admin with that email already exists.', 'error');
    }
    $id = Auth::createUser($email, $name, $password);
    Audit::log('admin_user_added', 'admin_user', $id, ['email' => $email, 'name' => $name]);
    return admin_back('/admin/users', 'Added ' . $name . '. Give them their temporary password and ask them to change it.');
}

/** @param array<string, string> $params */
function admin_user_delete(Request $request, array $params): Response
{
    $id = (int) ($params['id'] ?? 0);
    $me = (int) Auth::id();
    if ($id === $me) {
        return admin_back('/admin/users', 'You cannot remove your own account.', 'error');
    }
    if (!Auth::checkPassword($me, (string) ($request->post['current_password'] ?? ''))) {
        return admin_back('/admin/users', 'Your password was not correct, so nobody was removed.', 'error');
    }
    $user = Db::one('SELECT id, email, name FROM admin_users WHERE id = ?', [$id]);
    if ($user === null) {
        return admin_back('/admin/users', 'That admin no longer exists.', 'error');
    }
    Db::exec('DELETE FROM admin_users WHERE id = ?', [$id]);
    Audit::log('admin_user_removed', 'admin_user', $id, ['email' => $user['email'], 'name' => $user['name']]);
    return admin_back('/admin/users', 'Removed ' . $user['name'] . '.');
}

function admin_audit(Request $request): Response
{
    $page = max(1, (int) $request->query('page'));
    $perPage = 100;
    $rows = Db::all(
        'SELECT l.*, u.name AS admin_name, u.email AS admin_email
           FROM admin_audit_log l LEFT JOIN admin_users u ON u.id = l.admin_id
          ORDER BY l.id DESC LIMIT ? OFFSET ?',
        [$perPage + 1, ($page - 1) * $perPage]
    );
    $hasMore = count($rows) > $perPage;
    return admin_render('audit', ['rows' => array_slice($rows, 0, $perPage), 'page' => $page, 'hasMore' => $hasMore], 'Audit log');
}
