<?php

namespace Adildata;

use mysqli;
use RuntimeException;

final class PosService
{
    public function __construct(private mysqli $conn)
    {
        $this->prepare();
    }

    public function prepare(): void
    {
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS bikyensub_pos_products (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                sku VARCHAR(64) NOT NULL UNIQUE,
                name VARCHAR(150) NOT NULL,
                category VARCHAR(80) NOT NULL DEFAULT 'General',
                price DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                stock_qty INT NOT NULL DEFAULT 0,
                active TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS bikyensub_pos_orders (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                receipt_no VARCHAR(64) NOT NULL UNIQUE,
                cashier_id INT UNSIGNED NOT NULL DEFAULT 0,
                customer_name VARCHAR(120) NOT NULL DEFAULT 'Walk-in Customer',
                customer_phone VARCHAR(40) NOT NULL DEFAULT '',
                subtotal DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                discount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                tax DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                total_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                payment_method ENUM('cash','card','wallet','transfer') NOT NULL DEFAULT 'cash',
                status ENUM('completed','voided','refunded') NOT NULL DEFAULT 'completed',
                items_json LONGTEXT NOT NULL,
                notes VARCHAR(255) NOT NULL DEFAULT '',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_pos_cashier (cashier_id),
                INDEX idx_pos_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    public function products(bool $activeOnly = true): array
    {
        $sql = $activeOnly
            ? "SELECT * FROM bikyensub_pos_products WHERE active = 1 ORDER BY name ASC"
            : "SELECT * FROM bikyensub_pos_products ORDER BY id DESC";
        $res = $this->conn->query($sql);
        $rows = [];
        while ($res && ($row = $res->fetch_assoc())) {
            $row['id'] = (int) $row['id'];
            $row['price'] = (float) $row['price'];
            $row['stock_qty'] = (int) $row['stock_qty'];
            $row['active'] = (int) $row['active'];
            $rows[] = $row;
        }
        return $rows;
    }

    public function saveProduct(array $input): array
    {
        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '') {
            throw new RuntimeException('Product name is required.', 422);
        }
        $sku = trim((string) ($input['sku'] ?? 'POS-' . strtoupper(substr(md5($name . microtime(true)), 0, 8))));
        $category = trim((string) ($input['category'] ?? 'General')) ?: 'General';
        $price = max(0, (float) ($input['price'] ?? 0));
        $stockQty = max(0, (int) ($input['stock_qty'] ?? 0));
        $active = isset($input['active']) ? (int) (bool) $input['active'] : 1;
        $id = (int) ($input['id'] ?? 0);

        if ($id > 0) {
            $stmt = $this->conn->prepare("UPDATE bikyensub_pos_products SET sku=?, name=?, category=?, price=?, stock_qty=?, active=? WHERE id=?");
            $stmt->bind_param('sssdiii', $sku, $name, $category, $price, $stockQty, $active, $id);
            $stmt->execute();
        } else {
            $stmt = $this->conn->prepare("INSERT INTO bikyensub_pos_products (sku, name, category, price, stock_qty, active) VALUES (?,?,?,?,?,?)");
            $stmt->bind_param('sssdii', $sku, $name, $category, $price, $stockQty, $active);
            $stmt->execute();
            $id = (int) $this->conn->insert_id;
        }

        return ['id' => $id, 'sku' => $sku, 'name' => $name, 'category' => $category, 'price' => $price, 'stock_qty' => $stockQty, 'active' => $active];
    }

    public function checkout(int $cashierId, array $input): array
    {
        $items = $input['items'] ?? [];
        if (!is_array($items) || empty($items)) {
            throw new RuntimeException('At least one cart item is required.', 422);
        }

        $resolvedItems = [];
        $subtotal = 0.0;

        foreach ($items as $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            $qty = max(1, (int) ($item['qty'] ?? $item['quantity'] ?? 1));

            if ($productId > 0) {
                $stmt = $this->conn->prepare("SELECT id, sku, name, price, stock_qty FROM bikyensub_pos_products WHERE id=? AND active=1 LIMIT 1");
                $stmt->bind_param('i', $productId);
                $stmt->execute();
                $product = $stmt->get_result()->fetch_assoc();
                if (!$product) {
                    throw new RuntimeException("Product #{$productId} not found or inactive.", 404);
                }
                if ((int) $product['stock_qty'] < $qty) {
                    throw new RuntimeException("Insufficient stock for {$product['name']}.", 422);
                }
                $unitPrice = (float) $product['price'];
                $lineTotal = round($unitPrice * $qty, 2);
                $subtotal += $lineTotal;

                $upd = $this->conn->prepare("UPDATE bikyensub_pos_products SET stock_qty = stock_qty - ? WHERE id=?");
                $upd->bind_param('ii', $qty, $productId);
                $upd->execute();

                $resolvedItems[] = [
                    'product_id' => (int) $product['id'],
                    'sku' => $product['sku'],
                    'name' => $product['name'],
                    'qty' => $qty,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ];
            } else {
                $name = trim((string) ($item['name'] ?? 'Custom Item'));
                $unitPrice = max(0, (float) ($item['unit_price'] ?? $item['price'] ?? 0));
                $lineTotal = round($unitPrice * $qty, 2);
                $subtotal += $lineTotal;
                $resolvedItems[] = [
                    'product_id' => 0,
                    'sku' => 'CUSTOM',
                    'name' => $name,
                    'qty' => $qty,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ];
            }
        }

        $discount = max(0, (float) ($input['discount'] ?? 0));
        $tax = max(0, (float) ($input['tax'] ?? 0));
        $total = max(0, round($subtotal - $discount + $tax, 2));
        $method = strtolower(trim((string) ($input['payment_method'] ?? 'cash')));
        if (!in_array($method, ['cash', 'card', 'wallet', 'transfer'], true)) {
            $method = 'cash';
        }
        $customerName = trim((string) ($input['customer_name'] ?? 'Walk-in Customer')) ?: 'Walk-in Customer';
        $customerPhone = trim((string) ($input['customer_phone'] ?? ''));
        $notes = trim((string) ($input['notes'] ?? ''));
        $receiptNo = 'POS-' . date('YmdHis') . '-' . random_int(100, 999);
        $itemsJson = json_encode($resolvedItems);

        $stmt = $this->conn->prepare(
            "INSERT INTO bikyensub_pos_orders (receipt_no, cashier_id, customer_name, customer_phone, subtotal, discount, tax, total_amount, payment_method, status, items_json, notes)
             VALUES (?,?,?,?,?,?,?,?,?,'completed',?,?)"
        );
        $stmt->bind_param('sisssddddss', $receiptNo, $cashierId, $customerName, $customerPhone, $subtotal, $discount, $tax, $total, $method, $itemsJson, $notes);
        $stmt->execute();

        return [
            'id' => (int) $this->conn->insert_id,
            'receipt_no' => $receiptNo,
            'customer_name' => $customerName,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'tax' => $tax,
            'total_amount' => $total,
            'payment_method' => $method,
            'status' => 'completed',
            'items' => $resolvedItems,
        ];
    }

    public function orders(int $limit = 50, ?string $status = null): array
    {
        $limit = max(1, min(200, $limit));
        if ($status !== null && in_array($status, ['completed', 'voided', 'refunded'], true)) {
            $stmt = $this->conn->prepare("SELECT * FROM bikyensub_pos_orders WHERE status=? ORDER BY id DESC LIMIT ?");
            $stmt->bind_param('si', $status, $limit);
        } else {
            $stmt = $this->conn->prepare("SELECT * FROM bikyensub_pos_orders ORDER BY id DESC LIMIT ?");
            $stmt->bind_param('i', $limit);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($row = $res->fetch_assoc()) {
            $row['id'] = (int) $row['id'];
            $row['subtotal'] = (float) $row['subtotal'];
            $row['discount'] = (float) $row['discount'];
            $row['tax'] = (float) $row['tax'];
            $row['total_amount'] = (float) $row['total_amount'];
            $row['items'] = json_decode((string) $row['items_json'], true) ?: [];
            unset($row['items_json']);
            $rows[] = $row;
        }
        return $rows;
    }

    public function voidOrder(string $receiptOrId, string $newStatus = 'voided'): array
    {
        if (!in_array($newStatus, ['voided', 'refunded'], true)) {
            $newStatus = 'voided';
        }
        $stmt = $this->conn->prepare("UPDATE bikyensub_pos_orders SET status=? WHERE id=? OR receipt_no=?");
        $id = ctype_digit($receiptOrId) ? (int) $receiptOrId : 0;
        $stmt->bind_param('sis', $newStatus, $id, $receiptOrId);
        $stmt->execute();
        if ($stmt->affected_rows === 0) {
            throw new RuntimeException('POS order not found.', 404);
        }
        return ['receipt_or_id' => $receiptOrId, 'status' => $newStatus];
    }

    public function summary(): array
    {
        $today = $this->conn->query(
            "SELECT COUNT(*) AS count, COALESCE(SUM(total_amount),0) AS revenue
               FROM bikyensub_pos_orders
              WHERE status='completed' AND DATE(created_at)=CURDATE()"
        )->fetch_assoc();

        $all = $this->conn->query(
            "SELECT COUNT(*) AS count, COALESCE(SUM(total_amount),0) AS revenue
               FROM bikyensub_pos_orders
              WHERE status='completed'"
        )->fetch_assoc();

        return [
            'today_orders' => (int) ($today['count'] ?? 0),
            'today_revenue' => (float) ($today['revenue'] ?? 0),
            'total_orders' => (int) ($all['count'] ?? 0),
            'total_revenue' => (float) ($all['revenue'] ?? 0),
        ];
    }
}
