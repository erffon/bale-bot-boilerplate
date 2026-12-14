<?php
declare(strict_types=1);
namespace App\Support;

class ApiException extends \RuntimeException
{
    public function __construct(string $message, public readonly ?int $errorCode = null, public readonly ?int $retryAfter = null) { parent::__construct($message, $errorCode ?? 0); }
}
class HttpException extends \RuntimeException {}
