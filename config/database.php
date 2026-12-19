<?php

// ==========================================
// FTMK WAYFINDER
// Database Configuration
// ==========================================

require_once __DIR__
    . '/environment.php';

$databaseSettings = wayfinderConfig();

$dbHost = $databaseSettings['db_host'];

$dbPort = $databaseSettings['db_port'];

$dbName = $databaseSettings['db_name'];

$dbUsername = $databaseSettings['db_username'];

$dbPassword = $databaseSettings['db_password'];

try {

    $pdoOptions = [

        PDO::ATTR_ERRMODE =>
            PDO::ERRMODE_EXCEPTION,

        PDO::ATTR_DEFAULT_FETCH_MODE =>
            PDO::FETCH_ASSOC,

        PDO::ATTR_EMULATE_PREPARES =>
            false

    ];

    // Optional verified TLS connection
    // for remotely hosted databases.

    if (
        $databaseSettings['db_ssl_ca'] !== ''
    ) {

        $pdoOptions[
            PDO::MYSQL_ATTR_SSL_CA
        ] = $databaseSettings['db_ssl_ca'];

        $pdoOptions[
            PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT
        ] = true;
    }

    $pdo = new PDO(

        "mysql:host={$dbHost};"
        . "port={$dbPort};"
        . "dbname={$dbName};"
        . "charset=utf8mb4",

        $dbUsername,

        $dbPassword,

        $pdoOptions

    );

    // Standardize application timestamps.

    $pdo->exec(
        "SET SESSION time_zone = '+08:00'"
    );

    unset(
        $databaseSettings,
        $dbPassword,
        $pdoOptions
    );

} catch (PDOException $exception) {

    error_log(
        'Wayfinder database connection failed. '
        . 'Error code: '
        . $exception->getCode()
    );

    http_response_code(500);

    exit(
        'Database connection failed. '
        . 'Please try again later.'
    );
}
