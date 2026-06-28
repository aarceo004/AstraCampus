<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user(),
                'permissions' => $this->permissions($request),
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
            ],
            'app_settings' => fn () => app(SettingsService::class)->publicSettings(),
        ];
    }

    private function permissions(Request $request): array
    {
        $user = $request->user();

        if (! $user) {
            return [];
        }

        $isAdmin = $user->role === User::ROLE_ADMIN;
        $isRegistrar = $user->role === User::ROLE_REGISTRAR;
        $isCashier = $user->role === User::ROLE_CASHIER;
        $isFaculty = $user->role === User::ROLE_FACULTY;
        $isStudent = $user->role === User::ROLE_STUDENT;
        $isParent = $user->role === User::ROLE_PARENT;

        return [
            'manage_users' => $isAdmin,
            'manage_students' => $isAdmin || $isRegistrar,
            'manage_admissions' => $isAdmin || $isRegistrar,
            'manage_enrollment' => $isAdmin || $isRegistrar,
            'manage_faculty' => $isAdmin || $isRegistrar,
            'manage_schedules' => $isAdmin || $isRegistrar,
            'manage_academics' => $isAdmin || $isRegistrar,
            'manage_imports' => $isAdmin || $isRegistrar,
            'manage_billing' => $isAdmin || $isCashier,
            'manage_attendance' => $isAdmin || $isRegistrar || $isFaculty,
            'manage_grades' => $isAdmin || $isRegistrar || $isFaculty,
            'view_reports' => $isAdmin || $isRegistrar || $isCashier || $isFaculty,
            'manage_settings' => $isAdmin,
            'view_student_portal' => $isStudent,
            'view_parent_portal' => $isParent,
        ];
    }
}
