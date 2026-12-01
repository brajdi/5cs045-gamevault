<?php
// Copy this file to config.php and put in your own MySQL details.
// config.php is in .gitignore, so your password never goes to GitHub.
return [
    // On mi-linux: host=localhost, dbname = your database (db + student number).
    'dsn'      => 'mysql:host=localhost;port=3306;dbname=gamevault;charset=utf8mb4',
    'user'     => 'your_mysql_user',
    'password' => 'your_mysql_password',
    // true shows PHP errors on screen. Keep false on the live site (week 8: minimise exposure).
    'debug'    => false,
];
