<?php

namespace koinon\models\common;

/**
 * calling all() will fetch all data from the database using fetchAll() or return the cached instance
 */
abstract class CacheAll
{
    /**
     * @var static[][]
     */
    protected static array $_all = [];

    /**
     * Fetch all cached data or load from the database if not cached.
     *
     * @return static[] An array of the current class's instances.
     */
    public static function all(): array
    {
        if (!isset(static::$_all[static::class])) {
            static::$_all[static::class] = static::fetchAll();
        }
        return static::$_all[static::class];
    }

    /**
     * Fetch all data from the database. Implement this method in the subclass.
     *
     * @return static[] The data fetched from the database.
     */
    abstract protected static function fetchAll(): array;

    /**
     * Invalidate the cached data for this class
     */
    protected static function invalidateCache(): void
    {
        unset(static::$_all[static::class]);
    }
}
