<?php
require __DIR__ . '/../src/bootstrap.php';

// Wylogowanie tylko formularzem POST z tokenem CSRF (sprawdzanym w bootstrap.php).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    logout_user();
    flash('success', 'Wylogowano.');
}
redirect('login.php');
