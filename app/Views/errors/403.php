<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>403</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
  <style>
    *{box-sizing:border-box;margin:0;padding:0}
    body{font-family:'Inter',sans-serif;min-height:100vh;display:grid;place-items:center;background:radial-gradient(circle at top,#e2e8f0 0%,#f8fafc 34%,#eef2f7 100%);padding:24px;color:#0f172a}
    .box{width:min(460px,100%);background:rgba(255,255,255,.92);border:1px solid #e2e8f0;border-radius:32px;box-shadow:0 28px 48px rgba(15,23,42,.10);padding:34px;text-align:center}
    .code{font-size:72px;font-weight:800;letter-spacing:-.08em;margin-bottom:10px}
    h1{font-size:24px;letter-spacing:-.04em;margin-bottom:10px}
    p{color:#64748b;line-height:1.7;margin-bottom:22px}
    a{display:inline-flex;align-items:center;justify-content:center;height:46px;padding:0 18px;border-radius:14px;background:#0f172a;color:#fff;text-decoration:none;font-weight:700}
  </style>
</head>
<body>
  <div class="box">
    <div class="code">403</div>
    <h1>Accès refusé
Page introuvable</h1>
    <p>Vous n'avez pas l'autorisation d'accéder à cette page.
La ressource demandée est introuvable.</p>
    <a href="<?= BASE_URL ?>/">Retour</a>
  </div>
</body>
</html>
