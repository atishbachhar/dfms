<?php

/**
 * DFMS UI translations (ml).
 *
 * English is the complete base catalogue; this file overrides the strings
 * that have been translated so far. Missing keys fall back to English.
 */

$english = require __DIR__ . '/../en/DFMS.php';

return array_merge($english, [
    'app.name' => 'ഡെയറി ഫാം മാനേജ്മെന്റ് സിസ്റ്റം',
    'app.tagline' => 'ഒന്നിലധികം ഫാമുകളുടെ ഡെയറി നടത്തിപ്പ്, ലളിതമായി.',
    'app.copyright' => 'എല്ലാ അവകാശങ്ങളും നിക്ഷിപ്തം.',

    'nav.dashboard' => 'ഡാഷ്ബോർഡ്',
    'nav.livestock' => 'കന്നുകാലികൾ',
    'nav.milk' => 'പാൽ',
    'nav.health' => 'ആരോഗ്യം',
    'nav.breeding' => 'പ്രജനനം',
    'nav.feed' => 'തീറ്റ',
    'nav.inventory_purchase' => 'സ്റ്റോക്കും വാങ്ങലും',
    'nav.sales' => 'വിൽപ്പന',
    'nav.finance' => 'ധനകാര്യം',
    'nav.employees' => 'ജീവനക്കാർ',
    'nav.iot' => 'IoT',
    'nav.reports' => 'റിപ്പോർട്ടുകൾ',
    'nav.administration' => 'ഭരണം',
    'nav.overview' => 'അവലോകനം',
    'nav.animals' => 'മൃഗങ്ങൾ',
    'nav.breeds' => 'ഇനങ്ങൾ',
    'nav.sheds' => 'തൊഴുത്തുകൾ',
    'nav.milk_collection' => 'പാൽ ശേഖരണം',

    'action.create' => 'സൃഷ്ടിക്കുക',
    'action.edit' => 'തിരുത്തുക',
    'action.delete' => 'ഇല്ലാതാക്കുക',
    'action.view' => 'കാണുക',
    'action.save' => 'സംരക്ഷിക്കുക',
    'action.cancel' => 'റദ്ദാക്കുക',
    'action.search' => 'തിരയുക',
    'action.export' => 'എക്സ്പോർട്ട്',
    'action.filter' => 'ഫിൽട്ടർ',
    'action.clear' => 'മായ്ക്കുക',
    'action.back' => 'തിരികെ',
    'action.print' => 'പ്രിന്റ്',
    'action.submit' => 'സമർപ്പിക്കുക',
    'action.update' => 'പുതുക്കുക',
    'action.confirm' => 'സ്ഥിരീകരിക്കുക',
    'action.actions' => 'പ്രവർത്തനങ്ങൾ',

    'common.yes' => 'അതെ',
    'common.no' => 'ഇല്ല',
    'common.all' => 'എല്ലാം',
    'common.select' => 'തിരഞ്ഞെടുക്കുക',
    'common.today' => 'ഇന്ന്',
    'common.this_month' => 'ഈ മാസം',
    'common.loading' => 'ലോഡ് ചെയ്യുന്നു',
    'common.no_data' => 'ഡാറ്റ ഇല്ല',
    'common.no_records' => 'രേഖകളൊന്നും കണ്ടെത്തിയില്ല',
    'common.error' => 'പിശക്',
    'common.success' => 'വിജയം',
    'common.warning' => 'മുന്നറിയിപ്പ്',
    'common.total_records' => 'ആകെ രേഖകൾ',

    'auth.login_title' => 'സൈൻ ഇൻ ചെയ്യുക',
    'auth.email' => 'ഇമെയിൽ',
    'auth.password' => 'പാസ്‌വേഡ്',
    'auth.sign_in' => 'സൈൻ ഇൻ',
]);
