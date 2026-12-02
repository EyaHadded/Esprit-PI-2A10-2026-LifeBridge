<?php
$pageTitle = "Don d'organes - donneur vivant";
$currentPage = 'don-organes';
$flash = function_exists('pullFlash') ? pullFlash() : null;
$selectedOrganIds = isset($formValues['organ_ids']) ? $formValues['organ_ids'] : array();
$selectedGovernorate = isset($formValues['gouvernorat']) ? $formValues['gouvernorat'] : '';
$selectedDelegation = isset($formValues['delegation']) ? $formValues['delegation'] : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
</head>
<body>
<?php require_once __DIR__ . '/includes/spinner.php'; ?>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

<section class="hero py-5">
  <div class="container py-3">
    <div class="row align-items-center g-4">
      <div class="col-lg-7">
        <span class="badge text-bg-danger mb-3">Donneur vivant uniquement</span>
        <h1>Don d'organes : <span>un geste encadré</span></h1>
        <p class="lead mt-3">LifeBridge vous informe sur le don d'organes réalisé du vivant du donneur et facilite une première prise de contact avec un agent de santé.</p>
        <p class="mb-0">La déclaration sur LifeBridge exprime votre intérêt. Elle ne constitue pas un consentement légal, une validation médicale ou une autorisation de prélèvement.</p>
        <?php if ($isCitizen): ?>
          <a href="#declaration" class="btn btn-lb mt-4">Déclarer mon intérêt <i class="bi bi-arrow-down ms-1"></i></a>
        <?php elseif (empty($_SESSION['user_id'])): ?>
          <a href="index.php?page=connexion" class="btn btn-lb mt-4">Se connecter pour continuer</a>
        <?php endif; ?>
      </div>
      <div class="col-lg-5">
        <div class="feature-card">
          <i class="bi bi-heart-pulse"></i>
          <h4 class="mt-3">Une décision personnelle</h4>
          <p class="mb-0">Le don vivant doit être libre, éclairé et évalué par des professionnels de santé habilités.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="container py-5">
  <div class="row g-4">
    <div class="col-lg-4">
      <div class="feature-card h-100 text-start">
        <i class="bi bi-info-circle"></i>
        <h5 class="mt-3">Qui peut envisager un don vivant ?</h5>
        <p>La procédure tunisienne prévoit notamment un donneur majeur, ayant sa capacité juridique et ses facultés mentales, qui consent librement et expressément. Une évaluation médicale et les formalités officielles restent obligatoires. Le consentement légal est exprimé devant le président du tribunal de première instance et peut être retiré avant l'intervention.</p>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="feature-card h-100 text-start">
        <i class="bi bi-shield-check"></i>
        <h5 class="mt-3">Un cadre strict</h5>
        <p>Le donneur doit être informé par écrit des conséquences possibles. En Tunisie, le don vivant est encadré et limité au cercle familial élargi, selon les conditions prévues par la réglementation.</p>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="feature-card h-100 text-start">
        <i class="bi bi-person-lock"></i>
        <h5 class="mt-3">Confidentialité</h5>
        <p>Les agents voient une référence anonyme et une zone géographique approximative. Vos coordonnées ne sont communiquées à l'agent qui vous a contacté qu'après votre acceptation de la prise de contact.</p>
      </div>
    </div>
  </div>

  <div class="panel border rounded-4 p-4 mt-4">
    <h3 class="section-title mb-3">Comment se déroule le parcours ?</h3>
    <ol class="mb-3">
      <li class="mb-2">Vous consultez les informations et déclarez votre intérêt pour un don vivant.</li>
      <li class="mb-2">Vous indiquez les organes pour lesquels vous souhaitez obtenir des informations ainsi que votre gouvernorat.</li>
      <li class="mb-2">Un agent de santé peut vous envoyer une demande de prise de contact.</li>
      <li class="mb-2">Vous êtes libre d'accepter ou de refuser cette demande. Vous pouvez également retirer votre déclaration.</li>
      <li>Les vérifications médicales, familiales et légales sont ensuite réalisées par les professionnels et autorités compétents.</li>
    </ol>
    <p class="small text-muted mb-0">Une acceptation sur LifeBridge autorise uniquement la prise de contact. Elle ne vaut pas consentement final au prélèvement.</p>
  </div>

  <div class="alert alert-warning mt-4" role="alert">
    <strong>Important :</strong> aucun paiement, avantage financier ou échange commercial n'est autorisé en contrepartie d'un organe. LifeBridge ne réalise pas de diagnostic, ne calcule pas de compatibilité et ne décide pas de l'éligibilité d'un donneur.
    <div class="mt-2"><a href="https://www.idaraty.tn/public/fr/procedures/don-dorganes-donneur-vivant" target="_blank" rel="noopener">Consulter la procédure tunisienne du don d'organes par donneur vivant</a>.</div>
  </div>
</section>

<?php if ($flash): ?>
  <div class="container"><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div></div>
<?php endif; ?>

<?php if ($isCitizen): ?>
<section class="container pb-5" id="declaration">
  <div class="row justify-content-center"><div class="col-lg-9">
    <div class="feature-card text-start">
      <h2 class="section-title mb-2">Ma déclaration d'intérêt</h2>
      <p class="text-muted">Les informations de cette page sont privées. Les agents de santé ne voient pas votre identité dans la liste des déclarations.</p>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger"><strong>Veuillez corriger les éléments suivants :</strong><ul class="mb-0 mt-2">
          <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
        </ul></div>
      <?php endif; ?>

      <?php if ($declaration): ?>
        <div class="alert alert-<?= $declaration['statut'] === 'active' ? 'success' : 'secondary' ?>">
          Déclaration existante : <strong><?= $declaration['statut'] === 'active' ? 'Active' : 'Retirée' ?></strong>
          <span class="d-block small">Dernière mise à jour : <?= e($declaration['updated_at']) ?></span>
        </div>
      <?php endif; ?>

      <form method="POST" action="index.php?page=don-organes">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="organ_action" value="save">

        <h5 class="mt-3">1. Organes concernés</h5>
        <p class="small text-muted">Sélectionnez les types de don vivant pour lesquels vous souhaitez être informé(e). Cette sélection n'est pas une décision médicale.</p>
        <div class="row g-3">
          <?php foreach ($organs as $organ): ?>
            <div class="col-md-6">
              <label class="border rounded-3 p-3 d-flex gap-2 h-100">
                <input class="form-check-input mt-1" type="checkbox" name="organ_ids[]" value="<?= (int) $organ['id'] ?>" <?= in_array((int) $organ['id'], array_map('intval', $selectedOrganIds), true) ? 'checked' : '' ?>>
                <span><strong><?= e($organ['nom']) ?></strong><small class="d-block text-muted"><?= e($organ['description']) ?></small></span>
              </label>
            </div>
          <?php endforeach; ?>
        </div>

        <h5 class="mt-4">2. Votre zone géographique</h5>
        <div class="row g-3">
          <div class="col-md-6">
            <label for="gouvernorat" class="form-label">Gouvernorat *</label>
            <select class="form-select" id="gouvernorat" name="gouvernorat" required>
              <option value="">Choisir un gouvernorat</option>
              <?php foreach ($governorates as $governorate): ?>
                <option value="<?= e($governorate) ?>" <?= $selectedGovernorate === $governorate ? 'selected' : '' ?>><?= e($governorate) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label for="delegation" class="form-label">Délégation (facultatif)</label>
            <input class="form-control" id="delegation" name="delegation" maxlength="100" value="<?= e($selectedDelegation) ?>" placeholder="Ex. : Le Kram">
          </div>
        </div>

        <h5 class="mt-4">3. Confirmations nécessaires</h5>
        <div class="form-check mb-2">
          <input class="form-check-input" type="checkbox" id="majeur_confirme" name="majeur_confirme" value="1" required <?= $declaration && $declaration['majeur_confirme'] ? 'checked' : '' ?>>
          <label class="form-check-label" for="majeur_confirme">Je confirme être majeur(e) et disposer de ma capacité juridique.</label>
        </div>
        <div class="form-check mb-3">
          <input class="form-check-input" type="checkbox" id="information_confirmee" name="information_confirmee" value="1" required <?= $declaration && $declaration['information_confirmee'] ? 'checked' : '' ?>>
          <label class="form-check-label" for="information_confirmee">J'ai lu les informations ci-dessus et je comprends que cette déclaration ne remplace pas les formalités médicales et légales.</label>
        </div>

        <button type="submit" class="btn btn-lb"><i class="bi bi-check-circle me-1"></i> Enregistrer ma déclaration</button>
      </form>

      <?php if ($declaration && $declaration['statut'] === 'active'): ?>
        <hr class="my-4">
        <form method="POST" action="index.php?page=don-organes" data-confirm="Retirer votre déclaration d’intérêt ? Les demandes en attente seront annulées.">
          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
          <input type="hidden" name="organ_action" value="withdraw">
          <button type="submit" class="btn btn-outline-danger">Retirer ma déclaration</button>
        </form>
      <?php endif; ?>
    </div>
  </div></div>
</section>
<?php elseif (empty($_SESSION['user_id'])): ?>
<section class="container pb-5"><div class="feature-card">
  <h3 class="section-title">Vous souhaitez obtenir plus d'informations ?</h3>
  <p>Connectez-vous ou créez un compte citoyen pour enregistrer une déclaration d'intérêt.</p>
  <a href="index.php?page=connexion" class="btn btn-lb">Connexion / Inscription</a>
</div></section>
<?php else: ?>
<section class="container pb-5"><div class="alert alert-info">La déclaration d'intérêt est réservée aux comptes citoyens. <a href="<?= e(AccessController::homeUrl($_SESSION['role'])) ?>">Accéder à votre espace</a>.</div></section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
