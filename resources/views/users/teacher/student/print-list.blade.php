<x-report.base title="Student List Report" section-title="Students"
    :prepared-by="auth()->user()->name . ' (Teacher)'"
    :back-url="route('teacher.student.index', request()->only(['classroom_id']))">

    <x-slot:info>
        <x-report.field label="Classroom">
            {{ $classroom ? ($classroom->subject?->name ?? $classroom->name) . ' - ' . ($classroom->strand?->acronym ?? '') : 'All Classrooms' }}
        </x-report.field>
        <x-report.field label="Total Students" class="font-bold text-blue-800">{{ $students->count() }}</x-report.field>
        <x-report.field label="Teacher" class="text-gray-700">{{ auth()->user()->name }}</x-report.field>
        <x-report.field label="Classroom Code" class="text-gray-700">{{ $classroom?->class_code ?? '—' }}</x-report.field>
    </x-slot:info>

    @if ($students->isNotEmpty())
        <table class="w-full text-sm border-collapse">
            <thead>
                <tr class="text-white bg-blue-900">
                    <th class="px-3 py-2 text-left">#</th>
                    <th class="px-3 py-2 text-left">Student</th>
                    <th class="px-3 py-2 text-left">Email</th>
                    <th class="px-3 py-2 text-left">Enrolled Classrooms</th>
                    <th class="px-3 py-2 text-left">Join Date</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($students as $i => $student)
                    <tr class="{{ $i % 2 === 0 ? 'bg-white' : 'bg-gray-50' }} border-b border-gray-200">
                        <td class="px-3 py-2 text-gray-500">{{ $i + 1 }}</td>
                        <td class="px-3 py-2">
                            <p class="font-semibold text-gray-800">{{ $student->name }}</p>
                            <p class="text-xs text-gray-400">ID: {{ $student->id }}</p>
                        </td>
                        <td class="px-3 py-2 text-gray-700 break-all">{{ $student->email }}</td>
                        <td class="px-3 py-2">
                            {{ $student->asStudentClassrooms->map(fn($sc) => $sc->classroom?->subject?->name)->filter()->unique()->join(', ') ?: '—' }}
                        </td>
                        <td class="px-3 py-2 text-gray-500 whitespace-nowrap">{{ $student->created_at->format('M d, Y') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p class="py-8 text-center text-gray-400">No students found for the selected classroom.</p>
    @endif
</x-report.base>
