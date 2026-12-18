<?php
require_once '../inc/user_session.inc.php';
require_once __DIR__ . '/../inc/restored-dashboard.inc.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../lib/adildata/PosService.php';
adildata_restored_dashboard($Auth);

$PAGE_TITLE = 'Point of Sale (POS)';
$URL_NAME = 'dashboard/pos';

$conn = adildata_db_connect();
$pos = new \Adildata\PosService($conn);

$flash = '';
$flashErr = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    try {
        if ($act === 'add_product') {
            $pos->saveProduct($_POST);
            $flash = 'POS product saved.';
        } elseif ($act === 'checkout') {
            $order = $pos->checkout((int) $Auth->id, [
                'customer_name' => $_POST['customer_name'] ?? 'Walk-in Customer',
                'payment_method' => $_POST['payment_method'] ?? 'cash',
                'discount' => $_POST['discount'] ?? 0,
                'items' => [[
                    'product_id' => (int) ($_POST['product_id'] ?? 0),
                    'qty' => (int) ($_POST['qty'] ?? 1),
                ]],
            ]);
            $flash = 'Sale completed: ' . $order['receipt_no'] . ' (₦' . number_format($order['total_amount'], 2) . ')';
        } elseif ($act === 'void' && !empty($_POST['receipt_no'])) {
            $pos->voidOrder((string) $_POST['receipt_no'], 'voided');
            $flash = 'Order voided.';
        }
    } catch (Throwable $e) {
        $flashErr = $e->getMessage();
    }
}

$summary = $pos->summary();
$products = $pos->products(false);
$orders = $pos->orders(30);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php require_once 'layout/header-propt.inc.php'; ?>
  <title><?= $PAGE_TITLE . ' | ' . SITE_TITLE ?></title>
</head>
<body>
  <?php require_once 'layout/preloader.inc.php'; ?>
  <div id="main-wrapper">
    <?php
    require_once 'layout/header.inc.php';
    require_once 'layout/sidebar.inc.php';
    ?>
    <div class="content-body">
      <?php include('layout/minor-top-navbar.inc.php'); ?>
      <div class="container-fluid">
        <div class="row page-titles mx-0">
          <div class="col-sm-6 p-md-0"><h4 style="color:#003366;font-size:20px"><?= $PAGE_TITLE ?></h4></div>
        </div>

        <?php if ($flash): ?><div class="alert alert-success"><?= htmlspecialchars($flash) ?></div><?php endif; ?>
        <?php if ($flashErr): ?><div class="alert alert-danger"><?= htmlspecialchars($flashErr) ?></div><?php endif; ?>

        <div class="row">
          <div class="col-md-3"><div class="card p-3"><h6>Today Orders</h6><h3><?= $summary['today_orders'] ?></h3></div></div>
          <div class="col-md-3"><div class="card p-3"><h6>Today Revenue</h6><h3>₦<?= number_format($summary['today_revenue'], 2) ?></h3></div></div>
          <div class="col-md-3"><div class="card p-3"><h6>Total Orders</h6><h3><?= $summary['total_orders'] ?></h3></div></div>
          <div class="col-md-3"><div class="card p-3"><h6>Total Revenue</h6><h3>₦<?= number_format($summary['total_revenue'], 2) ?></h3></div></div>
        </div>

        <div class="row">
          <div class="col-md-6">
            <div class="card">
              <div class="card-header"><h4 class="card-title">Add / Update POS Product</h4></div>
              <div class="card-body">
                <form method="post">
                  <input type="hidden" name="act" value="add_product">
                  <div class="form-group"><label>Name</label><input type="text" name="name" class="form-control" required></div>
                  <div class="form-row">
                    <div class="form-group col-md-4"><label>Category</label><input type="text" name="category" class="form-control" value="General"></div>
                    <div class="form-group col-md-4"><label>Price (₦)</label><input type="number" step="0.01" name="price" class="form-control" required></div>
                    <div class="form-group col-md-4"><label>Stock Qty</label><input type="number" name="stock_qty" class="form-control" value="10"></div>
                  </div>
                  <button type="submit" class="btn btn-primary">Save Product</button>
                </form>
              </div>
            </div>
          </div>

          <div class="col-md-6">
            <div class="card">
              <div class="card-header"><h4 class="card-title">Quick POS Checkout</h4></div>
              <div class="card-body">
                <form method="post">
                  <input type="hidden" name="act" value="checkout">
                  <div class="form-group">
                    <label>Product</label>
                    <select name="product_id" class="form-control" required>
                      <?php foreach ($products as $pr): if ($pr['active']): ?>
                        <option value="<?= $pr['id'] ?>"><?= htmlspecialchars($pr['name']) ?> (₦<?= number_format($pr['price'], 2) ?> | Stock: <?= $pr['stock_qty'] ?>)</option>
                      <?php endif; endforeach; ?>
                    </select>
                  </div>
                  <div class="form-row">
                    <div class="form-group col-md-4"><label>Qty</label><input type="number" name="qty" class="form-control" value="1" min="1"></div>
                    <div class="form-group col-md-4"><label>Discount (₦)</label><input type="number" step="0.01" name="discount" class="form-control" value="0"></div>
                    <div class="form-group col-md-4"><label>Payment</label>
                      <select name="payment_method" class="form-control">
                        <option value="cash">Cash</option><option value="card">Card</option><option value="transfer">Transfer</option><option value="wallet">Wallet</option>
                      </select>
                    </div>
                  </div>
                  <div class="form-group"><label>Customer Name</label><input type="text" name="customer_name" class="form-control" value="Walk-in Customer"></div>
                  <button type="submit" class="btn btn-success">Complete Sale</button>
                </form>
              </div>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card-header"><h4 class="card-title">Recent POS Receipts</h4></div>
          <div class="card-body table-responsive">
            <table class="table table-striped">
              <thead><tr><th>Receipt</th><th>Customer</th><th>Payment</th><th>Total</th><th>Status</th><th>Action</th></tr></thead>
              <tbody>
                <?php foreach ($orders as $o): ?>
                  <tr>
                    <td><code><?= htmlspecialchars($o['receipt_no']) ?></code></td>
                    <td><?= htmlspecialchars($o['customer_name']) ?></td>
                    <td><?= strtoupper($o['payment_method']) ?></td>
                    <td>₦<?= number_format($o['total_amount'], 2) ?></td>
                    <td><span class="badge badge-<?= $o['status'] === 'completed' ? 'success' : 'secondary' ?>"><?= ucfirst($o['status']) ?></span></td>
                    <td>
                      <?php if ($o['status'] === 'completed'): ?>
                        <form method="post" style="display:inline">
                          <input type="hidden" name="act" value="void">
                          <input type="hidden" name="receipt_no" value="<?= htmlspecialchars($o['receipt_no']) ?>">
                          <button type="submit" class="btn btn-danger btn-xs">Void</button>
                        </form>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php
  require_once 'layout/footer.inc.php';
  require_once 'layout/footer-propt.inc.php';
  ?>
</body>
</html>
