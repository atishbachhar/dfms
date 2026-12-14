<?php

/**
 * DFMS UI translations (ur).
 *
 * English is the complete base catalogue; this file overrides the strings
 * that have been translated so far. Missing keys fall back to English.
 */

$english = require __DIR__ . '/../en/DFMS.php';

return array_merge($english, [
    'app.name' => 'ڈیری فارم مینجمنٹ سسٹم',
    'app.tagline' => 'متعدد فارموں کا ڈیری انتظام، آسان طریقے سے۔',
    'app.copyright' => 'جملہ حقوق محفوظ ہیں۔',

    'nav.dashboard' => 'ڈیش بورڈ',
    'nav.livestock' => 'مویشی',
    'nav.milk' => 'دودھ',
    'nav.health' => 'صحت',
    'nav.breeding' => 'افزائش نسل',
    'nav.feed' => 'چارہ',
    'nav.inventory_purchase' => 'اسٹاک اور خریداری',
    'nav.sales' => 'فروخت',
    'nav.finance' => 'مالیات',
    'nav.employees' => 'ملازمین',
    'nav.iot' => 'IoT',
    'nav.reports' => 'رپورٹس',
    'nav.administration' => 'انتظامیہ',
    'nav.overview' => 'جائزہ',
    'nav.animals' => 'جانور',
    'nav.breeds' => 'نسلیں',
    'nav.sheds' => 'شیڈ',
    'nav.milk_collection' => 'دودھ کی وصولی',

    'action.create' => 'بنائیں',
    'action.edit' => 'ترمیم کریں',
    'action.delete' => 'حذف کریں',
    'action.view' => 'دیکھیں',
    'action.save' => 'محفوظ کریں',
    'action.cancel' => 'منسوخ کریں',
    'action.search' => 'تلاش کریں',
    'action.export' => 'برآمد',
    'action.filter' => 'فلٹر',
    'action.clear' => 'صاف کریں',
    'action.back' => 'واپس',
    'action.print' => 'پرنٹ',
    'action.submit' => 'جمع کرائیں',
    'action.update' => 'اپ ڈیٹ کریں',
    'action.confirm' => 'تصدیق کریں',
    'action.actions' => 'اقدامات',

    'common.yes' => 'ہاں',
    'common.no' => 'نہیں',
    'common.all' => 'سب',
    'common.select' => 'منتخب کریں',
    'common.today' => 'آج',
    'common.this_month' => 'اس مہینے',
    'common.loading' => 'لوڈ ہو رہا ہے',
    'common.no_data' => 'کوئی ڈیٹا نہیں',
    'common.no_records' => 'کوئی ریکارڈ نہیں ملا',
    'common.error' => 'خرابی',
    'common.success' => 'کامیاب',
    'common.warning' => 'انتباہ',
    'common.total_records' => 'کل ریکارڈ',

    'auth.login_title' => 'سائن ان کریں',
    'auth.email' => 'ای میل',
    'auth.password' => 'پاس ورڈ',
    'auth.sign_in' => 'سائن ان',
]);
