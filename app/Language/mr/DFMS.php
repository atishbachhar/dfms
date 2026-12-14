<?php

/**
 * DFMS UI translations (mr).
 *
 * English is the complete base catalogue; this file overrides the strings
 * that have been translated so far. Missing keys fall back to English.
 */

$english = require __DIR__ . '/../en/DFMS.php';

return array_merge($english, [
    'app.name' => 'दुग्ध फार्म व्यवस्थापन प्रणाली',
    'app.tagline' => 'अनेक फार्मचे दुग्ध व्यवस्थापन, सोप्या पद्धतीने.',
    'app.copyright' => 'सर्व हक्क राखीव.',

    'nav.dashboard' => 'डॅशबोर्ड',
    'nav.livestock' => 'पशुधन',
    'nav.milk' => 'दूध',
    'nav.health' => 'आरोग्य',
    'nav.breeding' => 'प्रजनन',
    'nav.feed' => 'चारा',
    'nav.inventory_purchase' => 'साठा व खरेदी',
    'nav.sales' => 'विक्री',
    'nav.finance' => 'वित्त',
    'nav.employees' => 'कर्मचारी',
    'nav.iot' => 'IoT',
    'nav.reports' => 'अहवाल',
    'nav.administration' => 'प्रशासन',
    'nav.overview' => 'सारांश',
    'nav.animals' => 'जनावरे',
    'nav.breeds' => 'जाती',
    'nav.sheds' => 'गोठे',
    'nav.milk_collection' => 'दूध संकलन',

    'action.create' => 'तयार करा',
    'action.edit' => 'संपादित करा',
    'action.delete' => 'हटवा',
    'action.view' => 'पहा',
    'action.save' => 'जतन करा',
    'action.cancel' => 'रद्द करा',
    'action.search' => 'शोधा',
    'action.export' => 'निर्यात',
    'action.filter' => 'फिल्टर',
    'action.clear' => 'साफ करा',
    'action.back' => 'मागे',
    'action.print' => 'प्रिंट',
    'action.submit' => 'सबमिट करा',
    'action.update' => 'अद्ययावत करा',
    'action.confirm' => 'पुष्टी करा',
    'action.actions' => 'क्रिया',

    'common.yes' => 'होय',
    'common.no' => 'नाही',
    'common.all' => 'सर्व',
    'common.select' => 'निवडा',
    'common.today' => 'आज',
    'common.this_month' => 'हा महिना',
    'common.loading' => 'लोड होत आहे',
    'common.no_data' => 'माहिती नाही',
    'common.no_records' => 'कोणतेही रेकॉर्ड सापडले नाहीत',
    'common.error' => 'त्रुटी',
    'common.success' => 'यशस्वी',
    'common.warning' => 'इशारा',
    'common.total_records' => 'एकूण रेकॉर्ड',

    'auth.login_title' => 'साइन इन करा',
    'auth.email' => 'ईमेल',
    'auth.password' => 'पासवर्ड',
    'auth.sign_in' => 'साइन इन',
]);
