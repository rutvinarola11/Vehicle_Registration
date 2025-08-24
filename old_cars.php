<?php
session_start();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/config.php';

// --- Show only old/used cars ---
$where = ["vehicle_condition IN ('Used','Certified Pre-Owned')"];
$params = [];
$types  = "";

// Apply filters if present
if (!empty($_GET['brand'])) {
    $where[] = "brand = ?";
    $params[] = $_GET['brand'];
    $types .= "s";
}
if (!empty($_GET['fuel'])) {
    $where[] = "fuel = ?";
    $params[] = $_GET['fuel'];
    $types .= "s";
}
if (!empty($_GET['transmission'])) {
    $where[] = "transmission = ?";
    $params[] = $_GET['transmission'];
    $types .= "s";
}
if (!empty($_GET['min_price'])) {
    $where[] = "price >= ?";
    $params[] = (float)$_GET['min_price'];
    $types .= "d";
}
if (!empty($_GET['max_price'])) {
    $where[] = "price <= ?";
    $params[] = (float)$_GET['max_price'];
    $types .= "d";
}
if (!empty($_GET['max_mileage'])) {
    $where[] = "mileage <= ?";
    $params[] = (float)$_GET['max_mileage'];
    $types .= "d";
}

// Build query
$sql = "SELECT id, brand, model, variant, trim, year, fuel, transmission, mileage, price, image1, created_at 
        FROM vehicles 
        WHERE " . implode(" AND ", $where) . " 
        ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
if ($stmt === false) {
    die("SQL error: " . $conn->error);
}
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Fetch brands for filter dropdown
$brandRes = $conn->query("
    SELECT DISTINCT brand 
    FROM vehicles 
    WHERE vehicle_condition IN ('Used','Certified Pre-Owned')
      AND brand IS NOT NULL AND brand <> '' 
    ORDER BY brand ASC
");
$brands = [];
while ($row = $brandRes->fetch_assoc()) {
    $brands[] = $row['brand'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Old Cars - Browse Listings | <?= APP_NAME ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .filter-box {
      background: #fff;
      border-radius: 10px;
      padding: 20px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    .car-card img {
      height: 200px;
      object-fit: cover;
      border-radius: 8px 8px 0 0;
    }
    .car-card {
      transition: 0.3s ease-in-out;
    }
    .car-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 4px 15px rgba(0,0,0,0.2);
    }
  </style>
</head>
<body class="bg-light">

<?php include 'includes/header.php'; ?>

<div class="container py-5">
  <h2 class="mb-4 text-center">🚗 Browse Old Cars</h2>

  <div class="row">
    <!-- Sidebar Filters -->
    <div class="col-md-3">
      <div class="filter-box">
        <h5 class="mb-3">🔍 Filters</h5>
        <form method="GET" action="old_cars.php">
          <div class="mb-3">
            <label class="form-label">Brand</label>
            <select name="brand" class="form-select">
              <option value="">All</option>
              <?php foreach ($brands as $b): ?>
                <option value="<?= htmlspecialchars($b) ?>" <?= (isset($_GET['brand']) && $_GET['brand']==$b) ? 'selected' : '' ?>><?= htmlspecialchars($b) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Fuel</label>
            <select name="fuel" class="form-select">
              <option value="">All</option>
              <option value="Petrol" <?= ($_GET['fuel']??"")==="Petrol" ? "selected" : "" ?>>Petrol</option>
              <option value="Diesel" <?= ($_GET['fuel']??"")==="Diesel" ? "selected" : "" ?>>Diesel</option>
              <option value="Hybrid" <?= ($_GET['fuel']??"")==="Hybrid" ? "selected" : "" ?>>Hybrid</option>
              <option value="Electric" <?= ($_GET['fuel']??"")==="Electric" ? "selected" : "" ?>>Electric</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Transmission</label>
            <select name="transmission" class="form-select">
              <option value="">All</option>
              <option value="Manual" <?= ($_GET['transmission']??"")==="Manual" ? "selected" : "" ?>>Manual</option>
              <option value="Automatic" <?= ($_GET['transmission']??"")==="Automatic" ? "selected" : "" ?>>Automatic</option>
              <option value="CVT" <?= ($_GET['transmission']??"")==="CVT" ? "selected" : "" ?>>CVT</option>
              <option value="Dual-Clutch" <?= ($_GET['transmission']??"")==="Dual-Clutch" ? "selected" : "" ?>>Dual-Clutch</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Price Range</label>
            <div class="input-group">
              <input type="number" class="form-control" name="min_price" placeholder="Min" value="<?= $_GET['min_price'] ?? "" ?>">
              <input type="number" class="form-control" name="max_price" placeholder="Max" value="<?= $_GET['max_price'] ?? "" ?>">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Max Mileage (km)</label>
            <input type="number" class="form-control" name="max_mileage" value="<?= $_GET['max_mileage'] ?? "" ?>">
          </div>
          <button type="submit" class="btn btn-primary w-100">Apply Filters</button>
          <a href="old_cars.php" class="btn btn-secondary w-100 mt-2">Reset</a>
        </form>
      </div>
    </div>

    <!-- Cars Listing -->
    <div class="col-md-9">
      <div class="row g-4">
        <?php if ($result->num_rows > 0): ?>
          <?php while ($car = $result->fetch_assoc()): ?>
            <?php
              $title = $car['brand']." ".$car['model'];
              if (!empty($car['variant'])) $title .= " ".$car['variant'];
              if (!empty($car['trim'])) $title .= " ".$car['trim'];

              $img = "assets/img/no-car.png";
              if (!empty($car['image1'])) {
                if (preg_match('/^https?:\/\//', $car['image1'])) {
                  $img = $car['image1'];
                } elseif (strpos($car['image1'], 'uploads/') === 0) {
                  $img = $car['image1'];
                } else {
                  $img = "uploads/" . $car['image1'];
                }
              }
            ?>
            <div class="col-lg-4 col-md-6">
              <div class="card car-card h-100">
                <img src="<?= $img ?>" class="card-img-top" alt="<?= htmlspecialchars($title) ?>">
                <div class="card-body">
                  <h5 class="card-title"><?= htmlspecialchars($title) ?></h5>
                  <p class="card-text text-muted">
                    <?= $car['year'] ?> · <?= htmlspecialchars($car['fuel']) ?> · <?= htmlspecialchars($car['transmission']) ?><br>
                    ₹<?= number_format($car['price']) ?> · <?= $car['mileage'] ?> km
                  </p>
                  <a href="vehicle_details.php?id=<?= $car['id'] ?>" class="btn btn-primary btn-sm">View Details</a>
                </div>
              </div>
            </div>
          <?php endwhile; ?>
        <?php else: ?>
          <p class="text-center">No old cars found.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>

</body>
</html>
