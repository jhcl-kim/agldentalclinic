<?php
require_once __DIR__ . '/../config/app.php';

Auth::logout();

redirect(BASE_URL . '/index.php');
