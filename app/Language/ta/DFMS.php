<?php

/**
 * DFMS UI translations (ta).
 *
 * English is the complete base catalogue; this file overrides the strings
 * that have been translated so far. Missing keys fall back to English.
 */

$english = require __DIR__ . '/../en/DFMS.php';

return array_merge($english, [
    'app.name' => 'பால் பண்ணை மேலாண்மை அமைப்பு',
    'app.tagline' => 'பல பண்ணைகளின் பால் மேலாண்மை, எளிதாக.',
    'app.copyright' => 'அனைத்து உரிமைகளும் பாதுகாக்கப்பட்டவை.',

    'nav.dashboard' => 'டாஷ்போர்டு',
    'nav.livestock' => 'கால்நடைகள்',
    'nav.milk' => 'பால்',
    'nav.health' => 'சுகாதாரம்',
    'nav.breeding' => 'இனப்பெருக்கம்',
    'nav.feed' => 'தீவனம்',
    'nav.inventory_purchase' => 'இருப்பு மற்றும் கொள்முதல்',
    'nav.sales' => 'விற்பனை',
    'nav.finance' => 'நிதி',
    'nav.employees' => 'ஊழியர்கள்',
    'nav.iot' => 'IoT',
    'nav.reports' => 'அறிக்கைகள்',
    'nav.administration' => 'நிர்வாகம்',
    'nav.overview' => 'கண்ணோட்டம்',
    'nav.animals' => 'விலங்குகள்',
    'nav.breeds' => 'இனங்கள்',
    'nav.sheds' => 'கொட்டகைகள்',
    'nav.milk_collection' => 'பால் சேகரிப்பு',

    'action.create' => 'உருவாக்கு',
    'action.edit' => 'திருத்து',
    'action.delete' => 'நீக்கு',
    'action.view' => 'பார்',
    'action.save' => 'சேமி',
    'action.cancel' => 'ரத்து செய்',
    'action.search' => 'தேடு',
    'action.export' => 'ஏற்றுமதி',
    'action.filter' => 'வடிகட்டு',
    'action.clear' => 'அழி',
    'action.back' => 'பின்செல்',
    'action.print' => 'அச்சிடு',
    'action.submit' => 'சமர்ப்பி',
    'action.update' => 'புதுப்பி',
    'action.confirm' => 'உறுதிப்படுத்து',
    'action.actions' => 'செயல்கள்',

    'common.yes' => 'ஆம்',
    'common.no' => 'இல்லை',
    'common.all' => 'அனைத்தும்',
    'common.select' => 'தேர்ந்தெடு',
    'common.today' => 'இன்று',
    'common.this_month' => 'இந்த மாதம்',
    'common.loading' => 'ஏற்றுகிறது',
    'common.no_data' => 'தரவு இல்லை',
    'common.no_records' => 'பதிவுகள் எதுவும் இல்லை',
    'common.error' => 'பிழை',
    'common.success' => 'வெற்றி',
    'common.warning' => 'எச்சரிக்கை',
    'common.total_records' => 'மொத்த பதிவுகள்',

    'auth.login_title' => 'உள்நுழைக',
    'auth.email' => 'மின்னஞ்சல்',
    'auth.password' => 'கடவுச்சொல்',
    'auth.sign_in' => 'உள்நுழை',
]);
