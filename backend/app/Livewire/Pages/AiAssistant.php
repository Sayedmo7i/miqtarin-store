<?php

namespace App\Livewire\Pages;

use App\Models\AIAssistantConfig;
use Livewire\Component;

class AiAssistant extends Component
{
    public function render()
    {
        $config = AIAssistantConfig::currentConfig();
        $isRtl = (int) session('is_rtl', app()->getLocale() === 'ar' ? 1 : 0) === 1;

        return view('livewire.' . config('constants.theme') . '.pages.ai-assistant', [
            'assistantConfig' => $config,
            'isRtl' => $isRtl,
            'storeId' => session('store_id'),
        ])->title(($config->assistant_name ?: 'المساعد الذكي') . ' | ');
    }
}
