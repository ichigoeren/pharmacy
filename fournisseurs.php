<!-- 
2️⃣ Connexion à la base de données (connexion.php)
php
Copier le code -->
<?php
$host = "localhost";
$dbname = "pharmacie";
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
4️⃣ Script PHP ajouter_medicament.php
php
Copier le code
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
}