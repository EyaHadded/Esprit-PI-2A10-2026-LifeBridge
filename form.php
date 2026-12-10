<?php
$pageTitle = isset($existing) && $existing !== null ? 'Modifier mon établissement' : 'Enregistrer un établissement';
$currentPage = 'espace';
// Variables fournies par EtablissementController : $existing (Etablissement|null), $errors, $old, $csrfToken
$isEdit = $existing !== null;
$action = $isEdit ? 'index.php?page=etablissement-form&id=' . $existing->getId() : 'index.php?page=etablissement-form';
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
  <div class="row justify-content-center"><div class="col-lg-8">
    <div class="feature-card text-start">
      <h1 class="h3 section-title mb-3"><?= $isEdit ? "Modifier l'<span>établissement</span>" : "Enregistrer un <span>établissement</span>" ?></h1>

      <?php if ($isEdit && $existing->getStatut() === 'verifie'): ?>
        <div class="alert alert-warning small">
          Attention : si vous modifiez le <strong>nom</strong>, le <strong>numéro d'agrément</strong> ou le <strong>type</strong>,
          l'établissement repassera « en attente » jusqu'à une nouvelle vérification.
        </div>
      <?php endif; ?>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
          <?php foreach ($errors as $error): ?><div><?= e($error) ?></div><?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="<?= e($action) ?>" data-etab-form="etablissement" novalidate>
        <div class="alert alert-danger js-errors" hidden></div>
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

        <div class="mb-3">
          <label for="nom" class="form-label">Nom de l'établissement</label>
          <input type="text" class="form-control" id="nom" name="nom" maxlength="150" required value="<?= e($old['nom']) ?>">
        </div>

        <div class="row">
          <div class="col-md-6 mb-3">
            <label for="type" class="form-label">Type</label>
            <select class="form-select" id="type" name="type" required>
              <option value="">-- Choisir --</option>
              <?php foreach (Etablissement::TYPES as $key => $label): ?>
                <option value="<?= e($key) ?>" <?= $old['type'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6 mb-3">
            <label for="numero_agrement" class="form-label">N° d'agrément (ex : HO-12345)</label>
            <input type="text" class="form-control" id="numero_agrement" name="numero_agrement" maxlength="10" required value="<?= e($old['numero_agrement']) ?>">
          </div>
        </div>

        <div class="mb-3">
          <label for="adresse" class="form-label">Adresse</label>
          <input type="text" class="form-control" id="adresse" name="adresse" maxlength="255" required value="<?= e($old['adresse']) ?>">
        </div>

        <div class="row">
          <div class="col-md-4 mb-3">
            <label for="ville" class="form-label">Ville</label>
            <select class="form-select" id="ville" name="ville" required>
              <option value="">-- Choisir --</option>
              <?php foreach (Etablissement::VILLES as $v): ?>
                <option value="<?= e($v) ?>" <?= $old['ville'] === $v ? 'selected' : '' ?>><?= e($v) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4 mb-3">
            <label for="telephone" class="form-label">Téléphone (8 chiffres)</label>
            <input type="text" class="form-control" id="telephone" name="telephone" maxlength="8" inputmode="numeric" required value="<?= e($old['telephone']) ?>">
          </div>
          <div class="col-md-4 mb-3">
            <label for="email" class="form-label">E-mail</label>
            <input type="email" class="form-control" id="email" name="email" maxlength="150" required value="<?= e($old['email']) ?>">
          </div>
        </div>

<link rel="stylesheet" href="Views/assets/lib/leaflet/leaflet.css">
        <div class="mb-3">
          <label class="form-label">Position sur la carte <small class="text-muted">(cliquez sur la carte pour placer le repère, vous pouvez le déplacer)</small></label>
          <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
            <button type="button" id="btn-my-position" class="btn btn-outline-lb btn-sm"><i class="bi bi-crosshair me-1"></i> Utiliser ma position</button>
            <span id="picker-label" class="small text-muted">Aucune position choisie.</span>
          </div>
          <div id="map-picker" class="rounded-3 border" style="height:340px"></div>
          <input type="hidden" name="latitude" value="<?= e($old['latitude']) ?>">
          <input type="hidden" name="longitude" value="<?= e($old['longitude']) ?>">
        </div>

        <button type="submit" class="btn btn-lb"><i class="bi bi-check-circle me-1"></i> <?= $isEdit ? 'Enregistrer' : 'Enregistrer l\'établissement' ?></button>
        <a href="<?= $isEdit ? 'index.php?page=etablissement-detail&amp;id=' . $existing->getId() : 'index.php?page=mes-etablissements' ?>" class="btn btn-outline-lb">Annuler</a>
      </form>
    </div>
  </div></div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
<?php require_once __DIR__ . '/../includes/scripts.php'; ?>
<script src="Views/assets/lib/leaflet/leaflet.js"></script>
<script src="Views/assets/js/etablissements-map.js"></script>
<script src="Views/assets/js/etablissements.js"></script>
</body>
</html>
