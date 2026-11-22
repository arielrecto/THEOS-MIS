<?php

namespace App\Http\Controllers\HR;

use App\Models\User;
use App\Enums\UserRoles;
use App\Models\Profile;
use App\Models\Department;
use App\Models\JobPosition;
use App\Models\JobApplicant;
use Illuminate\Http\Request;
use App\Models\EmployeeProfile;
use App\Mail\EmployeeCredentials;
use Spatie\Permission\Models\Role;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $employees = $this->filteredEmployees($request)->latest()->paginate(10)->withQueryString();

        $departments = Department::all();
        $positions = JobPosition::all();

        return view('users.hr.employees.index', compact('employees', 'departments', 'positions'));
    }

    /**
     * Printable / PDF report of the employees matching the current index filters.
     */
    public function printList(Request $request)
    {
        $employees = $this->filteredEmployees($request)->latest()->get();

        $department = $request->filled('department') ? Department::find($request->department) : null;
        $position = $request->filled('position') ? JobPosition::find($request->position) : null;

        return view('users.hr.employees.print-list', compact('employees', 'department', 'position'));
    }

    /**
     * Employee query with the HR list filters applied (name search, department, position).
     * Shared by the employee list, the archive, and their printable reports so they always agree.
     */
    private function filteredEmployees(Request $request, bool $archived = false)
    {
        return EmployeeProfile::with(['user', 'position', 'position.department'])
            ->when(
                $archived,
                fn($q) => $q->where('status', 'archived'),
                fn($q) => $q->current()
            )
            ->when($request->filled('search'), fn($q) => $q->where(fn($name) =>
                $name->where('first_name', 'like', "%{$request->search}%")
                     ->orWhere('last_name', 'like', "%{$request->search}%")
            ))
            ->when($request->filled('department'), fn($q) =>
                $q->whereHas('position.department', fn($dept) => $dept->where('id', $request->department))
            )
            ->when($request->filled('position'), fn($q) => $q->where('job_position_id', $request->position));
    }

    // Archive Index - Show all archived employees
    public function archiveIndex(Request $request)
    {
        $employees = $this->filteredEmployees($request, archived: true)->latest('updated_at')->paginate(10)->withQueryString();

        $departments = Department::all();
        $positions = JobPosition::all();

        return view('users.hr.archive.index', compact('employees', 'departments', 'positions'));
    }

    public function printArchived(Request $request)
    {
        $employees = $this->filteredEmployees($request, archived: true)->latest('updated_at')->get();

        return view('users.hr.archive.print', compact('employees'));
    }

    // Restore archived employee
    public function restoreArchive(EmployeeProfile $employee)
    {
        try {
            if ($employee->status !== 'archived') {
                return redirect()
                    ->back()
                    ->with('error', 'Employee is not archived');
            }

            $employee->update([
                'status' => 'active'
            ]);

            return redirect()
                ->route('hr.employees.archived')
                ->with('message', 'Employee restored successfully');
        } catch (\Exception $e) {
            report($e);
            return redirect()
                ->back()
                ->with('error', 'Failed to restore employee: ' . $e->getMessage());
        }
    }

    public function create(Request $request)
    {
        $applicant = null;
        if ($request->filled('applicant')) {
            $applicant = JobApplicant::with('position.department')->findOrFail($request->applicant);
        }

        $positions = JobPosition::with('department')->get();

        $departments = Department::all();

        return view('users.hr.employees.create', compact('applicant', 'positions', 'departments'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'required|string|max:20',
            'address' => 'required|string',
            'date_of_birth' => 'required|date',
            'job_position_id' => 'required|exists:job_positions,id',
            'photo' => 'nullable|image|max:2048',
            'salary' => 'required|numeric|min:0',
            'leave_credit' => 'required|numeric|min:0'
        ]);

        $password = $validated['first_name'] . '123';

        // Create user account
        $user = User::create([
            'name' => $validated['first_name'] . ' ' . $validated['last_name'],
            'email' => $validated['email'],
            'password' => Hash::make($password)
        ]);

        $user->assignRole('employee');

        // Create employee profile
        $employee = EmployeeProfile::create([
            'user_id' => $user->id,
            'job_position_id' => $validated['job_position_id'],
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'phone' => $validated['phone'],
            'address' => $validated['address'],
            'date_of_birth' => $validated['date_of_birth'],
            'salary' => $validated['salary'],
            'leave_credit' => $validated['leave_credit']
        ]);

        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('employees', 'public');
            $employee->update(['photo' => $path]);
        }

        if ($request->filled('applicant_id')) {
            $applicant = JobApplicant::find($request->applicant_id);
            if ($applicant) {
                $applicant->update(['status' => 'hired']);
            }
        }

        // Send credentials email
        try {
            Mail::to($user->email)
                ->send(new EmployeeCredentials($user, $password));
        } catch (\Exception $e) {
            report($e);
        }

        return redirect()
            ->route('hr.employees.index')
            ->with('success', 'Employee created successfully');
    }

    public function show(EmployeeProfile $employee)
    {
        $employee->load(['user', 'position']);
        return view('users.hr.employees.show', compact('employee'));
    }

    public function edit(EmployeeProfile $employee)
    {
        $employee->load(['user', 'position.department']);
        $positions = JobPosition::with('department')->get();
        $departments = Department::all();

        return view('users.hr.employees.edit', compact('employee', 'positions', 'departments'));
    }

    public function update(Request $request, EmployeeProfile $employee)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $employee->user_id,
            'phone' => 'required|string|max:20',
            'address' => 'required|string',
            'date_of_birth' => 'required|date',
            'job_position_id' => 'required|exists:job_positions,id',
            'photo' => 'nullable|image|max:2048',
            'salary' => 'required|numeric|min:0',
            'leave_credit' => 'required|numeric|min:0',
            'status' => 'nullable'
        ]);

        // Update user
        $employee->user->update([
            'name' => $validated['first_name'] . ' ' . $validated['last_name'],
            'email' => $validated['email']
        ]);

        // Update employee
        $employee->update([
            'job_position_id' => $validated['job_position_id'],
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'phone' => $validated['phone'],
            'address' => $validated['address'],
            'date_of_birth' => $validated['date_of_birth'],
            'salary' => $validated['salary'],
            'leave_credit' => $validated['leave_credit'],
            'status' => $request->has('status') ? 'active' : 'inactive'
        ]);

        if ($request->hasFile('photo')) {
            if ($employee->photo) {
                Storage::disk('public')->delete($employee->photo);
            }
            $path = $request->file('photo')->store('employees', 'public');
            $employee->update(['photo' => $path]);
        }

        return redirect()
            ->route('hr.employees.show', $employee)
            ->with('success', 'Employee updated successfully');
    }

    public function destroy(EmployeeProfile $employee)
    {
        if ($employee->photo) {
            Storage::disk('public')->delete($employee->photo);
        }

        $employee->user->delete();
        $employee->delete();

        return redirect()
            ->route('hr.employees.index')
            ->with('success', 'Employee deleted successfully');
    }

    public function toggleTeacher(EmployeeProfile $employee)
    {
        try {
            $user = $employee->user;

            if ($user->hasRole('teacher')) {
                $user->removeRole('teacher');
                $message = 'Teacher role removed successfully';
            } else {
                $user->assignRole('teacher');

                if (!$user->profile) {
                    Profile::create([
                        'user_id' => $user->id,
                        'first_name' => $employee->first_name,
                        'last_name' => $employee->last_name,
                        'address' => $employee->address,
                        'contact_no' => $employee->phone,
                        'image' => $employee->photo
                    ]);
                }

                $message = 'Teacher role and profile created successfully';
            }

            return redirect()
                ->back()
                ->with('message', $message);
        } catch (\Exception $e) {
            report($e);
            return redirect()
                ->back()
                ->with('error', 'Failed to update teacher role: ' . $e->getMessage());
        }
    }

    public function toggleRegistrar(EmployeeProfile $employee)
    {
        try {
            $user = $employee->user;

            if ($user->hasRole('registrar')) {
                $user->removeRole('registrar');
                $message = 'Registrar role removed successfully';
            } else {
                $user->assignRole('registrar');

                if (!$user->profile) {
                    Profile::create([
                        'user_id' => $user->id,
                        'first_name' => $employee->first_name,
                        'last_name' => $employee->last_name,
                        'address' => $employee->address,
                        'contact_no' => $employee->phone,
                        'image' => $employee->photo
                    ]);
                }

                $message = 'Registrar role and profile created successfully';
            }

            return redirect()
                ->back()
                ->with('message', $message);
        } catch (\Exception $e) {
            report($e);
            return redirect()
                ->back()
                ->with('error', 'Failed to update registrar role: ' . $e->getMessage());
        }
    }

    public function toggleArchive(EmployeeProfile $employee)
    {
        try {
            $employee->update([
                'status' => 'archived'
            ]);

            $message = 'Employee archived successfully';

            return redirect()
                ->back()
                ->with('message', $message);
        } catch (\Exception $e) {
            report($e);
            return redirect()
                ->back()
                ->with('error', 'Failed to update archived status: ' . $e->getMessage());
        }
    }

    public function toggleHR(EmployeeProfile $employee)
    {
        try {
            $user = $employee->user;

            // Role name comes from the UserRoles enum ('human-resource'), the same one the HR portal's route guard checks.
            $hrRole = UserRoles::HUMAN_RESOURCE->value;

            if ($user->hasRole($hrRole)) {
                $user->removeRole($hrRole);
                $message = 'HR role removed successfully';
            } else {
                $user->assignRole($hrRole);
                $message = 'HR role assigned successfully';
            }

            return redirect()
                ->back()
                ->with('message', $message);
        } catch (\Exception $e) {
            report($e);
            return redirect()
                ->back()
                ->with('error', 'Failed to update HR role: ' . $e->getMessage());
        }
    }

    public function print($id)
    {
        $employee = EmployeeProfile::findOrFail($id);
        return view('users.hr.employees.print', compact('employee'));
    }
}
