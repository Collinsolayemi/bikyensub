<?php
require_once '../inc/user_session.inc.php';
require_once __DIR__ . '/../inc/restored-dashboard.inc.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../lib/adildata/AppointmentService.php';
adildata_restored_dashboard($Auth);

$PAGE_TITLE = 'Appointment Booking';
$URL_NAME = 'dashboard/appointments';

$conn = adildata_db_connect();
$apt = new \Adildata\AppointmentService($conn);

$flash = '';
$flashErr = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    try {
        if ($act === 'add_service') {
            $apt->saveService($_POST);
            $flash = 'Appointment service saved.';
        } elseif ($act === 'book') {
            $res = $apt->book((int) $Auth->id, $_POST);
            $flash = 'Appointment booked: ' . $res['reference'];
        } elseif ($act === 'status' && !empty($_POST['reference'])) {
            $apt->updateStatus((string) $_POST['reference'], (string) $_POST['status']);
            $flash = 'Appointment status updated.';
        }
    } catch (Throwable $e) {
        $flashErr = $e->getMessage();
    }
}

$services = $apt->services(false);
$bookings = $apt->list(null, null, 50);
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
              <div class="card-header"><h4 class="card-title">Add Service</h4></div>
              <div class="card-body">
                <form method="post">
                  <input type="hidden" name="act" value="add_service">
                  <div class="form-group"><label>Service Name</label><input type="text" name="name" class="form-control" required></div>
                  <div class="form-row">
                    <div class="form-group col-md-4"><label>Duration (min)</label><input type="number" name="duration_minutes" class="form-control" value="30"></div>
                    <div class="form-group col-md-4"><label>Price (₦)</label><input type="number" step="0.01" name="price" class="form-control" required></div>
                    <div class="form-group col-md-4"><label>Category</label><input type="text" name="category" class="form-control" value="General"></div>
                  </div>
                  <button type="submit" class="btn btn-primary">Save Service</button>
                </form>
              </div>
            </div>
          </div>
          <div class="col-md-7">
            <div class="card">
              <div class="card-header"><h4 class="card-title">New Booking</h4></div>
              <div class="card-body">
                <form method="post">
                  <input type="hidden" name="act" value="book">
                  <div class="form-row">
                    <div class="form-group col-md-6"><label>Service</label>
                      <select name="service_id" class="form-control" required>
                        <?php foreach ($services as $s): if ($s['active']): ?>
                          <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?> (₦<?= number_format($s['price'], 2) ?>)</option>
                        <?php endif; endforeach; ?>
                      </select>
                    </div>
                    <div class="form-group col-md-6"><label>Customer Name</label><input type="text" name="customer_name" class="form-control" required></div>
                  </div>
                  <div class="form-row">
                    <div class="form-group col-md-4"><label>Phone</label><input type="text" name="customer_phone" class="form-control"></div>
                    <div class="form-group col-md-4"><label>Date</label><input type="date" name="appointment_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
                    <div class="form-group col-md-4"><label>Time Slot</label><input type="text" name="time_slot" class="form-control" value="10:00 AM" required></div>
                  </div>
                  <button type="submit" class="btn btn-success">Book Appointment</button>
                </form>
              </div>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card-header"><h4 class="card-title">Appointments</h4></div>
          <div class="card-body table-responsive">
            <table class="table table-striped">
              <thead><tr><th>Reference</th><th>Service</th><th>Customer</th><th>Date / Slot</th><th>Amount</th><th>Status</th><th>Update</th></tr></thead>
              <tbody>
                <?php foreach ($bookings as $b): ?>
                  <tr>
                    <td><code><?= htmlspecialchars($b['reference']) ?></code></td>
                    <td><?= htmlspecialchars($b['service_name']) ?></td>
                    <td><?= htmlspecialchars($b['customer_name']) ?></td>
                    <td><?= htmlspecialchars($b['appointment_date'] . ' ' . $b['time_slot']) ?></td>
                    <td>₦<?= number_format($b['amount'], 2) ?></td>
                    <td><span class="badge badge-info"><?= ucfirst($b['status']) ?></span></td>
                    <td>
                      <form method="post" class="form-inline">
                        <input type="hidden" name="act" value="status">
                        <input type="hidden" name="reference" value="<?= htmlspecialchars($b['reference']) ?>">
                        <select name="status" class="form-control form-control-sm mr-2">
                          <?php foreach (['pending','confirmed','completed','cancelled'] as $st): ?>
                            <option value="<?= $st ?>" <?= $b['status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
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
