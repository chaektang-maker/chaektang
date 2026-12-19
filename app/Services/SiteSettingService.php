<?php

namespace App\Services;

use Illuminate\Support\Facades\File;

class SiteSettingService
{
    private const SETTINGS_FILE = 'site_settings.json';

    private static ?array $memoryCache = null;

    /**
     * ค่าเริ่มต้นของระบบ (ปิดโหมด VIP = เปิดให้ใช้งานฟรี 100% ทุกฟีเจอร์)
     */
    private const DEFAULTS = [
        'vip_enabled' => false,
    ];

    public static function all(): array
    {
        if (self::$memoryCache !== null) {
            return self::$memoryCache;
        }

        $path = storage_path('app/' . self::SETTINGS_FILE);
        $stored = [];

        if (File::exists($path)) {
            $decoded = json_decode((string) File::get($path), true);
            if (is_array($decoded)) {
                $stored = $decoded;
            }
        }

        self::$memoryCache = array_merge(self::DEFAULTS, $stored);

        return self::$memoryCache;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();
        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $all = self::all();
        $all[$key] = $value;

        $path = storage_path('app/' . self::SETTINGS_FILE);
        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode($all, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        self::$memoryCache = $all;
    }

    /**
     * ตรวจสอบว่าเปิดใช้งานระบบ VIP (ล็อกเลข/ปุ่มสมัคร VIP) อยู่หรือไม่
     */
    public static function isVipEnabled(): bool
    {
        return (bool) self::get('vip_enabled', false);
    }

    public static function setVipEnabled(bool $enabled): void
    {
        self::set('vip_enabled', $enabled);
    }

    /**
     * ตรวจสอบว่าผู้ใช้ปัจจุบันสามารถดูเนื้อหา VIP ได้หรือไม่
     * (หากปิดโหมด VIP ไว้ จะคืนค่า true เสมอ = เปิดฟรี 100%)
     */
    public static function canUserViewVip(?\Illuminate\Http\Request $request = null): bool
    {
        if (!self::isVipEnabled()) {
            return true;
        }

        $req = $request ?? request();
        $customer = $req?->user('customer');
        $admin = $req?->user('web');

        return ($customer && $customer->isVip()) || ($admin && $admin->isAdmin());
    }
}
