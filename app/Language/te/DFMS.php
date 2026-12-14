<?php

/**
 * DFMS UI translations (te).
 *
 * English is the complete base catalogue; this file overrides the strings
 * that have been translated so far. Missing keys fall back to English.
 */

$english = require __DIR__ . '/../en/DFMS.php';

return array_merge($english, [
    'app.name' => 'డెయిరీ ఫార్మ్ నిర్వహణ వ్యవస్థ',
    'app.tagline' => 'అనేక ఫార్మ్‌ల డెయిరీ నిర్వహణ, సులభంగా.',
    'app.copyright' => 'అన్ని హక్కులు ప్రత్యేకించబడ్డాయి.',

    'nav.dashboard' => 'డాష్‌బోర్డ్',
    'nav.livestock' => 'పశుసంపద',
    'nav.milk' => 'పాలు',
    'nav.health' => 'ఆరోగ్యం',
    'nav.breeding' => 'సంతానోత్పత్తి',
    'nav.feed' => 'దాణా',
    'nav.inventory_purchase' => 'నిల్వ & కొనుగోలు',
    'nav.sales' => 'అమ్మకాలు',
    'nav.finance' => 'ఆర్థికం',
    'nav.employees' => 'ఉద్యోగులు',
    'nav.iot' => 'IoT',
    'nav.reports' => 'నివేదికలు',
    'nav.administration' => 'పరిపాలన',
    'nav.overview' => 'అవలోకనం',
    'nav.animals' => 'పశువులు',
    'nav.breeds' => 'జాతులు',
    'nav.sheds' => 'షెడ్లు',
    'nav.milk_collection' => 'పాల సేకరణ',

    'action.create' => 'సృష్టించు',
    'action.edit' => 'సవరించు',
    'action.delete' => 'తొలగించు',
    'action.view' => 'చూడు',
    'action.save' => 'సేవ్ చేయి',
    'action.cancel' => 'రద్దు చేయి',
    'action.search' => 'వెతుకు',
    'action.export' => 'ఎగుమతి',
    'action.filter' => 'ఫిల్టర్',
    'action.clear' => 'క్లియర్',
    'action.back' => 'వెనుకకు',
    'action.print' => 'ప్రింట్',
    'action.submit' => 'సమర్పించు',
    'action.update' => 'నవీకరించు',
    'action.confirm' => 'నిర్ధారించు',
    'action.actions' => 'చర్యలు',

    'common.yes' => 'అవును',
    'common.no' => 'కాదు',
    'common.all' => 'అన్నీ',
    'common.select' => 'ఎంచుకోండి',
    'common.today' => 'ఈరోజు',
    'common.this_month' => 'ఈ నెల',
    'common.loading' => 'లోడ్ అవుతోంది',
    'common.no_data' => 'డేటా లేదు',
    'common.no_records' => 'రికార్డులు కనుగొనబడలేదు',
    'common.error' => 'లోపం',
    'common.success' => 'విజయం',
    'common.warning' => 'హెచ్చరిక',
    'common.total_records' => 'మొత్తం రికార్డులు',

    'auth.login_title' => 'సైన్ ఇన్ చేయండి',
    'auth.email' => 'ఇమెయిల్',
    'auth.password' => 'పాస్‌వర్డ్',
    'auth.sign_in' => 'సైన్ ఇన్',
]);
