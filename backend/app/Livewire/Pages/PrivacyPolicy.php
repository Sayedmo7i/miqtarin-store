<?php

namespace App\Livewire\Pages;

use Livewire\Component;
use App\Services\SettingService;
class PrivacyPolicy extends Component
{
    public function render()
    {
        $privacy_policy = json_decode(app(SettingService::class)->getSettings('privacy_policy', true), true) ?? [];
        $locale = app()->getLocale();
        $data = ($locale === 'ar' && !empty($privacy_policy['privacy_policy_ar']))
            ? $privacy_policy['privacy_policy_ar']
            : ($privacy_policy['privacy_policy'] ?? '');

        return view('livewire.' . config('constants.theme') . '.pages.privacy-policy', [
            'privacy_policy' => $data,
        ])->title(labels('front_messages.privacy_policy', 'Privacy Policy') . ' |');
    }
}
