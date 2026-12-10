<?php
$pageTitle = 'Mes établissements';
$currentPage = 'espace';
// Variables fournies par EtablissementController : $etablissements, $canAdd, $flash, $csrfToken
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<?php require_once __DIR__ . '/../includes/head.php'; ?>
</head>
<body>
<?php require_once __DIR__ . '/../includes/spinner.php'; ?>
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<section class="container py-5">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
      <h1 class="section-title">Mes <span>établissements</span></h1>
      <p class="lead mb-0">Enregistrez votre établissement et suivez son statut de vérification.</p>
    </div>
    <div class="d-flex gap-2">
      <a href="index.php?page=espace-sante" class="btn btn-outline-lb"><i class="bi bi-arrow-left me-1"></i> Mon espace</a>
      <?php if ($canAdd): ?>
        <a href="index.php?page=etablissement-form" class="btn btn-lb"><i class="bi bi-plus-lg me-1"></i> Enregistrer un établissement</a>
      <?php endif; ?>
    </div>
  </div>

  <?php if (!empty($flash)): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></div>
  <?php endif; ?>

  <?php if (!$canAdd): ?>
    <div class="alert alert-info">Vous avez atteint le nombre maximum d'établissements (<?= Etablissement::MAX_PAR_AGENT ?>).</div>
  <?php endif; ?>

  <?php if (empty($etablissements)): ?>
    <div class="feature-card text-start">Vous n'avez enregistré aucun établissement pour le moment.</div>
  <?php else: ?>
    <div class="feature-card text-start">
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead><tr><th>Nom</th><th>Type</th><th>Ville</th><th>Personnel</th><th>Statut</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($etablissements as $etab): ?>
            <tr>
              <td><?= e($etab->getNom()) ?><br><small class="text-muted"><?= e($etab->getNumeroAgrement()) ?></small></td>
              <td><?= e($etab->getTypeLabel()) ?></td>
              <td><?= e($etab->getVille()) ?></td>
              <td><?= (int) $etab->getNbMembres() ?></td>
              <td><span class="badge text-bg-<?= e($etab->getStatutBadge()) ?>"><?= e($etab->getStatutLabel()) ?></span></td>
              <td class="text-end">
                <a href="index.php?page=etablissement-detail&amp;id=<?= $etab->getId() ?>" class="btn btn-sm btn-outline-lb">Détails</a>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
<?php require_once __DIR__ . '/../includes/scripts.php'; ?>
<script src="Views/assets/js/etablissements.js"></script>
</body>
</html>
