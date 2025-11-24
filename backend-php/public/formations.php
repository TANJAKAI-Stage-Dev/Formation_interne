<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../api/create_notification.php';
require_once __DIR__ . '/../api/send_email.php';
$conn = getConnection();

// 🔒 Vérification session
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$role = $_SESSION['role'] ?? 'apprenant';
$userId = (int)($_SESSION['user_id'] ?? 0);
$message = "";
$isManager = in_array($role, ['admin', 'formateur'], true);
$uploadDirFS   = __DIR__ . '/../../uploads/formations/';
$uploadBaseURL = '../../uploads/formations/';
if (!is_dir($uploadDirFS)) {
    mkdir($uploadDirFS, 0777, true);
}

function uploadSupportFile($file, $uploadDirFS, &$errorMsg) {
    if (empty($file['name'])) return null;
    $maxSize = 100 * 1024 * 1024;
    $allowedExt = ['pdf','mp4','avi','mov','mkv','mp3','wav','ogg','png','jpg','jpeg','docx','pptx','zip'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $size = (int)$file['size'];
    $tmp  = $file['tmp_name'];
    $err  = (int)$file['error'];
    if ($err !== UPLOAD_ERR_OK) { $errorMsg = "❌ Erreur d’upload (code $err)."; return false; }
    if (!in_array($ext, $allowedExt, true)) { $errorMsg = "⚠️ Type non autorisé ($ext)."; return false; }
    if ($size > $maxSize) { $errorMsg = "⚠️ Fichier trop volumineux (max 100 Mo)."; return false; }
    $newName = uniqid('support_', true) . '.' . $ext;
    if (move_uploaded_file($tmp, $uploadDirFS . $newName)) return $newName;
    $errorMsg = "❌ Erreur d’enregistrement."; return false;
}

// 📥 Gestion CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isManager) {

    // ---- AJOUT ----
if (isset($_POST['add'])) {
    $errorMsg = '';
    $supportName = uploadSupportFile($_FILES['support'] ?? [], $uploadDirFS, $errorMsg);

    if ($supportName === false) {
        $message = $errorMsg;
    } else {
        $stmt = $conn->prepare("
            INSERT INTO formations (titre, formateur, formateur_id, date_debut, date_fin, statut, description, support, role_cible)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $_POST['titre'],
            $_POST['formateur'],
            $_POST['date_debut'],
            $_POST['date_fin'],
            $_POST['statut'],
            $_POST['description'] ?? '',
            $supportName ?? null,
            $_POST['role_cible'] ?? 'tous'
        ]);

        // 🔔 Notifications automatiques
        $titre = $_POST['titre'];
        $formateur = $_POST['formateur'];
        $formateur_id = $_POST['formateur_id'];

        $users = $conn->query("SELECT id, email FROM users WHERE role='apprenant'")->fetchAll(PDO::FETCH_ASSOC);

        foreach ($users as $u) {
            $msg = "Nouvelle formation disponible : « $titre » animée par $formateur.";

            sendNotification($conn, $u['id'], "formation", $msg);
            sendMailNotification($u['email'], "Nouvelle formation disponible", $msg);
        }
        // 🔔 Notifier le formateur
if (!empty($formateur_id)) {
    sendNotification($conn, $formateur_id, "formation", $msg);
    
    // Récupère email formateur
    $s = $conn->prepare("SELECT email FROM users WHERE id=?");
    $s->execute([$formateur_id]);
    $emailFormateur = $s->fetchColumn();

    if ($emailFormateur) {
        sendMailNotification($emailFormateur, "Nouvelle formation vous concernant", $msg);
    }
}

        $message = "✅ Formation ajoutée avec succès.";
    }
}


    // ---- MODIFICATION ----
    // ---- MODIFICATION ----
elseif (isset($_POST['update'])) {
    $id = (int)$_POST['id'];

    // Ancien support
    $stOld = $conn->prepare("SELECT support FROM formations WHERE id = ?");
    $stOld->execute([$id]);
    $oldFile = $stOld->fetchColumn();

    $errorMsg = '';
    $newFileName = $oldFile;

    // Nouveau support ??
    if (!empty($_FILES['support']['name'])) {
        $tmpName = uploadSupportFile($_FILES['support'], $uploadDirFS, $errorMsg);
        if ($tmpName === false) {
            $message = $errorMsg;
        } else {
            if ($oldFile && file_exists($uploadDirFS . $oldFile)) @unlink($uploadDirFS . $oldFile);
            $newFileName = $tmpName;
        }
    }

    // 🔔 Notification modification
    $titre = $_POST['titre'];
    $formateur = $_POST['formateur'];
    $msg = "La formation « $titre » animée par $formateur a été mise à jour.";

    $users = $conn->query("SELECT id, email FROM users WHERE role='apprenant'")->fetchAll(PDO::FETCH_ASSOC);

    foreach ($users as $u) {
        sendNotification($conn, $u['id'], "modification", $msg);
        sendMailNotification($u['email'], "Formation mise à jour", $msg);
    }

    // UPDATE
    $stmt = $conn->prepare("
        UPDATE formations
           SET titre=?, formateur=?, date_debut=?, date_fin=?, statut=?, description=?, support=?, role_cible=?
         WHERE id=?
    ");
    $stmt->execute([
        $_POST['titre'],
        $_POST['formateur'],
        $_POST['date_debut'],
        $_POST['date_fin'],
        $_POST['statut'],
        $_POST['description'] ?? '',
        $newFileName,
        $_POST['role_cible'] ?? 'tous',
        $id
    ]);

    if (!$message) $message = "✅ Formation mise à jour avec succès.";
}


    // ---- SUPPRESSION ----
    // ---- SUPPRESSION ----
elseif (isset($_POST['delete'])) {
    $id = (int)$_POST['id'];

    // Infos avant suppression
    $stInfo = $conn->prepare("SELECT titre, formateur, support FROM formations WHERE id=?");
    $stInfo->execute([$id]);
    $old = $stInfo->fetch();

    $titre = $old['titre'];
    $formateur = $old['formateur'];

    // 🔔 Notification suppression
    $msg = "La formation « $titre » animée par $formateur a été supprimée.";

    $users = $conn->query("SELECT id, email FROM users WHERE role='apprenant'")->fetchAll(PDO::FETCH_ASSOC);

    foreach ($users as $u) {
        sendNotification($conn, $u['id'], "suppression", $msg);
        sendMailNotification($u['email'], "Formation supprimée", $msg);
    }

    // Suppression du fichier support
    if ($old['support'] && file_exists($uploadDirFS . $old['support'])) {
        @unlink($uploadDirFS . $old['support']);
    }

    // Suppression DB
    $stmt = $conn->prepare("DELETE FROM formations WHERE id=?");
    $stmt->execute([$id]);

    $message = "🗑️ Formation supprimée.";
}
}

// 🆕 Filtrage selon le rôle
if ($role === 'admin' || $role === 'formateur') {
    $formations = $conn->query("SELECT * FROM formations ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
} else {
    $stmt = $conn->prepare("SELECT * FROM formations WHERE role_cible IN ('tous', ?) ORDER BY id DESC");
    $stmt->execute([$role]);
    $formations = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// 📋 Inscriptions utilisateur
$inscriptionsUser = [];
if ($role === 'apprenant') {
    $q = $conn->prepare("SELECT formation_id FROM inscriptions WHERE user_id = ?");
    $q->execute([$userId]);
    $inscriptionsUser = $q->fetchAll(PDO::FETCH_COLUMN);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Formations - Formation Interne</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-b from-gray-50 to-gray-100 dark:from-gray-900 dark:to-gray-950 text-gray-800 dark:text-gray-100 min-h-screen">
<div class="max-w-6xl mx-auto py-10 px-6 relative">

<?php if (!empty($message)): ?>
<div id="success-msg" class="fixed top-6 right-6 bg-green-500 text-white px-5 py-3 rounded-xl shadow-lg animate-fadeIn z-50">
<?= htmlspecialchars($message) ?>
</div>
<?php endif; ?>

<a href="dashboard.php" class="text-indigo-500 hover:text-indigo-700 font-semibold flex items-center gap-1 mb-8">← Retour au tableau de bord</a>

<h1 class="text-3xl font-bold text-indigo-600 dark:text-indigo-400 mb-6 flex items-center gap-2">📚 Liste des formations</h1>

<div class="overflow-x-auto bg-white/70 dark:bg-gray-800/40 backdrop-blur-md rounded-2xl shadow-xl p-6">
<table class="w-full border-collapse">
<thead>
<tr class="text-left border-b border-gray-300 dark:border-gray-700 text-sm uppercase text-gray-500">
<th>ID</th><th>Titre</th><th>Formateur</th><th>Date début</th><th>Date fin</th><th>Support</th><th>Rôle cible</th><th>Statut</th><th class="text-right">Actions</th>
</tr>
</thead>
<tbody>
<?php foreach ($formations as $f): ?>
<tr class="border-b border-gray-200 dark:border-gray-700 hover:bg-gray-50/50 dark:hover:bg-gray-800/50 transition">
<?php if ($isManager): ?>
<form method="POST" enctype="multipart/form-data" class="contents">
<td><?= htmlspecialchars($f['id']) ?></td>
<td><input name="titre" value="<?= htmlspecialchars($f['titre']) ?>" class="w-full bg-transparent border-b dark:border-gray-600"></td>
<td><input name="formateur" value="<?= htmlspecialchars($f['formateur']) ?>" class="w-full bg-transparent border-b dark:border-gray-600"></td>
<td><input type="date" name="date_debut" value="<?= htmlspecialchars($f['date_debut']) ?>" class="rounded-lg border dark:border-gray-600 px-2"></td>
<td><input type="date" name="date_fin" value="<?= htmlspecialchars($f['date_fin']) ?>" class="rounded-lg border dark:border-gray-600 px-2"></td>

<td class="text-center">
<?php if (!empty($f['support'])):
    $ext = strtolower(pathinfo($f['support'], PATHINFO_EXTENSION));
    $src = $uploadBaseURL . rawurlencode($f['support']);
    if (in_array($ext, ['mp3','wav','ogg'], true)) {
        echo "<audio controls class='w-40'><source src='$src' type='audio/$ext'></audio>";
    } elseif (in_array($ext, ['mp4','mov','avi','mkv'], true)) {
        echo "<video controls class='w-40'><source src='$src'></video>";
    } else {
        echo "📎 <a href='$src' download class='text-indigo-500'>Télécharger</a>";
    }
else:
    echo "<span class='text-gray-400'>Aucun</span>";
endif; ?>
<input type="file" name="support" class="mt-1 text-xs">
</td>

<!-- 🆕 Ajout du sélecteur rôle -->
<td>
<select name="role_cible" class="rounded-lg border px-2">
<option value="tous" <?= $f['role_cible']=='tous'?'selected':'' ?>>Tous</option>
<option value="admin" <?= $f['role_cible']=='admin'?'selected':'' ?>>Admin</option>
<option value="formateur" <?= $f['role_cible']=='formateur'?'selected':'' ?>>Formateur</option>
<option value="apprenant" <?= $f['role_cible']=='apprenant'?'selected':'' ?>>Apprenant</option>
</select>
</td>

<td>
<select name="statut" class="rounded-lg border px-2">
<option value="active" <?= $f['statut']=='active'?'selected':'' ?>>Active</option>
<option value="inactive" <?= $f['statut']=='inactive'?'selected':'' ?>>Inactive</option>
</select>
</td>
<td class="text-right">
<input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
<button name="update" class="bg-blue-500 text-white px-2 py-1 rounded text-xs">Modifier</button>
<button name="delete" class="bg-red-500 text-white px-2 py-1 rounded text-xs">Supprimer</button>
</td>
</form>
<?php else: ?>
<td><?= htmlspecialchars($f['id']) ?></td>
<td><?= htmlspecialchars($f['titre']) ?></td>
<td><?= htmlspecialchars($f['formateur']) ?></td>
<td><?= htmlspecialchars($f['date_debut']) ?></td>
<td><?= htmlspecialchars($f['date_fin']) ?></td>
<td>
<?php if (!empty($f['support'])):
    $ext = strtolower(pathinfo($f['support'], PATHINFO_EXTENSION));
    $src = $uploadBaseURL . rawurlencode($f['support']);
    if (in_array($ext, ['mp3','wav','ogg'], true)) {
        echo "<audio controls class='w-40'><source src='$src' type='audio/$ext'></audio>";
    } elseif (in_array($ext, ['mp4','mov','avi','mkv'], true)) {
        echo "<video controls class='w-40'><source src='$src'></video>";
    } else {
        echo "📎 <a href='$src' download class='text-indigo-500'>Télécharger</a>";
    }
else:
    echo "<span class='text-gray-400'>Aucun</span>";
endif; ?>
</td>
<td><?= htmlspecialchars($f['role_cible']) ?></td>
<td><?= $f['statut']=='active'?'🟢 Active':'⚫ Inactive' ?></td>
<td class="text-right">
<?php
$already = in_array($f['id'], $inscriptionsUser, true);
$inactive = ($f['statut'] !== 'active');
if ($already): ?>
<form method="POST" action="desinscrire.php" class="inline-block">
<input type="hidden" name="formation_id" value="<?= (int)$f['id'] ?>">
<button class="bg-red-500 text-white px-3 py-1 rounded text-sm">Se désinscrire</button>
</form>
<?php else: ?>
<form method="POST" action="inscrire.php" class="inline-block">
<input type="hidden" name="formation_id" value="<?= (int)$f['id'] ?>">
<button class="bg-indigo-600 text-white px-3 py-1 rounded text-sm" <?= $inactive?'disabled':'' ?>>S’inscrire</button>
</form>
<?php endif; ?>
</td>
<?php endif; ?>
</tr>
<?php endforeach; ?>
<style>
/* 🎨 Améliore la visibilité des champs dans le thème sombre */
input[type="text"],
input[type="date"],
select,
textarea {
  color: #111;
  background-color: #fff;
  border: 1px solid #ccc;
}

/* 🌙 En mode sombre : texte clair + fond gris */
.dark input[type="text"],
.dark input[type="date"],
.dark select,
.dark textarea {
  color: #f0f0f0;
  background-color: #2d2d35;
  border: 1px solid #555;
}

.dark input::placeholder,
.dark textarea::placeholder {
  color: #aaa;
}
</style>

</tbody>
</table>
</div>

<?php if ($isManager): ?>
<h2 class="text-2xl font-semibold mt-10 mb-4 text-indigo-500">➕ Ajouter une formation</h2>
<form method="POST" enctype="multipart/form-data" class="flex flex-wrap gap-3 bg-white/60 dark:bg-gray-800/40 p-5 rounded-xl shadow-lg">
<input type="text" name="titre" placeholder="Titre" required class="flex-1 rounded-lg px-3 py-2 border dark:border-gray-600">
<input type="text" name="formateur" placeholder="Formateur" required class="flex-1 rounded-lg px-3 py-2 border dark:border-gray-600">
<input type="date" name="date_debut" required class="rounded-lg px-3 py-2 border dark:border-gray-600">
<input type="date" name="date_fin" required class="rounded-lg px-3 py-2 border dark:border-gray-600">
<select name="statut" class="rounded-lg px-3 py-2 border dark:border-gray-600">
<option value="active">Active</option>
<option value="inactive">Inactive</option>
</select>
<!-- 🆕 Sélecteur de rôle -->
<select name="role_cible" class="rounded-lg px-3 py-2 border dark:border-gray-600">
<option value="tous">Tous</option>
<option value="admin">Admin</option>
<option value="formateur">Formateur</option>
<option value="apprenant">Apprenant</option>
</select>
<textarea name="description" placeholder="Description..." rows="2" class="flex-1 rounded-lg px-3 py-2 border dark:border-gray-600"></textarea>
<input type="file" name="support" class="w-full">
<button name="add" class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg">Ajouter</button>
</form>
<?php endif; ?>
</div>
</body>
</html>
