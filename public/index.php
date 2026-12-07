<?php
require __DIR__ . '/../src/bootstrap.php';

$user = current_user();
redirect($user === null ? 'login.php' : home_path($user));
