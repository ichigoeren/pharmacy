<?php
session_start();
require_once './DB/connexion.php'; // Connexion PDO ($pdo)

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: Login.php");
    exit;
}

try {
    // Seuil configurable pour stock faible (vous pouvez le mettre dans une table de config si besoin)
    $seuil_stock_faible = 20;

    // Requête pour récupérer toutes les alertes
    $sql = "
        SELECT 
            'Péremption' AS type_alerte,
            m.nom AS medicament,
            CONCAT('Expiré le ', DATE_FORMAT(m.date_expiration, '%d/%m/%Y')) AS details,
            m.date_expiration AS date_alerte,
            'Critique' AS priorite,
            'danger' AS badge_type,
            'danger' AS badge_priorite
        FROM medicaments m
        WHERE m.date_expiration < CURDATE()

        UNION ALL

        SELECT 
            'Stock faible' AS type_alerte,
            m.nom AS medicament,
            CONCAT('Stock: ', m.quantite, ' unités (Seuil: ', :seuil, ')') AS details,
            CURDATE() AS date_alerte,
            'Moyen' AS priorite,
            'warning' AS badge_type,
            'warning' AS badge_priorite
        FROM medicaments m
        WHERE m.quantite > 0 AND m.quantite < :seuil

        UNION ALL

        SELECT 
            'Rupture de stock' AS type_alerte,
            m.nom AS medicament,
            'Stock: 0 unités' AS details,
            CURDATE() AS date_alerte,
            'Élevé' AS priorite,
            'danger' AS badge_type,
            'danger' AS badge_priorite
        FROM medicaments m
        WHERE m.quantite = 0

        ORDER BY 
            CASE priorite 
                WHEN 'Critique' THEN 1
                WHEN 'Élevé' THEN 2
                WHEN 'Moyen' THEN 3
            END,
            date_alerte DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':seuil', $seuil_stock_faible, PDO::PARAM_INT);
    $stmt->execute();
    $alertes = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    // En production, loguez l'erreur
    die("Erreur de base de données : " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PharmaFlow - Alertes et Notifications</title>
    <link rel="stylesheet" href="./assets/css/style.css">
</head>
<body>
    <?php require_once "./includes/header.php"; ?>

    <main class="main-content">
        <div id="alertes" class="content-section active">
            <div class="header">
                <h1 class="page-title">Alertes et Notifications</h1>
            </div>
            
            <div class="top-products-section">
                <table>
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Médicament</th>
                            <th>Détails</th>
                            <th>Date</th>
                            <th>Priorité</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($alertes)): ?>
                            <tr>
                                <td colspan="5" style="text-align:center; padding: 2rem; color: #158d33;">
                                    Aucune alerte active pour le moment. Tout est en ordre !
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($alertes as $alerte): 
                                $date_display = ($alerte['type_alerte'] === 'Péremption') 
                                    ? date('d/m/Y', strtotime($alerte['date_alerte']))
                                    : date('d/m/Y');
                            ?>
                                <tr>
                                    <td><span class="badge <?= $alerte['badge_type'] ?>"><?= htmlspecialchars($alerte['type_alerte']) ?></span></td>
                                    <td><?= htmlspecialchars($alerte['medicament']) ?></td>
                                    <td><?= htmlspecialchars($alerte['details']) ?></td>
                                    <td><?= $date_display ?></td>
                                    <td><span class="badge <?= $alerte['badge_priorite'] ?>"><?= htmlspecialchars($alerte['priorite']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</body>
</html>