<?php
require_once '../inc/user_session.inc.php';
require_once __DIR__ . '/../inc/restored-dashboard.inc.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../lib/adildata/LaundryService.php';
adildata_restored_dashboard($Auth);

$PAGE_TITLE = 'Laundry Management';
$URL_NAME = 'dashboard/laundry';

$conn = adildata_db_connect();
$laundry = new \Adildata\LaundryService($conn);

$flash = '';
$flashErr = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    try {
        if ($act === 'add_service') {
            $laundry->saveService($_POST);
            $flash = 'Laundry item/rate saved.';
        } elseif ($act === 'create_order') {
            $res = $laundry->createOrder((int) $Auth->id, [
                'customer_name' => $_POST['customer_name'] ?? '',
                'customer_phone' => $_POST['customer_phone'] ?? '',
                'pickup_address' => $_POST['pickup_address'] ?? '',
                'items' => [[
                    'service_id' => (int) ($_POST['service_id'] ?? 0),
                    'qty' => (int) ($_POST['qty'] ?? 1),
                ]],
            ]);
            $flash = 'Laundry order created: ' . $res['reference'];
        } elseif ($act === 'status' && !empty($_POST['reference'])) {
            $laundry->updateStatus((string) $_POST['reference'], (string) $_POST['status']);
            $flash = 'Laundry order status updated.';
        }
    } catch (Throwable $e) {
        $flashErr = $e->getMessage();
    }
}

$services = $laundry->services(false);
$orders = $laundry->orders(null, null, 50);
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
        <div class="row page-titles mx-0"><div class="col-sm-6 p-md-0"><h4 style="color:#003366;font-size:20px"><?= $PAGE_TITLE ?></h4></div></div>
        <?php if ($flash): ?><div class="alert alert-success"><?= htmlspecialchars($flash) ?></div><?php endif; ?>
        <?php if ($flashErr): ?><div class="alert alert-danger"><?= htmlspecialchars($flashErr) ?></div><?php endif; ?>

        <div class="row">
          <div class="col-md-5">
            <div class="card">
              <div class="card-header"><h4 class="card-title">Add Laundry Item Rate</h4></div>
              <div class="card-body">
                <form method="post">
                  <input type="hidden" name="act" value="add_service">
                  <div class="form-group"><label>Garment / Item Name</label><input type="text" name="item_name" class="form-control" placeholder="e.g. Native Suit" required></div>
                  <div class="form-row">
                    <div class="form-group col-md-6"><label>Service Type</label>
                      <select name="service_type" class="form-control">
                        <option value="wash_fold">Wash & Fold</option><option value="dry_clean">Dry Clean</option><option value="iron_only">Iron Only</option><option value="express">Express</option>
                      </select>
                    </div>
                    <div class="form-group col-md-6"><label>Price (₦)</label><input type="number" step="0.01" name="price" class="form-control" required></div>
                  </div>
                  <button type="submit" class="btn btn-primary">Save Rate</button>
                </form>
              </div>
            </div>
          </div>
          <div class="col-md-7">
            <div class="card">
              <div class="card-header"><h4 class="card-title">Create Laundry Order</h4></div>
              <div class="card-body">
                <form method="post">
                  <input type="hidden" name="act" value="create_order">
                  <div class="form-row">
                    <div class="form-group col-md-6"><label>Item / Service</label>
                      <select name="service_id" class="form-control" required>
                        <?php foreach ($services as $s): if ($s['active']): ?>
                          <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['item_name'] . ' (' . $s['service_type'] . ')') ?> - ₦<?= number_format($s['price'], 2) ?></option>
                        <?php endif; endforeach; ?>
                      </select>
                    </div>
                    <div class="form-group col-md-2"><label>Qty</label><input type="number" name="qty" class="form-control" value="1" min="1"></div>
                    <div class="form-group col-md-4"><label>Customer</label><input type="text" name="customer_name" class="form-control" required></div>
                  </div>
                  <div class="form-row">
                    <div class="form-group col-md-4"><label>Phone</label><input type="text" name="customer_phone" class="form-control"></div>
                    <div class="form-group col-md-8"><label>Pickup Address</label><input type="text" name="pickup_address" class="form-control"></div>
                  </div>
                  <button type="submit" class="btn btn-success">Create Order</button>
                </form>
              </div>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card-header"><h4 class="card-title">Laundry Orders</h4></div>
          <div class="card-body table-responsive">
            <table class="table table-striped">
              <thead><tr><th>Reference</th><th>Customer</th><th>Total</th><th>Pickup / Delivery</th><th>Status</th><th>Update</th></tr></thead>
              <tbody>
                <?php foreach ($orders as $o): ?>
                  <tr>
                    <td><code><?= htmlspecialchars($o['reference']) ?></code></td>
                    <td><?= htmlspecialchars($o['customer_name']) ?></td>
                    <td>₦<?= number_format($o['total_amount'], 2) ?></td>
                    <td><?= htmlspecialchars(($o['pickup_date'] ?? '') . ' → ' . ($o['delivery_date'] ?? '')) ?></td>
                    <td><span class="badge badge-info"><?= ucfirst(str_replace('_', ' ', $o['status'])) ?></span></td>
                    <td>
                      <form method="post" class="form-inline">
                        <input type="hidden" name="act" value="status">
                        <input type="hidden" name="reference" value="<?= htmlspecialchars($o['reference']) ?>">
                        <select name="status" class="form-control form-control-sm mr-2">
                          <?php foreach (['pending','picked_up','washing','ironing','ready','delivered','cancelled'] as $st): ?>
                            <option value="<?= $st ?>" <?= $o['status'] === $st ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $st)) ?></option>
                          <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-primary btn-sm">Save</button>
                      </form>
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
