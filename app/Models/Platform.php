<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class Platform extends Model
{
    public const DISPLAY_PAGE_OPTIONS = [
        'home' => 'หน้าแรก (/)',
        'phone_analyzer' => 'วิเคราะห์เบอร์โทรมงคล (/phone-analyzer)',
        'license_plate_analyzer' => 'วิเคราะห์ป้ายทะเบียนมงคล (/license-plate-analyzer)',
        'house_number_analyzer' => 'วิเคราะห์บ้านเลขที่มงคล (/house-number-analyzer)',
        'dream_interpretation' => 'ทำนายฝัน (/dream-interpretation)',
        'blog' => 'บทความ (/blog)',
    ];

    protected $fillable = [
        'name',
        'slug',
        'logo_url',
        'sort_order',
        'is_active',
        'display_pages',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_active' => 'boolean',
        'display_pages' => 'array',
    ];

    public function affiliateProducts(): HasMany
    {
        return $this->hasMany(AffiliateProduct::class)->orderBy('sort_order');
    }

    /**
     * กรองเฉพาะแพลตฟอร์มที่อนุญาตให้แสดงในหน้าที่ระบุ
     * (ถ้า display_pages เป็น null = ของเดิมที่ยังไม่ระบุ ให้แสดงได้ทุกหน้า)
     */
    public function scopeForPage(Builder $query, string $pageKey): Builder
    {
        if (!Schema::hasColumn('platforms', 'display_pages')) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($pageKey) {
            $q->whereNull('display_pages')
                ->orWhereJsonContains('display_pages', $pageKey);
        });
    }

    /**
     * คืนค่ารายการหน้าแสดงผล (กรณี null คืนค่าทุกหน้าเป็นค่าเริ่มต้นสำหรับหน้าแก้ไข)
     */
    public function resolvedDisplayPages(): array
    {
        if ($this->display_pages === null) {
            return array_keys(self::DISPLAY_PAGE_OPTIONS);
        }

        return array_values(array_intersect(
            is_array($this->display_pages) ? $this->display_pages : [],
            array_keys(self::DISPLAY_PAGE_OPTIONS)
        ));
    }
}
