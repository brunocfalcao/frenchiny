<?php

declare(strict_types=1);

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Database\RecordsNotFoundException;
use Scarlett\Policies\InputExceptionHandler;
use Scarlett\Policies\RetryPolicy;

$scarlettConnection = env('SCARLETT_QUEUE_CONNECTION');
$scarlettQueue = env('SCARLETT_QUEUE');
$fallbackQueue = env('FRENCHINY_STEPS_QUEUE');
$resolvedQueue = is_string($scarlettQueue) && trim($scarlettQueue) !== ''
    ? trim($scarlettQueue)
    : (is_string($fallbackQueue) && trim($fallbackQueue) !== '' ? trim($fallbackQueue) : 'default');

return [
    'queue' => $resolvedQueue,
    'connection' => is_string($scarlettConnection) && trim($scarlettConnection) !== '' ? trim($scarlettConnection) : null,
    'release_database_connection' => env('SCARLETT_RELEASE_DATABASE_CONNECTION', false),
    'lease_seconds' => 300,
    'worker_timeout' => 240,
    'delivery_retry_seconds' => 30,
    'transaction_attempts' => 5,
    'minimum_throttle_seconds' => 1,
    'throttles' => [],
    'retry' => ['attempts' => 3, 'backoff_seconds' => [5, 30, 120]],
    'verification' => ['attempts' => 3, 'backoff_seconds' => [5, 30, 120]],
    'retry_policy' => RetryPolicy::class,
    'input_exception_handler' => InputExceptionHandler::class,
    'input_terminal_exceptions' => [
        InvalidArgumentException::class,
        RecordsNotFoundException::class,
        BindingResolutionException::class,
        Error::class,
    ],
    'states' => [],
    'transitions' => [],
    'payload_mappers' => [],
    'enums' => [],
    'models' => [],
];
