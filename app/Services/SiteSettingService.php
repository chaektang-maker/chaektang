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
     * ดึงข้อมูลการติดต่อและข้อความ Footer (รวมค่าจาก site_settings.json ทับค่าเริ่มต้นจาก .env / config)
     */
    public static function getContactInfo(): array
    {
        $base = config('services.contact', []);
        $stored = self::get('contact_info', []);
        if (!is_array($stored)) {
            $stored = [];
        }

        $defaults = [
            'line_id' => $base['line_id'] ?? '@jittang',
            'line_url' => $base['line_url'] ?? 'https://line.me/ti/p/~@jittang',
            'phone' => $base['phone'] ?? '083-487-1695',
            'email' => $base['email'] ?? 'jittang@gmail.com',
            'facebook_url' => '',
            'tiktok_url' => '',
            'footer_description' => 'จิตตัง (Jittang) — นานาจิตตัง รวมศาสตร์มงคล ตรวจหวย เลขชนหลายสำนัก สมุดจดหวยส่วนตัว วิเคราะห์เบอร์โทร ป้ายทะเบียน และบ้านเลขที่มงคลฟรี',
            'footer_disclaimer' => 'เว็บไซต์ jittang.com (จิตตัง) จัดทำขึ้นเพื่อให้บริการตรวจผลสลากกินแบ่งรัฐบาล ประมวลผลสถิติย้อนหลัง และนำเสนอศาสตร์เลขมงคลเพื่อความบันเทิงและเป็นแนวทางประกอบการตัดสินใจเท่านั้น ทางเว็บไซต์ไม่มีระบบรับแทงหวย และไม่สนับสนุนการพนันหรือสิ่งผิดกฎหมายทุกชนิด ข้อมูลตัวเลขและคำทำนายทั้งหมดเป็นความเชื่อส่วนบุคคล (นานาจิตตัง) โปรดใช้วิจารณญาณในการรับชม',
        ];

        $merged = $defaults;
        foreach ($defaults as $key => $fallback) {
            if (array_key_exists($key, $stored) && $stored[$key] !== null) {
                $val = trim((string) $stored[$key]);
                // สำหรับฟิลด์ social (facebook/tiktok) อนุญาตให้เป็นค่าว่างได้
                if (in_array($key, ['facebook_url', 'tiktok_url'], true) || $val !== '') {
                    $merged[$key] = $val;
                }
            }
        }

        return $merged;
    }

    public static function saveContactInfo(array $data): void
    {
        $allowed = [
            'line_id',
            'line_url',
            'phone',
            'email',
            'facebook_url',
            'tiktok_url',
            'footer_description',
            'footer_disclaimer',
        ];

        $clean = [];
        foreach ($allowed as $key) {
            if (array_key_exists($key, $data)) {
                $clean[$key] = trim((string) ($data[$key] ?? ''));
            }
        }

        self::set('contact_info', $clean);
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
