<?php
declare(strict_types=1);
namespace App\Support;

final class Logger
{
    private const LEVELS = ['debug' => 10, 'info' => 20, 'warning' => 30, 'error' => 40, 'critical' => 50];
    public function __construct(private readonly string $file, private readonly string $level = 'info', private readonly int $maxBytes = 5242880, private readonly int $maxRotatedFiles = 5) {}

    public function log(string $level, string $message, array $context = []): void
    {
        if (!isset(self::LEVELS[$level]) || self::LEVELS[$level] < (self::LEVELS[$this->level] ?? 20)) return;
        $context = $this->redact($context);
        $dir = dirname($this->file);
        if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) return;
        if (is_file($this->file) && filesize($this->file) >= $this->maxBytes) {
            @rename($this->file, $this->file . '.' . gmdate('YmdHis') . '.old');
            $rotated = glob($this->file . '.*.old') ?: []; rsort($rotated, SORT_STRING);
            foreach (array_slice($rotated, max(0, $this->maxRotatedFiles)) as $oldFile) @unlink($oldFile);
        }
        $line = json_encode(['time' => gmdate(DATE_ATOM), 'level' => $level, 'message' => $message, 'context' => $context], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        if (is_string($line)) { @file_put_contents($this->file, $line . PHP_EOL, FILE_APPEND | LOCK_EX); @chmod($this->file, 0600); }
    }
    public function info(string $m, array $c = []): void { $this->log('info', $m, $c); }
    public function warning(string $m, array $c = []): void { $this->log('warning', $m, $c); }
    public function error(string $m, array $c = []): void { $this->log('error', $m, $c); }
    public function critical(string $m, array $c = []): void { $this->log('critical', $m, $c); }
    private function redact(array $data): array
    {
        foreach ($data as $key => $value) {
            if (preg_match('/token|secret|password|authorization|api[_-]?key/i', (string) $key)) $data[$key] = '[REDACTED]';
            elseif (is_array($value)) $data[$key] = $this->redact($value);
            elseif (is_string($value)) $data[$key] = substr($value, 0, 500);
        }
        return $data;
    }
}
