<?php
declare(strict_types=1);
namespace App\Bale;

use App\Support\ApiException;
use App\Support\HttpException;
use App\Support\Logger;

final class ApiClient
{
    private int $lastRequestAtNs = 0;
    public function __construct(private readonly string $baseUrl, private readonly string $token, private readonly Logger $logger, private readonly int $connectTimeout = 5, private readonly int $timeout = 20, private readonly int $maxRetries = 2, private readonly int $retryDelayMs = 250, private readonly int $requestsPerSecond = 20, private readonly int $maxUploadBytes = 52428800, private readonly int $maxDownloadBytes = 20971520)
    {
        if (!extension_loaded('curl')) throw new \RuntimeException('The PHP cURL extension is required.');
    }

    public function call(string $method, array $parameters = [], array $files = []): mixed
    {
        if ($this->token === '') throw new \RuntimeException('Set BALE_BOT_TOKEN in the environment or config.php.');
        if (!preg_match('/^[A-Za-z][A-Za-z0-9]+$/', $method)) throw new \InvalidArgumentException('Invalid Bale API method name.');
        $attempt = 0;
        do {
            try { $this->throttle(); return $this->send($method, $parameters, $files); }
            catch (ApiException $e) {
                if (++$attempt > $this->maxRetries || ($e->retryAfter === null && ($e->errorCode ?? 0) < 500)) throw $e;
                if ($e->retryAfter !== null) sleep($e->retryAfter);
                else usleep($this->retryDelayMs * 1000 * $attempt);
            } catch (HttpException $e) {
                if (++$attempt > $this->maxRetries) throw $e;
                usleep($this->retryDelayMs * 1000 * $attempt);
            }
        } while (true);
    }

    private function throttle(): void
    {
        if ($this->requestsPerSecond < 1) return;
        $interval = (int) (1_000_000_000 / $this->requestsPerSecond);
        $now = hrtime(true);
        $wait = $this->lastRequestAtNs + $interval - $now;
        if ($this->lastRequestAtNs > 0 && $wait > 0) usleep((int) ceil($wait / 1000));
        $this->lastRequestAtNs = hrtime(true);
    }

    private function send(string $method, array $parameters, array $files): mixed
    {
        $url = $this->baseUrl . $this->token . '/' . $method;
        $curl = curl_init($url);
        $headers = ['Accept: application/json'];
        if ($files !== []) {
            foreach ($parameters as $key => $value) {
                if (is_array($value)) $parameters[$key] = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            }
            foreach ($files as $field => $path) {
                if (!is_file($path) || !is_readable($path)) throw new \InvalidArgumentException('Upload file is missing or unreadable.');
                if (filesize($path) > $this->maxUploadBytes) throw new \InvalidArgumentException('Upload file exceeds the configured size limit.');
                $parameters[$field] = new \CURLFile($path);
            }
            curl_setopt($curl, CURLOPT_POSTFIELDS, $parameters);
        } else {
            $headers[] = 'Content-Type: application/json; charset=utf-8';
            curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($parameters, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        }
        curl_setopt_array($curl, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $headers, CURLOPT_CONNECTTIMEOUT => $this->connectTimeout, CURLOPT_TIMEOUT => $this->timeout, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2]);
        $body = curl_exec($curl); $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE); $error = curl_error($curl); curl_close($curl);
        if (!is_string($body)) throw new HttpException('Bale transport request failed: ' . $error);
        $decoded = json_decode($body, true);
        if (!is_array($decoded) || !array_key_exists('ok', $decoded)) throw new HttpException('Bale returned an invalid JSON response (HTTP ' . $status . ').');
        if ($decoded['ok'] !== true) {
            $params = $decoded['parameters'] ?? [];
            $this->logger->warning('Bale API returned an error', ['method' => $method, 'error_code' => $decoded['error_code'] ?? null]);
            throw new ApiException((string) ($decoded['description'] ?? 'Bale API call failed.'), isset($decoded['error_code']) ? (int) $decoded['error_code'] : $status, isset($params['retry_after']) ? (int) $params['retry_after'] : null);
        }
        $this->logger->info('Bale API call completed', ['method' => $method]);
        return $decoded['result'] ?? null;
    }

    public function downloadFile(string $filePath, string $destination): void
    {
        if ($this->token === '' || str_contains($filePath, '..') || !preg_match('~^[A-Za-z0-9._/-]+$~', $filePath) || str_starts_with($filePath, '/')) throw new \InvalidArgumentException('Invalid Bale file path.');
        $url = 'https://tapi.bale.ai/file/bot' . $this->token . '/' . ltrim($filePath, '/');
        $output = @fopen($destination, 'wb');
        if ($output === false) throw new \RuntimeException('Unable to open file destination.');
        $totalBytes = 0;
        $curl = curl_init($url);
        curl_setopt_array($curl, [CURLOPT_WRITEFUNCTION => function ($handle, string $chunk) use ($output, &$totalBytes): int { $length = strlen($chunk); if ($totalBytes + $length > $this->maxDownloadBytes) return 0; $written = fwrite($output, $chunk); if ($written === false) return 0; $totalBytes += $written; return $written; }, CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => $this->connectTimeout, CURLOPT_TIMEOUT => $this->timeout, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2]);
        $ok = curl_exec($curl); $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE); $error = curl_error($curl); curl_close($curl); fclose($output);
        if ($ok !== true || $status < 200 || $status >= 300) { @unlink($destination); throw new HttpException('Bale file download failed (' . $status . '): ' . $error); }
    }

    /** Uploads use multipart/form-data; non-file parameters remain API fields. */
    public function upload(string $method, array $parameters, string $field, string $path): mixed
    {
        return $this->call($method, $parameters, [$field => $path]);
    }
}
