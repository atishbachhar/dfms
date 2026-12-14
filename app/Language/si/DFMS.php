<?php

/**
 * DFMS UI translations (si).
 *
 * English is the complete base catalogue; this file overrides the strings
 * that have been translated so far. Missing keys fall back to English.
 */

$english = require __DIR__ . '/../en/DFMS.php';

return array_merge($english, [
    'app.name' => 'කිරි ගොවිපළ කළමනාකරණ පද්ධතිය',
    'app.tagline' => 'ගොවිපළ කිහිපයක කිරි කළමනාකරණය, පහසුවෙන්.',
    'app.copyright' => 'සියලුම හිමිකම් ඇවිරිණි.',

    'nav.dashboard' => 'උපකරණ පුවරුව',
    'nav.livestock' => 'සත්ව සම්පත',
    'nav.milk' => 'කිරි',
    'nav.health' => 'සෞඛ්‍යය',
    'nav.breeding' => 'අභිජනනය',
    'nav.feed' => 'ආහාර',
    'nav.inventory_purchase' => 'තොග සහ මිලදී ගැනීම්',
    'nav.sales' => 'විකුණුම්',
    'nav.finance' => 'මූල්‍ය',
    'nav.employees' => 'සේවකයින්',
    'nav.iot' => 'IoT',
    'nav.reports' => 'වාර්තා',
    'nav.administration' => 'පරිපාලනය',
    'nav.overview' => 'දළ විශ්ලේෂණය',
    'nav.animals' => 'සතුන්',
    'nav.breeds' => 'වර්ග',
    'nav.sheds' => 'ගාල්',
    'nav.milk_collection' => 'කිරි එකතු කිරීම',

    'action.create' => 'සාදන්න',
    'action.edit' => 'සංස්කරණය',
    'action.delete' => 'මකන්න',
    'action.view' => 'බලන්න',
    'action.save' => 'සුරකින්න',
    'action.cancel' => 'අවලංගු කරන්න',
    'action.search' => 'සොයන්න',
    'action.export' => 'අපනයනය',
    'action.filter' => 'පෙරහන',
    'action.clear' => 'හිස් කරන්න',
    'action.back' => 'ආපසු',
    'action.print' => 'මුද්‍රණය',
    'action.submit' => 'ඉදිරිපත් කරන්න',
    'action.update' => 'යාවත්කාලීන කරන්න',
    'action.confirm' => 'තහවුරු කරන්න',
    'action.actions' => 'ක්‍රියා',

    'common.yes' => 'ඔව්',
    'common.no' => 'නැත',
    'common.all' => 'සියල්ල',
    'common.select' => 'තෝරන්න',
    'common.today' => 'අද',
    'common.this_month' => 'මෙම මාසය',
    'common.loading' => 'පූරණය වෙමින්',
    'common.no_data' => 'දත්ත නැත',
    'common.no_records' => 'වාර්තා හමු නොවීය',
    'common.error' => 'දෝෂය',
    'common.success' => 'සාර්ථකයි',
    'common.warning' => 'අවවාදය',
    'common.total_records' => 'මුළු වාර්තා',

    'auth.login_title' => 'පුරනය වන්න',
    'auth.email' => 'විද්‍යුත් තැපෑල',
    'auth.password' => 'මුරපදය',
    'auth.sign_in' => 'පුරනය',
]);
