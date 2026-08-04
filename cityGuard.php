<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CityGuard</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="shortcut icon" href="images/logo.png" type="image/png">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body>

<div class="noise"></div>
<div class="fog"><span></span><span></span><span></span></div>
<div class="particles" id="particles"></div>

<div class="brand" id="brand">
  <div class="brand-badge">
    <img src="images/logo.png" alt="">
  </div>
  <div class="brand-name">CITY<span class="accent">GUARD</span></div>
</div>

<div class="intro" id="intro">
  <div class="rig" id="rig">
    <div class="shield-wrap">
      <div class="aura" id="aura"></div>
      <div class="shockwave" id="shockwave"></div>
      <div class="energy-draw" id="energyDraw"><div class="spark"></div></div>
      <div class="half-mask left"><div class="shield-full fill-pink" id="fillPink"></div></div>
      <div class="half-mask right">
        <div class="shield-full cyan-outer" id="cyanOuter"></div>
        <div class="cyan-inner" id="cyanInner"></div>
      </div>
      <div class="glass" id="glass"></div>
      <div class="ring ring1" id="ring1"></div>
      <div class="ring ring2" id="ring2"></div>
      <div class="ring ring3" id="ring3"></div>
      <div class="core" id="core">
        <div class="pin"><div class="pin-head"></div><div class="pin-hole"></div></div>
        <div class="check"></div>
      </div>
    </div>
    <div class="wordmark" id="wordmark">
      <span data-i="0">C</span><span data-i="1">I</span><span data-i="2" class="accent">T</span><span data-i="3" class="accent">Y</span><span data-i="4">G</span><span data-i="5">U</span><span data-i="6">A</span><span data-i="7">R</span><span data-i="8">D</span>
    </div>
    <div class="tagline" id="tagline">Smart City Protection</div>
  </div>
</div>

<div class="portal" id="portal">
  <div class="intro-line">Plateforme municipale de signalement</div>
  <h1 class="headline">Deux accès, <span class="accent">une seule ville</span> à protéger</h1>
  <div class="grid">
    <div class="panel p-admin">
      <a href="admin\CityGuard-admin-connexion.php">
        <div class="eyebrow"><span class="eyebrow-dot"></span>Accès restreint</div>
        <h2><i class="fa-solid fa-user-tie"></i>Centre de contrôle</h2>
        <p>Gérez les rapports, supervisez les utilisateurs et suivez les statistiques de la ville en temps réel.</p>
        <span class="enter">Ouvrir <i class="fa-solid fa-arrow-right"></i></span>
      </a>
    </div>
    <div class="panel p-user">
      <a href="user\CityGuard-login-users.php">
        <div class="eyebrow"><span class="eyebrow-dot"></span>Espace citoyen</div>
        <h2><i class="fa-solid fa-users"></i>Signaler un incident</h2>
        <p>Soumettez un rapport, suivez son état d'avancement et consultez la carte des incidents près de chez vous.</p>
        <span class="enter">Continuer <i class="fa-solid fa-arrow-right"></i></span>
      </a>
    </div>
  </div>
  <div class="footer-note">CityGuard &copy; 2026 — Réseau de sécurité urbaine</div>
</div>

<script src="script.js"></script>
</body>
</html>