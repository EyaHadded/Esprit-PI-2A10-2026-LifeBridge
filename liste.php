<?php
$pageTitle = 'Établissements';
$currentPage = 'etablissements';
// Variables fournies par EtablissementController : $etablissements, $ville, $type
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
  <h1 class="section-title">Nos <span>établissements</span> partenaires</h1>
  <p class="lead">Hôpitaux, cliniques et centres de collecte vérifiés par l'administration LifeBridge.</p>

  <form method="GET" action="index.php" class="row g-2 mb-4">
    <input type="hidden" name="page" value="etablissements">
    <div class="col-md-4">
      <select name="ville" class="form-select">
        <option value="">Toutes les villes</option>
        <?php foreach (Etablissement::VILLES as $v): ?>
          <option value="<?= e($v) ?>" <?= $ville === $v ? 'selected' : '' ?>><?= e($v) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4">
      <select name="type" class="form-select">
        <option value="">Tous les types</option>
        <?php foreach (Etablissement::TYPES as $key => $label): ?>
          <option value="<?= e($key) ?>" <?= $type === $key ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4 d-flex gap-2">
      <button type="submit" class="btn btn-lb">Filtrer</button>
      <a href="index.php?page=etablissements" class="btn btn-outline-lb">Réinitialiser</a>
    </div>
  </form>

<link rel="stylesheet" href="Views/assets/lib/leaflet/leaflet.css">
  <div class="mb-4">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
      <button type="button" id="btn-near" class="btn btn-lb btn-sm"><i class="bi bi-geo-alt-fill me-1"></i> Près de moi</button>
      <span id="near-status" class="small text-muted"></span>
    </div>
    <div id="map-public" class="rounded-4 shadow-sm" style="height:420px" data-points="<?= e(json_encode($points, JSON_UNESCAPED_UNICODE)) ?>"></div>
    <?php if (empty($points)): ?><p class="small text-muted mt-2 mb-0">Aucun établissement géolocalisé pour le moment.</p><?php endif; ?>
  </div>

  <?php if (empty($etablissements)): ?>
    <div class="alert alert-info">Aucun établissement vérifié ne correspond à votre recherche.</div>
  <?php endif; ?>

  <div class="row g-4" id="etab-list">
    <?php foreach ($etablissements as $etab): ?>
      <div class="col-md-6 col-lg-4" data-id="<?= $etab->getId() ?>">
        <div class="feature-card text-start h-100">
          <span class="badge text-bg-success mb-2"><i class="bi bi-patch-check"></i> Vérifié</span>
          <h5 class="mb-1"><?= e($etab->getNom()) ?></h5>
          <p class="text-muted mb-2"><?= e($etab->getTypeLabel()) ?></p>
          <p class="mb-1"><i class="bi bi-geo-alt me-1"></i><?= e($etab->getAdresse()) ?>, <?= e($etab->getVille()) ?></p>
          <p class="mb-1"><i class="bi bi-telephone me-1"></i><?= e($etab->getTelephone()) ?></p>
          <p class="mb-1"><i class="bi bi-envelope me-1"></i><?= e($etab->getEmail()) ?></p>
          <p class="mb-2 text-muted small"><i class="bi bi-people me-1"></i>Équipe : <?= (int) $etab->getNbMembres() ?> membre(s)</p>
          <?php if ($etab->hasPosition()): ?>
            <div class="d-flex flex-wrap align-items-center gap-2">
              <button type="button" class="btn btn-sm btn-outline-lb" data-focus="<?= $etab->getId() ?>"><i class="bi bi-map me-1"></i>Voir sur la carte</button>
              <a class="btn btn-sm btn-outline-lb" target="_blank" rel="noopener"
                 href="https://www.google.com/maps/dir/?api=1&amp;destination=<?= e($etab->getLatitude() . ',' . $etab->getLongitude()) ?>"><i class="bi bi-signpost-2 me-1"></i>Itinéraire</a>
              <span class="badge text-bg-light js-distance"></span>
            </div>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
<?php require_once __DIR__ . '/../includes/scripts.php'; ?>
<script src="Views/assets/lib/leaflet/leaflet.js"></script>
<script src="Views/assets/js/etablissements-map.js"></script>
<script src="Views/assets/js/etablissements.js"></script>
</body>
</html>
