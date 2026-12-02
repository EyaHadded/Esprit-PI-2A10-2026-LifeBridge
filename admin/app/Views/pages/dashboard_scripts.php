<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
window.lifeBridgeOrganStats = <?= json_encode(array(
    'labels' => array('Déclarations actives', 'Déclarations retirées', 'Demandes en attente', 'Demandes acceptées', 'Demandes refusées', 'Demandes annulées'),
    'values' => array(
        (int) $organOverview['declarations']['active'],
        (int) $organOverview['declarations']['retiree'],
        (int) $organOverview['requests']['en_attente'],
        (int) $organOverview['requests']['acceptee'],
        (int) $organOverview['requests']['refusee'],
        (int) $organOverview['requests']['annulee']
    )
), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<script src="app/Views/assets/js/dashboard-chart.js"></script>
