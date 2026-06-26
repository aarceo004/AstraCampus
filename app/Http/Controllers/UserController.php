<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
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
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);

        User::create([
            ...$data,
            'password' => Hash::make($data['password']),
        ]);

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

        $user->update($data);

        return redirect()
            ->route('users.index')
            ->with('success', 'User updated successfully.');
    }

    private function validatedData(Request $request, ?User $user = null): array
    {
        return $request->validate([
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
        ]);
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
