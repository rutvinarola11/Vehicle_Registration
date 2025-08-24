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

$user_id = intval($_SESSION['user_id']);
$result = $conn->query("SELECT * FROM vehicles WHERE user_id = $user_id ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title><?php echo APP_NAME; ?> - My Listings</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    .vehicle-card {
      border-radius: 20px;
      overflow: hidden;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
      transition: transform 0.3s ease-in-out;
    }
    .vehicle-card:hover {
      transform: translateY(-5px);
    }
    .vehicle-img {
      height: 220px;
      object-fit: cover;
    }
    .badge-custom {
      font-size: 0.75rem;
    }
    .card-footer {
      background: #f8f9fa;
    }
  </style>
</head>
<body>
<?php include './includes/header.php'; ?>

<div class="container my-5">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h2>My Vehicle Listings</h2>
    <a href="add_vehicle.php" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Add New Vehicle</a>
  </div>

  <div class="row g-4">
    <?php if ($result && $result->num_rows > 0): ?>
      <?php while ($row = $result->fetch_assoc()): ?>
        <div class="col-md-6 col-lg-4">
          <div class="card vehicle-card h-100">

            <!-- Carousel for images -->
            <div id="carousel-<?php echo $row['id']; ?>" class="carousel slide" data-bs-ride="carousel">
              <div class="carousel-inner">
                <?php 
                  $images = [];
                  for ($i = 1; $i <= 5; $i++) {
                      if (!empty($row["image$i"])) {
                          $images[] = $row["image$i"];
                      }
                  }
                  if (empty($images)) {
                      $images[] = "assets/images/no-car.png";
                  }
                  foreach ($images as $index => $img): 
                ?>
                  <div class="carousel-item <?php echo $index === 0 ? 'active' : ''; ?>">
                    <img src="<?php echo htmlspecialchars($img); ?>" class="d-block w-100 vehicle-img" alt="Car Image">
                  </div>
                <?php endforeach; ?>
              </div>
              <?php if (count($images) > 1): ?>
                <button class="carousel-control-prev" type="button" data-bs-target="#carousel-<?php echo $row['id']; ?>" data-bs-slide="prev">
                  <span class="carousel-control-prev-icon"></span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#carousel-<?php echo $row['id']; ?>" data-bs-slide="next">
                  <span class="carousel-control-next-icon"></span>
                </button>
              <?php endif; ?>
            </div>

            <!-- Card Body -->
            <div class="card-body">
              <h5 class="card-title">
                <?php echo htmlspecialchars($row['brand'] . " " . $row['model'] . " " . $row['variant']); ?>
              </h5>
              <p class="card-text text-muted small">
                <i class="bi bi-calendar3"></i> <?php echo $row['year']; ?> | 
                <i class="bi bi-palette"></i> <?php echo $row['color']; ?> | 
                <i class="bi bi-fuel-pump"></i> <?php echo $row['fuel']; ?> | 
                <i class="bi bi-speedometer2"></i> <?php echo $row['mileage']; ?> km
              </p>
              <p class="mb-2">
                <span class="fw-bold text-primary fs-5">₹<?php echo number_format($row['price'], 2); ?></span>
                <?php if ($row['negotiable']): ?>
                  <span class="badge bg-success badge-custom">Negotiable</span>
                <?php endif; ?>
                <?php if ($row['emi_available']): ?>
                  <span class="badge bg-warning text-dark badge-custom">EMI Available</span>
                <?php endif; ?>
              </p>
              <p class="small text-truncate" style="max-height: 40px;">
                <?php echo htmlspecialchars(substr($row['description'], 0, 100)); ?>...
              </p>
            </div>

            <!-- Card Footer -->
            <div class="card-footer d-flex justify-content-between">
              <a href="view_vehicle.php?id=<?php echo $row['id']; ?>" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-eye"></i> View
              </a>
              <a href="edit_vehicle.php?id=<?php echo $row['id']; ?>" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-pencil"></i> Edit
              </a>
              <a href="delete_vehicle.php?id=<?php echo $row['id']; ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Are you sure to delete this vehicle?');">
                <i class="bi bi-trash"></i> Delete
              </a>
            </div>
          </div>
        </div>
      <?php endwhile; ?>
    <?php else: ?>
      <div class="col-12">
        <div class="alert alert-info text-center">
          <i class="bi bi-info-circle"></i> You haven't added any vehicles yet. 
          <a href="add_vehicle.php" class="fw-bold">Add your first vehicle</a>.
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php include './includes/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
