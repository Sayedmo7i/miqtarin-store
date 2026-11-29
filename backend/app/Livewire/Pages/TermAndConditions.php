<?php

namespace App\Livewire\Pages;
use App\Services\SettingService;
use Livewire\Component;

class TermAndConditions extends Component
{
    public function render()
    {
        $terms_and_conditions = json_decode(app(SettingService::class)->getSettings('terms_and_conditions', true), true) ?? [];
        $locale = app()->getLocale();
        $data = ($locale === 'ar' && !empty($terms_and_conditions['terms_and_conditions_ar']))
            ? $terms_and_conditions['terms_and_conditions_ar']
            : ($terms_and_conditions['terms_and_conditions'] ?? '');

        return view('livewire.' . config('constants.theme') . '.pages.term-and-conditions', [
            'terms_and_conditions' => $data,
        ])->title(labels('front_messages.terms_and_conditions', 'Terms & Conditions') . ' |');
    }
}
