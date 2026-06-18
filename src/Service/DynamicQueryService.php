<?php

declare(strict_types=1);

namespace App\Service;

use Doctrine\DBAL\Connection;

/**
 * Безopасное построение и выполнение динамических SQL-запросов для администратора.
 */
class DynamicQueryService
{
    /** @var list<string> */
    private const ALLOWED_TABLES = [
        'users', 'roles', 'charities', 'categories', 'charity_categories',
        'donors', 'donations', 'projects', 'project_donations', 'volunteers',
        'volunteer_assignments', 'beneficiaries', 'assistance_provided', 'events', 'audit_logs',
    ];

    /** @var list<string> */
    private const ALLOWED_OPERATORS = ['=', '>', '<', 'LIKE'];

    public function __construct(
        private readonly Connection $connection,
    ) {
    }

    /**
     * @param array<string, mixed> $queryDefinition
     *
     * @return list<array<string, mixed>>
     */
    public function execute(array $queryDefinition): array
    {
        $table = $queryDefinition['table'] ?? null;
        if (!is_string($table) || !in_array($table, self::ALLOWED_TABLES, true)) {
            throw new \InvalidArgumentException('Недопустимая таблица для запроса.');
        }

        $columns = $this->getTableColumns($table);
        $qb = $this->connection->createQueryBuilder()
            ->select('*')
            ->from($table)
            ->setMaxResults(50);

        $conditions = $queryDefinition['conditions'] ?? [];
        if (!is_array($conditions)) {
            throw new \InvalidArgumentException('Некорректный формат условий.');
        }

        foreach ($conditions as $index => $condition) {
            if (!is_array($condition)) {
                continue;
            }

            $column = $condition['column'] ?? '';
            $operator = $condition['operator'] ?? '=';
            $value = $condition['value'] ?? '';

            if (!is_string($column) || !in_array($column, $columns, true)) {
                throw new \InvalidArgumentException(sprintf('Недопустимое поле: %s', $column));
            }

            if (!is_string($operator) || !in_array($operator, self::ALLOWED_OPERATORS, true)) {
                throw new \InvalidArgumentException(sprintf('Недопустимый оператор: %s', $operator));
            }

            $param = 'p'.$index;
            $qb->andWhere(sprintf('%s %s :%s', $column, $operator, $param));
            $qb->setParameter($param, $operator === 'LIKE' ? '%'.$value.'%' : $value);
        }

        return $qb->fetchAllAssociative();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function executeRawSql(string $sql): array
    {
        $normalized = $this->normalizeRawSql($sql);
        $this->assertSelectOnly($normalized);
        $this->assertAllowedTablesInSql($normalized);

        if (!preg_match('/\bLIMIT\b/i', $normalized)) {
            $normalized .= ' LIMIT 50';
        }

        return $this->connection->fetchAllAssociative($normalized);
    }

    private function normalizeRawSql(string $sql): string
    {
        $sql = trim($sql);
        if ($sql === '') {
            throw new \InvalidArgumentException('SQL-запрос не может быть пустым.');
        }

        $sql = preg_replace('/--.*$/m', '', $sql) ?? $sql;
        $sql = preg_replace('/\/\*.*?\*\//s', '', $sql) ?? $sql;

        return trim($sql);
    }

    private function assertSelectOnly(string $sql): void
    {
        if (!preg_match('/^(WITH|SELECT)\s/is', $sql)) {
            throw new \InvalidArgumentException('Разрешены только SELECT-запросы.');
        }

        if (str_contains($sql, ';')) {
            throw new \InvalidArgumentException('Множественные SQL-выражения запрещены.');
        }

        $forbidden = [
            'INSERT', 'UPDATE', 'DELETE', 'DROP', 'ALTER', 'CREATE', 'TRUNCATE',
            'REPLACE', 'GRANT', 'REVOKE', 'CALL', 'EXEC', 'INTO', 'SET', 'LOAD',
        ];

        foreach ($forbidden as $keyword) {
            if (preg_match('/\b'.preg_quote($keyword, '/').'\b/i', $sql)) {
                throw new \InvalidArgumentException(sprintf('Запрещённая операция: %s.', $keyword));
            }
        }
    }

    private function assertAllowedTablesInSql(string $sql): void
    {
        if (!preg_match_all('/\b(?:FROM|JOIN)\s+`?([a-z_][a-z0-9_]*)`?/i', $sql, $matches)) {
            return;
        }

        foreach ($matches[1] as $table) {
            $table = strtolower($table);
            if (!in_array($table, self::ALLOWED_TABLES, true)) {
                throw new \InvalidArgumentException(sprintf('Таблица «%s» недоступна для запросов.', $table));
            }
        }
    }

    /** @return list<string> */
    public function getAllowedTables(): array
    {
        return self::ALLOWED_TABLES;
    }

    /** @return list<string> */
    public function getTableColumns(string $table): array
    {
        if (!in_array($table, self::ALLOWED_TABLES, true)) {
            throw new \InvalidArgumentException('Недопустимая таблица.');
        }

        $schemaManager = $this->connection->createSchemaManager();

        return array_map(
            static fn ($column) => $column->getName(),
            $schemaManager->introspectTable($table)->getColumns()
        );
    }
}
