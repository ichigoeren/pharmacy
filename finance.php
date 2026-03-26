
<?php
session_start();
require_once './DB/connexion.php'; // Connexion PDO ($pdo)

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: Login.php");
    exit;
}

// Restriction d'accès : seulement pour les admins
if ($_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php"); // Redirection vers une page autorisée
    exit;
}

try {
    $current_month = date('Y-m');
    $previous_month = date('Y-m', strtotime('-1 month'));

    // 1. Valeur totale du stock (au prix d'achat)
    $stmt = $pdo->query("
        SELECT COALESCE(SUM(quantite * prix_session), 0) AS valeur_stock,
               COUNT(*) AS nb_medicaments
        FROM medicaments
        WHERE quantite > 0
    ");
    $stock_data = $stmt->fetch(PDO::FETCH_ASSOC);
    $valeur_stock = $stock_data['valeur_stock'] ?: 0;
    $nb_medicaments = $stock_data['nb_medicaments'] ?: 0;

    // 2. Bénéfice brut du mois + tendance vs mois précédent
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(c.quantite * (m.prix_unitaire - m.prix_session)), 0) AS benefice
        FROM contenir c
        JOIN medicaments m ON c.id_medicament = m.id_medicament
        JOIN vente v ON c.numero_vente = v.numero_vente
        WHERE DATE_FORMAT(v.date_vente, '%Y-%m') = ?
    ");
    $stmt->execute([$current_month]);
    $benefice_month = $stmt->fetchColumn() ?: 0;

    $stmt->execute([$previous_month]);
    $benefice_prev = $stmt->fetchColumn() ?: 0;

    $trend_benefice = ($benefice_prev > 0)
        ? round((($benefice_month - $benefice_prev) / $benefice_prev) * 100, 1)
        : ($benefice_month > 0 ? 100 : 0);

    // 3. Marge moyenne (pondérée par CA)
    $stmt = $pdo->prepare("
        SELECT 
            COALESCE(SUM(c.quantite * m.prix_unitaire), 0) AS ca_total,
            COALESCE(SUM(c.quantite * m.prix_session), 0) AS cout_total
        FROM contenir c
        JOIN medicaments m ON c.id_medicament = m.id_medicament
        JOIN vente v ON c.numero_vente = v.numero_vente
        WHERE DATE_FORMAT(v.date_vente, '%Y-%m') = ?
    ");
    $stmt->execute([$current_month]);
    $marge_data = $stmt->fetch(PDO::FETCH_ASSOC);
    $ca_total = $marge_data['ca_total'] ?: 1; // éviter division par 0
    $marge_moyenne = round((($ca_total - $marge_data['cout_total']) / $ca_total) * 100, 1);

    // 4. Créances clients : supposons pas de ventes à crédit pour l'instant → 0
    // Si vous avez une table vente avec colonne montant_du ou statut='credit', adaptez
    $creances = 0;
    $factures_attente = 0;

    // 5. Détails gains par médicament (top 10 ce mois, triés par bénéfice)
    $stmt = $pdo->prepare("
        SELECT 
            m.nom,
            m.prix_session,
            m.prix_unitaire,
            (m.prix_unitaire - m.prix_session) AS marge_unitaire,
            COALESCE(SUM(c.quantite), 0) AS qte_vendue,
            COALESCE(SUM(c.quantite * (m.prix_unitaire - m.prix_session)), 0) AS benefice_total,
            COALESCE(SUM(c.quantite * m.prix_unitaire), 0) AS ca_med
        FROM medicaments m
        LEFT JOIN contenir c ON c.id_medicament = m.id_medicament
        LEFT JOIN vente v ON c.numero_vente = v.numero_vente AND DATE_FORMAT(v.date_vente, '%Y-%m') = ?
        GROUP BY m.id_medicament
        HAVING qte_vendue > 0
        ORDER BY benefice_total DESC
        LIMIT 10
    ");
    $stmt->execute([$current_month]);
    $gains_medicaments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Pour % du CA
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(c.quantite * m.prix_unitaire), 0) AS ca_total_month
        FROM contenir c
        JOIN medicaments m ON c.id_medicament = m.id_medicament
        JOIN vente v ON c.numero_vente = v.numero_vente
        WHERE DATE_FORMAT(v.date_vente, '%Y-%m') = ?
    ");
    $stmt->execute([$current_month]);
    $ca_total_month = $stmt->fetchColumn() ?: 1;

    // 6. Graphique : CA et bénéfices sur 12 mois
    $fr_months = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Jun', 'Jul', 'Aoû', 'Sep', 'Oct', 'Nov', 'Déc'];
    $ca_data = [];
    $benefice_data = [];
    for ($i = 11; $i >= 0; $i--) {
        $month = date('Y-m', strtotime("-$i month"));
        $idx = date('n', strtotime($month)) - 1;
        $label = $fr_months[$idx];

        $stmt = $pdo->prepare("
            SELECT 
                COALESCE(SUM(c.quantite * m.prix_unitaire), 0) AS ca,
                COALESCE(SUM(c.quantite * (m.prix_unitaire - m.prix_session)), 0) AS benef
            FROM contenir c
            JOIN medicaments m ON c.id_medicament = m.id_medicament
            JOIN vente v ON c.numero_vente = v.numero_vente
            WHERE DATE_FORMAT(v.date_vente, '%Y-%m') = ?
        ");
        $stmt->execute([$month]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $ca_data[] = round($row['ca'] / 1000000, 1); // en millions
        $benefice_data[] = round($row['benef'] / 1000000, 1);
        $monthly_labels[] = $label;
    }

} catch (Exception $e) {
    die("Erreur : " . $e->getMessage());
}

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PharmaFlow - Gestion ventes</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
    <link rel="stylesheet" href="./assets/css/style.css">
    <style>
        .chart-container { background: white; padding: 1.5rem; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
    </style>
</head>
<body>
    <?php require_once "./includes/header.php"; ?>

    <main class="main-content">
        <div id="finances" class="content-section active">
            <div class="header">
                <h1 class="page-title">Gestion ventes</h1>
            </div>

            <div class="dashboard-grid">
                <div class="stat-card">
                    <h3>Valeur totale du stock</h3>
                    <div class="stat-value"><?= number_format($valeur_stock, 0, ',', ' ') ?> FCFA</div>
                    <div class="stat-trend"><?= $nb_medicaments ?> médicament<?= $nb_medicaments > 1 ? 's' : '' ?></div>
                </div>

                <div class="stat-card">
                    <h3>Bénéfice brut (mois)</h3>
                    <div class="stat-value"><?= number_format($benefice_month, 0, ',', ' ') ?> FCFA</div>
                    <div class="stat-trend <?= $trend_benefice >= 0 ? 'positive' : 'negative' ?>">
                        <?= $trend_benefice >= 0 ? '+' : '' ?><?= $trend_benefice ?>% vs mois dernier
                    </div>
                </div>

                <div class="stat-card">
                    <h3>Marge moyenne</h3>
                    <div class="stat-value"><?= $marge_moyenne ?>%</div>
                    <div class="stat-trend positive">Objectif: 25%</div>
                </div>

                <div class="stat-card">
                    <h3>Créances clients</h3>
                    <div class="stat-value"><?= number_format($creances, 0, ',', ' ') ?> FCFA</div>
                    <div class="stat-trend"><?= $factures_attente ?> facture<?= $factures_attente > 1 ? 's' : '' ?> en attente</div>
                </div>
            </div>

            <div class="chart-container">
                <h2>Évolution du CA et des bénéfices (12 derniers mois)</h2>
                <canvas id="revenueChart"></canvas>
            </div>

            <div class="top-products-section">
                <h2>Détails des gains par médicament (ce mois)</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Médicament</th>
                            <th>Prix d'achat</th>
                            <th>Prix de vente</th>
                            <th>Marge unitaire</th>
                            <th>Quantités vendues</th>
                            <th>Bénéfice total</th>
                            <th>% du CA</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($gains_medicaments)): ?>
                            <tr><td colspan="7" style="text-align:center;">Aucune vente ce mois</td></tr>
                        <?php else: ?>
                            <?php foreach ($gains_medicaments as $gain): 
                                $pct_ca = round(($gain['ca_med'] / $ca_total_month) * 100, 1);
                            ?>
                                <tr>
                                    <td><?= htmlspecialchars($gain['nom']) ?></td>
                                    <td class="number"><?= number_format($gain['prix_session'], 0, ',', ' ') ?> FCFA</td>
                                    <td class="number"><?= number_format($gain['prix_unitaire'], 0, ',', ' ') ?> FCFA</td>
                                    <td class="number"><?= number_format($gain['marge_unitaire'], 0, ',', ' ') ?> FCFA</td>
                                    <td class="number"><?= number_format($gain['qte_vendue']) ?></td>
                                    <td class="number"><?= number_format($gain['benefice_total'], 0, ',', ' ') ?> FCFA</td>
                                    <td class="number"><?= $pct_ca ?>%</td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script>
        new Chart(document.getElementById('revenueChart'), {
            type: 'bar',
            data: {
                labels: <?= json_encode($monthly_labels) ?>,
                datasets: [
                    {
                        label: 'CA (centaines de mille FCFA)',
                        data: <?= json_encode($ca_data) ?>,
                        backgroundColor: '#66bb6a'
                    },
                    {
                        label: 'Bénéfices (centaines de mille FCFA)',
                        data: <?= json_encode($benefice_data) ?>,
                        backgroundColor: '#2e7d32'
                    }
                ]
            },
            options: {
                responsive: true,
                scales: { y: { beginAtZero: true, ticks: { callback: v => v + 'M' } } }
            }
        });
    </script>
</body>
</html>
