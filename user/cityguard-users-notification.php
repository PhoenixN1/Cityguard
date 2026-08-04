<?php

require 'connexion.php';
if (!isset($_SESSION['user']) || !is_array($_SESSION['user']) || !isset($_SESSION['user']['id'])) {
    header("Location: CityGuard-login-users.php");
    exit;
}

$user_id = $_SESSION['user']['id'];

/**
 * Formate une date en français sans dépendre de setlocale()/strftime()
 * (strftime est dépréciée depuis PHP 8.1). Colonne source : date_notification (TIMESTAMP).
 */
function formatDateFr(string $datetime): string
{
    $mois = [
        1 => 'janvier', 2 => 'février', 3 => 'mars', 4 => 'avril',
        5 => 'mai', 6 => 'juin', 7 => 'juillet', 8 => 'août',
        9 => 'septembre', 10 => 'octobre', 11 => 'novembre', 12 => 'décembre'
    ];
    $ts = strtotime($datetime);
    return date('d', $ts) . ' ' . $mois[(int) date('n', $ts)] . ' ' . date('Y à H:i', $ts);
}

// Marquer UNE notification comme lue (ex: bouton "marquer comme lue" sur une carte)
// Vérifie utilisateur_id pour qu'un utilisateur ne puisse pas marquer les notifications d'un autre.
if (isset($_GET['mark_read']) && is_numeric($_GET['mark_read'])) {
    $notif_id = intval($_GET['mark_read']);
    $sql_mark = "UPDATE notifications SET lu = 1 WHERE id = ? AND utilisateur_id = ?";
    $stmt_mark = $pdo->prepare($sql_mark);
    $stmt_mark->execute([$notif_id, $user_id]);
    header("Location: CityGuard-users-notification.php");
    exit;
}

// Marquer TOUTES les notifications de l'utilisateur comme lues
if (isset($_GET['mark_all_read'])) {
    $sql_mark_all = "UPDATE notifications SET lu = 1 WHERE utilisateur_id = ?";
    $stmt_mark_all = $pdo->prepare($sql_mark_all);
    $stmt_mark_all->execute([$user_id]);
    header("Location: CityGuard-users-notification.php");
    exit;
}

// notifications.rapport_id -> rapports.id (clé étrangère notif_rapport_fk) : jointure correcte.
$sql = "SELECT n.*, r.titre as rapport_titre
        FROM notifications n
        INNER JOIN rapports r ON n.rapport_id = r.id
        WHERE n.utilisateur_id = ?
        ORDER BY n.date_notification DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll();

$sql_count = "SELECT COUNT(*) as non_lues FROM notifications WHERE utilisateur_id = ? AND lu = 0";
$stmt_count = $pdo->prepare($sql_count);
$stmt_count->execute([$user_id]);
$count_non_lues = (int) $stmt_count->fetch()['non_lues'];
$count_total = count($notifications);
$count_lues = $count_total - $count_non_lues;
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>CityGuard - Notifications</title>
    <link rel="shortcut icon" href="logo.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style/CityGuard-users-notification.css">
</head>

<body>
    <div class="noise"></div>
    <div class="fog"><span></span><span></span></div>

    <button class="menu-btn" onclick="toggleMenu()"><i class="fas fa-bars"></i></button>
    <div class="overlay" id="overlay" onclick="closeMenu()"></div>

    <div class="sidebar" id="sidebar">
        <div class="brand">
            <a href="CityGuard-users.php" style="display:flex;align-items:center;gap:.7rem;text-decoration:none;">
                <div class="brand-badge"><i class="fas fa-shield-halved"></i></div>
                <div class="brand-name">CITY<span class="accent">GUARD</span></div>
            </a>
        </div>
        <div class="sidebar-tag"><span></span>Réseau actif</div>
        <ul class="nav">
            <a href="CityGuard-users.php" onclick="closeMenu()"><li><i class="fas fa-grid-2"></i>Tableau de Bord</li></a>
            <a href="CityGuard-users-rapport.php" onclick="closeMenu()"><li><i class="fas fa-file-lines"></i>Rapport</li></a>
            <a href="CityGuard-users-carte.php" onclick="closeMenu()"><li><i class="fas fa-map-location-dot"></i>Carte</li></a>
            <a href="CityGuard-users-suivi.php" onclick="closeMenu()"><li><i class="fas fa-route"></i>Suivi</li></a>
            <a href="CityGuard-users-profil.php" onclick="closeMenu()"><li><i class="fas fa-user"></i>Profil</li></a>
            <!-- <a href="CityGuard-users-notification.php" onclick="closeMenu()"><li class="li-active"><i class="fas fa-bell"></i>Notification</li></a> -->
            <a href="CityGuard-users-logout.php" onclick="closeMenu()"><li><i class="fas fa-arrow-right-from-bracket"></i>Déconnexion</li></a>
        </ul>
    </div>

    <header>
        <h1><i class="fas fa-bell"></i>Notifications</h1>
        <p>Suivi des changements de statut sur vos signalements</p>
    </header>

    <div class="toolbar">
        <div class="filter-buttons">
            <button class="filter-btn active" onclick="filterNotifications('tous', this)">Toutes <span class="count"><?php echo $count_total; ?></span></button>
            <button class="filter-btn" onclick="filterNotifications('non_lue', this)">Non lues <span class="count"><?php echo $count_non_lues; ?></span></button>
            <button class="filter-btn" onclick="filterNotifications('lue', this)">Lues <span class="count"><?php echo $count_lues; ?></span></button>
        </div>
        <?php if ($count_non_lues > 0): ?>
            <a class="btn" href="?mark_all_read"><i class="fas fa-check-double"></i>Tout marquer comme lu</a>
        <?php endif; ?>
    </div>

    <div class="notification-container" id="notificationContainer">
        <?php if (empty($notifications)): ?>
            <div class="empty-state">
                <i class="fas fa-bell-slash"></i>
                <h3>Aucune notification</h3>
                <p>Vous n'avez pas encore de notification pour vos signalements.</p>
            </div>
        <?php else: ?>
            <?php foreach ($notifications as $index => $notif): ?>
                <?php $lu = (int) $notif['lu'] === 1; ?>
                <div class="notification-card <?php echo $lu ? '' : 'non-lue'; ?>"
                     data-lu="<?php echo $lu ? 'lue' : 'non_lue'; ?>"
                     data-href="CityGuard-users-rapport.php?id=<?php echo (int) $notif['rapport_id']; ?>&mark_read=<?php echo (int) $notif['id']; ?>"
                     style="animation-delay: <?php echo $index * 0.06; ?>s;">

                    <div class="notification-header">
                        <div class="notification-title">
                            <i class="fas fa-file-lines"></i>
                            <?php echo htmlspecialchars($notif['rapport_titre']); ?>
                        </div>
                        <div class="notification-date">
                            <i class="far fa-clock"></i>
                            <?php echo formatDateFr($notif['date_notification']); ?>
                        </div>
                    </div>

                    <p class="notification-lead">Le statut de votre rapport a été mis à jour</p>

                    <div class="status-change">
                        <span class="status-box <?php echo htmlspecialchars($notif['ancien_statut']); ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $notif['ancien_statut'])); ?>
                        </span>
                        <span class="signal-path"><span class="signal-dot"></span></span>
                        <span class="status-box <?php echo htmlspecialchars($notif['nouveau_statut']); ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $notif['nouveau_statut'])); ?>
                        </span>
                    </div>

                    <div class="notification-actions">
                        <a href="CityGuard-users-rapport.php?id=<?php echo (int) $notif['rapport_id']; ?>&mark_read=<?php echo (int) $notif['id']; ?>"
                           class="btn-voir">
                            <i class="fas fa-eye"></i>Voir le rapport
                        </a>
                        <?php if (!$lu): ?>
                            <a href="?mark_read=<?php echo (int) $notif['id']; ?>" class="btn-lu" title="Marquer comme lue">
                                <i class="fas fa-check"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <footer>
        © 2025 CityGuard // Mentions légales // v1.0
    </footer>

    <script src="script/cityguard-users-notification.js"></script>
</body>

</html>