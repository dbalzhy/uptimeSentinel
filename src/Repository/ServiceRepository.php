<?php

namespace App\Repository;

use PDO;

readonly class ServiceRepository
{
    /**
     * @param PDO $pdo
     */
    public function __construct(
        private PDO $pdo
    ) {}

    /**
     *  Adds a new service URL for the specified chat ID.
     *  Returns the ID of the newly created service.
     *
     * @param int    $chatId
     * @param string $url
     *
     * @return int
     */
    public function addService(int $chatId, string $url): int
    {
        $sql = "INSERT INTO services (user_id, url) 
            SELECT id, :url FROM users WHERE chat_id = :chat_id
            RETURNING id";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'url' => $url,
            'chat_id' => $chatId
        ]);

        return (int)$stmt->fetchColumn();
    }

    /**
     * Retrieves all services associated with a specific chat ID.
     *
     * @param int $chatId
     *
     * @return array
     */
    public function getServicesByChatId(int $chatId): array
    {
        $sql = "SELECT s.* FROM services s 
                JOIN users u ON s.user_id = u.id 
                WHERE u.chat_id = :chat_id";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['chat_id' => $chatId]);

        return $stmt->fetchAll();
    }

    /**
     * Checks if a specific service URL already exists for a chat ID.
     *
     * @param int    $chatId
     * @param string $url
     *
     * @return bool
     */
    public function isServiceExists(int $chatId, string $url): bool
    {
        $sql = "SELECT EXISTS (
            SELECT 1 FROM services s 
            JOIN users u ON s.user_id = u.id 
            WHERE u.chat_id = :chat_id AND s.url = :url
        )";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'chat_id' => $chatId,
            'url' => $url
        ]);

        return (bool) $stmt->fetchColumn();
    }

    /**
     * Retrieves the last status of the service by its ID.
     *
     * @param int $serviceId
     *
     * @return string|null
     */
    public function getLastStatus(int $serviceId): ?string
    {
        $stmt = $this->pdo->prepare("SELECT status FROM services WHERE id = :id");

        $stmt->execute(['id' => $serviceId]);
        $result = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $result ? $result['status'] : null;
    }

    /**
     * Updates the status and the last_check timestamp for a service.
     *
     * @param int    $id
     * @param string $status
     *
     * @return void
     */
    public function updateStatus(int $id, string $status): void
    {
        $stmt = $this->pdo->prepare("
        UPDATE services 
        SET status = :status, last_check = NOW() 
        WHERE id = :id
    ");

        $stmt->execute([
            'status' => $status,
            'id' => $id
        ]);
    }

    /**
     * Updates only the last_check timestamp for a service.
     *
     * @param int $id
     *
     * @return void
     */
    public function updateLastCheck(int $id): void
    {
        $stmt = $this->pdo->prepare("
        UPDATE services 
        SET last_check = NOW() 
        WHERE id = :id
    ");

        $stmt->execute([
            'id' => $id
        ]);
    }
}
