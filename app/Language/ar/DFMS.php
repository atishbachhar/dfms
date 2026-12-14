<?php

/**
 * DFMS UI translations (ar).
 *
 * English is the complete base catalogue; this file overrides the strings
 * that have been translated so far. Missing keys fall back to English.
 */

$english = require __DIR__ . '/../en/DFMS.php';

return array_merge($english, [
    'app.name' => 'نظام إدارة مزارع الألبان',
    'app.tagline' => 'إدارة الألبان لعدة مزارع، ببساطة.',
    'app.copyright' => 'جميع الحقوق محفوظة.',

    'nav.dashboard' => 'لوحة التحكم',
    'nav.livestock' => 'الثروة الحيوانية',
    'nav.milk' => 'الحليب',
    'nav.health' => 'الصحة',
    'nav.breeding' => 'التربية',
    'nav.feed' => 'الأعلاف',
    'nav.inventory_purchase' => 'المخزون والمشتريات',
    'nav.sales' => 'المبيعات',
    'nav.finance' => 'المالية',
    'nav.employees' => 'الموظفون',
    'nav.iot' => 'إنترنت الأشياء',
    'nav.reports' => 'التقارير',
    'nav.administration' => 'الإدارة',
    'nav.overview' => 'نظرة عامة',
    'nav.animals' => 'الحيوانات',
    'nav.breeds' => 'السلالات',
    'nav.sheds' => 'الحظائر',
    'nav.milk_collection' => 'تجميع الحليب',

    'action.create' => 'إنشاء',
    'action.edit' => 'تعديل',
    'action.delete' => 'حذف',
    'action.view' => 'عرض',
    'action.save' => 'حفظ',
    'action.cancel' => 'إلغاء',
    'action.search' => 'بحث',
    'action.export' => 'تصدير',
    'action.filter' => 'تصفية',
    'action.clear' => 'مسح',
    'action.back' => 'رجوع',
    'action.print' => 'طباعة',
    'action.submit' => 'إرسال',
    'action.update' => 'تحديث',
    'action.confirm' => 'تأكيد',
    'action.actions' => 'الإجراءات',

    'common.yes' => 'نعم',
    'common.no' => 'لا',
    'common.all' => 'الكل',
    'common.select' => 'اختر',
    'common.today' => 'اليوم',
    'common.this_month' => 'هذا الشهر',
    'common.loading' => 'جارٍ التحميل',
    'common.no_data' => 'لا توجد بيانات',
    'common.no_records' => 'لم يتم العثور على سجلات',
    'common.error' => 'خطأ',
    'common.success' => 'تم بنجاح',
    'common.warning' => 'تحذير',
    'common.total_records' => 'إجمالي السجلات',

    'auth.login_title' => 'تسجيل الدخول',
    'auth.email' => 'البريد الإلكتروني',
    'auth.password' => 'كلمة المرور',
    'auth.sign_in' => 'دخول',
]);
