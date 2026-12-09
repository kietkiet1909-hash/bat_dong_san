<?php
declare(strict_types=1);

final class Inquiry
{
    public function __construct(private PDO $db) {}

    public function create(int $propertyId, ?int $userId, string $name, string $email, string $phone, string $message): void
    {
        $stmt = $this->db->prepare('INSERT INTO inquiries (property_id,user_id,name,email,phone,message) VALUES (?,?,?,?,?,?)');
        $stmt->execute([$propertyId,$userId,$name,mb_strtolower($email),$phone,$message]);
    }

    public function forOwner(int $ownerId): array
    {
        $stmt = $this->db->prepare('SELECT i.*,p.title AS property_title FROM inquiries i JOIN properties p ON p.id=i.property_id WHERE p.user_id=? ORDER BY i.created_at DESC LIMIT 100');
        $stmt->execute([$ownerId]);
        return $stmt->fetchAll();
    }
}
