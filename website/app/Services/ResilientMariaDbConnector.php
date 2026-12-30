<?php

namespace App\Services;

use Illuminate\Database\Connectors\MariaDbConnector;
use PDOException;

/** Only opening a new connection can be repeated here. Never replay a statement. */
class ResilientMariaDbConnector extends MariaDbConnector
{
    protected function tryAgainIfCausedByLostConnection(\Throwable $e, $dsn, $username, #[\SensitiveParameter] $password, $options)
    {
        if (! self::refused($e)) {
            return parent::tryAgainIfCausedByLostConnection($e, $dsn, $username, $password, $options);
        }

        // Bound time spent waiting during a short DB restart. Spread simultaneous reconnects.
        foreach ([120000, 360000, 820000] as $delay) {
            usleep($delay + random_int(0, 50000));
            try {
                return $this->createPdoConnection($dsn, $username, $password, $options);
            } catch (PDOException $next) {
                if (! self::refused($next)) {
                    throw $next;
                }
                $e = $next;
            }
        }

        throw $e;
    }

    private static function refused(\Throwable $e): bool
    {
        return $e instanceof PDOException
            && (int) ($e->errorInfo[1] ?? $e->getCode()) === 2002
            && str_contains(strtolower($e->getMessage()), 'connection refused');
    }
}
