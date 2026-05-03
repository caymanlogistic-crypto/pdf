<?php

class PdfWorkerService
{
    public function __construct(
        private readonly string $pythonPath,
        private readonly string $workerPath
    ) {
    }

    public function run(string $filePath): array
    {
        if (!file_exists($this->pythonPath)) {
            throw new RuntimeException('Python не найден: ' . $this->pythonPath);
        }

        if (!file_exists($this->workerPath)) {
            throw new RuntimeException('Worker не найден: ' . $this->workerPath);
        }

        $cmd = sprintf('%s %s %s 2>&1', escapeshellarg($this->pythonPath), escapeshellarg($this->workerPath), escapeshellarg($filePath));
        $output = [];
        $returnVar = 0;
        exec($cmd, $output, $returnVar);

        if ($returnVar !== 0) {
            throw new RuntimeException("Ошибка Python:\n" . implode("\n", $output));
        }

        $rawOutput = implode("\n", $output);
        if (!preg_match('/\{.*\}/s', $rawOutput, $matches)) {
            throw new RuntimeException('JSON не найден в выводе Python');
        }

        $data = json_decode($matches[0], true);
        if (!$data || !is_array($data)) {
            throw new RuntimeException('Ошибка декодирования JSON');
        }

        return $data;
    }
}
