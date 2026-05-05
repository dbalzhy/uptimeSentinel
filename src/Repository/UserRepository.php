<?php

namespace App\Repository;

use PDO;

readonly class UserRepository
{
    /**
     * @param PDO $pdo
     */
    public function __construct(
        private PDO $pdo
    ) {}

    /**
     *  Saves or updates a user in the database.
     *  Uses an upsert logic (ON CONFLICT) to create a new user record
     *  or update the username if the chat_id already exists.
     *
     * @param int         $chatId
     * @param string|null $username
     *
     * @return void
     */
    public function saveUser(int $chatId, ?string $username): void
    {
        $sql = "INSERT INTO users (chat_id, username) 
                VALUES (:chat_id, :username) 
                ON CONFLICT (chat_id) DO UPDATE SET username = :username";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'chat_id'  => $chatId,
            'username' => $username
        ]);
    }

    /**
     * Finds a user by their Telegram chat ID.
     *
     * @param int $chatId
     *
     * @return array|null
     */
    public function findUser(int $chatId): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE chat_id = :chat_id");

        $stmt->execute(['chat_id' => $chatId]);
        $user = $stmt->fetch();

        return $user ?: null;
    }
}
