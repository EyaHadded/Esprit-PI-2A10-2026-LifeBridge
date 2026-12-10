<?php
$pageTitle = 'Détail de l\'établissement';
$currentPage = 'espace';
// Variables fournies par EtablissementController : $etab, $membres, $historique, $flash, $csrfToken
$suspendu = $etab->getStatut() === 'suspendu';
$peutAjouter = !$suspendu && count($membres) < MembrePersonnel::MAX_PAR_ETABLISSEMENT;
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
      <h1 class="section-title"><?= e($etab->getNom()) ?></h1>
      <span class="badge text-bg-<?= e($etab->getStatutBadge()) ?> fs-6"><?= e($etab->getStatutLabel()) ?></span>
    </div>
    <a href="index.php?page=mes-etablissements" class="btn btn-outline-lb"><i class="bi bi-arrow-left me-1"></i> Mes établissements</a>
  </div>

  <?php if (!empty($flash)): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></div>
  <?php endif; ?>

  <?php if ($suspendu): ?>
    <div class="alert alert-danger">
      <strong>Établissement suspendu.</strong>
      Motif : <?= e($etab->getMotifSuspension()) ?>.
      Contactez l'administration pour une réactivation.
    </div>
  <?php elseif ($etab->getStatut() === 'en_attente'): ?>
    <div class="alert alert-warning">Votre établissement est en attente de vérification : il n'est pas encore visible publiquement.</div>
  <?php endif; ?>

  <div class="row g-4">
    <div class="col-lg-6">
      <div class="feature-card text-start h-100">
        <h2 class="h5 mb-3">Informations</h2>
        <p class="mb-1"><strong>Type :</strong> <?= e($etab->getTypeLabel()) ?></p>
        <p class="mb-1"><strong>N° d'agrément :</strong> <?= e($etab->getNumeroAgrement()) ?></p>
        <p class="mb-1"><strong>Adresse :</strong> <?= e($etab->getAdresse()) ?>, <?= e($etab->getVille()) ?></p>
        <p class="mb-1"><strong>Téléphone :</strong> <?= e($etab->getTelephone()) ?></p>
        <p class="mb-3"><strong>E-mail :</strong> <?= e($etab->getEmail()) ?></p>

        <?php if (!$suspendu): ?>
          <a href="index.php?page=etablissement-form&amp;id=<?= $etab->getId() ?>" class="btn btn-lb btn-sm"><i class="bi bi-pencil me-1"></i> Modifier</a>
        <?php endif; ?>
        <?php if ($etab->getStatut() !== 'verifie'): ?>
          <form method="POST" action="index.php?page=etablissement-delete" class="d-inline"
                data-confirm="Supprimer définitivement cet établissement et son personnel ?">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= $etab->getId() ?>">
            <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1"></i> Supprimer</button>
          </form>
        <?php endif; ?>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="feature-card text-start h-100">
        <h2 class="h5 mb-3">Historique de vérification</h2>
        <?php foreach ($historique as $h): ?>
          <div class="border-start border-3 ps-3 mb-3">
            <strong><?= e(isset(Etablissement::ACTIONS[$h['action']]) ? Etablissement::ACTIONS[$h['action']] : $h['action']) ?></strong>
            <small class="text-muted"> — <?= e($h['created_at']) ?><?= $h['acteur_nom'] ? ' · ' . e($h['acteur_nom']) : '' ?></small>
            <?php if (!empty($h['motif'])): ?><div class="small"><?= e($h['motif']) ?></div><?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

<link rel="stylesheet" href="Views/assets/lib/leaflet/leaflet.css">
  <?php if ($etab->hasPosition()): ?>
    <div class="feature-card text-start mt-4">
      <h2 class="h5 mb-3">Localisation</h2>
      <div class="js-map-single rounded-3" style="height:300px"
           data-lat="<?= e($etab->getLatitude()) ?>" data-lng="<?= e($etab->getLongitude()) ?>" data-name="<?= e($etab->getNom()) ?>"></div>
    </div>
  <?php else: ?>
    <div class="alert alert-warning mt-4">Aucune position n'est enregistrée : modifiez l'établissement pour la définir (obligatoire avant la vérification).</div>
  <?php endif; ?>

  <div class="feature-card text-start mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h2 class="h5 mb-0">Personnel (<?= count($membres) ?>/<?= MembrePersonnel::MAX_PAR_ETABLISSEMENT ?>)</h2>
      <?php if ($peutAjouter): ?>
        <a href="index.php?page=membre-form&amp;etab=<?= $etab->getId() ?>" class="btn btn-lb btn-sm"><i class="bi bi-person-plus me-1"></i> Ajouter un membre</a>
      <?php endif; ?>
    </div>

    <?php if (empty($membres)): ?>
      <p class="text-muted mb-0">Aucun membre enregistré.</p>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead><tr><th>Nom</th><th>Fonction</th><th>E-mail</th><th>Téléphone</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($membres as $m): ?>
            <tr>
              <td><?= e($m->getNomComplet()) ?></td>
              <td><?= e($m->getFonctionLabel()) ?></td>
              <td><?= e($m->getEmail()) ?></td>
              <td><?= e($m->getTelephone()) ?></td>
              <td class="text-end">
                <?php if (!$suspendu): ?>
                  <a href="index.php?page=membre-form&amp;id=<?= $m->getId() ?>" class="btn btn-sm btn-outline-lb">Modifier</a>
                  <form method="POST" action="index.php?page=membre-delete" class="d-inline" data-confirm="Retirer ce membre du personnel ?">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= $m->getId() ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger">Retirer</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
<?php require_once __DIR__ . '/../includes/scripts.php'; ?>
<script src="Views/assets/lib/leaflet/leaflet.js"></script>
<script src="Views/assets/js/etablissements-map.js"></script>
<script src="Views/assets/js/etablissements.js"></script>
</body>
</html>
