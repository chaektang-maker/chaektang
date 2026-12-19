<?php

namespace App\Http\Controllers\Backoffice;

use App\Http\Controllers\Controller;
use App\Models\DreamInterpretation;
use App\Models\PhonePairMeaning;
use App\Models\VipRequest;
use App\Services\SiteSettingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Inertia\Inertia;

class SystemMaintenanceController extends Controller
{
    public function index(Request $request)
    {
        if (!$request->user() || !$request->user()->isAdmin()) {
            abort(403);
        }

        $manifestPath = public_path('build/manifest.json');
        $manifestExists = File::exists($manifestPath);
        $lastBuildTime = $manifestExists
            ? date('Y-m-d H:i:s', File::lastModified($manifestPath))
            : null;

        $dbConnected = false;
        $dbName = config('database.connections.mysql.database');
        $pendingMigrationsCount = 0;
        try {
            DB::connection()->getPdo();
            $dbConnected = true;

            $migrationFiles = collect(File::glob(database_path('migrations/*.php')))
                ->map(fn ($p) => pathinfo($p, PATHINFO_FILENAME));
            $ranMigrations = DB::table('migrations')->pluck('migration');
            $pendingMigrationsCount = $migrationFiles->diff($ranMigrations)->count();
        } catch (\Throwable $e) {
            $dbConnected = false;
        }

        $logPath = storage_path('logs/laravel.log');
        $recentLogs = '';
        $logFileSize = '0 KB';
        if (File::exists($logPath)) {
            $bytes = File::size($logPath);
            $logFileSize = round($bytes / 1024, 1) . ' KB';
            // อ่านเฉพาะ 60 บรรทัดสุดท้ายของไฟล์ log
            $content = @file_get_contents($logPath, false, null, max(0, $bytes - 16384)) ?: '';
            $lines = explode("\n", trim($content));
            $recentLogs = implode("\n", array_slice($lines, -50));
        }

        $telegramConfigured = !empty(config('services.telegram.bot_token')) && !empty(config('services.telegram.chat_id'));

        return Inertia::render('Backoffice/System/Index', [
            'systemInfo' => [
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
                'app_env' => config('app.env'),
                'app_debug' => (bool) config('app.debug'),
                'os_family' => PHP_OS_FAMILY,
                'db_connected' => $dbConnected,
                'db_name' => $dbName,
                'pending_migrations_count' => $pendingMigrationsCount,
                'manifest_exists' => $manifestExists,
                'last_build_time' => $lastBuildTime,
                'storage_link_exists' => File::exists(public_path('storage')),
                'telegram_configured' => $telegramConfigured,
                'log_file_size' => $logFileSize,
                'vip_enabled' => SiteSettingService::isVipEnabled(),
            ],
            'recentLogs' => $recentLogs,
            'commandResult' => session('command_result'),
        ]);
    }

    /**
     * รันคำสั่งบำรุงรักษาระบบตามปุ่มที่แอดมินกด
     */
    public function runAction(Request $request)
    {
        if (!$request->user() || !$request->user()->isAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'action' => 'required|string|in:clear_cache,clear_config,migrate,npm_build,storage_link,clear_logs,toggle_vip',
        ]);

        $action = $validated['action'];
        $title = '';
        $outputLines = [];
        $isSuccess = true;

        try {
            switch ($action) {
                case 'clear_cache':
                    $title = 'ล้าง Cache ทั้งระบบ (Cache, Config, Route, View)';
                    foreach (['cache:clear', 'config:clear', 'route:clear', 'view:clear'] as $cmd) {
                        Artisan::call($cmd);
                        $out = trim(Artisan::output());
                        $outputLines[] = "> php artisan {$cmd}\n" . ($out ?: 'สำเร็จ');
                    }
                    break;

                case 'clear_config':
                    $title = 'ล้างและรีโหลดการตั้งค่า (Config & Route Clear)';
                    foreach (['config:clear', 'route:clear'] as $cmd) {
                        Artisan::call($cmd);
                        $out = trim(Artisan::output());
                        $outputLines[] = "> php artisan {$cmd}\n" . ($out ?: 'สำเร็จ');
                    }
                    break;

                case 'migrate':
                    $title = 'อัปเดตโครงสร้างฐานข้อมูล (php artisan migrate --force)';
                    Artisan::call('migrate', ['--force' => true]);
                    $out = trim(Artisan::output());
                    $outputLines[] = "> php artisan migrate --force\n" . ($out ?: 'Nothing to migrate.');

                    // ตรวจสอบตารางพิเศษเพิ่มเติม (ตำราทำนายฝัน, ตารางเบอร์โทรมงคลมงคล, คอลัมน์สลิป VIP)
                    DreamInterpretation::ensureTableExists();
                    PhonePairMeaning::ensureTableExists();
                    VipRequest::ensureColumnsExist();
                    $outputLines[] = "\n✓ ตรวจสอบตารางตำราทำนายฝัน ตำราเบอร์โทรมงคลมงคล และคอลัมน์สลิป VIP เรียบร้อยแล้ว";
                    break;

                case 'npm_build':
                    $title = 'รัน Build Frontend (npm run build)';
                    @set_time_limit(180);
                    $npmCmd = PHP_OS_FAMILY === 'Windows' ? 'npm.cmd run build' : 'npm run build';
                    $result = Process::path(base_path())->timeout(180)->run($npmCmd);
                    $stdOut = trim($result->output());
                    $errOut = trim($result->errorOutput());

                    $outputLines[] = "> {$npmCmd}";
                    if ($stdOut !== '') {
                        $outputLines[] = $stdOut;
                    }
                    if ($errOut !== '') {
                        $outputLines[] = $errOut;
                    }

                    if (!$result->successful()) {
                        $isSuccess = false;
                        $outputLines[] = "\n⚠️ คำแนะนำ: หากโฮสติ้ง Production ไม่มี Node.js/NPM ติดตั้งไว้ ให้รัน npm run build ที่เครื่องคอมพิวเตอร์ของคุณแล้วอัปโหลดโฟลเดอร์ public/build ขึ้นเซิร์ฟเวอร์แทนครับ";
                    }
                    break;

                case 'storage_link':
                    $title = 'เชื่อมโฟลเดอร์รูปภาพ (php artisan storage:link)';
                    try {
                        Artisan::call('storage:link');
                        $outputLines[] = "> php artisan storage:link\n" . trim(Artisan::output());
                    } catch (\Throwable $e) {
                        $outputLines[] = "หมายเหตุ storage:link: " . $e->getMessage();
                    }
                    $outputLines[] = "✓ ระบบรองรับการแสดงผลรูปภาพผ่าน Route /storage/{path} อัตโนมัติแม้โฮสต์ปิด symlink";
                    break;

                case 'clear_logs':
                    $title = 'ล้างไฟล์ Error Log (storage/logs/laravel.log)';
                    $logPath = storage_path('logs/laravel.log');
                    if (File::exists($logPath)) {
                        File::put($logPath, '');
                    }
                    $outputLines[] = "✓ ล้างไฟล์ storage/logs/laravel.log เรียบร้อยแล้ว";
                    break;

                case 'toggle_vip':
                    $newState = !SiteSettingService::isVipEnabled();
                    SiteSettingService::setVipEnabled($newState);
                    $title = $newState
                        ? 'เปิดโหมด VIP (ล็อกเลขอันดับ 1 และแสดงปุ่มสมัคร VIP)'
                        : 'ปิดโหมด VIP (เปิดให้ใช้งานฟรี 100% ทุกฟีเจอร์)';
                    $outputLines[] = $newState
                        ? "✓ เปิดโหมด VIP แล้ว — หน้าเว็บจะแสดงปุ่มสมัคร VIP และล็อกเลขอันดับ 1 / เลขฝัน 3 ตัวตรงสำหรับสมาชิก VIP"
                        : "✓ ปิดโหมด VIP แล้ว — หน้าเว็บเปิดให้ทุกคนดูเลขชนอันดับ 1, เลขทุกสำนัก และเลขฝัน 3 ตัวตรงฟรีทั้งหมด และซ่อนปุ่มสมัคร VIP ออกแล้ว";
                    break;
            }
        } catch (\Throwable $e) {
            $isSuccess = false;
            $outputLines[] = "เกิดข้อผิดพลาด: " . $e->getMessage();
        }

        return redirect()->route('backoffice.system.index')
            ->with($isSuccess ? 'success' : 'error', $isSuccess ? "ดำเนินการ \"{$title}\" สำเร็จเรียบร้อยแล้ว!" : "คำสั่ง \"{$title}\" แจ้งเตือน กรุณาดูรายละเอียดในกล่องผลลัพธ์ด้านล่าง")
            ->with('command_result', [
                'action' => $action,
                'title' => $title,
                'success' => $isSuccess,
                'output' => implode("\n\n", $outputLines),
                'executed_at' => now()->format('d/m/Y H:i:s'),
            ]);
    }
}
