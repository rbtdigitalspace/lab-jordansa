<?php
declare(strict_types=1);

const DB_HOST = 'localhost';
const DB_NAME = 'u169073544_auth';
const DB_USER = 'u169073544_auth';
const DB_PASS = 'R7!mQ2#vL9@xP4$kN8';
const MAIL_FROM = 'noreply@rbtdigitalspace.com';
const APP_NAME = 'Jordansa';

function db(): PDO {
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    return $pdo;
}