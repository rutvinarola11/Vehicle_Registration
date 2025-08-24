<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Settings - <?= htmlspecialchars($user['name']) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
  
</head>
<body>
  <?php include './includes/header.php'; ?> <!-- navbar -->

  <div class="container my-5">
    <div class="row justify-content-center">
      <div class="col-md-8 col-lg-6">
        <div class="card shadow-lg border-0 rounded-4">
          <div class="card-body p-5">

            <h3 class="fw-bold mb-4 text-warning">App Preferences</h3>

            <!-- Dark Mode Toggle -->
            <div class="mb-4">
              <h5 class="fw-bold">Theme</h5>
              <button id="toggleTheme" class="btn btn-warning">
                <i class="bi bi-moon-fill me-2"></i> Toggle Dark Mode
              </button>
            </div>

            <hr>

            <!-- Font Size -->
            <div class="mb-4">
              <h5 class="fw-bold">Font Size</h5>
              <button id="increaseFont" class="btn btn-outline-warning me-2">A+</button>
              <button id="decreaseFont" class="btn btn-outline-warning">A-</button>
            </div>

            <hr>

            <!-- Theme Color -->
            <div class="mb-4">
              <h5 class="fw-bold">Accent Color</h5>
              <button class="btn btn-warning me-2 theme-btn" data-color="warning">Yellow</button>
              <button class="btn btn-primary me-2 theme-btn" data-color="primary">Blue</button>
              <button class="btn btn-success theme-btn" data-color="success">Green</button>
            </div>

          </div>
        </div>
      </div>
    </div>
  </div>

  <?php include './includes/footer.php'; ?> <!-- footer -->

  <script>
  // Dark Mode Toggle
  document.getElementById("toggleTheme").addEventListener("click", function() {
    document.body.classList.toggle("dark-mode");
    localStorage.setItem("darkMode", document.body.classList.contains("dark-mode"));
  });

  // Font Size
  document.getElementById("increaseFont").addEventListener("click", function() {
    document.body.classList.add("large-text");
    localStorage.setItem("largeText", "true");
  });
  document.getElementById("decreaseFont").addEventListener("click", function() {
    document.body.classList.remove("large-text");
    localStorage.setItem("largeText", "false");
  });

  // Theme Color
  document.querySelectorAll(".theme-btn").forEach(btn => {
    btn.addEventListener("click", function() {
      let color = this.dataset.color;
      localStorage.setItem("themeColor", color);
      document.querySelectorAll(".btn").forEach(b => {
        if (b.classList.contains("btn-warning") || b.classList.contains("btn-primary") || b.classList.contains("btn-success")) {
          b.className = b.className.replace(/btn-(warning|primary|success)/g, "btn-" + color);
        }
      });
    });
  });
</script>

</body>
</html>
