<?php
declare(strict_types=1);

/**
 * Front controller. All requests route through here (see .htaccess / nginx
 * config). Dispatch is a simple METHOD + PATH lookup.
 */

require dirname(__DIR__) . '/src/bootstrap.php';

foreach (glob(dirname(__DIR__) . '/src/controllers/*.php') as $controller) {
    require $controller;
}

// Resolve the route path relative to the app's base path (subfolder-safe).
$uri  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
$base = base_path();
if ($base !== '' && substr($uri, 0, strlen($base)) === $base) {
    $uri = substr($uri, strlen($base));
}
$path   = '/' . trim($uri, '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

$routes = [
    'GET /'                       => 'show_dashboard',
    'GET /login'                  => 'show_login',
    'POST /login'                 => 'do_login',
    'GET /register'               => 'show_register',
    'POST /register'              => 'do_register',
    'POST /logout'                => 'do_logout',

    'GET /announcements'          => 'show_announcements',
    'POST /announcements'         => 'create_announcement',

    'GET /requests'               => 'show_requests',
    'POST /requests'              => 'create_request',
    'POST /requests/claim'        => 'claim_request',
    'POST /requests/fulfill'      => 'fulfill_request',
    'POST /requests/cancel'       => 'cancel_request',

    'GET /leaderboard'            => 'show_leaderboard',

    'GET /chat'                   => 'show_chat',
    'POST /chat'                  => 'post_chat_message',
    'GET /chat/poll'              => 'poll_chat',

    'GET /marketplace'            => 'show_marketplace',
    'POST /marketplace'           => 'create_listing',
    'POST /marketplace/delete'    => 'delete_listing',
    'POST /react'                 => 'react',

    'GET /vote'                   => 'show_polls',
    'POST /vote'                  => 'create_poll',
    'POST /vote/cast'             => 'cast_vote',

    'GET /admin/activities'       => 'show_activities_admin',
    'POST /admin/activities'      => 'create_activity',

    'GET /admin'                        => 'show_admin',
    'POST /admin/xp-rules'              => 'admin_update_xp_rules',
    'POST /admin/users/xp'              => 'admin_adjust_xp',
    'POST /admin/users/role'            => 'admin_set_role',
    'POST /admin/users/password'        => 'admin_reset_password',
    'POST /admin/users/delete'          => 'admin_delete_user',
    'POST /admin/announcements/update'  => 'admin_update_announcement',
    'POST /admin/announcements/delete'  => 'admin_delete_announcement',
    'POST /admin/requests/update'       => 'admin_update_request',
    'POST /admin/requests/delete'       => 'admin_delete_request',
    'POST /admin/chat/delete'           => 'admin_delete_chat_message',

    'GET /notifications/poll'     => 'poll_notifications',
    'POST /notifications/respond' => 'respond_notification',
];

$key = $method . ' ' . $path;

if (isset($routes[$key])) {
    ($routes[$key])();
    exit;
}

http_response_code(404);
view('errors/404', [], 'Not found');
