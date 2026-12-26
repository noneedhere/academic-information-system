<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Material;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class MaterialController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Material::class);

        $user = Auth::user();
        $query = Material::with(['classroom', 'subject', 'teacher']);

        if ($user->isStudent()) {
            if ($user->classroom_id) {
                $query->where('classroom_id', $user->classroom_id);
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif ($user->isTeacher()) {
            $query->where('teacher_id', $user->id);
        }

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->subject_id);
        }
        if ($request->filled('classroom_id') && ! $user->isStudent()) {
            $query->where('classroom_id', $request->classroom_id);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $materials = $query->latest()->paginate(15)->withQueryString();
        $subjects = Subject::orderBy('name')->get();
        $classrooms = Classroom::with('academicYear')->orderBy('grade_level')->orderBy('name')->get();

        return view('materials.index', compact('materials', 'subjects', 'classrooms'));
    }

    public function create(): View
    {
        $this->authorize('create', Material::class);

        $classrooms = Classroom::with('academicYear')->orderBy('grade_level')->orderBy('name')->get();
        $subjects = Subject::orderBy('name')->get();

        return view('materials.create', compact('classrooms', 'subjects'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Material::class);

        $validated = $request->validate([
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,jpg,jpeg,png,webp', 'max:10240'],
            'external_url' => ['nullable', 'url', 'max:1000'],
        ]);

        if (! $request->hasFile('file') && empty($validated['external_url'])) {
            return back()->withInput()->withErrors([
                'file' => 'Please upload a learning file or provide an external resource link.',
            ]);
        }

        $filePath = $request->hasFile('file')
            ? $request->file('file')->store('learning-materials', 'public')
            : null;

        Material::create([
            'classroom_id' => $validated['classroom_id'],
            'subject_id' => $validated['subject_id'],
            'teacher_id' => Auth::id(),
            'title' => trim($validated['title']),
            'description' => $validated['description'] ?? null,
            'file_path' => $filePath,
            'external_url' => $validated['external_url'] ?? null,
        ]);

        return redirect()->route('materials.index')
            ->with('success', 'Learning material uploaded successfully.');
    }

    public function destroy(Material $material): RedirectResponse
    {
        $this->authorize('delete', $material);

        if ($material->file_path) {
            Storage::disk('public')->delete($material->file_path);
        }

        $material->delete();

        return redirect()->route('materials.index')
            ->with('success', 'Learning material deleted.');
    }
}
