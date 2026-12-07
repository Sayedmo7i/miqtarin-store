<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class PaymentMethod extends Model
{
    use HasFactory;

    protected $table = 'payment_methods';

    protected $fillable = [
        'name_ar',
        'name_en',
        'description_ar',
        'description_en',
        'type',
        'icon',
        'is_active',
        'instructions_ar',
        'instructions_en',
        'qr_code_image',
        'requires_reference_number',
        'requires_receipt_upload',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'requires_reference_number' => 'boolean',
        'requires_receipt_upload' => 'boolean',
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

    public function orders()
    {
        return $this->hasMany(Order::class, 'manual_payment_method_id');
    }

    public function getCodeAttribute(): string
    {
        return 'manual_' . $this->id;
    }

    public function localizedName(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();
        if (str_starts_with((string) $locale, 'ar')) {
            return $this->name_ar ?: $this->name_en;
        }

        return $this->name_en ?: $this->name_ar;
    }

    public function localizedDescription(?string $locale = null): ?string
    {
        $locale = $locale ?: app()->getLocale();
        if (str_starts_with((string) $locale, 'ar')) {
            return $this->description_ar ?: $this->description_en;
        }

        return $this->description_en ?: $this->description_ar;
    }

    public function localizedInstructions(?string $locale = null): ?string
    {
        $locale = $locale ?: app()->getLocale();
        if (str_starts_with((string) $locale, 'ar')) {
            return $this->instructions_ar ?: $this->instructions_en;
        }

        return $this->instructions_en ?: $this->instructions_ar;
    }

    public function getIconUrlAttribute(): ?string
    {
        return $this->resolveMediaUrl($this->icon);
    }

    public function getQrCodeUrlAttribute(): ?string
    {
        return $this->resolveMediaUrl($this->qr_code_image);
    }

    protected function resolveMediaUrl(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        $disk = config('payments.manual.icon_disk', 'public');
        return Storage::disk($disk)->url($path);
    }

    public function toCheckoutArray(?string $locale = null): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->localizedName($locale),
            'name_ar' => $this->name_ar,
            'name_en' => $this->name_en,
            'description' => $this->localizedDescription($locale),
            'description_ar' => $this->description_ar,
            'description_en' => $this->description_en,
            'type' => $this->type,
            'icon' => $this->icon,
            'icon_url' => $this->icon_url,
            'is_active' => (bool) $this->is_active,
            'instructions' => $this->localizedInstructions($locale),
            'instructions_ar' => $this->instructions_ar,
            'instructions_en' => $this->instructions_en,
            'qr_code_image' => $this->qr_code_image,
            'qr_code_url' => $this->qr_code_url,
            'requires_reference_number' => (bool) $this->requires_reference_number,
            'requires_receipt_upload' => (bool) $this->requires_receipt_upload,
            'sort_order' => (int) $this->sort_order,
        ];
    }
}
