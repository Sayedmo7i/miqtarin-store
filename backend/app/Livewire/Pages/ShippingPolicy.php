<?php

namespace App\Livewire\Pages;
use App\Services\SettingService;
use Livewire\Component;

class ShippingPolicy extends Component
{
    public function render()
    {
        $shipping_policy = json_decode(app(SettingService::class)->getSettings('shipping_policy', true), true) ?? [];
        $locale = app()->getLocale();
        $data = ($locale === 'ar' && !empty($shipping_policy['shipping_policy_ar']))
            ? $shipping_policy['shipping_policy_ar']
            : ($shipping_policy['shipping_policy'] ?? '');

        return view('livewire.' . config('constants.theme') . '.pages.shipping-policy', [
            'shipping_policy' => $data,
        ])->title(labels('front_messages.shipping_policy', 'Shipping Policy') . ' |');
    }
}
