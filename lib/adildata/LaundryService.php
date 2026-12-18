<?php

namespace Adildata;

use mysqli;
use RuntimeException;

final class LaundryService
{
    public function __construct(private mysqli $conn)
    {
        $this->prepare();
    }

    public function prepare(): void
    {
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS bikyensub_laundry_services (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                item_name VARCHAR(120) NOT NULL,
                service_type ENUM('wash_fold','dry_clean','iron_only','express') NOT NULL DEFAULT 'wash_fold',
                price DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                active TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS bikyensub_laundry_orders (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                reference VARCHAR(64) NOT NULL UNIQUE,
                user_id INT UNSIGNED NOT NULL DEFAULT 0,
                customer_name VARCHAR(120) NOT NULL,
                customer_phone VARCHAR(40) NOT NULL DEFAULT '',
                pickup_address VARCHAR(255) NOT NULL DEFAULT '',
                pickup_date DATE NULL,
                delivery_date DATE NULL,
                items_json LONGTEXT NOT NULL,
                total_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                status ENUM('pending','picked_up','washing','ironing','ready','delivered','cancelled') NOT NULL DEFAULT 'pending',
                notes VARCHAR(255) NOT NULL DEFAULT '',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_lnd_user (user_id),
                INDEX idx_lnd_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    public function services(bool $activeOnly = true): array
    {
        $sql = $activeOnly
            ? "SELECT * FROM bikyensub_laundry_services WHERE active=1 ORDER BY item_name ASC"
            : "SELECT * FROM bikyensub_laundry_services ORDER BY id DESC";
        $res = $this->conn->query($sql);
        $rows = [];
        while ($res && ($row = $res->fetch_assoc())) {
            $row['id'] = (int) $row['id'];
            $row['price'] = (float) $row['price'];
            $row['active'] = (int) $row['active'];
            $rows[] = $row;
        }
        return $rows;
    }

    public function saveService(array $input): array
    {
        $itemName = trim((string) ($input['item_name'] ?? ''));
        if ($itemName === '') {
            throw new RuntimeException('item_name is required.', 422);
        }
        $serviceType = strtolower(trim((string) ($input['service_type'] ?? 'wash_fold')));
        if (!in_array($serviceType, ['wash_fold', 'dry_clean', 'iron_only', 'express'], true)) {
            $serviceType = 'wash_fold';
        }
        $price = max(0, (float) ($input['price'] ?? 0));
        $active = isset($input['active']) ? (int) (bool) $input['active'] : 1;
        $id = (int) ($input['id'] ?? 0);

        if ($id > 0) {
            $stmt = $this->conn->prepare("UPDATE bikyensub_laundry_services SET item_name=?, service_type=?, price=?, active=? WHERE id=?");
            $stmt->bind_param('ssdii', $itemName, $serviceType, $price, $active, $id);
            $stmt->execute();
        } else {
            $stmt = $this->conn->prepare("INSERT INTO bikyensub_laundry_services (item_name, service_type, price, active) VALUES (?,?,?,?)");
            $stmt->bind_param('ssdi', $itemName, $serviceType, $price, $active);
            $stmt->execute();
            $id = (int) $this->conn->insert_id;
        }

        return ['id' => $id, 'item_name' => $itemName, 'service_type' => $serviceType, 'price' => $price, 'active' => $active];
    }

    public function createOrder(int $userId, array $input): array
    {
        $customerName = trim((string) ($input['customer_name'] ?? ''));
        $items = $input['items'] ?? [];
        if ($customerName === '' || !is_array($items) || empty($items)) {
            throw new RuntimeException('customer_name and at least one laundry item are required.', 422);
        }

        $resolved = [];
        $total = 0.0;

        foreach ($items as $item) {
            $serviceId = (int) ($item['service_id'] ?? 0);
            $qty = max(1, (int) ($item['qty'] ?? $item['quantity'] ?? 1));
            if ($serviceId > 0) {
                $stmt = $this->conn->prepare("SELECT id, item_name, service_type, price FROM bikyensub_laundry_services WHERE id=? AND active=1 LIMIT 1");
                $stmt->bind_param('i', $serviceId);
                $stmt->execute();
                $svc = $stmt->get_result()->fetch_assoc();
                if (!$svc) {
                    throw new RuntimeException("Laundry service #{$serviceId} not found.", 404);
                }
                $unit = (float) $svc['price'];
                $line = round($unit * $qty, 2);
                $total += $line;
                $resolved[] = [
                    'service_id' => (int) $svc['id'],
                    'item_name' => $svc['item_name'],
                    'service_type' => $svc['service_type'],
                    'qty' => $qty,
                    'unit_price' => $unit,
                    'line_total' => $line,
                ];
            } else {
                $itemName = trim((string) ($item['item_name'] ?? 'Garment'));
                $unit = max(0, (float) ($item['unit_price'] ?? $item['price'] ?? 0));
                $line = round($unit * $qty, 2);
                $total += $line;
                $resolved[] = [
                    'service_id' => 0,
                    'item_name' => $itemName,
                    'service_type' => (string) ($item['service_type'] ?? 'wash_fold'),
                    'qty' => $qty,
                    'unit_price' => $unit,
                    'line_total' => $line,
                ];
            }
        }

        $reference = 'LND-' . date('YmdHis') . '-' . random_int(100, 999);
        $phone = trim((string) ($input['customer_phone'] ?? ''));
        $address = trim((string) ($input['pickup_address'] ?? ''));
        $pickupDate = !empty($input['pickup_date']) ? (string) $input['pickup_date'] : date('Y-m-d');
        $deliveryDate = !empty($input['delivery_date']) ? (string) $input['delivery_date'] : date('Y-m-d', strtotime('+2 days'));
        $notes = trim((string) ($input['notes'] ?? ''));
        $itemsJson = json_encode($resolved);

        $stmt = $this->conn->prepare(
            "INSERT INTO bikyensub_laundry_orders (reference, user_id, customer_name, customer_phone, pickup_address, pickup_date, delivery_date, items_json, total_amount, status, notes)
             VALUES (?,?,?,?,?,?,?,?,?,'pending',?)"
        );
        $stmt->bind_param('sissssssds', $reference, $userId, $customerName, $phone, $address, $pickupDate, $deliveryDate, $itemsJson, $total, $notes);
        $stmt->execute();

        return [
            'id' => (int) $this->conn->insert_id,
            'reference' => $reference,
            'customer_name' => $customerName,
            'pickup_date' => $pickupDate,
            'delivery_date' => $deliveryDate,
            'total_amount' => $total,
            'status' => 'pending',
            'items' => $resolved,
        ];
    }

    public function orders(?int $userId = null, ?string $status = null, int $limit = 50): array
    {
        $limit = max(1, min(200, $limit));
        $where = [];
        $types = '';
        $params = [];

        if ($userId !== null && $userId > 0) {
            $where[] = 'user_id = ?';
            $types .= 'i';
            $params[] = $userId;
        }
        if ($status !== null && in_array($status, ['pending', 'picked_up', 'washing', 'ironing', 'ready', 'delivered', 'cancelled'], true)) {
            $where[] = 'status = ?';
            $types .= 's';
            $params[] = $status;
        }

        $sql = 'SELECT * FROM bikyensub_laundry_orders' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY id DESC LIMIT ?';
        $types .= 'i';
        $params[] = $limit;

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();

        $rows = [];
        while ($row = $res->fetch_assoc()) {
            $row['id'] = (int) $row['id'];
            $row['user_id'] = (int) $row['user_id'];
            $row['total_amount'] = (float) $row['total_amount'];
            $row['items'] = json_decode((string) $row['items_json'], true) ?: [];
            unset($row['items_json']);
            $rows[] = $row;
        }
        return $rows;
    }

    public function updateStatus(string $idOrRef, string $status, ?int $onlyUserId = null): array
    {
        $allowed = ['pending', 'picked_up', 'washing', 'ironing', 'ready', 'delivered', 'cancelled'];
        if (!in_array($status, $allowed, true)) {
            throw new RuntimeException('Invalid laundry order status.', 422);
        }
        $id = ctype_digit($idOrRef) ? (int) $idOrRef : 0;

        if ($onlyUserId !== null) {
            $stmt = $this->conn->prepare("UPDATE bikyensub_laundry_orders SET status=? WHERE (id=? OR reference=?) AND user_id=?");
            $stmt->bind_param('sisi', $status, $id, $idOrRef, $onlyUserId);
        } else {
            $stmt = $this->conn->prepare("UPDATE bikyensub_laundry_orders SET status=? WHERE id=? OR reference=?");
            $stmt->bind_param('sis', $status, $id, $idOrRef);
        }
        $stmt->execute();
        if ($stmt->affected_rows === 0) {
            throw new RuntimeException('Laundry order not found.', 404);
        }

        return ['reference_or_id' => $idOrRef, 'status' => $status];
    }
}
