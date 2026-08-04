<?php
require 'connexion.php';

if (!isset($_SESSION['user'])) {
    header("Location: CityGuard-login-users.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>CityGuard - Ajouter un Rapport</title>
    <link rel="shortcut icon" href="logo.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style/cityguard-users-c-r.css">

</head>

<body>
    <div class="noise"></div>
    <div class="fog"><span></span><span></span></div>

    <button class="menu-btn" onclick="toggleMenu()"><i class="fas fa-bars"></i></button>
    <div class="overlay" id="overlay" onclick="closeMenu()"></div>

    <div class="sidebar" id="sidebar">
        <div class="brand">
            <div class="brand-badge"><i class="fas fa-shield-halved"></i></div>
            <div class="brand-name">CITY<span class="accent">GUARD</span></div>
        </div>
        <div class="sidebar-tag"><span></span>Réseau actif</div>
        <ul class="nav">
            <a href="CityGuard-users.php" onclick="closeMenu()"><li><i class="fas fa-grid-2"></i>Tableau de Bord</li></a>
            <a href="CityGuard-users-rapport.php" onclick="closeMenu()"><li><i class="fas fa-file-lines"></i>Rapport</li></a>
            <a href="CityGuard-users-carte.php" onclick="closeMenu()"><li><i class="fas fa-map-location-dot"></i>Carte</li></a>
            <a href="CityGuard-users-suivi.php" onclick="closeMenu()"><li><i class="fas fa-route"></i>Suivi</li></a>
            <a href="CityGuard-users-profil.php" onclick="closeMenu()"><li><i class="fas fa-user"></i>Profil</li></a>
            <a href="CityGuard-users-logout.php" onclick="closeMenu()"><li><i class="fas fa-arrow-right-from-bracket"></i>Déconnexion</li></a>
        </ul>
    </div>

    <header>
        <h1><i class="fas fa-map-pin"></i>Signaler un problème</h1>
        <p>Chaque détail aide les équipes à intervenir plus vite</p>
    </header>

    <main>
        <div class="form-container">
            <form action="c-rapport.php" id="rapportForm" method="POST" enctype="multipart/form-data">

                <h2 class="form-title"><i class="fas fa-triangle-exclamation"></i>Nouveau signalement</h2>

                <div class="form-group">
                    <label for="titreIncident"><i class="fas fa-heading"></i>Titre</label>
                    <input type="text" id="titreIncident"
                        oninput="this.value = this.value.replace(/[^A-Za-zÀ-ÿ0-9@. ]/g, '');"
                        name="titre" placeholder="Titre de l'incident" required />
                </div>

                <div class="form-group">
                    <label for="typeIncident"><i class="fas fa-list"></i>Type d'incident</label>
                    <select id="typeIncident" name="type" required>
                        <option value="" disabled selected>-- Choisissez un type --</option>
                        <option value="Eau">Eau</option>
                        <option value="Transport">Transport</option>
                        <option value="Electricité">Electricité</option>
                        <option value="incendie">Incendie</option>
                        <option value="accident">Accident</option>
                        <option value="probleme_routier">Problème routier</option>
                        <option value="urgence_medicale">Urgence médicale</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="typepriorite"><i class="fas fa-flag"></i>Priorité</label>
                    <select id="typepriorite" name="priorite" required>
                        <option value="" disabled selected>-- Choisissez une priorité --</option>
                        <option value="faible">Faible</option>
                        <option value="Moyenne">Moyenne</option>
                        <option value="Haute">Haute</option>
                        <option value="Critique">Critique</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="dateIncident"><i class="fas fa-calendar"></i>Date de l'incident</label>
                    <input type="date" id="dateIncident" name="date_rapport" style="color:#fff; cursor:not-allowed; opacity:0.7;" readonly required />
                </div>

                <div class="form-group">
                    <label><i class="fas fa-map-marker-alt"></i>Localisation</label>

                    <div class="location-selector">
                        <button type="button" class="loc-btn active" id="btnGPS" onclick="useGPS()">
                            <i class="fas fa-crosshairs"></i> Ma position
                        </button>
                        <button type="button" class="loc-btn" id="btnMap" onclick="useMap()">
                            <i class="fas fa-map"></i> Choisir sur la carte
                        </button>
                    </div>

                    <div id="gpsPanel">
                        <div class="loc-status loading" id="locStatus">
                            <i class="fas fa-spinner fa-spin"></i> Détection de votre position...
                        </div>
                    </div>

                    <div class="map-panel" id="mapPanel">
                        <div class="map-hint"><i class="fas fa-info-circle"></i>Cliquez sur la carte pour placer le marqueur</div>
                        <div id="leaflet-map"></div>
                    </div>

                    <div class="coords-row">
                        <input type="text" id="latitude" name="latitude" placeholder="Latitude" readonly required />
                        <input type="text" id="longitude" name="longitude" placeholder="Longitude" readonly required />
                    </div>
                </div>

                <div class="form-group">
                    <label for="description"><i class="fas fa-edit"></i>Description détaillée</label>
                    <textarea id="description" name="description"
                        oninput="this.value = this.value.replace(/[^A-Za-zÀ-ÿ0-9@.,;:!? \n]/g, '');"
                        placeholder="Décrivez l'incident en détail (circonstances, personnes impliquées, dégâts...)"
                        required></textarea>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-camera"></i>Photos / Vidéos (optionnel)</label>
                    <div class="file-input-wrapper">
                        <input type="file" class="file-input" id="media" name="media" accept="image/*,video/*" multiple />
                        <div class="file-input-display">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <span>Cliquez pour ajouter des fichiers</span>
                        </div>
                    </div>
                    <div class="selected-files" id="selectedFiles"></div>
                </div>

                <button type="submit" class="submit-btn"><i class="fas fa-paper-plane"></i>Envoyer le rapport</button>
            </form>
        </div>
    </main>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="script/cityguard-users-c-r.js"></script>
</body>

</html>