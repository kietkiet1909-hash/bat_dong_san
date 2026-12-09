<?php
declare(strict_types=1);

final class Property
{
    public function __construct(private PDO $db) {}

    public function search(array $filters, int $page, string $language, ?int $userId = null, bool $allStatuses = false): array
    {
        $limit = 9;
        $offset = ($page - 1) * $limit;
        [$where, $values] = $this->filters($filters, $userId, $allStatuses, true);
        array_unshift($values, $language);
        $sql = "SELECT p.*, COALESCE(t.title,p.title) AS display_title, COALESCE(t.description,p.description) AS display_description, COALESCE(t.city,p.city) AS display_city, EXISTS(SELECT 1 FROM favorites f WHERE f.property_id=p.id AND f.user_id=" . (int) ($userId ?? 0) . ') AS is_favorite FROM properties p LEFT JOIN property_translations t ON t.property_id=p.id AND t.language=? WHERE ' . $where . ' ORDER BY p.created_at DESC LIMIT ' . $limit . ' OFFSET ' . $offset;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($values);
        return $stmt->fetchAll();
    }

    private function filters(array $filters, ?int $userId, bool $allStatuses, bool $translated): array
    {
        $where = $allStatuses ? '1=1' : "p.status = 'published'";
        $values = [];
        if (!empty($filters['q'])) {
            $where .= $translated
                ? ' AND (COALESCE(t.title,p.title) LIKE ? OR COALESCE(t.city,p.city) LIKE ? OR COALESCE(t.address,p.address) LIKE ?)'
                : ' AND (p.title LIKE ? OR p.city LIKE ? OR p.address LIKE ?)';
            $term = '%' . $filters['q'] . '%';
            array_push($values, $term, $term, $term);
        }
        if (in_array($filters['type'] ?? '', ['sale', 'rent'], true)) {
            $where .= ' AND p.listing_type = ?';
            $values[] = $filters['type'];
        }
        if (in_array($filters['kind'] ?? '', ['apartment', 'house', 'land', 'villa', 'commercial'], true)) {
            $where .= ' AND p.property_type = ?';
            $values[] = $filters['kind'];
        }
        if (ctype_digit((string) ($filters['min_price'] ?? '')) && (int) $filters['min_price'] > 0) {
            $where .= ' AND p.price >= ?';
            $values[] = (int) $filters['min_price'];
        }
        if (ctype_digit((string) ($filters['max_price'] ?? '')) && (int) $filters['max_price'] > 0) {
            $where .= ' AND p.price <= ?';
            $values[] = (int) $filters['max_price'];
        }
        if ($userId !== null) {
            $where .= ' AND p.user_id = ?';
            $values[] = $userId;
        }
        return [$where, $values];
    }

    public function count(array $filters, string $language, ?int $userId = null, bool $allStatuses = false): int
    {
        [$where, $values] = $this->filters($filters, $userId, $allStatuses, true);
        array_unshift($values, $language);
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM properties p LEFT JOIN property_translations t ON t.property_id=p.id AND t.language=? WHERE ' . $where);
        $stmt->execute($values);
        return (int) $stmt->fetchColumn();
    }

    public function find(int $id, string $language, ?int $userId = null): ?array
    {
        $stmt = $this->db->prepare("SELECT p.*, u.name AS owner_name, COALESCE(t.title,p.title) AS display_title, COALESCE(t.description,p.description) AS display_description, COALESCE(t.city,p.city) AS display_city, EXISTS(SELECT 1 FROM favorites f WHERE f.property_id=p.id AND f.user_id=?) AS is_favorite FROM properties p JOIN users u ON u.id=p.user_id LEFT JOIN property_translations t ON t.property_id=p.id AND t.language=? WHERE p.id=? LIMIT 1");
        $stmt->execute([$userId ?? 0, $language, $id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data, int $ownerId): int
    {
        $stmt = $this->db->prepare('INSERT INTO properties (user_id,source_language,title,description,listing_type,property_type,price,area,bedrooms,bathrooms,address,city,status,image_url) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([$ownerId,$data['source_language'],$data['title'],$data['description'],$data['listing_type'],$data['property_type'],$data['price'],$data['area'],$data['bedrooms'],$data['bathrooms'],$data['address'],$data['city'],'pending',$data['image_url'] ?: null]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data, int $ownerId, bool $admin = false): bool
    {
        $sql = 'UPDATE properties SET title=?,description=?,listing_type=?,property_type=?,price=?,area=?,bedrooms=?,bathrooms=?,address=?,city=?,image_url=? WHERE id=?';
        $params = [$data['title'],$data['description'],$data['listing_type'],$data['property_type'],$data['price'],$data['area'],$data['bedrooms'],$data['bathrooms'],$data['address'],$data['city'],$data['image_url'] ?: null,$id];
        if (!$admin) {
            $sql .= ' AND user_id=?';
            $params[] = $ownerId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount() > 0;
    }

    public function delete(int $id, int $ownerId, bool $admin = false): bool
    {
        $sql = 'DELETE FROM properties WHERE id=?';
        $params = [$id];
        if (!$admin) {
            $sql .= ' AND user_id=?';
            $params[] = $ownerId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount() > 0;
    }

    public function setStatus(int $id, string $status): void
    {
        $stmt = $this->db->prepare('UPDATE properties SET status=? WHERE id=?');
        $stmt->execute([$status,$id]);
    }

    public function toggleFavorite(int $userId, int $propertyId): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM favorites WHERE user_id=? AND property_id=?');
        $stmt->execute([$userId,$propertyId]);
        if ($stmt->fetchColumn()) {
            $stmt = $this->db->prepare('DELETE FROM favorites WHERE user_id=? AND property_id=?');
            $stmt->execute([$userId,$propertyId]);
            return false;
        }
        $stmt = $this->db->prepare('INSERT IGNORE INTO favorites (user_id,property_id) VALUES (?,?)');
        $stmt->execute([$userId,$propertyId]);
        return true;
    }

    public function favorites(int $userId, string $language): array
    {
        $stmt = $this->db->prepare("SELECT p.*, COALESCE(t.title,p.title) AS display_title, COALESCE(t.city,p.city) AS display_city FROM favorites f JOIN properties p ON p.id=f.property_id LEFT JOIN property_translations t ON t.property_id=p.id AND t.language=? WHERE f.user_id=? AND p.status='published' ORDER BY f.created_at DESC");
        $stmt->execute([$language,$userId]);
        return $stmt->fetchAll();
    }

    public function stats(): array
    {
        return [
            'total' => (int) $this->db->query('SELECT COUNT(*) FROM properties')->fetchColumn(),
            'pending' => (int) $this->db->query("SELECT COUNT(*) FROM properties WHERE status='pending'")->fetchColumn(),
            'published' => (int) $this->db->query("SELECT COUNT(*) FROM properties WHERE status='published'")->fetchColumn(),
        ];
    }
}
