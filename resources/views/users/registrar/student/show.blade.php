<x-dashboard.registrar.base>
    <x-dashboard.page-title :title="'Student Record'" :back_url="route('registrar.students.index')" />
    <x-notification-message />

    <!-- Student Profile Header -->
    <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
            <div class="md:col-span-2 flex justify-center md:justify-start">
                <div class="avatar">
                    <div class="w-24 h-24 rounded-full ring-2 ring-accent ring-offset-2 overflow-hidden">
                        @if($student->profilePicture)
                            <img class="object-cover w-full h-full"
                                 src="{{ \App\Support\PublicFile::url($student->profilePicture->file_dir) }}"
                                 alt="Profile Photo">
                        @else
                            <img class="object-cover w-full h-full"
                                 src="https://ui-avatars.com/api/?name={{ urlencode($student->name) }}"
                                 alt="Profile Photo">
                        @endif
                    </div>
                </div>
            </div>

            <div class="md:col-span-4 flex flex-col justify-center min-w-0">
                <h2 class="text-2xl font-bold truncate">{{ $student->name }}</h2>
                <div class="flex flex-wrap items-center gap-2 mt-1">
                    <p class="text-gray-600 text-xs">LRN: {{ $student->studentProfile?->lrn ?? 'N/A' }}</p>
                    @if ($student->studentProfile)
                        @if ($student->studentProfile->is_lrn_verified)
                            <span class="badge badge-success badge-sm h-auto py-0.5">Verified from DepEd LIS</span>
                        @else
                            <span class="badge badge-warning badge-sm h-auto py-0.5">Pending - For LIS Verification</span>
                        @endif
                        <button type="button" class="btn btn-xs btn-outline btn-accent"
                            onclick="document.getElementById('verify_lrn_modal').showModal()">
                            <i class="fi fi-rr-edit"></i> Edit LRN
                        </button>
                    @endif
                </div>

                <div class="mt-3 flex flex-col sm:flex-row sm:items-center gap-2">
                    <p class="text-xs text-gray-500">
                        <span class="font-medium">Contact:</span>
                        <span class="ml-1">{{ $student?->studentProfile?->contact_number ?? 'N/A' }}</span>
                    </p>

                    <p class="text-sm text-gray-500">
                        <span class="font-medium">Email:</span>
                        <span class="ml-1 truncate">{{ $student?->email ?? 'N/A' }}</span>
                    </p>
                </div>
            </div>

            <div class="md:col-span-6 flex flex-col gap-2">
                <!-- Mobile: Stack buttons vertically -->
                <div class="flex flex-col md:flex-row gap-2 md:justify-end">
                    @php $gradesReleased = $student->studentProfile?->grades_released ?? false; @endphp
                    <form method="POST" action="{{ route('registrar.students.toggle-grades-release', $student->id) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit"
                                class="btn btn-sm w-full md:w-48 {{ $gradesReleased ? 'btn-success' : 'btn-warning' }}">
                            <i class="fi fi-rr-{{ $gradesReleased ? 'eye' : 'eye-crossed' }} mr-2"></i>
                            {{ $gradesReleased ? 'Hide Grades' : 'Release Grades' }}
                        </button>
                    </form>
                    <a href="{{ route('registrar.students.data-report', $student->id) }}"
                       target="_blank"
                       class="btn btn-outline btn-accent btn-sm w-full md:w-40">
                        <i class="fi fi-rr-document mr-2"></i>
                        Data Report
                    </a>
                    <a href="{{ route('registrar.students.good-moral', $student->id) }}"
                       target="_blank"
                       class="btn btn-outline btn-accent btn-sm w-full md:w-40">
                        <i class="fi fi-rr-diploma mr-2"></i>
                        Good Moral
                    </a>
                    <a href="{{ route('registrar.students.form-137', $student->id) }}"
                       target="_blank"
                       class="btn btn-outline btn-accent btn-sm w-full md:w-40">
                        <i class="fi fi-rr-document mr-2"></i>
                        Form 137
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Student Information -->
        <div class="col-span-1 lg:col-span-4">
            <div class="bg-white rounded-lg shadow-lg p-4 lg:p-6 mb-6">
                <h3 class="text-lg font-bold mb-4">Personal Information</h3>

                <div class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <p class="text-sm font-medium text-gray-500">Date of Birth</p>
                            <p class="mt-1">{{ $student?->studentProfile?->birthdate ?? 'N/A' }}</p>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-500">Contact</p>
                            <p class="mt-1">{{ $student?->studentProfile?->contact_number ?? 'N/A' }}</p>
                        </div>
                    </div>

                    <div>
                        <p class="text-sm font-medium text-gray-500">Address</p>
                        <p class="mt-1 break-words">
                            {{ $student?->studentProfile?->street ?? '' }}
                            {{ $student?->studentProfile?->barangay ?? '' }}
                            {{ $student?->studentProfile?->city ?? '' }}
                            {{ $student?->studentProfile?->province ?? '' }}
                        </p>
                    </div>

                    <div class="pt-4 border-t">
                        <p class="text-sm font-medium text-gray-500">Parent/Guardian</p>
                        <p class="mt-1 font-medium">{{ $student?->studentProfile?->parent_name ?? 'N/A' }}</p>
                        <p class="text-sm text-gray-500">{{ $student?->studentProfile?->relationship ?? 'N/A' }}</p>
                    </div>
                </div>
            </div>

            <!-- Submitted Requirements Card -->
            <div class="bg-white rounded-lg shadow-lg p-4 lg:p-6 mb-6">
                <h3 class="text-lg font-bold mb-4">Submitted Requirements</h3>

                <ul class="divide-y">
                    @foreach ($requirements as $requirement)
                        @php $file = $requirement['file']; @endphp
                        <li class="py-3" x-data="{ viewed: false }">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-sm font-medium text-gray-800">{{ $requirement['document']->label() }}</p>
                                @if (!$file)
                                    <span class="badge badge-error badge-sm">Missing</span>
                                @elseif ($file->verified_at)
                                    <span class="badge badge-success badge-sm">Verified</span>
                                @else
                                    <span class="badge badge-warning badge-sm">Pending</span>
                                @endif
                            </div>

                            @if ($file)
                                <div class="flex items-center justify-between gap-2 mt-2">
                                    <a href="{{ \App\Support\PublicFile::url($file->file_dir) }}" target="_blank" @click="viewed = true"
                                        class="text-sm text-accent underline">View</a>

                                    @unless ($file->verified_at)
                                        <form method="POST" action="{{ route('registrar.students.requirements.verify', [$student->id, $file->id]) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-xs btn-success" :disabled="!viewed"
                                                :title="viewed ? '' : 'View the file first'">Verified</button>
                                        </form>
                                    @endunless
                                </div>
                            @endif
                        </li>
                    @endforeach

                    @foreach ($otherFiles as $file)
                        <li class="py-3 flex items-center justify-between gap-2">
                            <p class="text-sm text-gray-600 truncate">{{ $file->file_name }}</p>
                            <a href="{{ \App\Support\PublicFile::url($file->file_dir) }}" target="_blank" class="text-sm text-accent underline">View</a>
                        </li>
                    @endforeach
                </ul>
            </div>

            <!-- Payment Summary Card -->
            <div class="bg-white rounded-lg shadow-lg p-4 lg:p-6">
                <h3 class="text-lg font-bold mb-4">Payment Summary</h3>

                <div class="grid grid-cols-2 gap-4">
                    <div class="bg-success/10 rounded-lg p-4">
                        <p class="text-xs text-gray-600 mb-1">Total Paid</p>
                        <p class="text-xl font-bold text-success">
                            ₱{{ number_format($paymentStats['total_paid'], 2) }}
                        </p>
                    </div>

                    <div class="bg-warning/10 rounded-lg p-4">
                        <p class="text-xs text-gray-600 mb-1">Pending</p>
                        <p class="text-xl font-bold text-warning">
                            ₱{{ number_format($paymentStats['total_pending'], 2) }}
                        </p>
                    </div>
                </div>

                <div class="mt-4 pt-4 border-t">
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-600">Total Fees:</span>
                        <span class="font-bold">₱{{ number_format($paymentStats['total_fees'], 2) }}</span>
                    </div>
                    <div class="flex items-center justify-between mt-2 mb-2">
                        <span class="text-sm text-gray-600">Remaining Balance:</span>
                        <span class="font-bold">₱{{ number_format($paymentStats['balance'], 2) }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-600">Total Payments:</span>
                        <span class="font-bold">{{ $paymentStats['total_count'] }}</span>
                    </div>
                    <div class="flex items-center justify-between mt-2">
                        <span class="text-sm text-gray-600">Payment Rate:</span>
                        <span class="font-bold {{ $paymentStats['payment_rate'] >= 80 ? 'text-success' : 'text-warning' }}">
                            {{ number_format($paymentStats['payment_rate'], 1) }}%
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content Area -->
        <div class="col-span-1 lg:col-span-8 space-y-6">
            <!-- Academic Records -->
            <div class="bg-white rounded-lg shadow-lg overflow-hidden">
                <div class="p-4 border-b">
                    <form method="GET" class="flex flex-col sm:flex-row sm:items-center gap-3">
                        <div class="form-control w-full sm:w-auto">
                            <select name="academic_year"
                                    onchange="this.form.submit()"
                                    class="select select-bordered w-full">
                                <option value="">{{ __('All Academic Years') }}</option>
                                @foreach($academicYears as $year)
                                    <option value="{{ $year->id }}"
                                            {{ request('academic_year') == $year->id ? 'selected' : '' }}>
                                        {{ $year->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        @if(request('academic_year'))
                            <a href="{{ route('registrar.students.show', $student->id) }}"
                               class="btn btn-ghost btn-sm">
                                <i class="fi fi-rr-refresh mr-2"></i>
                                Clear
                            </a>
                        @endif
                    </form>
                </div>

                <div class="p-6">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-lg font-bold">Academic Records</h3>
                        @if(request('academic_year'))
                            <span class="badge badge-accent">
                                {{ $academicYears->find(request('academic_year'))->name }}
                            </span>
                        @endif
                    </div>

                    <!-- Enrolled Subjects -->
                    <div class="bg-base-100 rounded-lg shadow-sm p-4 mb-6">
                        <h4 class="text-base font-medium mb-3">Enrolled Subjects</h4>

                        @php
                            $profile = $student?->studentProfile;
                            $selectedRecord = null;
                            if($profile) {
                                if(request('academic_year')) {
                                    $selectedRecord = $profile->academicRecords->firstWhere('academic_year_id', request('academic_year'));
                                }
                                $selectedRecord = $selectedRecord ?? $profile->academicRecords->sortByDesc('id')->first();
                            }
                        @endphp

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @php
                                $studentClassrooms = $student->asStudentClassrooms ?? collect();
                            @endphp

                            @forelse($studentClassrooms as $classroomStudent)
                                @php
                                    $classroom = $classroomStudent->classroom ?? $classroomStudent;
                                    $subject = $classroom->subject ?? null;
                                    $matchedGrade = null;
                                    if ($selectedRecord && $selectedRecord->grades && $subject) {
                                        $matchedGrade = $selectedRecord->grades->firstWhere('subject', $subject->name);
                                    }
                                @endphp

                                <div class="flex items-center justify-between bg-white rounded-md p-3 border">
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium text-gray-800 truncate">
                                            {{ $subject->name ?? ($classroom->name ?? 'N/A') }}
                                        </p>
                                        <p class="text-xs text-gray-500 truncate">
                                            {{ $classroom->name ?? 'N/A' }}
                                        </p>
                                    </div>

                                    <div class="text-right">
                                        @if($matchedGrade)
                                            <div class="text-sm font-semibold {{ $matchedGrade->grade >= 75 ? 'text-success' : 'text-error' }}">
                                                {{ number_format($matchedGrade->grade, 1) }}
                                            </div>
                                            <span class="badge badge-xs {{ $matchedGrade->grade >= 75 ? 'badge-success' : 'badge-error' }}">
                                                {{ $matchedGrade->remarks ?? 'N/A' }}
                                            </span>
                                        @else
                                            <div class="text-sm text-gray-400">—</div>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="col-span-2 text-sm text-gray-500 text-center py-4">
                                    No enrolled classrooms found
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- Academic Records Table -->
                    <div class="hidden md:block">
                        @forelse($student?->studentProfile?->academicRecords ?? [] as $record)
                            <div class="mb-8 last:mb-0">
                                <div class="flex justify-between items-center mb-4">
                                    <div>
                                        <h4 class="text-lg font-medium">Grade {{ $record?->grade_level ?? 'N/A' }}</h4>
                                        <p class="text-sm text-gray-600">{{ $record?->academicYear?->name ?? 'N/A' }}</p>
                                    </div>
                                    <div class="flex items-center gap-4">
                                        <div class="text-right">
                                            <span class="text-2xl font-bold {{ $record?->average >= 75 ? 'text-success' : 'text-error' }}">
                                                {{ number_format($record?->average ?? 0, 1) }}%
                                            </span>
                                            <div class="text-sm text-gray-500">Average</div>
                                        </div>
                                        <a href="{{ route('registrar.students.print', ['student' => $student->id, 'record' => $record->id]) }}"
                                           target="_blank"
                                           class="btn btn-ghost btn-sm">
                                            <i class="fi fi-rr-print mr-2"></i>
                                            Print
                                        </a>
                                    </div>
                                </div>

                                <div class="overflow-x-auto bg-base-100 rounded-lg border">
                                    <table class="table table-zebra w-full">
                                        <thead>
                                            <tr>
                                                <th>Subject</th>
                                                <th class="text-right">Grade</th>
                                                <th class="text-right">Remarks</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($record?->grades ?? [] as $grade)
                                                <tr>
                                                    <td>{{ $grade?->subject ?? 'N/A' }}</td>
                                                    <td class="text-right font-medium">
                                                        {{ number_format($grade?->grade ?? 0, 1) }}
                                                    </td>
                                                    <td class="text-right">
                                                        <span class="badge {{ $grade?->grade >= 75 ? 'badge-success' : 'badge-error' }}">
                                                            {{ $grade?->remarks ?? 'N/A' }}
                                                        </span>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-8">
                                <i class="fi fi-rr-book-open-cover text-4xl text-gray-400 mb-3"></i>
                                <p class="text-gray-500">No academic records found</p>
                            </div>
                        @endforelse
                    </div>

                    <!-- Mobile View -->
                    <div class="md:hidden space-y-4">
                        @forelse($student?->studentProfile?->academicRecords ?? [] as $record)
                            <div class="bg-base-100 rounded-lg border p-4">
                                <div class="flex justify-between items-start mb-3">
                                    <div>
                                        <h4 class="font-medium">Grade {{ $record?->grade_level ?? 'N/A' }}</h4>
                                        <p class="text-xs text-gray-500">{{ $record?->academicYear?->name ?? 'N/A' }}</p>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-lg font-bold {{ $record?->average >= 75 ? 'text-success' : 'text-error' }}">
                                            {{ number_format($record?->average ?? 0, 1) }}%
                                        </span>
                                    </div>
                                </div>

                                <details>
                                    <summary class="text-sm text-gray-600 cursor-pointer">
                                        View Subjects ({{ $record?->grades->count() ?? 0 }})
                                    </summary>
                                    <div class="mt-2 space-y-2">
                                        @foreach($record?->grades ?? [] as $grade)
                                            <div class="flex justify-between text-sm">
                                                <span>{{ $grade->subject }}</span>
                                                <span class="font-medium {{ $grade->grade >= 75 ? 'text-success' : 'text-error' }}">
                                                    {{ number_format($grade->grade, 1) }}
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                </details>
                            </div>
                        @empty
                            <div class="text-center py-8 text-gray-500">
                                <i class="fi fi-rr-book-open-cover text-3xl mb-2"></i>
                                <p>No records found</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Payment History Section -->
            <div class="bg-white rounded-lg shadow-lg overflow-hidden">
                <div class="p-6">
                    <h3 class="text-lg font-bold mb-6">Payment History</h3>

                    <!-- Payment Chart -->
                    @if($payments->count() > 0)
                        <div class="mb-6 bg-base-100 rounded-lg p-4">
                            <h4 class="text-sm font-medium text-gray-600 mb-4">Payment Trends</h4>
                            <canvas id="paymentChart" class="w-full" style="max-height: 250px;"></canvas>
                        </div>
                    @endif

                    <!-- Payment Table (Desktop) -->
                    <div class="hidden md:block overflow-x-auto">
                        <table class="table table-zebra w-full">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Payment For</th>
                                    <th>Method</th>
                                    <th class="text-right">Amount</th>
                                    <th class="text-center">Status</th>
                                    <th>Note</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($payments as $payment)
                                    <tr>
                                        <td>{{ $payment->created_at->format('M d, Y') }}</td>
                                        <td>{{ $payment->payment_type?->label() ?? $payment->paymentAccount?->name ?? 'N/A' }}</td>
                                        <td>
                                            <span class="badge badge-sm badge-ghost">
                                                {{ $payment->payment_method ?? 'N/A' }}
                                            </span>
                                        </td>
                                        <td class="text-right font-semibold">
                                            ₱{{ number_format($payment->amount, 2) }}
                                        </td>
                                        <td class="text-center">
                                            @if($payment->status === 'approved')
                                                <span class="badge badge-success badge-sm">Approved</span>
                                            @elseif($payment->status === 'pending')
                                                <span class="badge badge-warning badge-sm">Pending</span>
                                            @elseif($payment->status === 'rejected')
                                                <span class="badge badge-error badge-sm">Rejected</span>
                                            @else
                                                <span class="badge badge-ghost badge-sm">{{ ucfirst($payment->status) }}</span>
                                            @endif
                                        </td>
                                        <td class="text-sm text-gray-600">
                                            {{ Str::limit($payment->note, 30) ?? '—' }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-8 text-gray-500">
                                            <i class="fi fi-rr-receipt text-4xl mb-2"></i>
                                            <p>No payment history found</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Payment Cards (Mobile) -->
                    <div class="md:hidden space-y-3">
                        @forelse($payments as $payment)
                            <div class="bg-base-100 rounded-lg border p-4">
                                <div class="flex justify-between items-start mb-2">
                                    <div>
                                        <p class="font-medium text-sm">{{ $payment->payment_type?->label() ?? $payment->paymentAccount?->name ?? 'N/A' }}</p>
                                        <p class="text-xs text-gray-500">{{ $payment->created_at->format('M d, Y') }}</p>
                                    </div>
                                    @if($payment->status === 'approved')
                                        <span class="badge badge-success badge-sm">Approved</span>
                                    @elseif($payment->status === 'pending')
                                        <span class="badge badge-warning badge-sm">Pending</span>
                                    @else
                                        <span class="badge badge-error badge-sm">Rejected</span>
                                    @endif
                                </div>
                                <div class="flex justify-between items-center mt-3">
                                    <span class="badge badge-ghost badge-sm">{{ $payment->payment_method }}</span>
                                    <span class="text-lg font-bold">₱{{ number_format($payment->amount, 2) }}</span>
                                </div>
                                @if($payment->note)
                                    <p class="text-xs text-gray-500 mt-2">{{ $payment->note }}</p>
                                @endif
                            </div>
                        @empty
                            <div class="text-center py-8 text-gray-500">
                                <i class="fi fi-rr-receipt text-4xl mb-2"></i>
                                <p>No payment history</p>
                            </div>
                        @endforelse
                    </div>

                    <!-- Pagination -->
                    @if($payments->hasPages())
                        <div class="mt-6">
                            {{ $payments->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if ($student->studentProfile)
        @php
            $lrnProfile = $student->studentProfile;
            $birthCertificate = $requirements->firstWhere('document', \App\Enums\RequirementDocument::BIRTH_CERTIFICATE)['file'];
        @endphp
        <dialog id="verify_lrn_modal" class="modal">
            <div class="modal-box max-w-lg">
                <h3 class="mb-4 text-lg font-bold">Verify LRN</h3>

                <ol class="mb-4 ml-5 space-y-1 text-sm list-decimal text-gray-700">
                    <li>Check in DepEd LIS: search by name and birthdate.</li>
                    <li>Compare the name, birthdate, and sex with the Birth Certificate.</li>
                    <li>If they match, confirm the LRN. If they do not match, do not save.</li>
                </ol>

                <dl class="grid grid-cols-3 gap-2 p-4 mb-4 text-sm rounded-lg bg-base-200">
                    <dt class="text-gray-500">Name</dt>
                    <dd class="col-span-2 font-medium">{{ collect([$lrnProfile->first_name, $lrnProfile->middle_name, $lrnProfile->last_name, $lrnProfile->extension_name])->filter()->join(' ') }}</dd>
                    <dt class="text-gray-500">Birthdate</dt>
                    <dd class="col-span-2 font-medium">{{ $lrnProfile->birthdate ? \Carbon\Carbon::parse($lrnProfile->birthdate)->format('F j, Y') : 'Not recorded' }}</dd>
                    <dt class="text-gray-500">Sex</dt>
                    <dd class="col-span-2 font-medium">Not recorded in Theos. Check the Birth Certificate.</dd>
                    <dt class="text-gray-500">Birth Certificate</dt>
                    <dd class="col-span-2 font-medium">
                        @if ($birthCertificate)
                            <a href="{{ \App\Support\PublicFile::url($birthCertificate->file_dir) }}" target="_blank" class="underline text-accent">View</a>
                        @else
                            Missing
                        @endif
                    </dd>
                </dl>

                <form method="POST" action="{{ route('registrar.students.verify-lrn', $student->id) }}">
                    @csrf
                    @method('PATCH')
                    <div class="form-control">
                        <label class="label" for="verify_lrn_input"><span class="label-text font-medium">12-digit LRN</span></label>
                        <input type="text" name="lrn" id="verify_lrn_input" value="{{ old('lrn', $lrnProfile->lrn) }}"
                            inputmode="numeric" maxlength="12" pattern="[0-9]{12}" title="Enter exactly 12 digits" required
                            class="input input-bordered @error('lrn') input-error @enderror">
                        @error('lrn')
                            <p class="mt-1 text-sm text-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="modal-action">
                        <button type="button" class="btn btn-ghost" onclick="document.getElementById('verify_lrn_modal').close()">Cancel</button>
                        <button type="submit" class="btn btn-accent">Confirm &amp; Mark Verified</button>
                    </div>
                </form>
            </div>
        </dialog>
    @endif

    @push('scripts')
    @error('lrn')
        <script>document.getElementById('verify_lrn_modal').showModal();</script>
    @enderror
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('paymentChart');
            if (ctx) {
                new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: @json($chartData['labels']),
                        datasets: [{
                            label: 'Payment Amount',
                            data: @json($chartData['amounts']),
                            borderColor: 'rgb(59, 130, 246)',
                            backgroundColor: 'rgba(59, 130, 246, 0.1)',
                            tension: 0.4,
                            fill: true
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return '₱' + context.parsed.y.toLocaleString('en-PH', {
                                            minimumFractionDigits: 2,
                                            maximumFractionDigits: 2
                                        });
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value) {
                                        return '₱' + value.toLocaleString();
                                    }
                                }
                            }
                        }
                    }
                });
            }
        });
    </script>
    @endpush
</x-dashboard.registrar.base>
