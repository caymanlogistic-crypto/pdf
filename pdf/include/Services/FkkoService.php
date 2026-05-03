<?php

class FkkoService
{
    private PDO $pdo;
    private array $codeCache = [];

    public function __construct(array $dbConfig)
    {
        $this->pdo = new PDO(
            "mysql:host={$dbConfig['host']};dbname={$dbConfig['dbname']};charset=utf8mb4",
            $dbConfig['username'],
            $dbConfig['password'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
    }

    public function apply(array $data): array
    {
        if (!isset($data['items']) || !is_array($data['items'])) {
            return $data;
        }

        foreach ($data['items'] as &$item) {
            $code = isset($item['код ФККО']) ? trim((string)$item['код ФККО']) : '';
            $currentName = $item['наименование отхода'] ?? '';

            if ($code === '') {
                $item['наименование отхода'] = $currentName . ' [ERROR: код ФККО отсутствует]';
                $item['fkko_found'] = false;
                continue;
            }

            $correctName = $this->findNameByCode($code);
            if ($correctName) {
                $item['наименование отхода'] = $correctName;
                $item['fkko_found'] = true;
            } else {
                $item['наименование отхода'] = $currentName . ' [ERROR: код ' . $code . ' не найден в справочнике ФККО]';
                $item['fkko_found'] = false;
            }
        }

        return $data;
    }

    public function markUnavailable(array $data): array
    {
        if (!isset($data['items']) || !is_array($data['items'])) {
            return $data;
        }

        foreach ($data['items'] as &$item) {
            $currentName = $item['наименование отхода'] ?? '';
            $item['наименование отхода'] = $currentName . ' [ERROR: БД недоступна]';
            $item['fkko_found'] = false;
        }

        return $data;
    }

    private function findNameByCode(string $code): ?string
    {
        if (!array_key_exists($code, $this->codeCache)) {
            $stmt = $this->pdo->prepare('SELECT name FROM fkko WHERE code = ?');
            $stmt->execute([$code]);
            $row = $stmt->fetch();
            $this->codeCache[$code] = $row['name'] ?? null;
        }

        return $this->codeCache[$code];
    }
}
