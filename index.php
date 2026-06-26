<?php
session_start();

$host = 'localhost';
$dbname = 'myportfolio';
$utilisateur = 'root';
$motDePasseBdd = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $utilisateur, $motDePasseBdd);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur de connexion à la base de données : " . $e->getMessage());
}

function estAdmin() {
    return isset($_SESSION['admin']) && $_SESSION['admin'] === true;
}

function exigerAdmin() {
    if (!estAdmin()) {
        header('Location: index.php?action=connexion');
        exit;
    }
}

$iconesDisponibles = [
    'fa-laptop-code'    => 'Développement web',
    'fa-mobile-screen'  => 'Application mobile',
    'fa-server'         => 'Serveur / Backend',
    'fa-database'       => 'Base de données',
    'fa-globe'          => 'Site web',
    'fa-robot'          => 'Intelligence artificielle',
    'fa-chart-line'     => 'Data / Analytique',
    'fa-network-wired'  => 'Réseaux / Télécoms',
];

$action = $_GET['action'] ?? 'liste';
$erreur = '';

if ($action === 'connexion') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $login = trim($_POST['login']);
        $motDePasse = $_POST['mot_de_passe'];

        $stmt = $pdo->prepare("SELECT * FROM admin WHERE login = ?");
        $stmt->execute([$login]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($motDePasse, $admin['mot_de_passe'])) {
            $_SESSION['admin'] = true;
            header('Location: index.php');
            exit;
        } else {
            $erreur = "Identifiant ou mot de passe incorrect.";
        }
    }
}

if ($action === 'deconnexion') {
    session_destroy();
    header('Location: index.php');
    exit;
}

if ($action === 'ajouter') {
    exigerAdmin();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $libelle = trim($_POST['libelle']);
        $description = trim($_POST['description']);
        $technologies = trim($_POST['technologies']);
        $competences = trim($_POST['competences']);
        $image = '';

        if (!empty($_FILES['photo']['name'])) {
            $nomFichier = time() . '_' . basename($_FILES['photo']['name']);
            $cheminDestination = 'images/projets/' . $nomFichier;
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $cheminDestination)) {
                $image = $cheminDestination;
            }
        } elseif (!empty($_POST['icone'])) {
            $image = 'icon:' . $_POST['icone'];
        } else {
            $image = 'icon:fa-laptop-code';
        }

        if ($libelle === '' || $description === '') {
            $erreur = "Le libellé et la description sont obligatoires.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO projet (libelle, description, technologies, competences, image) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$libelle, $description, $technologies, $competences, $image]);
            header('Location: index.php');
            exit;
        }
    }
}

if ($action === 'modifier') {
    exigerAdmin();
    $id = (int) ($_GET['id'] ?? 0);

    $stmt = $pdo->prepare("SELECT * FROM projet WHERE id_projet = ?");
    $stmt->execute([$id]);
    $projet = $stmt->fetch();

    if (!$projet) {
        header('Location: index.php');
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $libelle = trim($_POST['libelle']);
        $description = trim($_POST['description']);
        $technologies = trim($_POST['technologies']);
        $competences = trim($_POST['competences']);
        $image = $projet['image'];

        if (!empty($_FILES['photo']['name'])) {
            $nomFichier = time() . '_' . basename($_FILES['photo']['name']);
            $cheminDestination = 'images/projets/' . $nomFichier;
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $cheminDestination)) {
                $image = $cheminDestination;
            }
        } elseif (!empty($_POST['icone'])) {
            $image = 'icon:' . $_POST['icone'];
        }

        if ($libelle === '' || $description === '') {
            $erreur = "Le libellé et la description sont obligatoires.";
        } else {
            $stmt = $pdo->prepare("UPDATE projet SET libelle=?, description=?, technologies=?, competences=?, image=? WHERE id_projet=?");
            $stmt->execute([$libelle, $description, $technologies, $competences, $image, $id]);
            header('Location: index.php');
            exit;
        }
        $projet['libelle'] = $libelle;
        $projet['description'] = $description;
        $projet['technologies'] = $technologies;
        $projet['competences'] = $competences;
    }
}

if ($action === 'detail') {
    $id = (int) ($_GET['id'] ?? 0);
    $stmt = $pdo->prepare("SELECT * FROM projet WHERE id_projet = ?");
    $stmt->execute([$id]);
    $projetDetail = $stmt->fetch();

    if (!$projetDetail) {
        header('Location: index.php');
        exit;
    }

    $stmt = $pdo->prepare("SELECT * FROM tache WHERE id_projet = ? ORDER BY id_tache");
    $stmt->execute([$id]);
    $taches = $stmt->fetchAll();
}

if ($action === 'tache_ajouter') {
    exigerAdmin();
    $idProjet = (int) ($_POST['id_projet'] ?? 0);
    $libelleTache = trim($_POST['libelle_tache'] ?? '');

    if ($libelleTache !== '') {
        $stmt = $pdo->prepare("INSERT INTO tache (id_projet, libelle) VALUES (?, ?)");
        $stmt->execute([$idProjet, $libelleTache]);
    }
    header('Location: index.php?action=detail&id=' . $idProjet);
    exit;
}

if ($action === 'tache_toggle') {
    exigerAdmin();
    $idTache = (int) ($_GET['id'] ?? 0);
    $idProjet = (int) ($_GET['projet'] ?? 0);

    $stmt = $pdo->prepare("UPDATE tache SET terminee = NOT terminee WHERE id_tache = ?");
    $stmt->execute([$idTache]);
    header('Location: index.php?action=detail&id=' . $idProjet);
    exit;
}

if ($action === 'tache_supprimer') {
    exigerAdmin();
    $idTache = (int) ($_GET['id'] ?? 0);
    $idProjet = (int) ($_GET['projet'] ?? 0);

    $stmt = $pdo->prepare("DELETE FROM tache WHERE id_tache = ?");
    $stmt->execute([$idTache]);
    header('Location: index.php?action=detail&id=' . $idProjet);
    exit;
}

if ($action === 'supprimer') {
    exigerAdmin();
    $id = (int) ($_GET['id'] ?? 0);
    $stmt = $pdo->prepare("DELETE FROM projet WHERE id_projet = ?");
    $stmt->execute([$id]);
    header('Location: index.php');
    exit;
}

if ($action === 'liste') {
    $projets = $pdo->query("SELECT * FROM projet ORDER BY date_ajout DESC")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MYPORTFOLIO</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600&family=Inter:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<header class="navbar">
    <div class="logo"><span class="logo-accent">MY</span>PORTFOLIO</div>
    <nav>
        <?php if (estAdmin()): ?>
            <a href="index.php?action=ajouter"><i class="fa-solid fa-plus"></i> Ajouter un projet</a>
        <?php endif; ?>
        <a href="index.php"><i class="fa-solid fa-list"></i> Liste des projets</a>
        <?php if (estAdmin()): ?>
            <a href="index.php?action=deconnexion"><i class="fa-solid fa-right-from-bracket"></i> Déconnexion</a>
        <?php else: ?>
            <a href="index.php?action=connexion"><i class="fa-solid fa-lock"></i> Connexion admin</a>
        <?php endif; ?>
    </nav>
</header>

<main class="contenu">

<?php if ($erreur): ?>
    <p class="message-erreur"><?= htmlspecialchars($erreur) ?></p>
<?php endif; ?>

<?php if ($action === 'liste'): ?>

    <h1>Mes projets</h1>

    <?php if (empty($projets)): ?>
        <p class="liste-vide">Aucun projet pour le moment.</p>
    <?php else: ?>
        <div class="grille-projets">
            <?php foreach ($projets as $p): ?>
                <div class="carte-projet">
                    <a href="index.php?action=detail&id=<?= $p['id_projet'] ?>" class="lien-carte">
                        <div class="vignette">
                            <?php if (str_starts_with($p['image'], 'icon:')): ?>
                                <i class="fa-solid <?= htmlspecialchars(substr($p['image'], 5)) ?>"></i>
                            <?php else: ?>
                                <img src="<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['libelle']) ?>">
                            <?php endif; ?>
                        </div>
                        <p class="titre-projet"><?= htmlspecialchars($p['libelle']) ?></p>
                    </a>
                    <?php if (estAdmin()): ?>
                        <div class="actions-carte">
                            <a href="index.php?action=modifier&id=<?= $p['id_projet'] ?>" class="btn btn-modifier"><i class="fa-solid fa-pen"></i> Modifier</a>
                            <a href="index.php?action=supprimer&id=<?= $p['id_projet'] ?>" class="btn btn-supprimer" onclick="return confirm('Supprimer ce projet ?');"><i class="fa-solid fa-trash"></i> Supprimer</a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

<?php elseif ($action === 'detail'): ?>

    <a href="index.php" class="lien-retour"><i class="fa-solid fa-arrow-left"></i> Retour à la liste</a>

    <div class="detail-projet">
        <div class="vignette vignette-detail">
            <?php if (str_starts_with($projetDetail['image'], 'icon:')): ?>
                <i class="fa-solid <?= htmlspecialchars(substr($projetDetail['image'], 5)) ?>"></i>
            <?php else: ?>
                <img src="<?= htmlspecialchars($projetDetail['image']) ?>" alt="<?= htmlspecialchars($projetDetail['libelle']) ?>">
            <?php endif; ?>
        </div>

        <h1><?= htmlspecialchars($projetDetail['libelle']) ?></h1>

        <p class="detail-description"><?= htmlspecialchars($projetDetail['description']) ?></p>

        <div class="detail-bloc">
            <h2>Technologies utilisées</h2>
            <p><?= htmlspecialchars($projetDetail['technologies']) ?></p>
        </div>

        <div class="detail-bloc">
            <h2>Compétences acquises</h2>
            <p><?= htmlspecialchars($projetDetail['competences']) ?></p>
        </div>

        <?php
        $totalTaches = count($taches);
        $tachesTerminees = count(array_filter($taches, fn($t) => $t['terminee']));
        ?>
        <div class="detail-bloc bloc-taches">
            <h2>Avancement du projet</h2>

            <?php if ($totalTaches > 0): ?>
                <div class="barre-progression">
                    <div class="barre-progression-remplie" style="width: <?= round($tachesTerminees / $totalTaches * 100) ?>%;"></div>
                </div>
                <p class="texte-progression"><?= $tachesTerminees ?> / <?= $totalTaches ?> tâches terminées</p>
            <?php else: ?>
                <p class="liste-vide">Aucune tâche définie pour ce projet.</p>
            <?php endif; ?>

            <ul class="liste-taches">
                <?php foreach ($taches as $t): ?>
                    <li class="<?= $t['terminee'] ? 'tache-terminee' : '' ?>">
                        <?php if (estAdmin()): ?>
                            <a href="index.php?action=tache_toggle&id=<?= $t['id_tache'] ?>&projet=<?= $projetDetail['id_projet'] ?>" class="case-tache">
                                <i class="fa-solid <?= $t['terminee'] ? 'fa-square-check' : 'fa-square' ?>"></i>
                            </a>
                        <?php else: ?>
                            <i class="fa-solid <?= $t['terminee'] ? 'fa-square-check' : 'fa-square' ?> case-tache-lecture"></i>
                        <?php endif; ?>

                        <span><?= htmlspecialchars($t['libelle']) ?></span>

                        <?php if (estAdmin()): ?>
                            <a href="index.php?action=tache_supprimer&id=<?= $t['id_tache'] ?>&projet=<?= $projetDetail['id_projet'] ?>" class="supprimer-tache" onclick="return confirm('Supprimer cette tâche ?');">
                                <i class="fa-solid fa-xmark"></i>
                            </a>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>

            <?php if (estAdmin()): ?>
                <form method="POST" action="index.php?action=tache_ajouter" class="formulaire-tache">
                    <input type="hidden" name="id_projet" value="<?= $projetDetail['id_projet'] ?>">
                    <input type="text" name="libelle_tache" placeholder="Nouvelle tâche..." required>
                    <button type="submit" class="btn btn-modifier"><i class="fa-solid fa-plus"></i></button>
                </form>
            <?php endif; ?>
        </div>

        <?php if (estAdmin()): ?>
            <div class="actions-carte">
                <a href="index.php?action=modifier&id=<?= $projetDetail['id_projet'] ?>" class="btn btn-modifier"><i class="fa-solid fa-pen"></i> Modifier</a>
                <a href="index.php?action=supprimer&id=<?= $projetDetail['id_projet'] ?>" class="btn btn-supprimer" onclick="return confirm('Supprimer ce projet ?');"><i class="fa-solid fa-trash"></i> Supprimer</a>
            </div>
        <?php endif; ?>
    </div>

<?php elseif ($action === 'ajouter'): ?>

    <h1>Ajouter un projet</h1>
    <form method="POST" action="index.php?action=ajouter" enctype="multipart/form-data" class="formulaire">
        <label for="libelle">Libellé</label>
        <input type="text" id="libelle" name="libelle" value="<?= htmlspecialchars($_POST['libelle'] ?? '') ?>" required>

        <label for="description">Description</label>
        <textarea id="description" name="description" required><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>

        <label for="technologies">Technologies utilisées</label>
        <input type="text" id="technologies" name="technologies" placeholder="ex : PHP, MySQL, JavaScript" value="<?= htmlspecialchars($_POST['technologies'] ?? '') ?>">

        <label for="competences">Compétences acquises</label>
        <input type="text" id="competences" name="competences" placeholder="ex : gestion de base de données" value="<?= htmlspecialchars($_POST['competences'] ?? '') ?>">

        <label for="photo">Photo du projet (optionnel)</label>
        <input type="file" id="photo" name="photo" accept="image/*">

        <p class="ou-separateur">— ou choisissez une icône —</p>
        <div class="choix-icones">
            <?php foreach ($iconesDisponibles as $classe => $libelleIcone): ?>
                <label class="icone-option">
                    <input type="radio" name="icone" value="<?= $classe ?>">
                    <i class="fa-solid <?= $classe ?>"></i>
                    <span><?= $libelleIcone ?></span>
                </label>
            <?php endforeach; ?>
        </div>

        <button type="submit" class="btn btn-principal">Ajouter le projet</button>
    </form>

<?php elseif ($action === 'modifier'): ?>

    <h1>Modifier le projet</h1>
    <form method="POST" action="index.php?action=modifier&id=<?= $id ?>" enctype="multipart/form-data" class="formulaire">
        <label for="libelle">Libellé</label>
        <input type="text" id="libelle" name="libelle" value="<?= htmlspecialchars($projet['libelle']) ?>" required>

        <label for="description">Description</label>
        <textarea id="description" name="description" required><?= htmlspecialchars($projet['description']) ?></textarea>

        <label for="technologies">Technologies utilisées</label>
        <input type="text" id="technologies" name="technologies" value="<?= htmlspecialchars($projet['technologies']) ?>">

        <label for="competences">Compétences acquises</label>
        <input type="text" id="competences" name="competences" value="<?= htmlspecialchars($projet['competences']) ?>">

        <label for="photo">Remplacer la photo (optionnel)</label>
        <input type="file" id="photo" name="photo" accept="image/*">

        <p class="ou-separateur">— ou choisissez une icône —</p>
        <div class="choix-icones">
            <?php foreach ($iconesDisponibles as $classe => $libelleIcone): ?>
                <label class="icone-option">
                    <input type="radio" name="icone" value="<?= $classe ?>" <?= ($projet['image'] === 'icon:' . $classe) ? 'checked' : '' ?>>
                    <i class="fa-solid <?= $classe ?>"></i>
                    <span><?= $libelleIcone ?></span>
                </label>
            <?php endforeach; ?>
        </div>

        <button type="submit" class="btn btn-principal">Enregistrer les modifications</button>
    </form>

<?php elseif ($action === 'connexion'): ?>

    <h1>Connexion administrateur</h1>
    <form method="POST" action="index.php?action=connexion" class="formulaire formulaire-connexion">
        <label for="login">Identifiant</label>
        <input type="text" id="login" name="login" required>

        <label for="mot_de_passe">Mot de passe</label>
        <input type="password" id="mot_de_passe" name="mot_de_passe" required>

        <button type="submit" class="btn btn-principal">Se connecter</button>
    </form>

<?php endif; ?>

</main>

<footer class="pied-de-page">
    <p>MYPORTFOLIO — Mini-projet ESMT INGC1 &copy; 2026</p>
</footer>

</body>
</html>