<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

/**
 * Wspólny szkielet transakcji dla repozytoriów PostgreSQL: BEGIN, wykonanie pracy, COMMIT,
 * a przy dowolnym wyjątku ROLLBACK i ponowne rzucenie tego samego wyjątku. Używający go
 * obiekt musi mieć właściwość $database typu PDO.
 *
 * @property-read PDO $database
 */
trait RunsInTransaction
{
    /**
     * @template T
     * @param callable(): T $work
     * @return T
     */
    private function inTransaction(callable $work): mixed
    {
        $this->database->beginTransaction();

        try {
            $result = $work();
            $this->database->commit();

            return $result;
        } catch (\Throwable $exception) {
            $this->database->rollBack();

            throw $exception;
        }
    }
}
