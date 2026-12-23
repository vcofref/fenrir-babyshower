<?php

use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$expected = $argv[1] ?? '';
$environments = ['dev' => 'local', 'qa' => 'qa', 'main' => 'production'];
if (! isset($environments[$expected])) {
    throw new InvalidArgumentException('Expected environment: dev, qa or main.');
}

$checks = [
    'DEPLOY_ENV' => config('project.environment') === $expected,
    'APP_ENV' => app()->environment($environments[$expected]),
    'APP_DEBUG' => config('app.debug') === ($expected === 'dev'),
    'APP_KEY' => filled(config('app.key')),
    'database' => config('database.default') === 'mongodb'
        && config('database.connections.mongodb.database') === 'babyshower_'.$expected,
    'session' => config('session.driver') === 'redis'
        && config('session.cookie') === 'babyshower_'.$expected.'_session',
    'cache' => config('cache.default') === 'redis'
        && config('cache.prefix') === 'babyshower_'.$expected,
    'queue' => config('queue.default') === 'redis',
    'redis_prefix' => config('database.redis.options.prefix') === 'babyshower_'.$expected.'_',
    'sandbox_mail' => config('mail.default') === 'smtp'
        && config('mail.mailers.smtp.host') === 'mailpit',
];

foreach ($checks as $name => $passed) {
    echo $expected.' '.$name.': '.($passed ? 'OK' : 'FAIL').PHP_EOL;
}

exit(in_array(false, $checks, true) ? 1 : 0);
