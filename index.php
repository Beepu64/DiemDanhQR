<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
$user = currentUser();
header('Location: ' . authContextUrl($user ? roleHome($user['role']) : 'login.php'));
exit;