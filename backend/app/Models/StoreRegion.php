<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StoreRegion extends Model
{
    use HasFactory;

    protected $table = 'store_regions';

    protected $fillable = [
        'store_id',
        'name_ar',
        'name_en',
        'country_code',
        'flag_emoji',
        'currency_code',
        'currency_symbol_ar',
        'currency_symbol_en',
        'exchange_rate',
        'default_language',
        'is_active',
        'is_digital_only',
        'description_ar',
        'description_en',
        'sort_order',
    ];

    protected $casts = [
        'store_id' => 'integer',
        'exchange_rate' => 'float',
        'is_active' => 'boolean',
        'is_digital_only' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    public function productSettings(): HasMany
    {
        return $this->hasMany(ProductRegionSetting::class, 'store_region_id');
    }

    public function getLocalizedName(?string $locale = null): string
    {
        $lang = $locale ?? app()->getLocale();
        if (str_starts_with(strtolower($lang), 'ar')) {
            return (string) ($this->name_ar ?: $this->name_en);
        }

        return (string) ($this->name_en ?: $this->name_ar);
    }

    public function localizedName(?string $locale = null): string
    {
        return $this->getLocalizedName($locale);
    }

    public function getLocalizedCurrencySymbol(?string $locale = null): string
    {
        $lang = $locale ?? app()->getLocale();
        if (str_starts_with(strtolower($lang), 'ar')) {
            return (string) ($this->currency_symbol_ar ?: $this->currency_code);
        }

        return (string) ($this->currency_symbol_en ?: $this->currency_code);
    }

    public function localizedCurrencySymbol(?string $locale = null): string
    {
        return $this->getLocalizedCurrencySymbol($locale);
    }

    public function localizedDescription(?string $locale = null): ?string
    {
        $lang = $locale ?? app()->getLocale();
        if (str_starts_with(strtolower($lang), 'ar')) {
            return $this->description_ar ?: $this->description_en;
        }

        return $this->description_en ?: $this->description_ar;
    }

    public function toApiArray(?string $locale = null): array
    {
        return [
            'id' => $this->id,
            'store_id' => $this->store_id ? (int) $this->store_id : null,
            'name_ar' => $this->name_ar,
            'name_en' => $this->name_en,
            'name' => $this->getLocalizedName($locale),
            'country_code' => strtoupper((string) $this->country_code),
            'flag_emoji' => $this->flag_emoji,
            'currency_code' => strtoupper((string) $this->currency_code),
            'currency_symbol_ar' => $this->currency_symbol_ar,
            'currency_symbol_en' => $this->currency_symbol_en,
            'currency_symbol' => $this->getLocalizedCurrencySymbol($locale),
            'exchange_rate' => (float) ($this->exchange_rate ?: 1.0),
            'default_language' => $this->default_language,
            'is_active' => (bool) $this->is_active,
            'is_digital_only' => (bool) $this->is_digital_only,
            'description_ar' => $this->description_ar,
            'description_en' => $this->description_en,
            'description' => $this->localizedDescription($locale),
            'sort_order' => (int) $this->sort_order,
        ];
    }
}
