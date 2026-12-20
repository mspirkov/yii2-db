<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Db\Tests;

use Exception;
use Throwable;
use Yii;
use MSpirkov\Yii2\Db\TransactionManager;
use RuntimeException;
use yii\db\Connection;
use yii\log\Logger;

final class TransactionManagerTest extends AbstractTestCase
{
    private TransactionManager $transactionManager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->transactionManager = new TransactionManager($this->application->db);
    }

    public function testWrap(): void
    {
        $customerName = 'Test1';

        /** @var bool $transactionResult */
        $transactionResult = $this->transactionManager->wrap(function () use ($customerName): bool {
            $this->executeCommand(
                "INSERT INTO `customers` (email, name) VALUES ('testwrap1@gmail.com', '{$customerName}')"
            );
            $this->executeCommand(
                "INSERT INTO `customers` (email, name) VALUES ('testwrap2@gmail.com', '{$customerName}')"
            );

            return true;
        });

        self::assertTrue($transactionResult);

        $rowsCount = (int) $this->application->db->createCommand(
            "SELECT COUNT(*) FROM `customers` WHERE name = '{$customerName}'"
        )->queryScalar();

        self::assertSame(2, $rowsCount);

        $exception = new Exception('Test transactions 1');

        try {
            $this->transactionManager->wrap(function () use ($customerName, $exception): void {
                $this->executeCommand(
                    "INSERT INTO `customers` (email, name) VALUES ('testwrap3@gmail.com', '{$customerName}')"
                );
                $this->executeCommand(
                    "INSERT INTO `customers` (email, name) VALUES ('testwrap4@gmail.com', '{$customerName}')"
                );

                throw $exception;
            });
        } catch (Exception $transactionException) {
        }

        self::assertSame($exception, $transactionException);

        $rowsCount = (int) $this->application->db->createCommand(
            "SELECT COUNT(*) FROM `customers` WHERE name = '{$customerName}'"
        )->queryScalar();

        self::assertSame(2, $rowsCount);
    }

    public function testWrapKeepsOriginalExceptionWhenRollbackFails(): void
    {
        $customerName = 'Test4';

        // Simulates a failure of the rollback itself (e.g. a lost connection).
        $this->application->db->on(Connection::EVENT_ROLLBACK_TRANSACTION, static function (): void {
            throw new RuntimeException('Rollback failed');
        });

        $exception = new Exception('Test transactions 4');

        try {
            $this->transactionManager->wrap(function () use ($customerName, $exception): void {
                $this->executeCommand(
                    "INSERT INTO `customers` (email, name) VALUES ('testwrap5@gmail.com', '{$customerName}')"
                );

                throw $exception;
            });
        } catch (Exception $transactionException) {
        }

        self::assertSame($exception, $transactionException);

        $rowsCount = (int) $this->application->db->createCommand(
            "SELECT COUNT(*) FROM `customers` WHERE name = '{$customerName}'"
        )->queryScalar();

        self::assertSame(0, $rowsCount);
    }

    public function testWrapWhenFunctionCommitsTransaction(): void
    {
        $customerName = 'Test5';

        /** @var bool $transactionResult */
        $transactionResult = $this->transactionManager->wrap(function () use ($customerName): bool {
            $this->executeCommand(
                "INSERT INTO `customers` (email, name) VALUES ('testwrap6@gmail.com', '{$customerName}')"
            );

            $transaction = $this->application->db->transaction;
            self::assertNotNull($transaction);
            $transaction->commit();

            return true;
        });

        self::assertTrue($transactionResult);

        $rowsCount = (int) $this->application->db->createCommand(
            "SELECT COUNT(*) FROM `customers` WHERE name = '{$customerName}'"
        )->queryScalar();

        self::assertSame(1, $rowsCount);
    }

    public function testSafeWrap(): void
    {
        $customerName = 'Test2';

        /** @var bool $transactionResult */
        $transactionResult = $this->transactionManager->safeWrap(function () use ($customerName): bool {
            $this->executeCommand(
                "INSERT INTO `customers` (email, name) VALUES ('testsafewrap1@gmail.com', '{$customerName}')"
            );
            $this->executeCommand(
                "INSERT INTO `customers` (email, name) VALUES ('testsafewrap2@gmail.com', '{$customerName}')"
            );

            return true;
        });

        self::assertTrue($transactionResult);

        $rowsCount = (int) $this->application->db->createCommand(
            "SELECT COUNT(*) FROM `customers` WHERE name = '{$customerName}'"
        )->queryScalar();

        self::assertSame(2, $rowsCount);

        $exception = new Exception('Test transactions 2');

        /** @var bool $transactionResult */
        $transactionResult = $this->transactionManager->safeWrap(function () use ($customerName, $exception): void {
            $this->executeCommand(
                "INSERT INTO `customers` (email, name) VALUES ('testsafewrap3@gmail.com', '{$customerName}')"
            );
            $this->executeCommand(
                "INSERT INTO `customers` (email, name) VALUES ('testsafewrap4@gmail.com', '{$customerName}')"
            );

            throw $exception;
        });

        self::assertFalse($transactionResult);

        $loggedMessage = $this->getMessageFromLogger($exception->getMessage());
        self::assertNotNull($loggedMessage);
        self::assertSame($exception, $loggedMessage[0]);
        self::assertSame(Logger::LEVEL_ERROR, $loggedMessage[1]);

        $rowsCount = (int) $this->application->db->createCommand(
            "SELECT COUNT(*) FROM `customers` WHERE name = '{$customerName}'"
        )->queryScalar();

        self::assertSame(2, $rowsCount);
    }

    public function testSafeWrapWithLogFunction(): void
    {
        $customerName = 'Test3';

        $logFunction = static function (Throwable $e): void {
            Yii::warning($e);
        };

        /** @var bool $transactionResult */
        $transactionResult = $this->transactionManager->safeWrap(
            function () use ($customerName): bool {
                $this->executeCommand(
                    "INSERT INTO `customers` (email, name) VALUES ('testsafewrap5@gmail.com', '{$customerName}')"
                );
                $this->executeCommand(
                    "INSERT INTO `customers` (email, name) VALUES ('testsafewrap6@gmail.com', '{$customerName}')"
                );

                return true;
            },
            null,
            $logFunction
        );

        self::assertTrue($transactionResult);

        $rowsCount = (int) $this->application->db->createCommand(
            "SELECT COUNT(*) FROM `customers` WHERE name = '{$customerName}'"
        )->queryScalar();

        self::assertSame(2, $rowsCount);

        $exception = new Exception('Test transactions 3');

        /** @var bool $transactionResult */
        $transactionResult = $this->transactionManager->safeWrap(
            function () use ($customerName, $exception): void {
                $this->executeCommand(
                    "INSERT INTO `customers` (email, name) VALUES ('testsafewrap7@gmail.com', '{$customerName}')"
                );
                $this->executeCommand(
                    "INSERT INTO `customers` (email, name) VALUES ('testsafewrap8@gmail.com', '{$customerName}')"
                );

                throw $exception;
            },
            null,
            $logFunction
        );

        self::assertFalse($transactionResult);

        $loggedMessage = $this->getMessageFromLogger($exception->getMessage());
        self::assertNotNull($loggedMessage);
        self::assertSame($exception, $loggedMessage[0]);
        self::assertSame(Logger::LEVEL_WARNING, $loggedMessage[1]);

        $rowsCount = (int) $this->application->db->createCommand(
            "SELECT COUNT(*) FROM `customers` WHERE name = '{$customerName}'"
        )->queryScalar();

        self::assertSame(2, $rowsCount);
    }

    private function executeCommand(string $sql): void
    {
        $this->application->db->createCommand($sql)->execute();
    }

    /**
     * @return array<int, mixed>|null
     */
    private function getMessageFromLogger(string $message): ?array
    {
        $result = null;

        /** @var array<int, mixed> $logMessage */
        foreach ($this->application->log->logger->messages as $logMessage) {
            $messageException = $logMessage[0];
            if ($messageException instanceof Exception && $messageException->getMessage() === $message) {
                $result = $logMessage;
                break;
            }
        }

        return $result;
    }
}
