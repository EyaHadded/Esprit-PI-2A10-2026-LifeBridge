<div style="max-width: 1180px; margin: 40px auto; padding: 0 20px; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;">
    
    <!-- En-tête Back-Office -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; border-bottom: 2px solid #eee; padding-bottom: 15px; flex-wrap: wrap; gap: 15px;">
        <div>
            <h1 style="color: #0B2239; margin: 0; font-size: 28px;">Administration — <span style="color: #D92525;">Campagnes & Participants</span></h1>
            <p style="color: #666; margin: 5px 0 0;">Back-Office LifeBridge : Gérez les événements, capacités et inscriptions.</p>
        </div>
        <a href="index.php?page=campagnes" style="background: #0B2239; color: #fff; text-decoration: none; padding: 10px 18px; border-radius: 8px; font-weight: 600;">
            ← Voir le Front-Office
        </a>
    </div>

    <!-- Messages de notification -->
    <?php if (!empty($success)): ?>
        <div style="background: #d4edda; color: #155724; padding: 14px 20px; border-radius: 8px; margin-bottom: 25px; border-left: 5px solid #28a745; font-weight: 500;">
            ✅ <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div style="background: #f8d7da; color: #721c24; padding: 14px 20px; border-radius: 8px; margin-bottom: 25px; border-left: 5px solid #dc3545; font-weight: 500;">
            ⚠️ <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <!-- FORMULAIRE AJOUT / MODIFICATION -->
    <div style="background: #fff; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.06); margin-bottom: 40px; border: 1px solid #eee;">
        <h2 style="color: #0B2239; margin-top: 0; font-size: 20px;">
            <?= $editCampagne ? '✏️ Modifier la campagne #' . htmlspecialchars($editCampagne['id']) : '➕ Ajouter une nouvelle campagne' ?>
        </h2>

        <form method="POST" action="index.php?page=admin_campagnes" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 15px; align-items: end;">
            <?php if ($editCampagne): ?>
                <input type="hidden" name="id" value="<?= htmlspecialchars($editCampagne['id']) ?>">
            <?php endif; ?>

            <div>
                <label style="display: block; font-weight: 600; color: #0B2239; margin-bottom: 6px;">Jour (ex: 15)</label>
                <input type="text" name="jour" required placeholder="Ex: 25"
                       value="<?= $editCampagne ? htmlspecialchars($editCampagne['jour']) : '' ?>"
                       style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box;">
            </div>

            <div>
                <label style="display: block; font-weight: 600; color: #0B2239; margin-bottom: 6px;">Mois (ex: Mars)</label>
                <input type="text" name="mois" required placeholder="Ex: Avr."
                       value="<?= $editCampagne ? htmlspecialchars($editCampagne['mois']) : '' ?>"
                       style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box;">
            </div>

            <div style="grid-column: span 2;">
                <label style="display: block; font-weight: 600; color: #0B2239; margin-bottom: 6px;">Titre de la campagne</label>
                <input type="text" name="titre" required placeholder="Ex: Campagne de don de sang"
                       value="<?= $editCampagne ? htmlspecialchars($editCampagne['titre']) : '' ?>"
                       style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box;">
            </div>

            <div>
                <label style="display: block; font-weight: 600; color: #0B2239; margin-bottom: 6px;">Ville</label>
                <input type="text" name="ville" required placeholder="Ex: Tunis"
                       value="<?= $editCampagne ? htmlspecialchars($editCampagne['ville']) : '' ?>"
                       style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box;">
            </div>

            <div>
                <label style="display: block; font-weight: 600; color: #0B2239; margin-bottom: 6px;">Capacité (places)</label>
                <input type="number" name="capacite" min="1" required placeholder="Ex: 50"
                       value="<?= $editCampagne ? htmlspecialchars($editCampagne['capacite']) : '50' ?>"
                       style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box;">
            </div>

            <div style="display: flex; gap: 10px;">
                <button type="submit" style="background: #D92525; color: #fff; border: none; padding: 11px 20px; border-radius: 6px; font-weight: 600; cursor: pointer; flex: 1;">
                    <?= $editCampagne ? 'Enregistrer' : 'Ajouter' ?>
                </button>
                <?php if ($editCampagne): ?>
                    <a href="index.php?page=admin_campagnes" style="background: #6c757d; color: #fff; text-decoration: none; padding: 11px 15px; border-radius: 6px; font-weight: 600;">
                        Annuler
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- TABLEAU 1 : LISTE DES CAMPAGNES -->
    <div style="background: #fff; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.06); margin-bottom: 40px; border: 1px solid #eee;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; flex-wrap: wrap; gap: 12px;">
            <h2 style="color: #0B2239; margin: 0; font-size: 20px;">📋 Liste des Campagnes (<span id="countCampagnes"><?= count($campagnes) ?></span>)</h2>
            <input type="text" id="searchCampagnes" placeholder="🔍 Rechercher par titre, ville, date..."
                   style="padding: 9px 14px; border: 1px solid #ccc; border-radius: 8px; width: 290px; max-width: 100%; font-size: 14px;">
        </div>

        <div style="overflow-x: auto;">
            <table id="tableCampagnes" style="width: 100%; border-collapse: collapse; text-align: left;">
                <thead>
                    <tr style="background: #0B2239; color: #fff;">
                        <th style="padding: 12px 15px; border-radius: 6px 0 0 0;">ID</th>
                        <th style="padding: 12px 15px;">Date</th>
                        <th style="padding: 12px 15px;">Titre</th>
                        <th style="padding: 12px 15px;">Ville</th>
                        <th style="padding: 12px 15px;">Inscrits / Capacité</th>
                        <th style="padding: 12px 15px;">Places restantes</th>
                        <th style="padding: 12px 15px; border-radius: 0 6px 0 0; text-align: center;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($campagnes)): ?>
                        <tr><td colspan="7" style="padding: 20px; text-align: center; color: #777;">Aucune campagne enregistrée.</td></tr>
                    <?php else: ?>
                        <?php foreach ($campagnes as $c): ?>
                            <?php
                                $capacite = (int)($c['capacite'] ?? 50);
                                $nbInscrits = (int)($c['nb_inscrits'] ?? 0);
                                $restantes = (int)($c['places_restantes'] ?? max(0, $capacite - $nbInscrits));

                                if ($restantes === 0) {
                                    $badgeBg = '#f8d7da';
                                    $badgeColor = '#721c24';
                                    $badgeText = 'Complet (0)';
                                } elseif ($restantes <= 5) {
                                    $badgeBg = '#fff3cd';
                                    $badgeColor = '#856404';
                                    $badgeText = $restantes . ' restante' . ($restantes > 1 ? 's' : '');
                                } else {
                                    $badgeBg = '#d4edda';
                                    $badgeColor = '#155724';
                                    $badgeText = $restantes . ' restantes';
                                }
                            ?>
                            <tr class="campagne-row" style="border-bottom: 1px solid #eee;">
                                <td style="padding: 12px 15px; font-weight: bold; color: #0B2239;">#<?= htmlspecialchars($c['id']) ?></td>
                                <td style="padding: 12px 15px;">
                                    <span style="background: #D92525; color: #fff; padding: 4px 10px; border-radius: 5px; font-size: 13px; font-weight: 600;">
                                        <?= htmlspecialchars($c['jour'] . ' ' . $c['mois']) ?>
                                    </span>
                                </td>
                                <td style="padding: 12px 15px; font-weight: 500;"><?= htmlspecialchars($c['titre']) ?></td>
                                <td style="padding: 12px 15px; color: #555;">📍 <?= htmlspecialchars($c['ville']) ?></td>
                                <td style="padding: 12px 15px; font-weight: 600; color: #0B2239;">
                                    <?= $nbInscrits ?> / <?= $capacite ?>
                                </td>
                                <td style="padding: 12px 15px;">
                                    <span style="background: <?= $badgeBg ?>; color: <?= $badgeColor ?>; padding: 4px 10px; border-radius: 5px; font-size: 13px; font-weight: 600;">
                                        <?= htmlspecialchars($badgeText) ?>
                                    </span>
                                </td>
                                <td style="padding: 12px 15px; text-align: center; white-space: nowrap;">
                                    <a href="index.php?page=admin_campagnes&edit=<?= $c['id'] ?>" 
                                       style="background: #0B2239; color: #fff; text-decoration: none; padding: 6px 12px; border-radius: 5px; font-size: 13px; margin-right: 5px;">
                                        Modifier
                                    </a>
                                    <a href="index.php?page=admin_campagnes&delete_campagne=<?= $c['id'] ?>" 
                                       onclick="return confirm('Voulez-vous vraiment supprimer cette campagne et tous ses participants ?');"
                                       style="background: #D92525; color: #fff; text-decoration: none; padding: 6px 12px; border-radius: 5px; font-size: 13px;">
                                        Supprimer
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr id="noCampagneResult" style="display: none;">
                            <td colspan="7" style="padding: 20px; text-align: center; color: #777;">Aucune campagne ne correspond à votre recherche.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- TABLEAU 2 : LISTE DES PARTICIPANTS -->
    <div style="background: #fff; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.06); border: 1px solid #eee;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; flex-wrap: wrap; gap: 12px;">
            <h2 style="color: #0B2239; margin: 0; font-size: 20px;">👥 Liste des Participants Inscrits (<span id="countParticipants"><?= count($participants) ?></span>)</h2>
            <input type="text" id="searchParticipants" placeholder="🔍 Rechercher par nom, email, ville..."
                   style="padding: 9px 14px; border: 1px solid #ccc; border-radius: 8px; width: 290px; max-width: 100%; font-size: 14px;">
        </div>

        <div style="overflow-x: auto;">
            <table id="tableParticipants" style="width: 100%; border-collapse: collapse; text-align: left;">
                <thead>
                    <tr style="background: #0B2239; color: #fff;">
                        <th style="padding: 12px 15px; border-radius: 6px 0 0 0;">ID</th>
                        <th style="padding: 12px 15px;">Nom du Participant</th>
                        <th style="padding: 12px 15px;">Email</th>
                        <th style="padding: 12px 15px;">Campagne choisie</th>
                        <th style="padding: 12px 15px;">Date d'inscription</th>
                        <th style="padding: 12px 15px; border-radius: 0 6px 0 0; text-align: center;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($participants)): ?>
                        <tr><td colspan="6" style="padding: 20px; text-align: center; color: #777;">Aucun participant inscrit pour le moment.</td></tr>
                    <?php else: ?>
                        <?php foreach ($participants as $p): ?>
                            <?php
                                $campagneLabel = $p['campagne_titre'];
                                if (!empty($p['campagne_ville'])) {
                                    $campagneLabel .= ' — ' . $p['campagne_ville'];
                                }
                                $dateCampagne = trim(($p['campagne_jour'] ?? '') . ' ' . ($p['campagne_mois'] ?? ''));
                                if ($dateCampagne !== '') {
                                    $campagneLabel .= ' (' . $dateCampagne . ')';
                                }
                            ?>
                            <tr class="participant-row" style="border-bottom: 1px solid #eee;">
                                <td style="padding: 12px 15px; font-weight: bold; color: #0B2239;">#<?= htmlspecialchars($p['id']) ?></td>
                                <td style="padding: 12px 15px; font-weight: 500;"><?= htmlspecialchars($p['nom']) ?></td>
                                <td style="padding: 12px 15px; color: #555;"><?= htmlspecialchars($p['email']) ?></td>
                                <td style="padding: 12px 15px;">
                                    <span style="background: #eef2f7; color: #0B2239; padding: 4px 10px; border-radius: 5px; font-size: 13px; font-weight: 600;">
                                        <?= htmlspecialchars($campagneLabel) ?>
                                    </span>
                                </td>
                                <td style="padding: 12px 15px; color: #777; font-size: 14px;"><?= htmlspecialchars($p['created_at']) ?></td>
                                <td style="padding: 12px 15px; text-align: center;">
                                    <a href="index.php?page=admin_campagnes&delete_participant=<?= $p['id'] ?>" 
                                       onclick="return confirm('Supprimer ce participant ?');"
                                       style="background: #D92525; color: #fff; text-decoration: none; padding: 6px 12px; border-radius: 5px; font-size: 13px;">
                                        Supprimer
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr id="noParticipantResult" style="display: none;">
                            <td colspan="6" style="padding: 20px; text-align: center; color: #777;">Aucun participant ne correspond à votre recherche.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    function setupTableSearch(inputId, rowSelector, countId, emptyRowId) {
        const input = document.getElementById(inputId);
        if (!input) return;

        input.addEventListener('input', function () {
            const query = this.value.toLowerCase().trim();
            const rows = document.querySelectorAll(rowSelector);
            let visibleCount = 0;

            rows.forEach(function (row) {
                const text = row.textContent.toLowerCase();
                if (text.includes(query)) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            const countSpan = document.getElementById(countId);
            if (countSpan) countSpan.textContent = visibleCount;

            const emptyRow = document.getElementById(emptyRowId);
            if (emptyRow) {
                emptyRow.style.display = (rows.length > 0 && visibleCount === 0) ? '' : 'none';
            }
        });
    }

    setupTableSearch('searchCampagnes', '.campagne-row', 'countCampagnes', 'noCampagneResult');
    setupTableSearch('searchParticipants', '.participant-row', 'countParticipants', 'noParticipantResult');
});
</script>