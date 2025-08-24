<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/config.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

// Fetch user details
$user = ['name' => 'Guest', 'email' => 'unknown@example.com'];
if ($stmt = $conn->prepare("SELECT id, name, email FROM users WHERE id = ? LIMIT 1")) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) $user = $row;
    $stmt->close();
}

// Quick stats
$listings = 0;
if ($stmt = $conn->prepare("SELECT COUNT(*) AS total FROM vehicles WHERE user_id = ?")) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute(); $res = $stmt->get_result();
    $listings = (int) ($res->fetch_assoc()['total'] ?? 0);
    $stmt->close();
}

$favorites = 0;
if ($stmt = $conn->prepare("SELECT COUNT(*) AS total FROM favorites WHERE user_id = ?")) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute(); $res = $stmt->get_result();
    $favorites = (int) ($res->fetch_assoc()['total'] ?? 0);
    $stmt->close();
}

$purchases = 0;
if ($stmt = $conn->prepare("SELECT COUNT(*) AS total FROM orders WHERE buyer_id = ?")) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute(); $res = $stmt->get_result();
    $purchases = (int) ($res->fetch_assoc()['total'] ?? 0);
    $stmt->close();
}

$mode = 'buyer';
$inquiries = [];
$inquiryCount = 0;
$visits = [];

// If user has listings, treat as seller dashboard
if ($listings > 0) {
    $mode = 'seller';

    // Inquiry count (for this seller’s vehicles)
    $sql = "
        SELECT COUNT(*) AS total
        FROM inquiries i
        JOIN vehicles v ON i.vehicle_id = v.id
        WHERE v.user_id = ?
    ";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute(); $res = $stmt->get_result();
        $inquiryCount = (int) ($res->fetch_assoc()['total'] ?? 0);
        $stmt->close();
    }

    // Inquiries list with buyer info
    $sql = "
        SELECT i.*, v.brand, v.model, v.year, u.name, u.email
        FROM inquiries i
        JOIN vehicles v ON i.vehicle_id = v.id
        JOIN users u ON i.user_id = u.id
        WHERE v.user_id = ?
        ORDER BY i.created_at DESC
    ";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute(); $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) $inquiries[] = $row;
        $stmt->close();
    }

} else {
    // Buyer mode: show this user’s inquiries + visits
    $mode = 'buyer';

    $sql = "
        SELECT i.*, v.brand, v.model, v.year, u.name AS seller_name, u.email AS seller_email, u.id AS seller_id
        FROM inquiries i
        JOIN vehicles v ON i.vehicle_id = v.id
        JOIN users u ON v.user_id = u.id
        WHERE i.user_id = ?
        ORDER BY i.created_at DESC
    ";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute(); $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) $inquiries[] = $row;
        $stmt->close();
    }
    $inquiryCount = count($inquiries);

    $sql = "
        SELECT v.id, v.visit_date, v.status, vh.brand, vh.model, vh.year, u.name AS seller_name
        FROM visits v
        JOIN inquiries i ON v.inquiry_id = i.id
        JOIN vehicles vh ON i.vehicle_id = vh.id
        JOIN users u ON vh.user_id = u.id
        WHERE v.buyer_id = ?
        ORDER BY v.created_at DESC
    ";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute(); $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) $visits[] = $row;
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title><?= htmlspecialchars(APP_NAME); ?> - Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body { background: #f8f9fa; }
    .dashboard-header {
      background: linear-gradient(135deg, #0d6efd, #6610f2);
      color: white; padding: 2rem; border-radius: .75rem;
    }
    .stat-card { border-radius: 1rem; transition: 0.3s; }
    .stat-card:hover { transform: translateY(-5px); box-shadow: 0 8px 20px rgba(0,0,0,0.1); }
    .inquiry-card, .visit-card { border-left: 4px solid #0d6efd; margin-bottom: 1rem; border-radius: .75rem; transition: all 0.3s ease; }
    .inquiry-card:hover, .visit-card:hover { transform: translateY(-3px); box-shadow: 0 5px 15px rgba(0,0,0,0.08); }
    .inquiry-header { font-weight: bold; color: #0d6efd; }
    /* Chat bubbles */
    .chat-wrap { max-width: 720px; }
    .bubble { border-radius: 1rem; padding: .6rem .9rem; display: inline-block; }
    .bubble-me   { background: #0d6efd; color: #fff; }
    .bubble-them { background: #eef3ff; color: #1b1f24; }
    .meta { font-size: .8rem; opacity: .8; }
  </style>
</head>
<body>

<?php include './includes/header.php'; ?>

<div class="container my-5">

  <!-- Flash messages -->
  <?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="alert alert-success"><?= htmlspecialchars($_SESSION['flash_success']); ?></div>
    <?php unset($_SESSION['flash_success']); ?>
  <?php endif; ?>
  <?php if (!empty($_SESSION['flash_error'])): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($_SESSION['flash_error']); ?></div>
    <?php unset($_SESSION['flash_error']); ?>
  <?php endif; ?>

  <!-- Header -->
  <div class="dashboard-header text-center mb-5">
    <h1>Welcome, <?= htmlspecialchars($user['name']); ?> 👋</h1>
    <p class="mb-0">Manage your cars, listings, inquiries and visits all in one place.</p>
  </div>

  <!-- Quick Stats -->
  <div class="row g-4 mb-5">
    <div class="col-md-3">
      <div class="card stat-card shadow-sm text-center p-4">
        <i class="bi bi-car-front display-5 text-primary"></i>
        <h4 class="mt-3"><?= $listings; ?></h4>
        <p class="text-muted">My Listings</p>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card stat-card shadow-sm text-center p-4">
        <i class="bi bi-heart-fill display-5 text-danger"></i>
        <h4 class="mt-3"><?= $favorites; ?></h4>
        <p class="text-muted">Favorites</p>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card stat-card shadow-sm text-center p-4">
        <i class="bi bi-bag-check-fill display-5 text-success"></i>
        <h4 class="mt-3"><?= $purchases; ?></h4>
        <p class="text-muted">Purchases</p>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card stat-card shadow-sm text-center p-4">
        <i class="bi bi-envelope-fill display-5 text-info"></i>
        <h4 class="mt-3"><?= $inquiryCount; ?></h4>
        <p class="text-muted">Inquiries</p>
      </div>
    </div>
  </div>

  <!-- Inquiries Section -->
  <?php if ($mode === "seller"): ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
      <h3>Inquiries Received (as Seller)</h3>
      <div>
        <a href="add_vehicle.php" class="btn btn-success me-2">
          <i class="bi bi-plus-circle"></i> Add New Car
        </a>
        <a href="my_listings.php" class="btn btn-outline-primary me-2">
          <i class="bi bi-card-list"></i> View Listings
        </a>
        <a href="manage_visits.php" class="btn btn-primary">
          <i class="bi bi-calendar-event"></i> Manage Visits
        </a>
      </div>
    </div>

    <?php if (!empty($inquiries)): ?>
      <?php foreach ($inquiries as $inq): ?>
        <div class="card inquiry-card shadow-sm p-3">
          <div class="d-flex justify-content-between mb-2">
            <div class="inquiry-header">
              <?= htmlspecialchars($inq['brand']." ".$inq['model']." (".$inq['year'].")") ?>
            </div>
            <small class="text-muted"><?= date("M d, Y H:i", strtotime($inq['created_at'])) ?></small>
          </div>

          <p><strong>From:</strong> <?= htmlspecialchars($inq['name']) ?> (<?= htmlspecialchars($inq['email']) ?>)</p>
          <p><strong>Message:</strong> <?= nl2br(htmlspecialchars($inq['message'])) ?></p>

          <?php
            // Conversation (both sides)
            $inq_id = (int) $inq['id'];
            $sql = "
              SELECT r.*, u.name AS sender_name
              FROM inquiry_replies r
              JOIN users u ON r.user_id = u.id
              WHERE r.inquiry_id = ?
              ORDER BY r.created_at ASC
            ";
            if ($stmt = $conn->prepare($sql)) {
              $stmt->bind_param("i", $inq_id);
              $stmt->execute(); $res = $stmt->get_result();
          ?>
            <?php if ($res->num_rows > 0): ?>
              <div class="mt-3 chat-wrap">
                <h6 class="text-muted small mb-2">Conversation</h6>
                <?php while ($rep = $res->fetch_assoc()):
                  $isMine = ((int)$rep['user_id'] === $user_id);
                ?>
                  <div class="d-flex mb-2 <?= $isMine ? 'justify-content-end' : 'justify-content-start' ?>">
                    <div class="bubble <?= $isMine ? 'bubble-me' : 'bubble-them' ?>">
                      <div class="fw-semibold small"><?= htmlspecialchars($rep['sender_name']) ?></div>
                      <div><?= nl2br(htmlspecialchars($rep['reply_message'])) ?></div>
                      <div class="meta text-end mt-1"><?= date("M d, Y H:i", strtotime($rep['created_at'])) ?></div>
                    </div>
                  </div>
                <?php endwhile; ?>
              </div>
            <?php endif; ?>
          <?php $stmt->close(); } ?>

          <!-- Reply form (seller) -->
          <form method="post" action="reply_inquiry.php" class="mt-3">
            <input type="hidden" name="inquiry_id" value="<?= (int)$inq['id'] ?>">
            <div class="input-group">
              <input type="text" name="reply_message" class="form-control" placeholder="Type your reply..." required>
              <button type="submit" class="btn btn-success">
                <i class="bi bi-send-fill"></i> Send Reply
              </button>
            </div>
          </form>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="alert alert-info">No inquiries received yet.</div>
    <?php endif; ?>

  <?php else: ?><!-- buyer -->
<form method="post" action="make_offer.php" class="mt-2">
  <input type="hidden" name="inquiry_id" value="<?= $inq['id'] ?>">
  <input type="number" step="0.01" name="amount" class="form-control mb-2" placeholder="Enter your offer price" required>
  <button type="submit" class="btn btn-primary btn-sm">
    <i class="bi bi-cash-coin"></i> Make Offer
  </button>
</form>

    <h3 class="mb-4">My Inquiries (as Buyer)</h3>

    <?php if (!empty($inquiries)): ?>
      <?php foreach ($inquiries as $inq): ?>
        <div class="card inquiry-card shadow-sm p-3">
          <div class="d-flex justify-content-between mb-2">
            <div class="inquiry-header">
              <?= htmlspecialchars($inq['brand']." ".$inq['model']." (".$inq['year'].")") ?>
            </div>
            <small class="text-muted"><?= date("M d, Y H:i", strtotime($inq['created_at'])) ?></small>
          </div>

          <p><strong>Seller:</strong> <?= htmlspecialchars($inq['seller_name']) ?> (<?= htmlspecialchars($inq['seller_email']) ?>)</p>
          <p><strong>Your Inquiry:</strong> <?= nl2br(htmlspecialchars($inq['message'])) ?></p>

          <?php
            // Conversation (both sides)
            $inq_id = (int) $inq['id'];
            $sql = "
              SELECT r.*, u.name AS sender_name
              FROM inquiry_replies r
              JOIN users u ON r.user_id = u.id
              WHERE r.inquiry_id = ?
              ORDER BY r.created_at ASC
            ";
            if ($stmt = $conn->prepare($sql)) {
              $stmt->bind_param("i", $inq_id);
              $stmt->execute(); $res = $stmt->get_result();
          ?>
            <?php if ($res->num_rows > 0): ?>
              <div class="mt-3 chat-wrap">
                <h6 class="text-muted small mb-2">Conversation</h6>
                <?php while ($rep = $res->fetch_assoc()):
                  $isMine = ((int)$rep['user_id'] === $user_id);
                ?>
                  <div class="d-flex mb-2 <?= $isMine ? 'justify-content-end' : 'justify-content-start' ?>">
                    <div class="bubble <?= $isMine ? 'bubble-me' : 'bubble-them' ?>">
                      <div class="fw-semibold small"><?= htmlspecialchars($rep['sender_name']) ?></div>
                      <div><?= nl2br(htmlspecialchars($rep['reply_message'])) ?></div>
                      <div class="meta text-end mt-1"><?= date("M d, Y H:i", strtotime($rep['created_at'])) ?></div>
                    </div>
                  </div>
                <?php endwhile; ?>
              </div>
            <?php endif; ?>
          <?php $stmt->close(); } ?>

          <!-- Reply form (buyer) -->
          <form method="post" action="reply_inquiry.php" class="mt-3">
            <input type="hidden" name="inquiry_id" value="<?= (int)$inq['id'] ?>">
            <div class="input-group">
              <input type="text" name="reply_message" class="form-control" placeholder="Type your reply..." required>
              <button type="submit" class="btn btn-primary">
                <i class="bi bi-send"></i> Reply
              </button>
            </div>
          </form>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="alert alert-info">You haven’t made any inquiries yet.</div>
    <?php endif; ?>

    <!-- Visits -->
    <h3 class="mt-5 mb-4">My Visit Requests</h3>
    <?php if (!empty($visits)): ?>
      <?php foreach ($visits as $visit): ?>
        <div class="card visit-card shadow-sm p-3 mb-3">
          <div class="d-flex justify-content-between mb-2">
            <div class="inquiry-header fw-bold">
              <?= htmlspecialchars($visit['brand']." ".$visit['model']." (".$visit['year'].")") ?>
            </div>
            <small class="text-muted"><?= date("M d, Y H:i", strtotime($visit['visit_date'])) ?></small>
          </div>
          <p><strong>Seller:</strong> <?= htmlspecialchars($visit['seller_name']) ?></p>
          <p>
            <strong>Status:</strong>
            <?php if ($visit['status'] === 'pending'): ?>
              <span class="badge bg-warning text-dark">Pending</span>
            <?php elseif ($visit['status'] === 'approved'): ?>
              <span class="badge bg-success">Approved</span>
              <a href="visit_receipt.php?visit_id=<?= (int)$visit['id'] ?>" class="btn btn-sm btn-primary ms-2">Download Receipt</a>
            <?php else: ?>
              <span class="badge bg-danger">Rejected</span>
            <?php endif; ?>
          </p>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="alert alert-info">No visit requests yet.</div>
    <?php endif; ?>

  <?php endif; ?>
</div>

<?php include './includes/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
