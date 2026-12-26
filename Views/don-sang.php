<?php
$pageTitle = 'Don de sang';
$currentPage = 'don-sang';
$isAuth = !empty($isAuth);
$isAgentSante = !empty($isAgentSante);
$hasSearched = !empty($hasSearched);
$donorProfile = isset($donorProfile) && is_array($donorProfile) ? $donorProfile : array(
    'groupe_sanguin' => '',
    'zone' => '',
    'disponible' => 1,
);
$filters = isset($filters) && is_array($filters) ? $filters : array(
    'groupe_sanguin' => '',
    'zone' => '',
    'disponible' => '',
);
$volunteers = isset($volunteers) && is_array($volunteers) ? $volunteers : array();
$errors = isset($errors) && is_array($errors) ? $errors : array();
$searchErrors = isset($searchErrors) && is_array($searchErrors) ? $searchErrors : array();
$saved = !empty($saved);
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
  <div class="row align-items-center g-5">
    <div class="col-lg-6">
      <h1 class="section-title">Don de sang <br><span>Un don qui sauve des vies</span></h1>
      <p class="my-4">Le don de sang est un acte généreux et solidaire qui permet d'aider des milliers de patients.</p>
      <ul class="list-unstyled mb-4">
        <li><i class="bi bi-check-circle-fill text-danger"></i> Aider les malades</li>
        <li><i class="bi bi-check-circle-fill text-danger"></i> Renforcer les réserves</li>
        <li><i class="bi bi-check-circle-fill text-danger"></i> Partager la vie</li>
      </ul>

      <?php if ($isAgentSante): ?>
        <a href="#recherche-volontaires" class="btn btn-lb">Rechercher des volontaires →</a>
      <?php elseif ($isAuth): ?>
        <a href="#formulaire-donneur" class="btn btn-lb">Je donne / Choisir mon profil donneur →</a>
      <?php else: ?>
        <a href="index.php?page=connexion" class="btn btn-lb">S'inscrire comme donneur →</a>
      <?php endif; ?>
    </div>

    <div class="col-lg-6">
      <div class="p-4 rounded-4" style="background:var(--lb-pink)">
        <h5 class="text-center text-primary-emphasis">Les groupes sanguins</h5>
        <div class="text-center">
          <?php foreach ($groupes as $g): ?>
            <span class="blood-drop"><?= e($g) ?></span>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>

  <?php if ($isAgentSante): ?>
    <div id="recherche-volontaires" class="row justify-content-center mt-5">
      <div class="col-lg-10">
        <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5">
          <h3 class="mb-2">Recherche de volontaires (Agent de santé)</h3>
          <p class="text-muted mb-4">Choisissez vos critères puis cliquez sur rechercher pour afficher les volontaires correspondants.</p>

          <div id="js-search-error" class="alert alert-danger d-none"></div>

          <?php if (!empty($searchErrors)): ?>
            <div class="alert alert-danger">
              <?php foreach ($searchErrors as $err): ?>
                <div><?= e($err) ?></div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <form id="search-volunteers-form" method="GET" action="index.php" class="row g-3 mb-4" novalidate>
            <input type="hidden" name="page" value="don-sang">

            <div class="col-md-4">
              <label for="filter_groupe" class="form-label">Groupe sanguin</label>
              <select id="filter_groupe" name="groupe_sanguin" class="form-select">
                <option value="">Tous les groupes</option>
                <?php foreach ($groupes as $g): ?>
                  <option value="<?= e($g) ?>" <?= (isset($filters['groupe_sanguin']) && $filters['groupe_sanguin'] === $g) ? 'selected' : '' ?>>
                    <?= e($g) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-4">
              <label for="filter_zone" class="form-label">Zone</label>
              <input
                type="text"
                id="filter_zone"
                name="zone"
                class="form-control"
                placeholder="Ex : Tunis, Bizerte, Sfax, Gabès..."
                value="<?= e(isset($filters['zone']) ? $filters['zone'] : '') ?>"
              >
            </div>

            <div class="col-md-4">
              <label for="filter_dispo" class="form-label">Disponibilité</label>
              <select id="filter_dispo" name="disponible" class="form-select">
                <option value="" <?= (!isset($filters['disponible']) || $filters['disponible'] === '') ? 'selected' : '' ?>>-- Choisir --</option>
                <option value="1" <?= (isset($filters['disponible']) && $filters['disponible'] === '1') ? 'selected' : '' ?>>Disponible</option>
                <option value="0" <?= (isset($filters['disponible']) && $filters['disponible'] === '0') ? 'selected' : '' ?>>Non disponible</option>
              </select>
            </div>

            <div class="col-12 d-flex gap-2">
              <button type="submit" name="rechercher" value="1" class="btn btn-lb">Rechercher des volontaires</button>
              <a href="index.php?page=don-sang" class="btn btn-outline-secondary">Réinitialiser</a>
            </div>
          </form>

          <?php if ($hasSearched && empty($searchErrors)): ?>
            <div class="table-responsive">
              <table class="table table-hover align-middle">
                <thead>
                  <tr>
                    <th>Nom d'utilisateur</th>
                    <th>E-mail</th>
                    <th>Groupe sanguin</th>
                    <th>Zone</th>
                    <th>Disponibilité</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (!empty($volunteers)): ?>
                    <?php foreach ($volunteers as $vol): ?>
                      <tr>
                        <td><?= e($vol['username']) ?></td>
                        <td><?= e($vol['email']) ?></td>
                        <td><span class="badge bg-danger"><?= e($vol['groupe_sanguin']) ?></span></td>
                        <td><?= e($vol['zone']) ?></td>
                        <td>
                          <?php if ((int) $vol['disponible'] === 1): ?>
                            <span class="badge bg-success">Disponible</span>
                          <?php else: ?>
                            <span class="badge bg-secondary">Non disponible</span>
                          <?php endif; ?>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php else: ?>
                    <tr>
                      <td colspan="5" class="text-center text-muted py-4">Aucun volontaire ne correspond à vos critères.</td>
                    </tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          <?php elseif (!$hasSearched): ?>
            <div class="alert alert-light border text-muted mb-0">
              Sélectionnez vos critères (groupe sanguin, zone, disponibilité) et lancez la recherche pour voir les volontaires correspondants.
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php else: ?>
    <div id="formulaire-donneur" class="row justify-content-center mt-5">
      <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5">
          <h3 class="mb-2">Profil donneur de sang</h3>
          <p class="text-muted mb-4">Indiquez votre groupe sanguin, votre zone géographique et votre disponibilité actuelle.</p>

          <?php if ($saved): ?>
            <div class="alert alert-success">
              Profil enregistré : <strong><?= e($donorProfile['groupe_sanguin']) ?></strong> —
              Zone : <strong><?= e($donorProfile['zone']) ?></strong> —
              Statut : <strong><?= !empty($donorProfile['disponible']) ? 'Disponible' : 'Non disponible' ?></strong>.
            </div>
          <?php endif; ?>

          <div id="js-donor-error" class="alert alert-danger d-none"></div>

          <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
              <?php foreach ($errors as $error): ?>
                <div><?= e($error) ?></div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <?php if (!$isAuth): ?>
            <div class="alert alert-info d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
              <div>Connectez-vous ou créez un compte pour enregistrer votre groupe sanguin, votre zone et votre disponibilité.</div>
              <a href="index.php?page=connexion" class="btn btn-lb text-nowrap">Connexion / Inscription</a>
            </div>
          <?php endif; ?>

          <form id="donor-profile-form" method="POST" action="index.php?page=don-sang" novalidate>
            <input type="hidden" name="donor_form" value="1">
            <input type="hidden" name="csrf_token" value="<?= e(isset($csrfToken) ? $csrfToken : Csrf::token()) ?>">

            <div class="mb-3">
              <label for="groupe_sanguin" class="form-label">Groupe sanguin</label>
              <select id="groupe_sanguin" name="groupe_sanguin" class="form-select" <?= !$isAuth ? 'disabled' : '' ?>>
                <option value="">-- Choisir un groupe sanguin --</option>
                <?php foreach ($groupes as $g): ?>
                  <option value="<?= e($g) ?>" <?= (isset($donorProfile['groupe_sanguin']) && $donorProfile['groupe_sanguin'] === $g) ? 'selected' : '' ?>>
                    <?= e($g) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="mb-3">
              <label for="zone" class="form-label">Zone / Ville</label>
              <input
                type="text"
                id="zone"
                name="zone"
                class="form-control"
                placeholder="Ex : Tunis, Bizerte, Sfax, Gabès..."
                <?= !$isAuth ? 'disabled' : '' ?>
                value="<?= e(isset($donorProfile['zone']) ? $donorProfile['zone'] : '') ?>"
              >
            </div>

            <div class="mb-4">
              <label class="form-label d-block">Disponibilité</label>
              <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="disponible" id="dispo_oui" value="1"
                  <?= (!isset($donorProfile['disponible']) || (int) $donorProfile['disponible'] === 1) ? 'checked' : '' ?>
                  <?= !$isAuth ? 'disabled' : '' ?>>
                <label class="form-check-label" for="dispo_oui">Disponible</label>
              </div>
              <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="disponible" id="dispo_non" value="0"
                  <?= (isset($donorProfile['disponible']) && (int) $donorProfile['disponible'] === 0) ? 'checked' : '' ?>
                  <?= !$isAuth ? 'disabled' : '' ?>>
                <label class="form-check-label" for="dispo_non">Non disponible</label>
              </div>
            </div>

            <button type="submit" class="btn btn-lb" <?= !$isAuth ? 'disabled' : '' ?>>
              Enregistrer mes informations de donneur
            </button>
          </form>
        </div>
      </div>
    </div>
  <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
<script>
(function () {
  var allowedGroups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
  var governorates = [
    'tunis', 'ariana', 'ben arous', 'manouba', 'bizerte', 'nabeul', 'zaghouan',
    'beja', 'jendouba', 'le kef', 'siliana', 'sousse', 'monastir', 'mahdia',
    'sfax', 'kairouan', 'kasserine', 'sidi bouzid', 'gabes', 'medenine',
    'tataouine', 'gafsa', 'tozeur', 'kebili'
  ];

  function normalizeGov(str) {
    return String(str || '')
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/[^a-z0-9\s]+/g, ' ')
      .replace(/\s+/g, ' ')
      .trim();
  }

  function isValidGovernorate(str) {
    var norm = normalizeGov(str);
    return norm !== '' && governorates.indexOf(norm) !== -1;
  }

  function showError(boxEl, message) {
    if (!boxEl) return;
    boxEl.textContent = message;
    boxEl.classList.remove('d-none');
    boxEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  function hideError(boxEl) {
    if (!boxEl) return;
    boxEl.textContent = '';
    boxEl.classList.add('d-none');
  }

  var donorForm = document.getElementById('donor-profile-form');
  if (donorForm) {
    var groupeEl = document.getElementById('groupe_sanguin');
    var zoneEl = document.getElementById('zone');
    var donorErrBox = document.getElementById('js-donor-error');

    donorForm.addEventListener('submit', function (e) {
      var groupeVal = groupeEl ? groupeEl.value.trim() : '';
      var zoneVal = zoneEl ? zoneEl.value.trim() : '';

      if (allowedGroups.indexOf(groupeVal) === -1) {
        e.preventDefault();
        showError(donorErrBox, 'Veuillez sélectionner un groupe sanguin valide.');
        if (groupeEl) groupeEl.focus();
        return;
      }

      if (!isValidGovernorate(zoneVal)) {
        e.preventDefault();
        showError(donorErrBox, 'Erreur : veuillez saisir un gouvernorat valide parmi les 24 gouvernorats de Tunisie.');
        if (zoneEl) zoneEl.focus();
        return;
      }

      hideError(donorErrBox);
    });
  }

  var searchForm = document.getElementById('search-volunteers-form');
  if (searchForm) {
    var filterZoneEl = document.getElementById('filter_zone');
    var searchErrBox = document.getElementById('js-search-error');

    searchForm.addEventListener('submit', function (e) {
      var zoneFilterVal = filterZoneEl ? filterZoneEl.value.trim() : '';
      if (zoneFilterVal !== '' && !isValidGovernorate(zoneFilterVal)) {
        e.preventDefault();
        showError(searchErrBox, 'Erreur : veuillez saisir un gouvernorat valide parmi les 24 gouvernorats de Tunisie.');
        if (filterZoneEl) filterZoneEl.focus();
        return;
      }
      hideError(searchErrBox);
    });
  }
})();
</script>
</body>
</html>