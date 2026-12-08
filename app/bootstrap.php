<?php
require_once __DIR__ . '/config.php';

// Flight::register('db', 'PDO', array(
//     "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET,
//     DB_USER,
//     DB_PASS,
//     array(
//         PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
//         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
//     )
// ));

Flight::register('db', 'PDO', [
    'mysql:host=127.0.0.1;dbname=tp_validation;charset=utf8', // TCP, pas socket
    'root', 
    '', 
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]

]);


Flight::set('flight.views.path', __DIR__ . '/views');

require_once __DIR__ . '/routes.php';
