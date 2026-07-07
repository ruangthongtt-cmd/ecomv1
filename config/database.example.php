<?php
/**
 * 1. Copy this file to: config/database.local.php
 * 2. Fill in values from your hosting panel (MySQL Databases).
 * 3. Upload database.local.php to the server (same folder as this example).
 *
 * database.local.php is listed in .gitignore — do not commit real passwords.
 *
 * @return array{host:string, dbname:string, username:string, password:string, charset?:string}
 */
return [
    'host' => 'localhost',
    'dbname' => 'your_database_name',
    'username' => 'your_database_user',
    'password' => 'your_database_password',
    'charset' => 'utf8mb4',
];
