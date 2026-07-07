<?php
/**
 * Production server — copy to config/database.local.php on the server (FTP).
 * Not committed with real passwords; fill from hosting panel.
 *
 * @return array{host:string, dbname:string, username:string, password:string, charset?:string}
 */
return [
    'host' => 'localhost',
    'dbname' => 'bahtshop_ecom',
    'username' => 'bahtshop_ecom',
    'password' => 'your_database_password',
    'charset' => 'utf8mb4',
];
