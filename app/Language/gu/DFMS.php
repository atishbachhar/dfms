<?php

/**
 * DFMS UI translations (gu).
 *
 * English is the complete base catalogue; this file overrides the strings
 * that have been translated so far. Missing keys fall back to English.
 */

$english = require __DIR__ . '/../en/DFMS.php';

return array_merge($english, [
    'app.name' => 'ડેરી ફાર્મ વ્યવસ્થાપન સિસ્ટમ',
    'app.tagline' => 'અનેક ફાર્મનું ડેરી સંચાલન, સરળ રીતે.',
    'app.copyright' => 'સર્વ હક્ક સુરક્ષિત.',

    'nav.dashboard' => 'ડેશબોર્ડ',
    'nav.livestock' => 'પશુધન',
    'nav.milk' => 'દૂધ',
    'nav.health' => 'આરોગ્ય',
    'nav.breeding' => 'સંવર્ધન',
    'nav.feed' => 'ઘાસચારો',
    'nav.inventory_purchase' => 'સ્ટોક અને ખરીદી',
    'nav.sales' => 'વેચાણ',
    'nav.finance' => 'નાણાં',
    'nav.employees' => 'કર્મચારીઓ',
    'nav.iot' => 'IoT',
    'nav.reports' => 'અહેવાલો',
    'nav.administration' => 'વહીવટ',
    'nav.overview' => 'ઝાંખી',
    'nav.animals' => 'પશુઓ',
    'nav.breeds' => 'ઓલાદ',
    'nav.sheds' => 'શેડ',
    'nav.milk_collection' => 'દૂધ સંગ્રહ',

    'action.create' => 'બનાવો',
    'action.edit' => 'ફેરફાર કરો',
    'action.delete' => 'કાઢી નાખો',
    'action.view' => 'જુઓ',
    'action.save' => 'સાચવો',
    'action.cancel' => 'રદ કરો',
    'action.search' => 'શોધો',
    'action.export' => 'નિકાસ',
    'action.filter' => 'ફિલ્ટર',
    'action.clear' => 'સાફ કરો',
    'action.back' => 'પાછા',
    'action.print' => 'છાપો',
    'action.submit' => 'સબમિટ કરો',
    'action.update' => 'અપડેટ કરો',
    'action.confirm' => 'પુષ્ટિ કરો',
    'action.actions' => 'ક્રિયાઓ',

    'common.yes' => 'હા',
    'common.no' => 'ના',
    'common.all' => 'બધા',
    'common.select' => 'પસંદ કરો',
    'common.today' => 'આજે',
    'common.this_month' => 'આ મહિને',
    'common.loading' => 'લોડ થઈ રહ્યું છે',
    'common.no_data' => 'કોઈ માહિતી નથી',
    'common.no_records' => 'કોઈ રેકોર્ડ મળ્યો નથી',
    'common.error' => 'ભૂલ',
    'common.success' => 'સફળ',
    'common.warning' => 'ચેતવણી',
    'common.total_records' => 'કુલ રેકોર્ડ',

    'auth.login_title' => 'સાઇન ઇન કરો',
    'auth.email' => 'ઇમેઇલ',
    'auth.password' => 'પાસવર્ડ',
    'auth.sign_in' => 'સાઇન ઇન',
]);
