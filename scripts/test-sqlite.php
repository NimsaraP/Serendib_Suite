<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;

$root = dirname(__DIR__);
chdir($root);
require $root.'/vendor/autoload.php';

if ($argc !== 1) {
    fwrite(STDERR, "This safety runner accepts no arguments and always runs the complete repository suite.\n");
    exit(1);
}

$setEnvironment = static function (string $key, string $value): void {
    putenv($key.'='.$value);
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
};

$xml = simplexml_load_file($root.'/phpunit.xml');
if ($xml === false) {
    throw new RuntimeException('Cannot load the repository PHPUnit configuration.');
}
foreach ($xml->php->env as $entry) {
    $setEnvironment((string) $entry['name'], (string) $entry['value']);
}
foreach ([
    'APP_ENV' => 'testing',
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => ':memory:',
    'DB_URL' => '',
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => '1',
    'DB_USERNAME' => 'serendib_network_database_disabled',
    'DB_PASSWORD' => bin2hex(random_bytes(16)),
    'DB_SOCKET' => '',
    'SESSION_DRIVER' => 'array',
    'CACHE_STORE' => 'array',
    'QUEUE_CONNECTION' => 'sync',
    'MAIL_MAILER' => 'array',
] as $key => $value) {
    $setEnvironment($key, $value);
}

$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if ($app->configurationIsCached()
    || ! $app->environment('testing')
    || config('database.default') !== 'sqlite'
    || config('database.connections.sqlite.driver') !== 'sqlite'
    || config('database.connections.sqlite.database') !== ':memory:'
    || ! empty(config('database.connections.sqlite.url'))) {
    throw new RuntimeException('Refusing tests: uncached testing / SQLite :memory: / empty DB URL are required.');
}
$connection = $app['db']->connection();
if ($connection->getPdo()->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite'
    || $connection->getDatabaseName() !== ':memory:'
    || ! empty($connection->getConfig('url'))) {
    throw new RuntimeException('Refusing tests: actual database connection is not isolated SQLite.');
}
foreach ($connection->select('PRAGMA database_list') as $database) {
    if ($database->file !== '') {
        throw new RuntimeException('Refusing tests: file-backed SQLite database detected.');
    }
}
echo "Verified testing environment, PDO sqlite, :memory:, empty database URL, and no database files.\n";

$command = escapeshellarg(PHP_BINARY).' '.escapeshellarg($root.'/vendor/phpunit/phpunit/phpunit')
    .' --configuration '.escapeshellarg($root.'/phpunit.xml').' --do-not-cache-result';
passthru($command, $status);
exit($status);
