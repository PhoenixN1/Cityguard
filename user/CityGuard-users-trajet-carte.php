<?php
require 'connexion.php';
if (!isset($_SESSION['user'])) {
  header("Location: CityGuard-login-users.php");
  exit;
}
$user = $_SESSION['user']['username'];

$sql = "SELECT id, titre, latitude, longitude, statut, categorie_id FROM rapports 
        WHERE latitude IS NOT NULL AND longitude IS NOT NULL 
        AND statut != 'resolu'
        ORDER BY date_creation DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$incidents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// JSON_HEX_* évite qu'un champ contenant </script> ou des guillemets casse le
// contexte JS ou permette une injection XSS lors du json_encode inline.
$incidentsJson = json_encode(
  $incidents,
  JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
);
?>
<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CityGuard - Trajet</title>
  <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
  <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="shortcut icon" href="logo.png" type="image/png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link
    href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap"
    rel="stylesheet">
  <link rel="stylesheet" href="style/CityGuard-users-trajet-carte.css">

</head>

<body>
  <div class="noise"></div>

  <button class="menu-btn" onclick="toggleMenu()"><i class="fas fa-bars"></i></button>

  <div class="sidebar" id="sidebar">
    <a class="brand" href="CityGuard-users.php">
      <div class="brand-badge"><i class="fas fa-shield-halved"></i></div>
      <div class="brand-name">CITY<span class="accent">GUARD</span></div>
    </a>
    <div class="sidebar-tag"><span></span>Réseau actif</div>
    <ul class="nav">
      <a href="CityGuard-users.php">
        <li><i class="fas fa-grid-2"></i>Tableau de Bord</li>
      </a>
      <a href="CityGuard-users-rapport.php">
        <li><i class="fas fa-file-lines"></i>Rapport</li>
      </a>
      <a href="CityGuard-users-carte.php">
        <li><i class="fas fa-map-location-dot"></i>Carte</li>
      </a>
      <!-- <a href="CityGuard-users-trajet-carte.php"><li class="li-active"><i class="fas fa-route"></i>Trajet</li></a> -->
      <a href="CityGuard-users-suivi.php">
        <li><i class="fas fa-route"></i>Suivi</li>
      </a>
      <a href="CityGuard-users-profil.php">
        <li><i class="fas fa-user"></i>Profil</li>
      </a>
      <a href="CityGuard-users-logout.php">
        <li><i class="fas fa-arrow-right-from-bracket"></i>Déconnexion</li>
      </a>
    </ul>
  </div>

  <div class="main-content">
    <div class="page-head">
      <h1><i class="fas fa-route"></i>Trajet de Voiture</h1>
      <p>Calculez un itinéraire en évitant les incidents signalés</p>
    </div>

    <div class="layout">
      <div class="side-panel">

        <div class="panel">
          <div class="panel-title"><i class="fas fa-map-signs"></i>Planifier un trajet</div>

          <div class="input-group">
            <label>Point de départ</label>
            <div class="location-input-wrap">
              <input type="text" id="departLabel" placeholder="GPS ou cliquez sur la carte" readonly />
              <button class="gps-btn" onclick="useMyLocation()" title="Ma position GPS" type="button">
                <i class="fas fa-crosshairs"></i>
              </button>
            </div>
            <div class="map-pick-hint" id="hintDepart">Cliquez sur la carte pour définir le départ</div>
            <input type="hidden" id="departLat">
            <input type="hidden" id="departLng">
            <button class="btn ghost" onclick="startPickDepart()" type="button">
              <i class="fas fa-map-pin"></i>Choisir sur la carte
            </button>
          </div>

          <div class="input-group">
            <label>Point d'arrivée</label>
            <div class="location-input-wrap">
              <input type="text" id="arriveeLabel" placeholder="Cliquez sur la carte" readonly />
            </div>
            <div class="map-pick-hint" id="hintArrivee">Cliquez sur la carte pour définir l'arrivée</div>
            <input type="hidden" id="arriveeLat">
            <input type="hidden" id="arriveeLng">
            <button class="btn ghost" onclick="startPickArrivee()" type="button">
              <i class="fas fa-map-pin"></i>Choisir sur la carte
            </button>
          </div>

          <button class="btn" id="calculateBtn" onclick="calculateRoute()" disabled type="button">
            <i class="fas fa-route"></i>Calculer le meilleur trajet
          </button>

          <div class="result-card" id="resultCard">
            <div class="result-row">
              <span class="result-label"><i class="fas fa-road"></i>Distance</span>
              <span class="result-value" id="resDistance">—</span>
            </div>
            <div class="divider"></div>
            <div class="result-row">
              <span class="result-label"><i class="fas fa-clock"></i>Durée estimée</span>
              <span class="result-value" id="resDuree">—</span>
            </div>
            <div class="divider"></div>
            <div class="result-row">
              <span class="result-label"><i class="fas fa-exclamation-triangle"></i>Incidents évités</span>
              <span class="result-value" id="resIncidents">—</span>
            </div>
            <div class="nav-btn" id="navBtns" style="display:none;">
              <a id="gmapsLink" href="#" target="_blank" rel="noopener noreferrer" class="btn-gmaps">
                <i class="fab fa-google"></i>Maps
              </a>
              <a id="wazeLink" href="#" target="_blank" rel="noopener noreferrer" class="btn-waze">
                <i class="fas fa-car"></i>Waze
              </a>
            </div>
          </div>

          <div class="alert-box" id="alertBox"></div>
        </div>

        <div class="panel">
          <div class="panel-title">
            <i class="fas fa-exclamation-circle"></i>Incidents actifs
            <span id="incCount"
              style="font-family:'JetBrains Mono',monospace;font-size:.7rem;font-weight:400;color:var(--muted);margin-left:.3rem;"></span>
          </div>
          <div class="incidents-list" id="incidentsList"></div>
        </div>

      </div>

      <div class="map-wrap">
        <div class="loading-overlay" id="loadingOverlay">
          <div class="spinner"></div>
        </div>
        <div id="map"></div>
      </div>
    </div>

    <footer>© 2025 CityGuard // Mentions légales — CGU // v1.0 // support@cityguard.com</footer>
  </div>

  <script>
    const INCIDENTS = <?php echo $incidentsJson; ?>;

  </script>
  <script src="script/CityGuard-users-trajet-carte.js"></script>
</body>

</html>