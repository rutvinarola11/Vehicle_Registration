<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <!-- Meta -->
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="<?php echo APP_NAME; ?> - Buy, Sell & Manage Vehicles">

  <!-- Title -->
  <title><?php echo APP_NAME; ?></title>

  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">

  <!-- Your CSS -->
  <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg lux-navbar fixed-top">
  <div class="container">
    
    <!-- Brand -->
    <a class="navbar-brand d-flex align-items-center" href="<?php echo BASE_URL; ?>index.php">
      <i class="bi bi-car-front-fill me-2"></i> <?php echo APP_NAME; ?>
    </a>

    <!-- Mobile toggle -->
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>

    <!-- Navbar links -->
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto align-items-lg-center">

        <li class="nav-item">
          <a class="nav-link" href="<?php echo BASE_URL; ?>index.php"><i class="bi bi-house-door"></i> Home</a>
        </li>

        <li class="nav-item">
          <a class="nav-link" href="<?php echo BASE_URL; ?>vehicles.php"><i class="bi bi-car-front"></i> Vehicles</a>
        </li>

        <!-- Dropdown -->
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" id="servicesMenu" role="button" data-bs-toggle="dropdown">
            <i class="bi bi-grid"></i> Services
          </a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="#">Buy New Car</a></li>
            <li><a class="dropdown-item" href="#">Sell Old Car</a></li>
           </ul>
        </li>

        <!-- Search bar -->
<li class="nav-item d-none d-lg-block ms-3">
  <form class="d-flex" role="search">
    <div class="input-group input-group-sm">
      <input class="form-control search-input" type="search" placeholder="Search cars">
      <button class="btn search-btn" type="submit">
        <i class="bi bi-search"></i>
      </button>
    </div>
  </form>
</li>




   <?php if (isset($_SESSION['user_id'])): ?>
  <!-- User dropdown -->
  <li class="nav-item dropdown ms-3">
  <a class="nav-link dropdown-toggle d-flex align-items-center px-3 py-2 rounded-pill shadow-sm user-dropdown-toggle" 
     href="#" id="userMenu" data-bs-toggle="dropdown">
    <i class="bi bi-person-circle me-2 fs-5"></i> 
    <span class="username"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?></span>
  </a>
  <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 mt-2 rounded-3">
    <li>
      <a class="dropdown-item py-2" href="dashboard.php">
        <i class="bi bi-speedometer2 me-2"></i> Dashboard
      </a>
    </li>
    <li>
      <a class="dropdown-item py-2" href="profile.php">
        <i class="bi bi-person me-2"></i> Profile
      </a>
    </li>
    <li>
      <a class="dropdown-item py-2" href="settings.php">
        <i class="bi bi-gear me-2"></i> Settings
      </a>
    </li>
    <li><hr class="dropdown-divider"></li>
    <li>
      <a class="dropdown-item py-2 text-danger" href="logout.php">
        <i class="bi bi-box-arrow-right me-2"></i> Logout
      </a>
    </li>
  </ul>
</li>


  
<?php else: ?>
  <li class="nav-item ms-3">
    <a class="btn btn-outline-light btn-sm" href="login.php">Login</a>
  </li>
  <li class="nav-item ms-2">
    <a class="btn btn-warning btn-sm" href="signup.php">Register</a>
  </li>
<?php endif; ?>


      </ul>
    </div>
  </div>
</nav>

<!-- MAIN CONTENT -->
<div class="container" style="margin-top:100px;">
    <!-- Bootstrap JS Bundle (includes Popper) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

