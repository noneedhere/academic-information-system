<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Classroom;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function __construct(
        private AuditLogService $auditLogService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Announcement::class);

        $user = Auth::user();

        $query = Announcement::with(['author.role', 'classroom'])
            ->visibleTo($user);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%");
            });
        }

        if ($request->boolean('calendar_only')) {
            $query->whereNotNull('event_date');
        }

        $announcements = $query->orderByDesc('is_pinned')
            ->latest('published_at')
            ->paginate(12)
            ->withQueryString();

        $upcomingEvents = Announcement::visibleTo($user)
            ->whereNotNull('event_date')
            ->whereDate('event_date', '>=', today()->toDateString())
            ->orderBy('event_date')
            ->limit(6)
            ->get();

        return view('announcements.index', compact('announcements', 'upcomingEvents'));
    }

    public function create(): View
    {
        $this->authorize('create', Announcement::class);

        $classrooms = Classroom::with('academicYear')->orderBy('grade_level')->orderBy('name')->get();

        return view('announcements.create', compact('classrooms'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Announcement::class);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'content' => ['required', 'string', 'max:5000'],
            'target_role' => ['required', 'in:all,teacher,student,parent'],
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
            'event_date' => ['nullable', 'date', 'date_format:Y-m-d'],
            'is_pinned' => ['nullable', 'boolean'],
        ]);

        $announcement = Announcement::create([
            'author_id' => Auth::id(),
            'title' => trim($validated['title']),
            'content' => trim($validated['content']),
            'target_role' => $validated['target_role'],
            'classroom_id' => $validated['classroom_id'] ?? null,
            'event_date' => $validated['event_date'] ?? null,
            'is_pinned' => (bool) ($validated['is_pinned'] ?? false),
            'published_at' => now(),
        ]);

        $this->auditLogService->record(
            'announcement.created',
            $announcement,
            "Published announcement '{$announcement->title}' (target: {$announcement->targetLabel()}).",
            ['target_role' => $announcement->target_role, 'pinned' => $announcement->is_pinned],
        );

        return redirect()->route('announcements.index')
            ->with('success', 'Announcement published successfully.');
    }

    public function edit(Announcement $announcement): View
    {
        $this->authorize('update', $announcement);

        $classrooms = Classroom::with('academicYear')->orderBy('grade_level')->orderBy('name')->get();

        return view('announcements.edit', compact('announcement', 'classrooms'));
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $this->authorize('update', $announcement);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'content' => ['required', 'string', 'max:5000'],
            'target_role' => ['required', 'in:all,teacher,student,parent'],
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
            'event_date' => ['nullable', 'date', 'date_format:Y-m-d'],
            'is_pinned' => ['nullable', 'boolean'],
        ]);

        $announcement->update([
            'title' => trim($validated['title']),
            'content' => trim($validated['content']),
            'target_role' => $validated['target_role'],
            'classroom_id' => $validated['classroom_id'] ?? null,
            'event_date' => $validated['event_date'] ?? null,
            'is_pinned' => (bool) ($validated['is_pinned'] ?? false),
        ]);

        return redirect()->route('announcements.index')
            ->with('success', 'Announcement updated successfully.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $this->authorize('delete', $announcement);

        $announcement->delete();

        return redirect()->route('announcements.index')
            ->with('success', 'Announcement deleted.');
    }
}
