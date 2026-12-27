<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Route;

class CheckPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web');

        // อนุญาตเฉพาะพนักงาน (admin หรือ staff) ในตาราง users เท่านั้น ห้ามลูกค้าหรือบทบาทอื่นเข้าหลังบ้าน
        if (!$user || (!$user->isAdmin() && !$user->isStaff())) {
            abort(403, 'เฉพาะผู้ดูแลระบบและพนักงานเท่านั้นที่สามารถเข้าใช้งานระบบหลังบ้านได้');
        }

        // Admin เข้าถึงได้ทุกอย่าง
        if ($user->isAdmin()) {
            return $next($request);
        }

        $routeName = Route::currentRouteName();

        // พอร์ทัลร้านค้าสปอนเซอร์ (backportal.shop.*) เข้าถึงได้เฉพาะเจ้าของร้านสปอนเซอร์
        if ($routeName && str_starts_with($routeName, 'backportal.shop.')) {
            if ($user->isShopOwner()) {
                return $next($request);
            }
            abort(403, 'บัญชีนี้ยังไม่ได้ผูกสิทธิ์ร้านค้าสปอนเซอร์ กรุณาติดต่อแอดมิน');
        }

        // พอร์ทัลเจ้าสำนัก (backportal.* หรือ backoffice.my-portal.*) เข้าถึงได้สำหรับเจ้าสำนัก
        if ($routeName && (str_starts_with($routeName, 'backportal.') || str_starts_with($routeName, 'backoffice.my-portal.')) && $user->isSourceOwner()) {
            return $next($request);
        }

        // หากเป็นบัญชีเจ้าสำนักหรือเจ้าของร้านสปอนเซอร์ (ที่ไม่ใช่ Admin) ห้ามเข้าหน้า /backoffice/dashboard ของแอดมินเด็ดขาด
        if ($user->isSourceOwner() || $user->isShopOwner()) {
            if ($routeName === 'backoffice.dashboard' || !$routeName || !$user->canAccessRoute($routeName)) {
                return $user->isSourceOwner()
                    ? redirect()->route('backportal.index')
                    : redirect()->route('backportal.shop.index');
            }
        }

        // Dashboard เข้าถึงได้เฉพาะพนักงาน (staff ที่ไม่ใช่เจ้าสำนักอย่างเดียว)
        if ($routeName === 'backoffice.dashboard') {
            return $next($request);
        }

        // Staff ต้องเช็ค permission จาก route name
        if ($routeName && !$user->canAccessRoute($routeName)) {
            abort(403, 'คุณไม่มีสิทธิ์เข้าถึงเมนูนี้ กรุณาติดต่อผู้ดูแลระบบ');
        }

        return $next($request);
    }
}
