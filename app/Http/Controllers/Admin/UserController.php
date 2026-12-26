<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportUsersRequest;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Classroom;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\UserImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    public function __construct(
        private UserImportService $userImportService,
        private AuditLogService $auditLogService,
    ) {}

    /**
     * Display a listing of all users with filters.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $query = User::with(['role', 'classroom']);

        // Filter by role
        if ($request->filled('role_id')) {
            $query->where('role_id', $request->role_id);
        }

        // Filter by classroom
        if ($request->filled('classroom_id')) {
            $query->where('classroom_id', $request->classroom_id);
        }

        // Search by name, username, or email
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->latest()
            ->paginate(15)
            ->withQueryString();

        $roles = Role::all();
        $classrooms = Classroom::with('academicYear')->orderBy('grade_level')->orderBy('name')->get();

        return view('admin.users.index', compact('users', 'roles', 'classrooms'));
    }

    /**
     * Show the form for creating a new user.
     */
    public function create(): View
    {
        $this->authorize('create', User::class);

        $roles = Role::all();
        $classrooms = Classroom::with('academicYear')->orderBy('grade_level')->orderBy('name')->get();
        $students = User::whereHas('role', fn ($q) => $q->where('slug', Role::STUDENT))
            ->with('classroom')
            ->orderBy('name')
            ->get();

        return view('admin.users.create', compact('roles', 'classrooms', 'students'));
    }

    /**
     * Store a newly created user.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $role = Role::find($request->validated('role_id'));
        $classroomId = ($role && $role->slug === Role::STUDENT)
            ? $request->validated('classroom_id')
            : null;

        $user = User::create([
            'role_id' => $request->validated('role_id'),
            'classroom_id' => $classroomId,
            'name' => $request->validated('name'),
            'username' => $request->validated('username'),
            'email' => $request->validated('email'),
            'phone' => $request->validated('phone'),
            'address' => $request->validated('address'),
            'password' => Hash::make($request->validated('password')),
        ]);

        if ($role && $role->slug === Role::PARENT) {
            $validChildIds = User::whereIn('id', $request->validated('children_ids', []))
                ->whereHas('role', fn ($q) => $q->where('slug', Role::STUDENT))
                ->pluck('id')
                ->all();
            $user->children()->sync($validChildIds);
        }

        $this->auditLogService->record(
            'user.created',
            $user,
            "Created user {$user->name} ({$user->email}) with role {$role?->name}.",
            ['role' => $role?->slug],
        );

        return redirect()->route('admin.users.index')
            ->with('success', 'User created successfully.');
    }

    /**
     * Show the form for editing the specified user.
     */
    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        $roles = Role::all();
        $classrooms = Classroom::with('academicYear')->orderBy('grade_level')->orderBy('name')->get();
        $students = User::whereHas('role', fn ($q) => $q->where('slug', Role::STUDENT))
            ->with('classroom')
            ->orderBy('name')
            ->get();
        $linkedChildrenIds = $user->children()->pluck('users.id')->all();

        return view('admin.users.edit', compact('user', 'roles', 'classrooms', 'students', 'linkedChildrenIds'));
    }

    /**
     * Update the specified user.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $role = Role::find($request->validated('role_id'));
        $classroomId = ($role && $role->slug === Role::STUDENT)
            ? $request->validated('classroom_id')
            : null;

        $data = [
            'role_id' => $request->validated('role_id'),
            'classroom_id' => $classroomId,
            'name' => $request->validated('name'),
            'username' => $request->validated('username'),
            'email' => $request->validated('email'),
            'phone' => $request->validated('phone'),
            'address' => $request->validated('address'),
        ];

        // Only update password if provided
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->validated('password'));
        }

        $user->update($data);

        if ($role && $role->slug === Role::PARENT) {
            $validChildIds = User::whereIn('id', $request->validated('children_ids', []))
                ->whereHas('role', fn ($q) => $q->where('slug', Role::STUDENT))
                ->pluck('id')
                ->all();
            $user->children()->sync($validChildIds);
        } else {
            $user->children()->detach();
        }

        $this->auditLogService->record(
            'user.updated',
            $user,
            "Updated user {$user->name} ({$user->email}).",
            ['role' => $role?->slug],
        );

        return redirect()->route('admin.users.index')
            ->with('success', 'User updated successfully.');
    }

    /**
     * Show the CSV bulk import form for users.
     */
    public function importForm(): View
    {
        $this->authorize('create', User::class);

        $classrooms = Classroom::with('academicYear')
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        return view('admin.users.import', compact('classrooms'));
    }

    /**
     * Download the sample CSV template for user imports.
     */
    public function downloadImportTemplate(): StreamedResponse
    {
        $this->authorize('create', User::class);

        return $this->userImportService->downloadTemplate();
    }

    /**
     * Process an uploaded CSV file to bulk import users.
     */
    public function import(ImportUsersRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $summary = $this->userImportService->importFromCsv(
            $request->file('file'),
            $request->validated('default_password'),
            (bool) $request->validated('skip_duplicates', false),
        );

        $imported = $summary['imported'];
        $skipped = $summary['skipped'];
        $failed = $summary['failed'];

        if ($imported > 0) {
            $this->auditLogService->record(
                'user.imported',
                null,
                "Bulk imported {$imported} user(s) via CSV.",
                ['imported' => $imported, 'skipped' => $skipped, 'failed' => $failed],
            );
        }

        if ($failed > 0) {
            $message = "Import completed with issues: {$imported} imported, {$skipped} skipped, {$failed} failed.";

            return redirect()->route('admin.users.import')
                ->with('warning', $message)
                ->with('import_summary', $summary);
        }

        if ($imported === 0 && $skipped > 0) {
            return redirect()->route('admin.users.import')
                ->with('info', "No new users were imported — all {$skipped} ".Str::plural('row', $skipped).' matched existing accounts.')
                ->with('import_summary', $summary);
        }

        $message = "Imported {$imported} ".Str::plural('user', $imported).' successfully.';
        if ($skipped > 0) {
            $message .= " ({$skipped} ".Str::plural('duplicate', $skipped).' skipped.)';
        }

        return redirect()->route('admin.users.index')
            ->with('success', $message);
    }

    /**
     * Remove the specified user (soft delete).
     */
    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        // Prevent self-deletion
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        // Check for related records that would violate FK constraints
        if ($user->attendances()->exists() || $user->recordedAttendances()->exists()) {
            return back()->with('error',
                "Cannot delete {$user->name}: they have existing attendance records. Remove their attendance data first.");
        }

        if ($user->bills()->exists()) {
            return back()->with('error',
                "Cannot delete {$user->name}: they have existing bill records. Remove their bills first.");
        }

        if ($user->homeroomClassrooms()->exists()) {
            return back()->with('error',
                "Cannot delete {$user->name}: they are assigned as a homeroom teacher. Reassign their classroom first.");
        }

        $user->delete();

        $this->auditLogService->record(
            'user.deleted',
            $user,
            "Deleted user {$user->name} ({$user->email}).",
        );

        return redirect()->route('admin.users.index')
            ->with('success', 'User deleted successfully.');
    }
}
