<?php
require_once '../inc/user_session.inc.php';
require_once __DIR__ . '/../inc/restored-dashboard.inc.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../lib/adildata/AjoService.php';
adildata_restored_dashboard($Auth);

$PAGE_TITLE = 'Ajo Management';
$URL_NAME = 'dashboard/ajo';

$conn = adildata_db_connect();
$ajo = new \Adildata\AjoService($conn);
$memberName = trim((string) (($Auth->sname ?? '') . ' ' . ($Auth->oname ?? ''))) ?: (string) ($Auth->email ?? 'Admin');

$flash = '';
$flashErr = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    try {
        if ($act === 'create_group') {
            $g = $ajo->createGroup((int) $Auth->id, $memberName, $_POST);
            $flash = 'Ajo group created: ' . $g['code'];
        } elseif ($act === 'contribute') {
            $c = $ajo->contribute((int) $_POST['group_id'], (int) $Auth->id, $_POST);
            $flash = 'Contribution recorded: ' . $c['reference'];
        } elseif ($act === 'payout') {
            $p = $ajo->triggerPayout((int) $_POST['group_id']);
            $flash = 'Payout triggered for ' . $p['recipient_name'] . ' (Cycle ' . $p['cycle_completed'] . ')';
        }
    } catch (Throwable $e) {
        $flashErr = $e->getMessage();
    }
}

$groups = $ajo->groups(null);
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

        <div class="card">
          <div class="card-header"><h4 class="card-title">Create Ajo Group</h4></div>
          <div class="card-body">
            <form method="post">
              <input type="hidden" name="act" value="create_group">
              <div class="form-row">
                <div class="form-group col-md-4"><label>Group Name</label><input type="text" name="name" class="form-control" required></div>
                <div class="form-group col-md-3"><label>Contribution (₦)</label><input type="number" step="0.01" name="contribution_amount" class="form-control" required></div>
                <div class="form-group col-md-2"><label>Frequency</label>
                  <select name="frequency" class="form-control"><option value="daily">Daily</option><option value="weekly">Weekly</option><option value="monthly" selected>Monthly</option></select>
                </div>
                <div class="form-group col-md-3"><label>Max Members</label><input type="number" name="max_members" class="form-control" value="10" min="2"></div>
              </div>
              <button type="submit" class="btn btn-primary">Create Group</button>
            </form>
          </div>
        </div>

        <div class="card">
          <div class="card-header"><h4 class="card-title">Ajo Groups</h4></div>
          <div class="card-body table-responsive">
            <table class="table table-striped">
              <thead><tr><th>Code</th><th>Name</th><th>Contribution</th><th>Frequency</th><th>Members</th><th>Cycle</th><th>Status</th><th>Actions</th></tr></thead>
              <tbody>
                <?php foreach ($groups as $g): ?>
                  <tr>
                    <td><code><?= htmlspecialchars($g['code']) ?></code></td>
                    <td><?= htmlspecialchars($g['name']) ?></td>
                    <td>₦<?= number_format($g['contribution_amount'], 2) ?></td>
                    <td><?= ucfirst($g['frequency']) ?></td>
                    <td><?= $g['member_count'] ?> / <?= $g['max_members'] ?></td>
                    <td><?= $g['current_cycle'] ?></td>
                    <td><span class="badge badge-info"><?= ucfirst($g['status']) ?></span></td>
                    <td>
                      <form method="post" style="display:inline">
                        <input type="hidden" name="act" value="contribute">
                        <input type="hidden" name="group_id" value="<?= $g['id'] ?>">
                        <button type="submit" class="btn btn-success btn-xs">Record Contribution</button>
                      </form>
                      <form method="post" style="display:inline">
                        <input type="hidden" name="act" value="payout">
                        <input type="hidden" name="group_id" value="<?= $g['id'] ?>">
                        <button type="submit" class="btn btn-warning btn-xs">Trigger Payout</button>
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
