<?php
session_start();
require_once './DB/connexion.php'; // Connexion PDO ($pdo)

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php");
    exit;
}

try {
    // Dates correctes pour MySQL
    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $current_month = date('Y-m');
    $previous_month = date('Y-m', strtotime('-1 month'));

    // 1. CA aujourd'hui + tendance vs hier
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(c.quantite * m.prix_unitaire), 0) AS ca
        FROM contenir c
        JOIN medicaments m ON c.id_medicament = m.id_medicament
        JOIN vente v ON c.numero_vente = v.numero_vente
        WHERE DATE(v.date_vente) = ?
    ");
    $stmt->execute([$today]);
    $ca_today = $stmt->fetchColumn() ?: 0;

    $stmt->execute([$yesterday]);
    $ca_yesterday = $stmt->fetchColumn() ?: 0;

    $trend_today = ($ca_yesterday > 0)
        ? round((($ca_today - $ca_yesterday) / $ca_yesterday) * 100, 1)
        : ($ca_today > 0 ? 100 : 0);

    // 2. CA du mois + tendance vs mois précédent
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(c.quantite * m.prix_unitaire), 0) AS ca
        FROM contenir c
        JOIN medicaments m ON c.id_medicament = m.id_medicament
        JOIN vente v ON c.numero_vente = v.numero_vente
        WHERE DATE_FORMAT(v.date_vente, '%Y-%m') = ?
    ");
    $stmt->execute([$current_month]);
    $ca_month = $stmt->fetchColumn() ?: 0;

    $stmt->execute([$previous_month]);
    $ca_prev_month = $stmt->fetchColumn() ?: 0;

    $trend_month = ($ca_prev_month > 0)
        ? round((($ca_month - $ca_prev_month) / $ca_prev_month) * 100, 1)
        : ($ca_month > 0 ? 100 : 0);

    // 3. Stock faible et périmés
    $stmt = $pdo->query("SELECT COUNT(*) FROM medicaments WHERE quantite < 15");
    $stock_faible = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM medicaments WHERE date_expiration < CURDATE()");
    $perimes = $stmt->fetchColumn();

    // 4. Top 5 produits + tendance réelle (vs mois précédent)
    $stmt = $pdo->prepare("
        SELECT 
            m.id_medicament,
            m.nom AS produit,
            SUM(c.quantite) AS total_quantite,
            SUM(c.quantite * m.prix_unitaire) AS ca_total
        FROM contenir c
        JOIN medicaments m ON c.id_medicament = m.id_medicament
        JOIN vente v ON c.numero_vente = v.numero_vente
        WHERE DATE_FORMAT(v.date_vente, '%Y-%m') = ?
        GROUP BY m.id_medicament
        ORDER BY total_quantite DESC
        LIMIT 5
    ");
    $stmt->execute([$current_month]);
    $top_produits_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $top_produits = [];
    foreach ($top_produits_raw as $prod) {
        $stmt_stock = $pdo->prepare("SELECT quantite FROM medicaments WHERE id_medicament = ?");
        $stmt_stock->execute([$prod['id_medicament']]);
        $stock = $stmt_stock->fetchColumn() ?: 0;

        $stmt_prev = $pdo->prepare("
            SELECT COALESCE(SUM(c.quantite * m.prix_unitaire), 0)
            FROM contenir c
            JOIN medicaments m ON c.id_medicament = m.id_medicament
            JOIN vente v ON c.numero_vente = v.numero_vente
            WHERE m.id_medicament = ? AND DATE_FORMAT(v.date_vente, '%Y-%m') = ?
        ");
        $stmt_prev->execute([$prod['id_medicament'], $previous_month]);
        $ca_prev_prod = $stmt_prev->fetchColumn() ?: 0;

        $trend = ($ca_prev_prod > 0)
            ? round((($prod['ca_total'] - $ca_prev_prod) / $ca_prev_prod) * 100, 1)
            : ($prod['ca_total'] > 0 ? 100 : 0);

        $top_produits[] = [
            'produit' => $prod['produit'],
            'total_quantite' => $prod['total_quantite'],
            'ca_total' => $prod['ca_total'],
            'stock' => $stock,
            'trend' => $trend,
            'trend_class' => $trend >= 0 ? 'positive' : 'negative',
            'trend_sign' => $trend >= 0 ? '↑' : '↓'
        ];
    }

    // 5. Graphique circulaire : répartition par catégorie (ce mois)
    $stmt = $pdo->prepare("
        SELECT cat.libelle, COALESCE(SUM(c.quantite * m.prix_unitaire), 0) AS total
        FROM categorie cat
        LEFT JOIN medicaments m ON m.id_categorie = cat.id_categorie
        LEFT JOIN contenir c ON c.id_medicament = m.id_medicament
        LEFT JOIN vente v ON c.numero_vente = v.numero_vente
        WHERE DATE_FORMAT(v.date_vente, '%Y-%m') = ?
        GROUP BY cat.id_categorie
        ORDER BY total DESC
    ");
    $stmt->execute([$current_month]);
    $cat_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $cat_labels = array_column($cat_data, 'libelle');
    $cat_values = array_column($cat_data, 'total');

    // 6. Courbe : évolution quotidienne (30 derniers jours)
    $start_date = date('Y-m-d', strtotime('-29 days'));
    $stmt = $pdo->prepare("
        SELECT DATE(v.date_vente) AS day, COALESCE(SUM(c.quantite * m.prix_unitaire), 0) AS ca
        FROM vente v
        LEFT JOIN contenir c ON c.numero_vente = v.numero_vente
        LEFT JOIN medicaments m ON c.id_medicament = m.id_medicament
        WHERE v.date_vente >= ?
        GROUP BY day
        ORDER BY day
    ");
    $stmt->execute([$start_date]);
    $daily_raw = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    $daily_labels = [];
    $daily_values = [];
    $period = new DatePeriod(new DateTime($start_date), new DateInterval('P1D'), new DateTime($today . ' +1 day'));
    foreach ($period as $date) {
        $d = $date->format('d/m');
        $daily_labels[] = $d;
        $daily_values[] = $daily_raw[$date->format('Y-m-d')] ?? 0;
    }

    // 7. Barres : CA mensuel (12 derniers mois, en millions FCFA)
    $fr_months = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Jun', 'Jul', 'Aoû', 'Sep', 'Oct', 'Nov', 'Déc'];
    $monthly_labels = [];
    $monthly_ca = [];
    for ($i = 11; $i >= 0; $i--) {
        $month = date('Y-m', strtotime("-$i month"));
        $idx = date('n', strtotime($month)) - 1;
        $monthly_labels[] = $fr_months[$idx];

        $stmt = $pdo->prepare("
            SELECT COALESCE(SUM(c.quantite * m.prix_unitaire), 0)
            FROM contenir c
            JOIN medicaments m ON c.id_medicament = m.id_medicament
            JOIN vente v ON c.numero_vente = v.numero_vente
            WHERE DATE_FORMAT(v.date_vente, '%Y-%m') = ?
        ");
        $stmt->execute([$month]);
        $ca = $stmt->fetchColumn() ?: 0;
        $monthly_ca[] = round($ca / 1000000, 1);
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
    <title>PharmaFlow - Tableau de bord</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
    <link rel="stylesheet" href="./assets/css/style.css">
    <style>
        .charts-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 1.5rem; margin-top: 2rem; }
        .chart-card { background: white; padding: 1.5rem; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
        .chart-card h3 { margin-bottom: 1rem; color: #2e7d32; }
        .chart-card.full-width { grid-column: 1 / -1; }
    </style>
</head>
<body>
    <?php require_once './includes/header.php'; ?>
    <main class="main-content">
        <div id="dashboard" class="content-section active">
            <div id="dashboard" class="content-section active">
            <div class="header">
                <h1 class="page-title">Tableau de bord</h1>
                <div>
                    <span>Bienvenue, <?php echo $_SESSION['nom'] . ' ' . $_SESSION['prenom']; ?>  • <?= date("d-m-Y") ?></span>
                </div>
            </div>

            <div class="dashboard-grid">
                <div class="stat-card">
                    <h3>Chiffre d'affaires aujourd'hui</h3>
                    <div class="stat-value"><?= number_format($ca_today, 0, ',', ' ') ?> FCFA</div>
                    <div class="stat-trend <?= $trend_today >= 0 ? 'positive' : 'negative' ?>">
                        <?= $trend_today >= 0 ? '+' : '' ?><?= $trend_today ?>% vs hier
                    </div>
                </div>

                <div class="stat-card">
                    <h3>Ventes du mois</h3>
                    <div class="stat-value"><?= number_format($ca_month, 0, ',', ' ') ?> FCFA</div>
                    <div class="stat-trend <?= $trend_month >= 0 ? 'positive' : 'negative' ?>">
                        <?= $trend_month >= 0 ? '+' : '' ?><?= $trend_month ?>%
                    </div>
                </div>

                <div class="stat-card">
                    <h3>Stock faible</h3>
                    <div class="stat-value"><?= $stock_faible ?></div>
                    <div class="stat-trend">Seuil < 20 unités</div>
                </div>

                <div class="stat-card">
                    <h3>Produits périmés</h3>
                    <div class="stat-value"><?= $perimes ?></div>
                    <div class="stat-trend negative">À retirer rapidement</div>
                </div>
            </div>

            <div class="recent-sales">
                <h2>Top 5 produits vendus ce mois</h2>
                <table class="sales-table">
                    <thead>
                        <tr>
                            <th>Rang</th>
                            <th>Produit</th>
                            <th>Quantité vendue</th>
                            <th>Chiffre d'affaires</th>
                            <th>Stock restant</th>
                            <th>Tendance (vs mois précédent)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($top_produits)): ?>
                            <tr><td colspan="6" style="text-align:center;">Aucune vente ce mois</td></tr>
                        <?php else: ?>
                            <?php foreach ($top_produits as $i => $prod): ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td><?= htmlspecialchars($prod['produit']) ?></td>
                                    <td class="number"><?= number_format($prod['total_quantite']) ?></td>
                                    <td class="number"><?= number_format($prod['ca_total'], 0, ',', ' ') ?> FCFA</td>
                                    <td><?= number_format($prod['stock']) ?></td>
                                    <td class="trend <?= $prod['trend_class'] ?>">
                                        <?= $prod['trend_sign'] ?> <?= abs($prod['trend']) ?>%
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

            <!-- Cartes statistiques -->
            <div class="dashboard-grid">
                <!-- ... (tes 4 cartes identiques à avant) ... -->
            </div>

            <!-- Top 5 produits (avec tendance réelle) -->
            <div class="recent-sales">
                <!-- ... (le tableau identique à la dernière version) ... -->
            </div>

            <!-- Graphiques -->
            <div class="charts-grid">
                <div class="chart-card">
                    <h3>Répartition des ventes par catégorie</h3>
                    <canvas id="categoryChart"></canvas>
                </div>
                <div class="chart-card">
                    <h3>Évolution quotidienne (30 jours)</h3>
                    <canvas id="dailyChart"></canvas>
                </div>
                <div class="chart-card full-width">
                    <h3>CA mensuel (12 derniers mois)</h3>
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Graphique circulaire (doughnut)
        new Chart(document.getElementById('categoryChart'), {
            type: 'doughnut',
            data: { labels: <?= json_encode($cat_labels ?: ['Aucune']) ?>, datasets: [{ data: <?= json_encode($cat_values ?: [1]) ?>, backgroundColor: ['#4caf50', '#66bb6a', '#81c784', '#a5d6a7', '#c8e6c9'] }] },
            options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
        });

        // Courbe de tendance quotidienne
        new Chart(document.getElementById('dailyChart'), {
            type: 'line',
            data: { labels: <?= json_encode($daily_labels) ?>, datasets: [{ label: 'CA quotidien (FCFA)', data: <?= json_encode($daily_values) ?>, borderColor: '#2e7d32', backgroundColor: 'rgba(46,125,50,0.1)', tension: 0.4, fill: true }] },
            options: { responsive: true, scales: { y: { beginAtZero: true } } }
        });

        // Barres CA mensuel
        new Chart(document.getElementById('revenueChart'), {
            type: 'bar',
            data: { labels: <?= json_encode($monthly_labels) ?>, datasets: [{ label: 'CA (millions FCFA)', data: <?= json_encode($monthly_ca) ?>, backgroundColor: '#66bb6a' }] },
            options: { responsive: true, scales: { y: { beginAtZero: true, ticks: { callback: v => v + 'M' } } } }
        });
    </script>
</body>
</html>