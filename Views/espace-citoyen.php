<?php
$pageTitle = 'Espace Citoyen';
$currentPage = 'espace';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
</head>
<body>
<?php require_once __DIR__ . '/includes/spinner.php'; ?>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

<section class="container py-5">
  <h1 class="section-title">Espace <span>Citoyen</span></h1>
  <p class="lead">Bienvenue, <?= e($user->getNom()) ?>.</p>

  <div class="feature-card text-start mb-4">
    <p class="mb-1"><strong>Rôle :</strong> Citoyen</p>
    <p class="mb-0"><strong>E-mail :</strong> <?= e($user->getEmail()) ?></p>
  </div>

  <div class="row g-4 mb-4">
    <div class="col-lg-6">
      <div class="feature-card text-start h-100">
        <i class="bi bi-heart-pulse"></i>
        <h4 class="mt-3">Don d'organes vivants</h4>
        <?php if ($declaration): ?>
          <p>Statut de votre déclaration :
            <span class="badge text-bg-<?= $declaration['statut'] === 'active' ? 'success' : 'secondary' ?>">
              <?= $declaration['statut'] === 'active' ? 'Active' : 'Retirée' ?>
            </span>
          </p>
          <p><strong>Préférences :</strong> <?= e(implode(', ', array_column($declaration['organes'], 'nom'))) ?></p>
          <p><strong>Zone :</strong> <?= e($declaration['gouvernorat']) ?><?= !empty($declaration['delegation']) ? ' — ' . e($declaration['delegation']) : '' ?></p>
        <?php else: ?>
          <p>Vous n'avez pas encore enregistré de déclaration d'intérêt pour le don vivant.</p>
        <?php endif; ?>
        <a href="index.php?page=don-organes" class="btn btn-lb">Voir ma déclaration</a>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="feature-card text-start h-100">
        <i class="bi bi-envelope-paper"></i>
        <h4 class="mt-3">Mes demandes de contact</h4>
        <p>Consultez les demandes envoyées par les agents de santé et choisissez librement d'accepter ou de refuser.</p>
        <a href="index.php?page=demandes" class="btn btn-outline-lb">Consulter mes demandes</a>
      </div>
    </div>
  </div>

  <?php if (!empty($notifications)): ?>
    <div class="panel border rounded-4 p-4 mb-4">
      <h4 class="section-title mb-3">Notifications récentes</h4>
      <?php foreach ($notifications as $notification): ?>
        <div class="border-bottom py-2">
          <strong><?= e($notification['titre']) ?></strong>
          <p class="mb-1"><?= e($notification['message']) ?></p>
          <small class="text-muted"><?= e($notification['created_at']) ?></small>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <a href="index.php?page=profil" class="btn btn-outline-lb"><i class="bi bi-person-gear me-1"></i> Gérer mon profil</a>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
