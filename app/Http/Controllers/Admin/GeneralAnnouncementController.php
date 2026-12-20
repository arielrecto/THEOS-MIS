<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Models\Classroom;
use App\Models\Attachment;
use App\Models\Announcement;
use Illuminate\Http\Request;
use App\Actions\NotificationActions;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use App\Models\GeneralAnnouncement;
use App\Http\Controllers\Controller;

class GeneralAnnouncementController extends Controller
{
    protected $notificationActions;

    public function __construct(NotificationActions $notificationActions)
    {
        $this->notificationActions = $notificationActions;
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $announcements = GeneralAnnouncement::with('postedBy')->latest()->paginate(10)->withQueryString();

        $classroomAnnouncements = Announcement::with(['classroom.subject', 'classroom.teacher', 'postedBy'])
            ->latest()
            ->paginate(10, ['*'], 'classroom_page')
            ->withQueryString();

        return view('users.admin.announcement.index', compact('announcements', 'classroomAnnouncements'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $classrooms = Classroom::where('is_archived', false)
            ->with(['subject', 'strand', 'teacher', 'academicYear'])
            ->orderBy('name')
            ->get();

        return view('users.admin.announcement.create', compact('classrooms'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required',
            'description' => 'required',
            // Classroom announcements have no draft state: they are visible as soon as they are saved.
            'is_posted' => [Rule::requiredIf(fn() => $request->filled('classroom_ids'))],
            'classroom_ids' => 'nullable|array',
            'classroom_ids.*' => ['integer', Rule::exists('classrooms', 'id')->where(fn($query) => $query->where('is_archived', false))],
        ], [
            'is_posted.required' => 'Check "Is Posted" to post this announcement to the assigned classrooms.',
            'classroom_ids.*.exists' => 'One of the assigned classrooms is no longer available.',
        ]);

        $imagePath = null;

        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $imagePath = $image->storeAs('public/announcements', $image->getClientOriginalName());
        }

        $image = $imagePath ? asset('storage/' . str_replace('public/', '', $imagePath)) : null;

        $files = collect($request->file('attachments', []))->map(fn($file) => [
            'file_dir' => asset('storage/' . str_replace('public/', '', $file->storeAs('public/announcements', $file->getClientOriginalName()))),
            'file_name' => $file->getClientOriginalName(),
            'file_type' => $file->getClientOriginalExtension(),
            'file_size' => $file->getSize(),
        ]);

        // Assigned to classrooms: classroom announcements only, never a general one.
        if ($request->filled('classroom_ids')) {
            return $this->storeForClassrooms($request, $image, $files);
        }

        $announcement = GeneralAnnouncement::create([
            'title' => $request->title,
            'description' => $request->description,
            'posted_by' => auth()->user()->id,
            'is_posted' => $request->is_posted == 'on' ? true : false,
            'image' => $image,
        ]);

        $files->each(fn($file) => $announcement->attachments()->create($file));

        // Send notification if announcement is posted
        if ($announcement->is_posted) {
            $notificationData = [
                'header' => 'New Announcement',
                'message' => "New announcement: {$announcement->title}",
                'type' => 'announcement',
                'url' => route('student.announcements.show', ['id' => $announcement->id, 'type' => 'general'])
            ];

            // Notify all users except admins
            $users = \App\Models\User::whereDoesntHave('roles', function ($query) {
                $query->where('name', 'admin');
            })->get();

            $this->notificationActions->notifyUsers($users, $notificationData, $announcement);
        }

        return redirect()
            ->route('admin.general-announcements.index')
            ->with('success', 'Announcement created successfully');
    }

    /**
     * Post one announcement to each assigned classroom and notify its students and teacher.
     */
    private function storeForClassrooms(Request $request, ?string $image, $files)
    {
        $classrooms = Classroom::with('classroomStudents')->findMany($request->classroom_ids);

        DB::transaction(function () use ($request, $classrooms, $image, $files) {
            $notified = collect();

            foreach ($classrooms as $classroom) {
                $announcement = $classroom->announcements()->create([
                    'title' => $request->title,
                    'description' => $request->description,
                    'file_dir' => $image,
                    'posted_by' => auth()->id(),
                ]);

                $files->each(fn($file) => $announcement->attachments()->create($file));

                // Someone in several assigned classrooms is notified once.
                foreach ([
                    'student.announcements.show' => ['id', $classroom->classroomStudents->pluck('student_id')],
                    'teacher.announcements.show' => ['announcement', collect([$classroom->teacher_id])],
                ] as $route => [$parameter, $userIds]) {
                    $userIds = $userIds->diff($notified);
                    $notified = $notified->merge($userIds);

                    $this->notificationActions->notifyUsers(User::findMany($userIds), [
                        'header' => 'New Classroom Announcement',
                        'message' => "New announcement: {$announcement->title}",
                        'type' => 'announcement',
                        'url' => route($route, [$parameter => $announcement->id, 'type' => 'classroom']),
                    ], $announcement);
                }
            }
        });

        return redirect()
            ->route('admin.general-announcements.index', ['activeTab' => 1])
            ->with('success', 'Announcement posted to ' . $classrooms->count() . ' ' . str('classroom')->plural($classrooms->count()) . '.');
    }

    public function destroyClassroom(Announcement $announcement)
    {
        $announcement->delete();

        return redirect()
            ->route('admin.general-announcements.index', ['activeTab' => 1])
            ->with('success', 'Classroom announcement deleted.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $announcement = GeneralAnnouncement::findOrFail($id);
        return view('users.admin.announcement.show', compact('announcement'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $announcement = GeneralAnnouncement::findOrFail($id);
        return view('users.admin.announcement.edit', compact('announcement'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $request->validate([
            'title' => 'required',
            'description' => 'required',
            'is_posted' => 'nullable',
        ]);

        $announcement = GeneralAnnouncement::findOrFail($id);
        $wasPosted = $announcement->is_posted;

        $announcement->update([
            'title' => $request->title,
            'description' => $request->description,
            'is_posted' => $request->is_posted == 'on' ? true : false,
        ]);

        // Send notification if announcement is newly posted
        if (!$wasPosted && $announcement->is_posted) {
            $notificationData = [
                'header' => 'New Announcement',
                'message' => "New announcement: {$announcement->title}",
                'type' => 'announcement',
                'url' => route('student.announcements.show', ['id' => $announcement->id, 'type' => 'general'])
            ];

            // Notify all users except admins
            $users = \App\Models\User::whereDoesntHave('roles', function ($query) {
                $query->where('name', 'admin');
            })->get();

            $this->notificationActions->notifyUsers($users, $notificationData, $announcement);
        }

        return redirect()
            ->route('admin.general-announcements.index')
            ->with('success', 'Announcement updated successfully');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $announcement = GeneralAnnouncement::findOrFail($id);
        $announcement->delete();
        return redirect()->route('admin.general-announcements.index')->with('success', 'Announcement deleted successfully');
    }

    public function toggle(string $id)
    {
        $announcement = GeneralAnnouncement::findOrFail($id);
        $wasPosted = $announcement->is_posted;

        $announcement->is_posted = !$announcement->is_posted;
        $announcement->save();

        // Send notification if announcement is newly posted
        if (!$wasPosted && $announcement->is_posted) {
            $notificationData = [
                'header' => 'New Announcement',
                'message' => "New announcement: {$announcement->title}",
                'type' => 'announcement',
                'url' => route('student.announcements.show', ['id' => $announcement->id, 'type' => 'general'])
            ];

            // Notify all users except admins
            $users = \App\Models\User::whereDoesntHave('roles', function ($query) {
                $query->where('name', 'admin');
            })->get();

            $this->notificationActions->notifyUsers($users, $notificationData, $announcement);
        }

        return back()->with('success', 'Announcement toggled successfully');
    }
}
