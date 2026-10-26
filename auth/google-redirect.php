<?php
require_once __DIR__ . '/../config/app.php';

Auth::redirect_if_logged_in();

$_SESSION['google_oauth_state'] = generate_token(32);

redirect(google_auth_url($_SESSION['google_oauth_state']));
