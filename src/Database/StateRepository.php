<?php
declare(strict_types=1);
namespace App\Database;

use App\Support\Logger;
use PDO;

final class StateRepository
{
    public function __construct(private readonly PDO $db, private readonly ?Logger $logger = null) {}

    public function get(string $scope): ?array
    {
        $statement = $this->db->prepare('SELECT state_json FROM user_states WHERE scope_key=?');
        $statement->execute([$scope]);
        $row = $statement->fetch();
        return $row ? (json_decode($row['state_json'], true) ?: []) : null;
    }

    public function put(string $scope, array $state): void
    {
        $statement = $this->db->prepare('INSERT INTO user_states(scope_key,state_json,updated_at) VALUES(?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE state_json=VALUES(state_json),updated_at=UTC_TIMESTAMP()');
        $statement->execute([$scope, json_encode($state, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
    }

    public function updateAtomically(string $scope, callable $mutator): array
    {
        $this->db->beginTransaction();
        try {
            $this->db->prepare("INSERT IGNORE INTO user_states(scope_key,state_json,updated_at) VALUES(?,'{}',UTC_TIMESTAMP())")->execute([$scope]);
            $statement = $this->db->prepare('SELECT state_json FROM user_states WHERE scope_key=? FOR UPDATE');
            $statement->execute([$scope]);
            $current = json_decode((string) $statement->fetchColumn(), true) ?: [];
            $next = $mutator($current);
            if (!is_array($next)) throw new \UnexpectedValueException('State mutator must return an array.');
            $this->put($scope, $next);
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
        $scopeType = preg_match('/^(user|chat):/', $scope, $matches) ? $matches[1] : 'custom';
        $this->logger?->info('State transition committed', ['scope_type' => $scopeType]);
        return $next;
    }
}
