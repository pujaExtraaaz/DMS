<?php

namespace App\Domains\Sync\Support;

final class SyncGuard
{
    private static int $depth = 0;

    private static int $muteObservers = 0;

    public static function isSyncing(): bool
    {
        return self::$depth > 0;
    }

    public static function observersMuted(): bool
    {
        return self::$muteObservers > 0;
    }

    public static function run(callable $callback): mixed
    {
        self::$depth++;

        try {
            return $callback();
        } finally {
            self::$depth--;
        }
    }

    /**
     * Suppress BooksSyncObserver scheduling while $callback runs.
     * Use around bulk inventory writes so afterCommit sync does not fan out.
     */
    public static function withoutObservers(callable $callback): mixed
    {
        self::$muteObservers++;

        try {
            return $callback();
        } finally {
            self::$muteObservers--;
        }
    }
}
