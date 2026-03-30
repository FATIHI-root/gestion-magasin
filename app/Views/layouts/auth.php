<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login</title>
  <script>
    (function () {
      try {
        var theme = localStorage.getItem('app-theme');
        if (!theme) {
          theme = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }
        document.documentElement.setAttribute('data-theme', theme);
      } catch (e) {}
    })();
  </script>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  <link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
</head>
<body class="auth-body auth-body-v2">
  <button type="button" class="theme-toggle theme-toggle-floating" data-theme-toggle aria-label="Activer le mode sombre">
    <i class="bi bi-moon-stars-fill theme-icon-dark"></i>
    <i class="bi bi-sun-fill theme-icon-light"></i>
  </button>
  <?= $content ?? '' ?>
  <script src="<?= asset('assets/js/app.js') ?>"></script>
</body>
</html>
