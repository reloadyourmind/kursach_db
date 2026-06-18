<?php

declare(strict_types=1);

namespace App\Service;

use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

/**
 * Создание и восстановление резервных копий БД.
 */
class BackupService
{
    public function __construct(
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
        private readonly Connection $connection,
        #[Autowire('%env(DATABASE_URL)%')]
        private readonly string $databaseUrl,
    ) {
    }

    public function getBackupDirectory(): string
    {
        return $this->projectDir.'/var/backups';
    }

    /** @return list<string> */
    public function listBackups(): array
    {
        $directory = $this->getBackupDirectory();
        if (!is_dir($directory)) {
            return [];
        }

        $files = glob($directory.'/*.sql') ?: [];

        return array_map('basename', $files);
    }

    public function createBackup(?int $userId = null): string
    {
        $directory = $this->getBackupDirectory();
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new \RuntimeException(sprintf('Cannot create backup directory: %s', $directory));
        }

        $filename = sprintf('backup_%s.sql', date('Y-m-d_His'));
        $filepath = $directory.'/'.$filename;

        $params = $this->parseDatabaseUrl($this->databaseUrl);

        $process = new Process([
            'mysqldump',
            '-h', $params['host'],
            '-P', (string) $params['port'],
            '-u', $params['user'],
            $params['dbname'],
        ], null, [
            'MYSQL_PWD' => $params['password'],
        ]);

        $process->setTimeout(300);
        $process->run();

        if (!$process->isSuccessful()) {
            throw new ProcessFailedException($process);
        }

        file_put_contents($filepath, $process->getOutput());

        $this->connection->executeStatement(
            'CALL sp_create_db_backup(?, ?)',
            [$filename, $userId]
        );

        return $filename;
    }

    public function logRestore(string $backupFilename, ?int $userId = null): void
    {
        $this->connection->executeStatement(
            'CALL sp_restore_database_log(?, ?)',
            [$backupFilename, $userId]
        );
    }

    public function restoreBackup(string $filename, ?int $userId = null): void
    {
        $filepath = $this->getBackupDirectory().'/'.basename($filename);
        if (!is_file($filepath)) {
            throw new \InvalidArgumentException('Файл резервной копии не найден.');
        }

        $params = $this->parseDatabaseUrl($this->databaseUrl);

        $process = new Process([
            'mysql',
            '-h', $params['host'],
            '-P', (string) $params['port'],
            '-u', $params['user'],
            $params['dbname'],
        ], null, [
            'MYSQL_PWD' => $params['password'],
        ]);

        $process->setInput(file_get_contents($filepath) ?: '');
        $process->setTimeout(600);
        $process->run();

        if (!$process->isSuccessful()) {
            throw new ProcessFailedException($process);
        }

        $this->logRestore(basename($filename), $userId);
    }

    /**
     * @return array{host: string, port: int, user: string, password: string, dbname: string}
     */
    private function parseDatabaseUrl(string $databaseUrl): array
    {
        $parts = parse_url($databaseUrl);

        if ($parts === false || !isset($parts['host'], $parts['user'], $parts['path'])) {
            throw new \RuntimeException('Invalid DATABASE_URL');
        }

        return [
            'host' => $parts['host'],
            'port' => isset($parts['port']) ? (int) $parts['port'] : 3306,
            'user' => urldecode($parts['user']),
            'password' => isset($parts['pass']) ? urldecode($parts['pass']) : '',
            'dbname' => ltrim($parts['path'], '/'),
        ];
    }
}
