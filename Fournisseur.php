<?php
session_start();
require_once './DB/connexion.php'; // Connexion PDO ($pdo)

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: Login.php");
    exit;
}

// Gestion ajout / modification
if (isset($_POST['save_fournisseur'])) {
    $id = (int)$_POST['id_fournisseur'];
    $nom = trim($_POST['nom']);
    $telephone = trim($_POST['telephone']);
    $email = trim($_POST['email']);
    $adresse = trim($_POST['adresse']);

    if ($nom && $telephone && $email) {
        try {
            if ($id == 0) {
                // Ajout
                $stmt = $pdo->prepare("
                    INSERT INTO fournisseur (nom, telephone, email, adresse)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$nom, $telephone, $email, $adresse]);
            } else {
                // Modification
                $stmt = $pdo->prepare("
                    UPDATE fournisseur
                    SET nom = ?, telephone = ?, email = ?, adresse = ?
                    WHERE id_fournisseurs = ?
                ");
                $stmt->execute([$nom, $telephone, $email, $adresse, $id]);
            }
        } catch (Exception $e) {
            $error = "Erreur lors de la sauvegarde.";
        }
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Gestion suppression
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($id > 0) {
        try {
            // Optionnel : vérifier s'il y a des livraisons avant suppression
            $stmt = $pdo->prepare("DELETE FROM fournisseur WHERE id_fournisseurs = ?");
            $stmt->execute([$id]);
        } catch (Exception $e) {
            $error = "Impossible de supprimer (fournisseur lié à des livraisons ?).";
        }
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// Recherche
$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT 
        f.id_fournisseurs,
        f.nom,
        f.telephone,
        f.email,
        f.adresse,
        COALESCE(COUNT(DISTINCT l.id_medicament), 0) AS nb_produits
    FROM fournisseur f
    LEFT JOIN livrer l ON l.id_fournisseurs = f.id_fournisseurs
";

$params = [];
if ($search !== '') {
    $sql .= " WHERE f.nom LIKE ? OR f.email LIKE ? OR f.telephone LIKE ?";
    $params = ["%$search%", "%$search%", "%$search%"];
}

$sql .= " GROUP BY f.id_fournisseurs ORDER BY f.nom";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$fournisseurs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PharmaFlow - Gestion des Fournisseurs</title>
    <link rel="stylesheet" href="./assets/css/style.css">
    <style>
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); align-items: center; justify-content: center; z-index: 1000; }
        .modal-content { background: white; padding: 2rem; border-radius: 12px; width: 90%; max-width: 550px; }
        .modal-content h2 { margin-bottom: 1.5rem; }
        .modal-content label { display: block; margin: 0.8rem 0 0.3rem; font-weight: 600; }
        .modal-content input, .modal-content textarea { width: 100%; padding: 0.8rem; border: 1px solid #ccc; border-radius: 8px; }
        .modal-content textarea { resize: vertical; min-height: 100px; }
        .modal-content button { margin-top: 1.5rem; padding: 0.8rem 1.5rem; background: #2e7d32; color: white; border: none; border-radius: 8px; cursor: pointer; }
        .close { float: right; font-size: 1.8rem; cursor: pointer; }
    </style>
</head>
<body>
    <?php require_once "./includes/header.php"; ?>

    <main class="main-content">
        <div id="fournisseurs" class="content-section active">
            <div class="header">
                <h1 class="page-title">Gestion des Fournisseurs</h1>
                <button class="btn-primary" onclick="openAddModal()"> <img src="./assets/images/icone-plus.png" alt="" class="nav-icon"></button>
            </div>
            
            <div class="top-products-section">
                <div class="search-bar">
                    <form method="get" style="width: 100%;">
                        <input type="text" name="search" class="search-input" placeholder="Rechercher un fournisseur..." value="<?= htmlspecialchars($search) ?>">
                        <button type="submit" class="btn-primary"> <img src="./assets/images/rechercher.png" alt="" class="nav-icon"></button>
                    </form>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>Contact</th>
                            <th>Email</th>
                            <th>Adresse</th>
                            <th>Produits fournis</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($fournisseurs)): ?>
                            <tr><td colspan="6" style="text-align:center;">Aucun fournisseur trouvé</td></tr>
                        <?php else: ?>
                            <?php foreach ($fournisseurs as $four): ?>
                                <tr>
                                    <td><?= htmlspecialchars($four['nom']) ?></td>
                                    <td><?= htmlspecialchars($four['telephone']) ?></td>
                                    <td><?= htmlspecialchars($four['email']) ?></td>
                                    <td><?= htmlspecialchars($four['adresse'] ?? 'Non renseignée') ?></td>
                                    <td><?= $four['nb_produits'] ?> produit<?= $four['nb_produits'] > 1 ? 's' : '' ?></td>
                                    <td>
                                        <div class="action-btns">
                                            <button class="btn-icon edit" title="Modifier" onclick='openEditModal(<?= $four["id_fournisseurs"] ?>, "<?= htmlspecialchars(addslashes($four["nom"])) ?>", "<?= htmlspecialchars(addslashes($four["telephone"])) ?>", "<?= htmlspecialchars(addslashes($four["email"])) ?>", "<?= htmlspecialchars(addslashes($four["adresse"] ?? '')) ?>")'>
                                                ✏️
                                            </button>
                                            <a href="?delete=<?= $four["id_fournisseurs"] ?>" class="btn-icon delete" title="Supprimer" onclick="return confirm('Voulez-vous vraiment supprimer ce fournisseur ?')">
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

    <!-- Modal Ajouter / Modifier Fournisseur -->
    <div id="modalFournisseur" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">×</span>
            <h2 id="modalTitle">Ajouter Fournisseur</h2>
            <form method="post">
                <input type="hidden" name="id_fournisseur" id="fourId" value="0">

                <label>Nom du fournisseur</label>
                <input type="text" name="nom" id="fourNom" required>

                <label>Téléphone</label>
                <input type="tel" name="telephone" id="fourTel" required>

                <label>Email</label>
                <input type="email" name="email" id="fourEmail" required>

                <label>Adresse</label>
                <textarea name="adresse" id="fourAdresse"></textarea>

                <button type="submit" name="save_fournisseur">Sauvegarder</button>
            </form>
        </div>
    </div>

    <script>
        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Ajouter Fournisseur';
            document.getElementById('fourId').value = '0';
            document.getElementById('fourNom').value = '';
            document.getElementById('fourTel').value = '';
            document.getElementById('fourEmail').value = '';
            document.getElementById('fourAdresse').value = '';
            document.getElementById('modalFournisseur').style.display = 'flex';
        }

        function openEditModal(id, nom, tel, email, adresse) {
            document.getElementById('modalTitle').textContent = 'Modifier Fournisseur';
            document.getElementById('fourId').value = id;
            document.getElementById('fourNom').value = nom;
            document.getElementById('fourTel').value = tel;
            document.getElementById('fourEmail').value = email;
            document.getElementById('fourAdresse').value = adresse;
            document.getElementById('modalFournisseur').style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('modalFournisseur').style.display = 'none';
        }

        window.onclick = function(event) {
            const modal = document.getElementById('modalFournisseur');
            if (event.target === modal) closeModal();
        }
    </script>
</body>
</html>