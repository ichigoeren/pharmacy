<?php
session_start();
require_once './DB/connexion.php'; // Connexion PDO ($pdo)

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: Login.php");
    exit;
}

// --- GESTION DES ACTIONS (AJOUT / MODIFICATION) ---
if (isset($_POST['save_medicament'])) {
    $id = (int)$_POST['id_medicament'];
    $nom = trim($_POST['nom']);
    $id_categorie = (int)$_POST['id_categorie'];
    $prix_unitaire = (float)$_POST['prix_unitaire'];
    $quantite = (int)$_POST['quantite_stock']; // Nom BDD : quantite
    $date_expiration = $_POST['date_peremption']; // Nom BDD : date_expiration

    if ($nom && $id_categorie && $prix_unitaire >= 0 && $quantite >= 0 && $date_expiration) {
        try {
            if ($id == 0) {
                // AJOUT
                $stmt = $pdo->prepare("INSERT INTO medicaments (nom, id_categorie, prix_unitaire, quantite, date_expiration) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$nom, $id_categorie, $prix_unitaire, $quantite, $date_expiration]);

            } else {
                // MODIFICATION
                $stmt = $pdo->prepare("UPDATE medicaments SET nom = ?, id_categorie = ?, prix_unitaire = ?, quantite = ?, date_expiration = ? WHERE id_medicament = ?");
                $stmt->execute([$nom, $id_categorie, $prix_unitaire, $quantite, $date_expiration, $id]);
            }
        } catch (Exception $e) {
            die("Erreur lors de l'enregistrement : " . $e->getMessage());
        }
    }
    echo"ajouter avec succes !";
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// --- GESTION DE LA SUPPRESSION ---
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($id > 0) {
        try {
            $stmt = $pdo->prepare("DELETE FROM medicaments WHERE id_medicament = ?");
            $stmt->execute([$id]);
        } catch (Exception $e) {
            // Erreur si le médicament est lié à une vente ou livraison
            $error = "Impossible de supprimer : ce médicament est utilisé dans d'autres transactions.";
        }
    }
    if (!isset($error)) {
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Récupération des catégories (pour filtre et modal)
$stmt = $pdo->query("SELECT id_categorie, libelle FROM categorie ORDER BY libelle");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Filtre et recherche
$search = trim($_GET['search'] ?? '');
$categorie_filter = $_GET['categorie'] ?? '';

$sql = "
    SELECT m.id_medicament, m.nom, m.prix_unitaire, m.quantite, m.date_expiration, c.libelle AS categorie_libelle
    FROM medicaments m
    JOIN categorie c ON m.id_categorie = c.id_categorie
";

$where = [];
$params = [];

if ($search !== '') {
    $where[] = "m.nom LIKE ?";
    $params[] = "%$search%";
}

if ($categorie_filter !== '') {
    $where[] = "m.id_categorie = ?";
    $params[] = $categorie_filter;
}

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY m.nom";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$medicaments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PharmaFlow - Liste des Médicaments</title>
    <link rel="stylesheet" href="./assets/css/style.css">
    <style>
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); align-items: center; justify-content: center; z-index: 1000; }
        .modal-content { background: white; padding: 2rem; border-radius: 12px; width: 90%; max-width: 500px; }
        .modal-content h2 { margin-bottom: 1.5rem; }
        .modal-content label { display: block; margin: 0.8rem 0 0.3rem; font-weight: bold; }
        .modal-content input, .modal-content select { width: 100%; padding: 0.8rem; border: 1px solid #ccc; border-radius: 8px; }
        .modal-content button { margin-top: 1.5rem; padding: 0.8rem 1.5rem; background: #2e7d32; color: white; border: none; border-radius: 8px; cursor: pointer; width: 100%; }
        .close { float: right; font-size: 1.8rem; cursor: pointer; }
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 0.85em; }
        .badge.success { background: #c8e6c9; color: #2e7d32; }
        .badge.warning { background: #fff9c4; color: #fbc02d; }
        .badge.danger { background: #ffcdd2; color: #c62828; }
        .search { 
            background-color: #1b8a1b;
            border: none;
            margin: 10px;
            border-radius: 8px;
            cursor: pointer;
            width: 40px;
            height: 40px;
            
        }
        .nav_icon {
            
            width: 16px;
            height: 16px;
            filter: brightness(0) invert(1);
        }
    </style>
</head>
<body>
    <?php require_once './includes/header.php'; ?>
    <main class="main-content">  
        <div class="content-section active">
            <div class="header">
                <h1 class="page-title">Liste des Médicaments</h1>
                <button class="btn-primary" onclick="openAddModal()"> <img src="./assets/images/icone-plus.png" alt="" class="nav-icon"></button>
            </div>
            
            <?php if (isset($error)): ?>
                <div style="color: red; padding: 10px; background: rgb(245, 247, 245); margin-bottom: 20px;"><?= $error ?></div>
            <?php endif; ?>

            <div class="top-products-section">
                <div class="search-bar">
                    <form method="get" style="display: flex; gap: 1rem; width: 100%;">
                        <input type="text" name="search" class="search-input" placeholder="Rechercher un médicament..." value="<?= htmlspecialchars($search) ?>">
                        <select name="categorie" class="search-input" style="flex: 0 0 200px;">
                            <option value="">Toutes catégories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id_categorie'] ?>" <?= $categorie_filter == $cat['id_categorie'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['libelle']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button class = "search" type="submit" class="btn-primary"><img src="./assets/images/rechercher.png" alt="" class="nav-icon" style = "color: #2e7d32;"></button>
                    </form>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Nom</th>
                            <th>Catégorie</th>
                            <th>Stock</th>
                            <th>Prix</th>
                            <th>Péremption</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($medicaments)): ?>
                            <tr><td colspan="8" style="text-align:center;">Aucun médicament trouvé</td></tr>
                        <?php else: ?>
                            <?php foreach ($medicaments as $med): 
                                $code = 'MED' . str_pad($med['id_medicament'], 3, '0', STR_PAD_LEFT);
                                $status_text = 'En stock';
                                $badge_class = 'success';
                                if (strtotime($med['date_expiration']) < time()) {
                                    $status_text = 'Périmé'; $badge_class = 'danger';
                                } elseif ($med['quantite'] <= 0) {
                                    $status_text = 'Rupture'; $badge_class = 'danger';
                                } elseif ($med['quantite'] < 20) {
                                    $status_text = 'Stock faible'; $badge_class = 'warning';
                                }
                            ?>
                                <tr>
                                    <td><?= $code ?></td>
                                    <td><?= htmlspecialchars($med['nom']) ?></td>
                                    <td><?= htmlspecialchars($med['categorie_libelle']) ?></td>
                                    <td><?= $med['quantite'] ?></td>
                                    <td><?= number_format($med['prix_unitaire'], 0, ',', ' ') ?> FCFA</td>
                                    <td><?= date('d/m/Y', strtotime($med['date_expiration'])) ?></td>
                                    <td><span class="badge <?= $badge_class ?>"><?= $status_text ?></span></td>
                                    <td>
                                       <div class="action-btns">
    <button class="btn-icon edit" title="Modifier"
       
        onclick="openEditModal(
            <?= (int)$med['id_medicament'] ?>,
            '<?= htmlspecialchars($med['nom']) ?>',
            '<?= htmlspecialchars($med['categorie_libelle']) ?>',
            '<?= htmlspecialchars($med['quantite']) ?>',
            '<?= htmlspecialchars($med['prix_unitaire']) ?>',
            '<?= htmlspecialchars($med['date_expiration']) ?>'
            
                            )">

    
        ✏️
    </button>
    <a 
        href="?delete=<?= (int)$med['id_medicament'] ?>" 
        class="btn-icon delete" 
        title="Supprimer"
        onclick="return confirm('Voulez-vous vraiment supprimer ce médicament ?')">
        🗑️
    </a>
    </div>

                                    </td>
                                    
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>         

    <div id="modalMedicament" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">×</span>
            <h2 id="modalTitle">Ajouter Médicament</h2>
            <form method="post">
                <input type="hidden" name="id_medicament" id="medId" value="0">
                <label>Nom</label>
                <input type="text" name="nom" id="medNom" required>
                <label>Catégorie</label>
                <select name="id_categorie" id="medCategorie" required>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id_categorie'] ?>"><?= htmlspecialchars($cat['libelle']) ?></option>
                    <?php endforeach; ?>
                </select>
                <label>Prix unitaire (FCFA)</label>
                <input type="number" name="prix_unitaire" id="medPrix" required>
                <label>Quantité en stock</label>
                <input type="number" name="quantite_stock" id="medStock" required>
                <label>Date de péremption</label>
                <input type="date" name="date_peremption" id="medPeremption" required>
                <button type="submit" name="save_medicament">Sauvegarder</button>
            </form>
        </div>
    </div>

    <script>
        const modal = document.getElementById('modalMedicament');
        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Ajouter Médicament';
            document.getElementById('medId').value = '0';
            document.getElementById('medNom').value = '';
            document.getElementById('medPrix').value = '';
            document.getElementById('medStock').value = '';
            document.getElementById('medPeremption').value = '';
            modal.style.display = 'flex';
        }
        function openEditModal(id, nom, cat, prix, stock, peremption) {
            document.getElementById('modalTitle').textContent = 'Modifier Médicament';
            document.getElementById('medId').value = id;
            document.getElementById('medNom').value = nom;
            document.getElementById('medCategorie').value = cat;
            document.getElementById('medPrix').value = prix;
            document.getElementById('medStock').value = stock;
            document.getElementById('medPeremption').value = peremption;
            modal.style.display = 'flex';
        }
        function closeModal() { modal.style.display = 'none'; }
        window.onclick = function(e) { if (e.target == modal) closeModal(); }
    </script>
</body>
</html>