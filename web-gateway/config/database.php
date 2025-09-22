<?php

use Illuminate\Support\Str;

$mysqlDefaults = [
    'driver' => 'mysql',
    'host' => env('GW_DATABASE_HOST'),
    'username' => env('GW_DATABASE_USERNAME'),
    'password' => env('GW_DATABASE_PWD'),
    'port' => env('DB_PORT', '3306'),
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_0900_ai_ci',
    'prefix' => '',
    /*
     * This should match latest sane default[1].
     * It's set manually here because ProxySQL only supports protocol version 5.x[2] and
     * Laravel sends obsolete SQL mode[3] if set to strict mode and detect older server version.
     * [1] https://dev.mysql.com/doc/refman/8.0/en/sql-mode.html
     * [2] https://github.com/sysown/proxysql/issues/2021
     * [3] https://github.com/laravel/framework/blob/36fdbd4c6a35d689384eebd4c33477a6b444d883/src/Illuminate/Database/Connectors/MySqlConnector.php#L183
     */
    'modes' => [
        'ONLY_FULL_GROUP_BY',
        'STRICT_TRANS_TABLES',
        'NO_ZERO_IN_DATE',
        'NO_ZERO_DATE',
        'ERROR_FOR_DIVISION_BY_ZERO',
        'NO_ENGINE_SUBSTITUTION',
    ],
    'options' => [
        PDO::ATTR_PERSISTENT => true,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+08:00'",
    ],
];
$redisDefault = [
    'host' => presence(env('REDIS_HOST')),
    'port' => get_int(env('REDIS_PORT')),
    'database' => get_int(env('REDIS_DB')) ?? 0,
    'password' => presence(env('REDIS_PASSWORD')),
    'persistent' => true,
];
$redisCachePrefix = 'ds-gw-next:';
return [

    /*
    |--------------------------------------------------------------------------
    | Default Database Connection Name
    |--------------------------------------------------------------------------
    |
    | Here you may specify which of the database connections below you wish
    | to use as your default connection for all database work. Of course
    | you may use many connections at once using the Database library.
    |
     */

    'default' => env('DB_CONNECTION', 'mysql'),

    /*
    |--------------------------------------------------------------------------
    | Database Connections
    |--------------------------------------------------------------------------
    |
    | Here are each of the database connections setup for your application.
    | Of course, examples of configuring each database platform that is
    | supported by Laravel is shown below to make development simple.
    |
    |
    | All database work in Laravel is done through the PHP PDO facilities
    | so make sure you have the driver for your particular database of
    | choice installed on your machine before you begin development.
    |
     */

    'connections' => [
        'mysql' => array_merge($mysqlDefaults, [
            'database' => env('DB_DATABASE'),
        ]),

        'deachsword' => array_merge($mysqlDefaults, [
            'database' => 'deachsword',
        ]),

        'd4dj' => [
            'driver' => 'mysql',
            'url' => env('DATABASE_URL'),
            'host' => env('GW_DATABASE_HOST'),
            'port' => env('DB_PORT', '3306'),
            'database' => "d4dj",
            'username' => env('GW_DATABASE_USERNAME'),
            'password' => env('GW_DATABASE_PWD'),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => false,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'pjsk' => [
            'driver' => 'mysql',
            'url' => env('DATABASE_URL'),
            'host' => env('GW_DATABASE_HOST'),
            'port' => env('DB_PORT', '3306'),
            'database' => "pjsk",
            'username' => env('GW_DATABASE_USERNAME'),
            'password' => env('GW_DATABASE_PWD'),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'ensemble' => [
            'driver' => 'mysql',
            'url' => env('DATABASE_URL'),
            'host' => env('GW_DATABASE_HOST'),
            'port' => env('DB_PORT', '3306'),
            'database' => "ensemble",
            'username' => env('GW_DATABASE_USERNAME'),
            'password' => env('GW_DATABASE_PWD'),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'sinoalice' => [
            'driver' => 'mysql',
            'url' => env('DATABASE_URL'),
            'host' => env('GW_DATABASE_HOST'),
            'port' => env('DB_PORT', '3306'),
            'database' => "sinoalice",
            'username' => env('GW_DATABASE_USERNAME'),
            'password' => env('GW_DATABASE_PWD'),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'counter' => [
            'driver' => 'mysql',
            'url' => env('DATABASE_URL'),
            'host' => env('GW_DATABASE_HOST'),
            'port' => env('DB_PORT', '3306'),
            'database' => "counter",
            'username' => env('GW_DATABASE_USERNAME'),
            'password' => env('GW_DATABASE_PWD'),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'blog' => [
            'driver' => 'mysql',
            'url' => env('DATABASE_URL'),
            'host' => env('GW_DATABASE_HOST'),
            'port' => env('DB_PORT', '3306'),
            'database' => "blog",
            'username' => env('GW_DATABASE_USERNAME'),
            'password' => env('GW_DATABASE_PWD'),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Migration Repository Table
    |--------------------------------------------------------------------------
    |
    | This table keeps track of all the migrations that have already run for
    | your application. Using this information, we can determine which of
    | the migrations on disk haven't actually been run in the database.
    |
     */

    'migrations' => 'migrations',

    /*
    |--------------------------------------------------------------------------
    | Redis Databases
    |--------------------------------------------------------------------------
    |
    | Redis is an open source, fast, and advanced key-value store that also
    | provides a richer body of commands than a typical key-value system
    | such as APC or Memcached. Laravel makes it easy to dig right in.
    |
     */

    'redis' => [

        'client' => 'phpredis',

        'cluster' => false,

        'cache' => [
            'host' => presence(env('CACHE_REDIS_HOST')) ?? presence(env('REDIS_HOST')),
            'port' => get_int(env('CACHE_REDIS_PORT')) ?? get_int(env('REDIS_PORT')),
            'database' => get_int(env('CACHE_REDIS_DB')) ?? 0,
            'password' => presence(env('CACHE_REDIS_PASSWORD')) ?? presence(env('REDIS_PASSWORD')),
            'persistent' => true,
        ],
        'options' => [
            'prefix' => $redisCachePrefix,
        ],

        'default' => [
            'host' => presence(env('REDIS_HOST')),
            'port' => get_int(env('REDIS_PORT')),
            'database' => get_int(env('REDIS_DB')) ?? 0,
            'password' => presence(env('REDIS_PASSWORD')),
            'persistent' => true,
        ],

        'session' => [
            ...$redisDefault,
            'prefix' => $redisCachePrefix,
        ],
    ],

];
