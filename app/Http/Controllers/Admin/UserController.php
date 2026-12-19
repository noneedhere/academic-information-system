<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Classroom;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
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

        return view('admin.users.create', compact('roles', 'classrooms'));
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

        User::create([
            'role_id' => $request->validated('role_id'),
            'classroom_id' => $classroomId,
            'name' => $request->validated('name'),
            'username' => $request->validated('username'),
            'email' => $request->validated('email'),
            'phone' => $request->validated('phone'),
            'address' => $request->validated('address'),
            'password' => Hash::make($request->validated('password')),
        ]);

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

        return view('admin.users.edit', compact('user', 'roles', 'classrooms'));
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

        return redirect()->route('admin.users.index')
            ->with('success', 'User updated successfully.');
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

        return redirect()->route('admin.users.index')
            ->with('success', 'User deleted successfully.');
    }
}
