<?php

declare(strict_types=1);

namespace App\Steps;

use Scarlett\Definition\ExecutionOptions;
use Scarlett\Execution\Context;
use Scarlett\Execution\Decision;
use Scarlett\Step;
use Throwable;

abstract class BaseFrenchinyStep extends Step
{
    public const int TIMEOUT = 90;

    public const int LEASE_SECONDS = 150;

    public const int ATTEMPTS = 3;

    /** @var list<int> */
    public const array BACKOFF_SECONDS = [5, 30, 120];

    public static function executionOptions(): ExecutionOptions
    {
        return new ExecutionOptions(
            workerTimeout: static::TIMEOUT,
            leaseSeconds: static::LEASE_SECONDS,
            attempts: static::ATTEMPTS,
            backoffSeconds: static::BACKOFF_SECONDS,
        );
    }

    public function onException(Throwable $exception, Context $context): Decision
    {
        if ($context->failures + 1 < static::ATTEMPTS) {
            return Decision::retry();
        }

        return Decision::fail(class_basename($exception).': '.$exception->getMessage());
    }
}
