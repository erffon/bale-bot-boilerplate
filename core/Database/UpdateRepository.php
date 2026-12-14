<?php
declare(strict_types=1);
namespace App\Database;

use PDO;

final class UpdateRepository
{
    public function __construct(private readonly PDO $db) {}
    public function enqueue(array $update, string $source = 'webhook'): bool
    {
        if (!isset($update['update_id']) || !is_int($update['update_id'])) throw new \InvalidArgumentException('Update must contain an integer update_id.');
        $s = $this->db->prepare("INSERT IGNORE INTO updates (update_id,payload,source,status,created_at) VALUES (:id,:payload,:source,'pending',UTC_TIMESTAMP())");
        $s->execute(['id' => $update['update_id'], 'payload' => json_encode($update, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'source' => $source]);
        return $s->rowCount() === 1;
    }
    public function claim(int $id, int $lease = 60): bool
    {
        $s = $this->db->prepare("UPDATE updates SET status='processing',lease_until=DATE_ADD(UTC_TIMESTAMP(),INTERVAL :lease SECOND),attempts=attempts+1 WHERE update_id=:id AND (status='pending' OR (status='processing' AND lease_until<UTC_TIMESTAMP()))");
        $s->bindValue(':lease', $lease, PDO::PARAM_INT); $s->bindValue(':id', $id, PDO::PARAM_INT); $s->execute();
        return $s->rowCount() === 1;
    }
    public function complete(int $id): void
    {
        $s = $this->db->prepare("UPDATE updates SET status='processed',processed_at=UTC_TIMESTAMP(),lease_until=NULL,last_error=NULL WHERE update_id=?"); $s->execute([$id]);
    }
    public function fail(int $id, string $errorCode, int $maxAttempts = 8): void
    {
        $s = $this->db->prepare("UPDATE updates SET status=IF(attempts>=?,'failed','pending'),lease_until=NULL,last_error=? WHERE update_id=?");
        $s->execute([$maxAttempts, \App\Support\Text::truncate($errorCode, 120), $id]);
    }
    public function nextOffset(): int { return (int) $this->db->query('SELECT COALESCE(MAX(update_id),-1)+1 FROM updates')->fetchColumn(); }
    public function pending(int $limit = 100): array
    {
        $s = $this->db->prepare("SELECT update_id,payload FROM updates WHERE status='pending' OR (status='processing' AND lease_until<UTC_TIMESTAMP()) ORDER BY update_id LIMIT ?");
        $s->bindValue(1, $limit, PDO::PARAM_INT); $s->execute(); return $s->fetchAll();
    }
}
