<?php
require_once '../inc/user_session.inc.php';
require_once __DIR__ . '/../inc/restored-dashboard.inc.php';
require_once __DIR__ . '/../config/additional-services.php';
adildata_restored_dashboard($Auth);

$PAGE_TITLE = 'Parcel Delivery Management';
$URL_NAME = 'dashboard/admin-parcels';

$db = adildata_service_ledger();
$provider = adildata_store_providers();
$fulfilment = new \Adildata\ManagedFulfilment($db, $provider);
$fulfilment->prepare();

$flash = '';
$flashErr = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reference'], $_POST['status'])) {
    try {
        $fulfilment->change('parcel', (int) $Auth->id, [
            'reference' => trim((string) $_POST['reference']),
            'status' => trim((string) $_POST['status']),
        ], true);
        $flash = 'Parcel status updated.';
    } catch (Throwable $e) {
        $flashErr = $e->getMessage();
    }
}

$parcels = $fulfilment->listing('parcel', null, (int) $Auth->id, ['limit' => 50])['items'] ?? [];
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
          <div class="col-sm-6 p-md-0">
            <div class="welcome-text"><h4 style="color:#003366;font-size:20px"><?= $PAGE_TITLE ?></h4></div>
          </div>
          <div class="col-sm-6 p-md-0 justify-content-sm-end mt-2 mt-sm-0 d-flex">
            <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="javascript:void(0)"><?= SITE_TITLE ?></a></li>
              <li class="breadcrumb-item active"><a href="javascript:void(0)"><?= $PAGE_TITLE ?></a></li>
            </ol>
          </div>
        </div>

        <?php if ($flash): ?><div class="alert alert-success"><?= htmlspecialchars($flash) ?></div><?php endif; ?>
        <?php if ($flashErr): ?><div class="alert alert-danger"><?= htmlspecialchars($flashErr) ?></div><?php endif; ?>

        <div class="card">
          <div class="card-header"><h4 class="card-title">Parcel Delivery Requests</h4></div>
          <div class="card-body table-responsive">
            <table class="table table-striped">
              <thead>
                <tr>
                  <th>Reference</th>
                  <th>User ID</th>
                  <th>Amount</th>
                  <th>Status</th>
                  <th>Details</th>
                  <th>Update Status</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($parcels)): ?>
                  <tr><td colspan="6" class="text-center text-muted">No parcel requests yet.</td></tr>
                <?php else: foreach ($parcels as $p): ?>
                  <tr>
                    <td><code><?= htmlspecialchars((string) ($p['reference'] ?? '')) ?></code></td>
                    <td><?= (int) ($p['user_id'] ?? 0) ?></td>
                    <td>₦<?= number_format((float) ($p['total_amount'] ?? 0), 2) ?></td>
                    <td><span class="badge badge-info"><?= htmlspecialchars((string) ($p['status'] ?? '')) ?></span></td>
                    <td><small><?= htmlspecialchars(json_encode($p['details'] ?? [])) ?></small></td>
                    <td>
                      <form method="post" class="form-inline">
                        <input type="hidden" name="reference" value="<?= htmlspecialchars((string) ($p['reference'] ?? '')) ?>">
                        <select name="status" class="form-control form-control-sm mr-2">
                          <?php foreach (['requested','paid','dispatched','in_transit','delivered','cancelled'] as $st): ?>
                            <option value="<?= $st ?>" <?= ($p['status'] ?? '') === $st ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $st)) ?></option>
                          <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-primary btn-sm">Save</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; endif; ?>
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
