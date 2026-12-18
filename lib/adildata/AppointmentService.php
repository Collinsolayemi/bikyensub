<?php

namespace Adildata;

use mysqli;
use RuntimeException;

final class AppointmentService
{
    public function __construct(private mysqli $conn)
    {
        $this->prepare();
    }

    public function prepare(): void
    {
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS bikyensub_appointment_services (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(150) NOT NULL,
                category VARCHAR(80) NOT NULL DEFAULT 'General',
                duration_minutes INT NOT NULL DEFAULT 30,
                price DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                active TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS bikyensub_appointments (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                reference VARCHAR(64) NOT NULL UNIQUE,
                user_id INT UNSIGNED NOT NULL DEFAULT 0,
                service_id INT UNSIGNED NOT NULL,
                service_name VARCHAR(150) NOT NULL,
                customer_name VARCHAR(120) NOT NULL,
                customer_phone VARCHAR(40) NOT NULL DEFAULT '',
                appointment_date DATE NOT NULL,
                time_slot VARCHAR(30) NOT NULL,
                amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                status ENUM('pending','confirmed','completed','cancelled') NOT NULL DEFAULT 'pending',
                notes VARCHAR(255) NOT NULL DEFAULT '',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_apt_user (user_id),
                INDEX idx_apt_date (appointment_date),
                INDEX idx_apt_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    public function services(bool $activeOnly = true): array
    {
        $sql = $activeOnly
            ? "SELECT * FROM bikyensub_appointment_services WHERE active=1 ORDER BY name ASC"
            : "SELECT * FROM bikyensub_appointment_services ORDER BY id DESC";
        $res = $this->conn->query($sql);
        $rows = [];
        while ($res && ($row = $res->fetch_assoc())) {
            $row['id'] = (int) $row['id'];
            $row['duration_minutes'] = (int) $row['duration_minutes'];
            $row['price'] = (float) $row['price'];
            $row['active'] = (int) $row['active'];
            $rows[] = $row;
        }
        return $rows;
    }

    public function saveService(array $input): array
    {
        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '') {
            throw new RuntimeException('Service name is required.', 422);
        }
        $category = trim((string) ($input['category'] ?? 'General')) ?: 'General';
        $duration = max(5, (int) ($input['duration_minutes'] ?? 30));
        $price = max(0, (float) ($input['price'] ?? 0));
        $active = isset($input['active']) ? (int) (bool) $input['active'] : 1;
        $id = (int) ($input['id'] ?? 0);

        if ($id > 0) {
            $stmt = $this->conn->prepare("UPDATE bikyensub_appointment_services SET name=?, category=?, duration_minutes=?, price=?, active=? WHERE id=?");
            $stmt->bind_param('ssidii', $name, $category, $duration, $price, $active, $id);
            $stmt->execute();
        } else {
            $stmt = $this->conn->prepare("INSERT INTO bikyensub_appointment_services (name, category, duration_minutes, price, active) VALUES (?,?,?,?,?)");
            $stmt->bind_param('ssidi', $name, $category, $duration, $price, $active);
            $stmt->execute();
            $id = (int) $this->conn->insert_id;
        }

        return ['id' => $id, 'name' => $name, 'category' => $category, 'duration_minutes' => $duration, 'price' => $price, 'active' => $active];
    }

    public function book(int $userId, array $input): array
    {
        $serviceId = (int) ($input['service_id'] ?? 0);
        $date = trim((string) ($input['appointment_date'] ?? ''));
        $slot = trim((string) ($input['time_slot'] ?? ''));
        $customerName = trim((string) ($input['customer_name'] ?? ''));
        $customerPhone = trim((string) ($input['customer_phone'] ?? ''));
        $notes = trim((string) ($input['notes'] ?? ''));

        if ($serviceId < 1 || $date === '' || $slot === '' || $customerName === '') {
            throw new RuntimeException('service_id, customer_name, appointment_date, and time_slot are required.', 422);
        }

        $stmt = $this->conn->prepare("SELECT id, name, price FROM bikyensub_appointment_services WHERE id=? AND active=1 LIMIT 1");
        $stmt->bind_param('i', $serviceId);
        $stmt->execute();
        $service = $stmt->get_result()->fetch_assoc();
        if (!$service) {
            throw new RuntimeException('Appointment service not found.', 404);
        }

        $reference = 'APT-' . date('YmdHis') . '-' . random_int(100, 999);
        $amount = (float) $service['price'];

        $ins = $this->conn->prepare(
            "INSERT INTO bikyensub_appointments (reference, user_id, service_id, service_name, customer_name, customer_phone, appointment_date, time_slot, amount, status, notes)
             VALUES (?,?,?,?,?,?,?,?,?,'pending',?)"
        );
        $ins->bind_param('siisssssds', $reference, $userId, $serviceId, $service['name'], $customerName, $customerPhone, $date, $slot, $amount, $notes);
        $ins->execute();

        return [
            'id' => (int) $this->conn->insert_id,
            'reference' => $reference,
            'service_id' => $serviceId,
            'service_name' => $service['name'],
            'customer_name' => $customerName,
            'appointment_date' => $date,
            'time_slot' => $slot,
            'amount' => $amount,
            'status' => 'pending',
        ];
    }

    public function list(?int $userId = null, ?string $status = null, int $limit = 50): array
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
        if ($status !== null && in_array($status, ['pending', 'confirmed', 'completed', 'cancelled'], true)) {
            $where[] = 'status = ?';
            $types .= 's';
            $params[] = $status;
        }

        $sql = 'SELECT * FROM bikyensub_appointments' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY appointment_date DESC, id DESC LIMIT ?';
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
            $row['service_id'] = (int) $row['service_id'];
            $row['amount'] = (float) $row['amount'];
            $rows[] = $row;
        }
        return $rows;
    }

    public function updateStatus(string $idOrRef, string $status, ?int $onlyUserId = null): array
    {
        if (!in_array($status, ['pending', 'confirmed', 'completed', 'cancelled'], true)) {
            throw new RuntimeException('Invalid appointment status.', 422);
        }
        $id = ctype_digit($idOrRef) ? (int) $idOrRef : 0;

        if ($onlyUserId !== null) {
            $stmt = $this->conn->prepare("UPDATE bikyensub_appointments SET status=? WHERE (id=? OR reference=?) AND user_id=?");
            $stmt->bind_param('sisi', $status, $id, $idOrRef, $onlyUserId);
        } else {
            $stmt = $this->conn->prepare("UPDATE bikyensub_appointments SET status=? WHERE id=? OR reference=?");
            $stmt->bind_param('sis', $status, $id, $idOrRef);
        }
        $stmt->execute();
        if ($stmt->affected_rows === 0) {
            throw new RuntimeException('Appointment not found.', 404);
        }

        return ['reference_or_id' => $idOrRef, 'status' => $status];
    }
}
