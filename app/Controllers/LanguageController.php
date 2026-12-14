<?php

declare(strict_types=1);

namespace App\Controllers;

class LanguageController extends BaseController
{
    public function switch(string $locale): mixed
    {
        if (\Config\Regional::isLanguage($locale)) {
            service('session')->set('locale', $locale);
        }

        return redirect()->back()->with('success', lang('DFMS.message.language_changed'));
    }
}
