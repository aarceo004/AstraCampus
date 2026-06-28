<?php

namespace App\Http\Controllers;

use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request, SettingsService $settingsService): Response
    {
        $search = trim((string) $request->query('search', ''));
        $role = trim((string) $request->query('role', ''));
        $status = trim((string) $request->query('status', ''));

        $users = User::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('full_name', 'like', "%{$search}%");
                });
            })
            ->when($role !== '', fn ($query) => $query->where('role', $role))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->orderBy('name')
            ->paginate($settingsService->rowsPerPage())
            ->withQueryString();

        return Inertia::render('Users/Index', [
            'users' => $users,
            'filters' => [
                'search' => $search,
                'role' => $role,
                'status' => $status,
            ],
            'roles' => $this->roles(),
            'statuses' => $this->statuses(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Users/Form', [
            'managedUser' => null,
            'roles' => $this->roles(),
            'statuses' => $this->statuses(),
            'portalOptions' => $this->portalOptions(),
            'portalLink' => [
                'student_id' => '',
                'guardian_id' => '',
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);

        $user = User::create([
            ...Arr::except($data, ['student_id', 'guardian_id']),
            'password' => Hash::make($data['password']),
        ]);

        $this->syncPortalLink($user, $data);

        return redirect()
            ->route('users.index')
            ->with('success', 'User created successfully.');
    }

    public function edit(User $user): Response
    {
        return Inertia::render('Users/Form', [
            'managedUser' => $user,
            'roles' => $this->roles(),
            'statuses' => $this->statuses(),
            'portalOptions' => $this->portalOptions($user),
            'portalLink' => [
                'student_id' => (string) optional($user->studentProfile)->id,
                'guardian_id' => (string) optional($user->guardianLinks()->first())->id,
            ],
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validatedData($request, $user);

        if (($data['status'] ?? null) === User::STATUS_INACTIVE && $user->id === $request->user()->id) {
            return back()->withErrors([
                'status' => 'You cannot deactivate your own account.',
            ]);
        }

        if (($data['role'] ?? null) !== User::ROLE_ADMIN && $user->id === $request->user()->id) {
            return back()->withErrors([
                'role' => 'You cannot remove your own admin access.',
            ]);
        }

        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update(Arr::except($data, ['student_id', 'guardian_id']));
        $this->syncPortalLink($user, $data);

        return redirect()
            ->route('users.index')
            ->with('success', 'User updated successfully.');
    }

    private function validatedData(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user),
            ],
            'username' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('users', 'username')->ignore($user),
            ],
            'full_name' => ['nullable', 'string', 'max:100'],
            'role' => ['required', Rule::in($this->roles())],
            'status' => ['required', Rule::in($this->statuses())],
            'password' => [
                $user ? 'nullable' : 'required',
                'string',
                'min:8',
                'confirmed',
            ],
            'student_id' => [
                Rule::requiredIf($request->input('role') === User::ROLE_STUDENT),
                'nullable',
                'integer',
                Rule::exists('students', 'id'),
            ],
            'guardian_id' => [
                Rule::requiredIf($request->input('role') === User::ROLE_PARENT),
                'nullable',
                'integer',
                Rule::exists('guardians', 'id'),
            ],
        ]);

        if (($data['role'] ?? null) === User::ROLE_STUDENT && ! empty($data['student_id'])) {
            $linkedUserId = Student::query()
                ->whereKey($data['student_id'])
                ->value('portal_user_id');

            if ($linkedUserId && (int) $linkedUserId !== (int) $user?->id) {
                throw ValidationException::withMessages([
                    'student_id' => 'This student is already linked to another portal user.',
                ]);
            }
        }

        if (($data['role'] ?? null) === User::ROLE_PARENT && ! empty($data['guardian_id'])) {
            $linkedUserId = Guardian::query()
                ->whereKey($data['guardian_id'])
                ->value('portal_user_id');

            if ($linkedUserId && (int) $linkedUserId !== (int) $user?->id) {
                throw ValidationException::withMessages([
                    'guardian_id' => 'This guardian is already linked to another portal user.',
                ]);
            }
        }

        return $data;
    }

    private function syncPortalLink(User $user, array $data): void
    {
        Student::query()
            ->where('portal_user_id', $user->id)
            ->update(['portal_user_id' => null]);

        Guardian::query()
            ->where('portal_user_id', $user->id)
            ->update(['portal_user_id' => null]);

        if (($data['role'] ?? null) === User::ROLE_STUDENT && ! empty($data['student_id'])) {
            Student::query()
                ->whereKey($data['student_id'])
                ->update(['portal_user_id' => $user->id]);
        }

        if (($data['role'] ?? null) === User::ROLE_PARENT && ! empty($data['guardian_id'])) {
            Guardian::query()
                ->whereKey($data['guardian_id'])
                ->update([
                    'portal_user_id' => $user->id,
                    'is_portal_allowed' => true,
                ]);
        }
    }

    private function portalOptions(?User $user = null): array
    {
        $userId = $user?->id;

        $students = Student::query()
            ->where(function ($query) use ($userId) {
                $query->whereNull('portal_user_id');

                if ($userId) {
                    $query->orWhere('portal_user_id', $userId);
                }
            })
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get(['id', 'student_no', 'first_name', 'middle_name', 'last_name'])
            ->map(fn (Student $student) => [
                'id' => $student->id,
                'label' => "{$student->student_no} - {$student->last_name}, {$student->first_name}",
            ])
            ->values();

        $guardians = Guardian::query()
            ->with('student:id,student_no,first_name,last_name')
            ->where(function ($query) use ($userId) {
                $query->whereNull('portal_user_id');

                if ($userId) {
                    $query->orWhere('portal_user_id', $userId);
                }
            })
            ->orderBy('full_name')
            ->get(['id', 'student_id', 'full_name', 'relationship', 'portal_user_id'])
            ->map(fn (Guardian $guardian) => [
                'id' => $guardian->id,
                'label' => "{$guardian->full_name} ({$guardian->relationship}) - {$guardian->student?->student_no} {$guardian->student?->last_name}, {$guardian->student?->first_name}",
            ])
            ->values();

        return [
            'students' => $students,
            'guardians' => $guardians,
        ];
    }

    private function roles(): array
    {
        return [
            User::ROLE_ADMIN,
            User::ROLE_REGISTRAR,
            User::ROLE_CASHIER,
            User::ROLE_FACULTY,
            User::ROLE_STUDENT,
            User::ROLE_PARENT,
        ];
    }

    private function statuses(): array
    {
        return [
            User::STATUS_ACTIVE,
            User::STATUS_INACTIVE,
        ];
    }
}
