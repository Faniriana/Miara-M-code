<?php
require_once __DIR__ . '/config.php';

$pdo = getDB();

// Récupérer quelques stats globales
$stats = [
    'total_users' => 0,
    'total_enseignants' => 0,
    'total_etudiants' => 0,
    'total_cours' => 0,
    'cours_en_attente' => 0,
    'cours_valides' => 0,
];

// Utilisateurs par rôle
$stmt = $pdo->query("SELECT role, COUNT(*) AS nb FROM users GROUP BY role");
while ($row = $stmt->fetch()) {
    $stats['total_users'] += (int) $row['nb'];
    if ($row['role'] === 'enseignant') {
        $stats['total_enseignants'] = (int) $row['nb'];
    } elseif ($row['role'] === 'user') {
        $stats['total_etudiants'] = (int) $row['nb'];
    }
}

// Cours par statut
$stmt = $pdo->query("SELECT statut_publication, COUNT(*) AS nb FROM cours GROUP BY statut_publication");
while ($row = $stmt->fetch()) {
    $stats['total_cours'] += (int) $row['nb'];
    if ($row['statut_publication'] === 'en_attente_validation_ia') {
        $stats['cours_en_attente'] = (int) $row['nb'];
    } elseif ($row['statut_publication'] === 'publie') {
        $stats['cours_valides'] = (int) $row['nb'];
    }
}

// Derniers utilisateurs inscrits
$lastUsersStmt = $pdo->prepare("
    SELECT id, nom, prenom, email, role, type_profil, pays, ville, date_creation
    FROM users
    ORDER BY date_creation DESC
    LIMIT 10
");
$lastUsersStmt->execute();
$lastUsers = $lastUsersStmt->fetchAll();

// Cours en attente de validation IA
$coursAttenteStmt = $pdo->prepare("
    SELECT 
        c.id,
        c.titre,
        c.sous_titre,
        c.niveau_cible,
        c.langue,
        c.est_payant,
        c.prix,
        c.devise,
        c.date_creation,
        u.nom AS enseignant_nom,
        u.prenom AS enseignant_prenom,
        u.email AS enseignant_email,
        cc.nom AS categorie_nom
    FROM cours c
    JOIN users u ON c.enseignant_id = u.id
    LEFT JOIN categories_cours cc ON c.categorie_id = cc.id
    WHERE c.statut_publication = 'en_attente_validation_ia'
    ORDER BY c.date_creation DESC
    LIMIT 20
");
$coursAttenteStmt->execute();
$coursAttente = $coursAttenteStmt->fetchAll();

// Dernières validations IA
$validationsStmt = $pdo->prepare("
    SELECT 
        v.id,
        v.cours_id,
        v.statut_validation,
        v.score_qualite,
        v.date_validation,
        c.titre,
        u.nom AS enseignant_nom,
        u.prenom AS enseignant_prenom
    FROM ai_validations_cours v
    JOIN cours c ON v.cours_id = c.id
    JOIN users u ON c.enseignant_id = u.id
    ORDER BY v.date_validation DESC
    LIMIT 10
");
$validationsStmt->execute();
$validations = $validationsStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Administration - EduTrust</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 1400px;
            margin: 0 auto;
        }
        h1 {
            color: white;
            text-align: center;
            margin-bottom: 30px;
            font-size: 2.5em;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        .section {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.25);
        }
        .section-title {
            font-size: 1.6em;
            margin-bottom: 15px;
            color: #333;
            border-bottom: 3px solid #667eea;
            padding-bottom: 8px;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 15px;
        }
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }
        .stat-card h3 {
            font-size: 2.2em;
            margin-bottom: 8px;
        }
        .stat-card p {
            font-size: 1.05em;
            opacity: 0.9;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th, td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #eee;
            font-size: 0.95em;
        }
        th {
            background: #667eea;
            color: white;
            position: sticky;
            top: 0;
        }
        tr:hover {
            background: #f5f5f5;
        }
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            text-transform: uppercase;
            font-weight: 600;
        }
        .badge-role-enseignant {
            background: #2196f3;
            color: white;
        }
        .badge-role-user {
            background: #4caf50;
            color: white;
        }
        .badge-role-admin {
            background: #f44336;
            color: white;
        }
        .badge-statut-attente {
            background: #ff9800;
            color: white;
        }
        .badge-statut-publie {
            background: #4caf50;
            color: white;
        }
        .badge-statut-refuse {
            background: #f44336;
            color: white;
        }
        .badge-lang-fr {
            background: #3f51b5;
            color: white;
        }
        .badge-lang-en {
            background: #009688;
            color: white;
        }
        .badge-lang-mg {
            background: #8bc34a;
            color: white;
        }
        .pill {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 999px;
            background: #eee;
            font-size: 11px;
            margin-right: 4px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🎓 Dashboard Administration EduTrust</h1>

        <div class="section">
            <div class="section-title">Vue d'ensemble</div>
            <div class="stats-grid">
                <div class="stat-card">
                    <h3><?= htmlspecialchars($stats['total_users']) ?></h3>
                    <p>Utilisateurs inscrits</p>
                </div>
                <div class="stat-card">
                    <h3><?= htmlspecialchars($stats['total_enseignants']) ?></h3>
                    <p>Enseignants</p>
                </div>
                <div class="stat-card">
                    <h3><?= htmlspecialchars($stats['total_etudiants']) ?></h3>
                    <p>Apprenants (rôle user)</p>
                </div>
                <div class="stat-card">
                    <h3><?= htmlspecialchars($stats['total_cours']) ?></h3>
                    <p>Cours créés</p>
                </div>
                <div class="stat-card">
                    <h3><?= htmlspecialchars($stats['cours_en_attente']) ?></h3>
                    <p>Cours en attente de validation IA</p>
                </div>
                <div class="stat-card">
                    <h3><?= htmlspecialchars($stats['cours_valides']) ?></h3>
                    <p>Cours publiés</p>
                </div>
            </div>
        </div>

        <div class="section">
            <div class="section-title">Derniers utilisateurs inscrits</div>
            <?php if (empty($lastUsers)): ?>
                <p>Aucun utilisateur pour le moment.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Email</th>
                            <th>Rôle</th>
                            <th>Profil</th>
                            <th>Pays / Ville</th>
                            <th>Date création</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($lastUsers as $u): ?>
                        <tr>
                            <td><?= (int) $u['id'] ?></td>
                            <td><?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?></td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td>
                                <?php
                                $roleClass = 'badge-role-' . htmlspecialchars($u['role']);
                                ?>
                                <span class="badge <?= $roleClass ?>"><?= htmlspecialchars($u['role']) ?></span>
                            </td>
                            <td><span class="pill"><?= htmlspecialchars($u['type_profil']) ?></span></td>
                            <td><?= htmlspecialchars(trim(($u['pays'] ?? '') . ' / ' . ($u['ville'] ?? ''), ' /')) ?></td>
                            <td><?= htmlspecialchars($u['date_creation']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <div class="section">
            <div class="section-title">Cours en attente de validation IA</div>
            <?php if (empty($coursAttente)): ?>
                <p>Aucun cours en attente de validation IA.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Titre</th>
                            <th>Enseignant</th>
                            <th>Langue</th>
                            <th>Niveau</th>
                            <th>Catégorie</th>
                            <th>Prix</th>
                            <th>Date création</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($coursAttente as $c): ?>
                        <tr>
                            <td><?= (int) $c['id'] ?></td>
                            <td>
                                <?= htmlspecialchars($c['titre']) ?><br>
                                <?php if (!empty($c['sous_titre'])): ?>
                                    <small><?= htmlspecialchars($c['sous_titre']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($c['enseignant_prenom'] . ' ' . $c['enseignant_nom']) ?><br>
                                <small><?= htmlspecialchars($c['enseignant_email']) ?></small>
                            </td>
                            <td>
                                <?php
                                $langClass = 'badge-lang-' . htmlspecialchars($c['langue']);
                                ?>
                                <span class="badge <?= $langClass ?>"><?= htmlspecialchars(strtoupper($c['langue'])) ?></span>
                            </td>
                            <td><span class="pill"><?= htmlspecialchars($c['niveau_cible']) ?></span></td>
                            <td><?= htmlspecialchars($c['categorie_nom'] ?? '—') ?></td>
                            <td>
                                <?php if ($c['est_payant']): ?>
                                    <?= htmlspecialchars(number_format((float)$c['prix'], 2, ',', ' ')) . ' ' . htmlspecialchars($c['devise']) ?>
                                <?php else: ?>
                                    <strong>Gratuit</strong>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($c['date_creation']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <div class="section">
            <div class="section-title">Dernières validations IA</div>
            <?php if (empty($validations)): ?>
                <p>Aucune validation IA enregistrée.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Cours</th>
                            <th>Enseignant</th>
                            <th>Statut</th>
                            <th>Score</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($validations as $v): ?>
                        <tr>
                            <td><?= (int) $v['id'] ?></td>
                            <td>#<?= (int) $v['cours_id'] ?> - <?= htmlspecialchars($v['titre']) ?></td>
                            <td><?= htmlspecialchars($v['enseignant_prenom'] . ' ' . $v['enseignant_nom']) ?></td>
                            <td>
                                <?php
                                $statut = $v['statut_validation'];
                                $class = 'badge-statut-attente';
                                if ($statut === 'valide') $class = 'badge-statut-publie';
                                elseif ($statut === 'refuse') $class = 'badge-statut-refuse';
                                ?>
                                <span class="badge <?= $class ?>"><?= htmlspecialchars($statut) ?></span>
                            </td>
                            <td><?= $v['score_qualite'] !== null ? htmlspecialchars($v['score_qualite']) : '—' ?></td>
                            <td><?= htmlspecialchars($v['date_validation']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
