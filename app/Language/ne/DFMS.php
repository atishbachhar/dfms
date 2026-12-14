<?php

/**
 * DFMS UI translations (ne).
 *
 * English is the complete base catalogue; this file overrides the strings
 * that have been translated so far. Missing keys fall back to English.
 */

$english = require __DIR__ . '/../en/DFMS.php';

return array_merge($english, [
    'app.name' => 'डेरी फार्म व्यवस्थापन प्रणाली',
    'app.tagline' => 'धेरै फार्मको डेरी व्यवस्थापन, सजिलै।',
    'app.copyright' => 'सर्वाधिकार सुरक्षित।',

    'nav.dashboard' => 'ड्यासबोर्ड',
    'nav.livestock' => 'पशुधन',
    'nav.milk' => 'दूध',
    'nav.health' => 'स्वास्थ्य',
    'nav.breeding' => 'प्रजनन',
    'nav.feed' => 'दाना',
    'nav.inventory_purchase' => 'मौज्दात र खरिद',
    'nav.sales' => 'बिक्री',
    'nav.finance' => 'वित्त',
    'nav.employees' => 'कर्मचारी',
    'nav.iot' => 'IoT',
    'nav.reports' => 'प्रतिवेदन',
    'nav.administration' => 'प्रशासन',
    'nav.overview' => 'सारांश',
    'nav.animals' => 'पशु',
    'nav.breeds' => 'नस्ल',
    'nav.sheds' => 'गोठ',
    'nav.milk_collection' => 'दूध सङ्कलन',

    'action.create' => 'बनाउनुहोस्',
    'action.edit' => 'सम्पादन',
    'action.delete' => 'मेटाउनुहोस्',
    'action.view' => 'हेर्नुहोस्',
    'action.save' => 'सुरक्षित गर्नुहोस्',
    'action.cancel' => 'रद्द गर्नुहोस्',
    'action.search' => 'खोज्नुहोस्',
    'action.export' => 'निर्यात',
    'action.filter' => 'फिल्टर',
    'action.clear' => 'खाली गर्नुहोस्',
    'action.back' => 'पछाडि',
    'action.print' => 'प्रिन्ट',
    'action.submit' => 'पेस गर्नुहोस्',
    'action.update' => 'अद्यावधिक',
    'action.confirm' => 'पुष्टि गर्नुहोस्',
    'action.actions' => 'कार्यहरू',

    'common.yes' => 'हो',
    'common.no' => 'होइन',
    'common.all' => 'सबै',
    'common.select' => 'छान्नुहोस्',
    'common.today' => 'आज',
    'common.this_month' => 'यो महिना',
    'common.loading' => 'लोड हुँदैछ',
    'common.no_data' => 'डाटा छैन',
    'common.no_records' => 'कुनै रेकर्ड भेटिएन',
    'common.error' => 'त्रुटि',
    'common.success' => 'सफल',
    'common.warning' => 'चेतावनी',
    'common.total_records' => 'कुल रेकर्ड',

    'auth.login_title' => 'साइन इन गर्नुहोस्',
    'auth.email' => 'इमेल',
    'auth.password' => 'पासवर्ड',
    'auth.sign_in' => 'साइन इन',
]);
