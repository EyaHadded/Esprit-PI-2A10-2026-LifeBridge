<?php
$pageTitle = isset($existing) && $existing !== null ? 'Modifier un membre' : 'Ajouter un membre';
$currentPage = 'espace';
// Variables fournies par EtablissementController : $etab, $existing (MembrePersonnel|null), $errors, $old, $csrfToken
$isEdit = $existing !== null;
$action = $isEdit ? 'index.php?page=membre-form&id=' . $existing->getId() : 'index.php?page=membre-form&etab=' . $etab->getId();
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
  <div class="row justify-content-center"><div class="col-lg-7">
    <div class="feature-card text-start">
      <h1 class="h3 section-title mb-1"><?= $isEdit ? 'Modifier un <span>membre</span>' : 'Ajouter un <span>membre</span>' ?></h1>
      <p class="text-muted">Établissement : <strong><?= e($etab->getNom()) ?></strong></p>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
          <?php foreach ($errors as $error): ?><div><?= e($error) ?></div><?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="<?= e($action) ?>" data-etab-form="membre" novalidate>
        <div class="alert alert-danger js-errors" hidden></div>
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

        <div class="row">
          <div class="col-md-6 mb-3">
            <label for="prenom" class="form-label">Prénom</label>
            <input type="text" class="form-control" id="prenom" name="prenom" maxlength="100" required value="<?= e($old['prenom']) ?>">
          </div>
          <div class="col-md-6 mb-3">
            <label for="nom" class="form-label">Nom</label>
            <input type="text" class="form-control" id="nom" name="nom" maxlength="100" required value="<?= e($old['nom']) ?>">
          </div>
        </div>

        <div class="mb-3">
          <label for="fonction" class="form-label">Fonction</label>
          <select class="form-select" id="fonction" name="fonction" required>
            <option value="">-- Choisir --</option>
            <?php foreach (MembrePersonnel::FONCTIONS as $key => $label): ?>
              <option value="<?= e($key) ?>" <?= $old['fonction'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="row">
          <div class="col-md-7 mb-3">
            <label for="email" class="form-label">E-mail</label>
            <input type="email" class="form-control" id="email" name="email" maxlength="150" required value="<?= e($old['email']) ?>">
          </div>
          <div class="col-md-5 mb-3">
            <label for="telephone" class="form-label">Téléphone (facultatif)</label>
            <input type="text" class="form-control" id="telephone" name="telephone" maxlength="8" inputmode="numeric" value="<?= e($old['telephone']) ?>">
          </div>
        </div>

        <button type="submit" class="btn btn-lb"><i class="bi bi-check-circle me-1"></i> <?= $isEdit ? 'Enregistrer' : 'Ajouter' ?></button>
        <a href="index.php?page=etablissement-detail&amp;id=<?= $etab->getId() ?>" class="btn btn-outline-lb">Annuler</a>
      </form>
    </div>
  </div></div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
<?php require_once __DIR__ . '/../includes/scripts.php'; ?>
<script src="Views/assets/js/etablissements.js"></script>
</body>
</html>
