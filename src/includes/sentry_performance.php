<?php

if (!defined('koinon_cms')) {
    die('no access!');
}
class SentryPerformance
{
    private static $currentTransaction = null;
    private static $spans = [];

    public static function startTransaction($name, $operation = 'http.request')
    {
        if (!\Sentry\SentrySdk::getCurrentHub()->getClient()) {
            return null;
        }

        $transactionContext = new \Sentry\Tracing\TransactionContext();
        $transactionContext->setName($name);
        $transactionContext->setOp($operation);

        self::$currentTransaction = \Sentry\SentrySdk::getCurrentHub()->startTransaction($transactionContext);
        \Sentry\SentrySdk::getCurrentHub()->setSpan(self::$currentTransaction);

        return self::$currentTransaction;
    }

    public static function startSpan($operation, $description = null)
    {
        if (!self::$currentTransaction) {
            return null;
        }

        $spanContext = new \Sentry\Tracing\SpanContext();
        $spanContext->setOp($operation);
        if ($description) {
            $spanContext->setDescription($description);
        }

        $span = self::$currentTransaction->startChild($spanContext);
        self::$spans[] = $span;

        return $span;
    }

    public static function finishSpan($span): void
    {
        if ($span) {
            $span->finish();
            self::$spans = array_filter(self::$spans, fn ($s) => $s !== $span);
        }
    }

    public static function finishTransaction(): void
    {
        if (self::$currentTransaction) {
            self::$currentTransaction->finish();
            self::$currentTransaction = null;
        }
    }

    public static function trace($operation, $description, $callback)
    {
        $span = self::startSpan($operation, $description);

        try {
            $result = $callback();
            return $result;
        } catch (Exception $e) {
            if ($span) {
                $span->setTag('error', true);
                $span->setData('error.message', $e->getMessage());
            }
            throw $e;
        } finally {
            self::finishSpan($span);
        }
    }

    public static function traceQuery($query, $callback)
    {
        $operation = 'db.query';
        if (preg_match('/^\s*(SELECT|INSERT|UPDATE|DELETE)/i', (string) $query, $matches)) {
            $operation = 'db.' . strtolower($matches[1]);
        }

        $description = strlen((string) $query) > 100 ? substr((string) $query, 0, 100) . '...' : $query;

        return self::trace($operation, $description, $callback);
    }
}

register_shutdown_function(function () {
    SentryPerformance::finishTransaction();
});
