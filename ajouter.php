<!-- 
2️⃣ Connexion à la base de données (connexion.php)
php
Copier le code -->
<?php
$host = "localhost";
$dbname = "pharmacy";
$user = "root";
$pass = "";

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8",
        $user,
        $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}



<form action="ajouter_medicament.php" method="POST">
    <div class="form-grid">
        <div class="form-group">
            <label>Code médicament</label>
            <input type="text" name="code" required>
        </div>

        <div class="form-group">
            <label>Nom</label>
            <input type="text" name="nom" required>
        </div>

        <div class="form-group">
            <label>Catégorie</label>
            <select name="categorie" required>
                <option value="Antalgique">Antalgique</option>
                <option value="Antibiotique">Antibiotique</option>
                <option value="Vitamines">Vitamines</option>
            </select>
        </div>

        <div class="form-group">
            <label>Prix unitaire (FCFA)</label>
            <input type="number" name="prix" required>
        </div>

        <div class="form-group">
            <label>Stock initial</label>
            <input type="number" name="stock" value="0">
        </div>
    </div>

    <button type="submit" class="btn-primary" style="margin-top: 1.5rem; width: 100%;">
        Enregistrer
    </button>
</form>
// 4️⃣ Script PHP ajouter_medicament.php
// php
// Copier le code
<?php
require 'connexion.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $code = htmlspecialchars($_POST['code']);
    $nom = htmlspecialchars($_POST['nom']);
    $categorie = htmlspecialchars($_POST['categorie']);
    $prix = intval($_POST['prix']);
    $stock = intval($_POST['stock']);

    if (empty($code) || empty($nom) || empty($categorie) || $prix <= 0) {
        die("Tous les champs sont obligatoires.");
    }

    $sql = "INSERT INTO medicaments (code, nom, categorie, prix, stock)
            VALUES (:code, :nom, :categorie, :prix, :stock)";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':code' => $code,
        ':nom' => $nom,
        ':categorie' => $categorie,
        ':prix' => $prix,
        ':stock' => $stock
    ]);

    header("Location: pharmacie3.html");
    exit();
}<?php
$conn = mysqli_connect("localhost", "root", "", "pharmacie");

$id = $_GET['id'];

$requete = "SELECT * FROM medicament WHERE id_medicament = $id";
$resultat = mysqli_query($conn, $requete);
$medicament = mysqli_fetch_assoc($resultat);
?>

<form method="POST" action="traitement_modifier.php">
    <input type="hidden" name="id_medicament" value="<?= $medicament['id_medicament'] ?>">

    <label>Nom :</label><br>
    <input type="text" name="nom" value="<?= $medicament['nom'] ?>" required><br><br>

    <label>Prix :</label><br>
    <input type="number" step="0.01" name="prix" value="<?= $medicament['prix'] ?>" required><br><br>

    <label>Quantité :</label><br>
    <input type="number" name="quantite" value="<?= $medicament['quantite'] ?>" required><br><br>

    <label>Date d'expiration :</label><br>
    <input type="date" name="date_expiration" value="<?= $medicament['date_expiration'] ?>" required><br><br>

    <button type="submit">Modifier</button>
</form>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion</title>
</head>
<body>

<h2>Connexion</h2>

<form action="login.php" method="POST">
    <label>Nom d'utilisateur :</label><br>
    <input type="text" name="username" required><br><br>

    <label>Mot de passe :</label><br>
    <input type="password" name="password" required><br><br>

    <button type="submit">Se connecter</button>
</form>
