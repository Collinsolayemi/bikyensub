<?php

namespace Adildata;

use mysqli;
use RuntimeException;

final class AjoService
{
    public function __construct(private mysqli $conn)
    {
        $this->prepare();
    }

    public function prepare(): void
    {
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS bikyensub_ajo_groups (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                code VARCHAR(32) NOT NULL UNIQUE,
                name VARCHAR(150) NOT NULL,
                contribution_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                frequency ENUM('daily','weekly','monthly') NOT NULL DEFAULT 'monthly',
                max_members INT NOT NULL DEFAULT 10,
                current_cycle INT NOT NULL DEFAULT 1,
                start_date DATE NULL,
                status ENUM('open','active','completed') NOT NULL DEFAULT 'open',
                created_by INT UNSIGNED NOT NULL DEFAULT 0,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS bikyensub_ajo_members (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                group_id INT UNSIGNED NOT NULL,
                user_id INT UNSIGNED NOT NULL,
                member_name VARCHAR(120) NOT NULL DEFAULT '',
                payout_order INT NOT NULL DEFAULT 1,
                total_contributed DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                has_received_payout TINYINT(1) NOT NULL DEFAULT 0,
                status ENUM('active','exited') NOT NULL DEFAULT 'active',
                joined_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_ajo_member (group_id, user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS bikyensub_ajo_contributions (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                reference VARCHAR(64) NOT NULL UNIQUE,
                group_id INT UNSIGNED NOT NULL,
                user_id INT UNSIGNED NOT NULL,
                cycle_number INT NOT NULL DEFAULT 1,
                amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                payment_method ENUM('wallet','transfer','card','cash') NOT NULL DEFAULT 'wallet',
                status ENUM('paid','pending') NOT NULL DEFAULT 'paid',
                paid_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_ajo_contrib_group (group_id, cycle_number)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    public function groups(?int $onlyUserId = null): array
    {
        if ($onlyUserId !== null && $onlyUserId > 0) {
            $stmt = $this->conn->prepare(
                "SELECT g.*, m.payout_order, m.total_contributed, m.has_received_payout,
                        (SELECT COUNT(*) FROM bikyensub_ajo_members mm WHERE mm.group_id=g.id AND mm.status='active') AS member_count
                   FROM bikyensub_ajo_groups g
                   INNER JOIN bikyensub_ajo_members m ON m.group_id=g.id AND m.user_id=? AND m.status='active'
                  ORDER BY g.id DESC"
            );
            $stmt->bind_param('i', $onlyUserId);
            $stmt->execute();
            $res = $stmt->get_result();
        } else {
            $res = $this->conn->query(
                "SELECT g.*,
                        (SELECT COUNT(*) FROM bikyensub_ajo_members mm WHERE mm.group_id=g.id AND mm.status='active') AS member_count
                   FROM bikyensub_ajo_groups g
                  ORDER BY g.id DESC"
            );
        }

        $rows = [];
        while ($res && ($row = $res->fetch_assoc())) {
            $row['id'] = (int) $row['id'];
            $row['contribution_amount'] = (float) $row['contribution_amount'];
            $row['max_members'] = (int) $row['max_members'];
            $row['current_cycle'] = (int) $row['current_cycle'];
            $row['member_count'] = (int) ($row['member_count'] ?? 0);
            $rows[] = $row;
        }
        return $rows;
    }

    public function createGroup(int $userId, string $memberName, array $input): array
    {
        $name = trim((string) ($input['name'] ?? ''));
        $amount = (float) ($input['contribution_amount'] ?? 0);
        if ($name === '' || $amount <= 0) {
            throw new RuntimeException('Group name and positive contribution_amount are required.', 422);
        }
        $frequency = strtolower(trim((string) ($input['frequency'] ?? 'monthly')));
        if (!in_array($frequency, ['daily', 'weekly', 'monthly'], true)) {
            $frequency = 'monthly';
        }
        $maxMembers = max(2, (int) ($input['max_members'] ?? 10));
        $startDate = !empty($input['start_date']) ? (string) $input['start_date'] : date('Y-m-d');
        $code = 'AJO-' . strtoupper(substr(md5($name . microtime(true)), 0, 6));

        $stmt = $this->conn->prepare(
            "INSERT INTO bikyensub_ajo_groups (code, name, contribution_amount, frequency, max_members, current_cycle, start_date, status, created_by)
             VALUES (?,?,?,?,?,1,?,'open',?)"
        );
        $stmt->bind_param('ssdsisi', $code, $name, $amount, $frequency, $maxMembers, $startDate, $userId);
        $stmt->execute();
        $groupId = (int) $this->conn->insert_id;

        if ($userId > 0) {
            $this->joinGroup($groupId, $userId, $memberName);
        }

        return [
            'id' => $groupId,
            'code' => $code,
            'name' => $name,
            'contribution_amount' => $amount,
            'frequency' => $frequency,
            'max_members' => $maxMembers,
            'current_cycle' => 1,
            'status' => 'open',
        ];
    }

    public function joinGroup(int $groupId, int $userId, string $memberName): array
    {
        $stmt = $this->conn->prepare("SELECT * FROM bikyensub_ajo_groups WHERE id=? LIMIT 1");
        $stmt->bind_param('i', $groupId);
        $stmt->execute();
        $group = $stmt->get_result()->fetch_assoc();
        if (!$group) {
            throw new RuntimeException('Ajo group not found.', 404);
        }

        $countRow = $this->conn->query("SELECT COUNT(*) AS c FROM bikyensub_ajo_members WHERE group_id={$groupId} AND status='active'")->fetch_assoc();
        $count = (int) ($countRow['c'] ?? 0);
        if ($count >= (int) $group['max_members']) {
            throw new RuntimeException('Ajo group is already full.', 422);
        }

        $order = $count + 1;
        $ins = $this->conn->prepare(
            "INSERT INTO bikyensub_ajo_members (group_id, user_id, member_name, payout_order, status)
             VALUES (?,?,?,?,'active')
             ON DUPLICATE KEY UPDATE status='active'"
        );
        $ins->bind_param('iisi', $groupId, $userId, $memberName, $order);
        $ins->execute();

        return ['group_id' => $groupId, 'user_id' => $userId, 'payout_order' => $order, 'status' => 'active'];
    }

    public function contribute(int $groupId, int $userId, array $input): array
    {
        $stmt = $this->conn->prepare("SELECT * FROM bikyensub_ajo_groups WHERE id=? LIMIT 1");
        $stmt->bind_param('i', $groupId);
        $stmt->execute();
        $group = $stmt->get_result()->fetch_assoc();
        if (!$group) {
            throw new RuntimeException('Ajo group not found.', 404);
        }

        $amount = (float) ($input['amount'] ?? $group['contribution_amount']);
        $cycle = max(1, (int) ($input['cycle_number'] ?? $group['current_cycle']));
        $method = strtolower(trim((string) ($input['payment_method'] ?? 'wallet')));
        if (!in_array($method, ['wallet', 'transfer', 'card', 'cash'], true)) {
            $method = 'wallet';
        }
        $reference = 'AJC-' . date('YmdHis') . '-' . random_int(100, 999);

        $ins = $this->conn->prepare(
            "INSERT INTO bikyensub_ajo_contributions (reference, group_id, user_id, cycle_number, amount, payment_method, status)
             VALUES (?,?,?,?,?,?,'paid')"
        );
        $ins->bind_param('siiids', $reference, $groupId, $userId, $cycle, $amount, $method);
        $ins->execute();

        $upd = $this->conn->prepare("UPDATE bikyensub_ajo_members SET total_contributed = total_contributed + ? WHERE group_id=? AND user_id=?");
        $upd->bind_param('dii', $amount, $groupId, $userId);
        $upd->execute();

        return [
            'reference' => $reference,
            'group_id' => $groupId,
            'cycle_number' => $cycle,
            'amount' => $amount,
            'payment_method' => $method,
            'status' => 'paid',
        ];
    }

    public function contributions(int $groupId): array
    {
        $stmt = $this->conn->prepare("SELECT * FROM bikyensub_ajo_contributions WHERE group_id=? ORDER BY id DESC LIMIT 100");
        $stmt->bind_param('i', $groupId);
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($row = $res->fetch_assoc()) {
            $row['id'] = (int) $row['id'];
            $row['group_id'] = (int) $row['group_id'];
            $row['user_id'] = (int) $row['user_id'];
            $row['cycle_number'] = (int) $row['cycle_number'];
            $row['amount'] = (float) $row['amount'];
            $rows[] = $row;
        }
        return $rows;
    }

    public function triggerPayout(int $groupId): array
    {
        $stmt = $this->conn->prepare("SELECT * FROM bikyensub_ajo_groups WHERE id=? LIMIT 1");
        $stmt->bind_param('i', $groupId);
        $stmt->execute();
        $group = $stmt->get_result()->fetch_assoc();
        if (!$group) {
            throw new RuntimeException('Ajo group not found.', 404);
        }

        $next = $this->conn->query(
            "SELECT * FROM bikyensub_ajo_members WHERE group_id={$groupId} AND status='active' AND has_received_payout=0 ORDER BY payout_order ASC LIMIT 1"
        )->fetch_assoc();
        if (!$next) {
            throw new RuntimeException('All active members have already received payouts.', 422);
        }

        $memberId = (int) $next['id'];
        $this->conn->query("UPDATE bikyensub_ajo_members SET has_received_payout=1 WHERE id={$memberId}");
        $this->conn->query("UPDATE bikyensub_ajo_groups SET current_cycle = current_cycle + 1, status='active' WHERE id={$groupId}");

        return [
            'group_id' => $groupId,
            'recipient_user_id' => (int) $next['user_id'],
            'recipient_name' => $next['member_name'],
            'payout_order' => (int) $next['payout_order'],
            'cycle_completed' => (int) $group['current_cycle'],
        ];
    }
}
