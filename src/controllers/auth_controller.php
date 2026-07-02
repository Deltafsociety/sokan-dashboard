<?php
declare(strict_types=1);

function show_register(): void
{
    if (is_logged_in()) {
        redirect(url('/'));
    }
    view('auth/register', [], 'Register');
}

function do_register(): void
{
    csrf_verify();
    [$ok, $result] = register_user(post('name'), post('email'), post('password'));
    if (!$ok) {
        flash($result, 'error');
        redirect(url('/register'));
    }
    $_SESSION['uid'] = (int) $result;
    session_regenerate_id(true);
    flash('Welcome to Sokan Dash! Your account is ready.');
    redirect(url('/'));
}

function show_login(): void
{
    if (is_logged_in()) {
        redirect(url('/'));
    }
    view('auth/login', [], 'Log in');
}

function do_login(): void
{
    csrf_verify();
    if (login_user(post('email'), post('password'))) {
        flash('Logged in.');
        redirect(url('/'));
    }
    flash('Invalid email or password.', 'error');
    redirect(url('/login'));
}

function do_logout(): void
{
    csrf_verify();
    logout_user();
    redirect(url('/login'));
}
