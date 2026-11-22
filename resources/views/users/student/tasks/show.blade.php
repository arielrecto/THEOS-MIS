<x-dashboard.student.base>
    <div class="w-full px-2 sm:px-0">
        <!-- Back Button -->
        <div class="mb-4">
            <a href="{{ url()->previous() }}"
               class="btn btn-accent btn-sm gap-2 text-white">
                <i class="fi fi-rr-arrow-left text-white"></i>
                Back
            </a>
        </div>

        <!-- Task Header -->
        <div class="overflow-hidden bg-white rounded-xl shadow-lg">
            <div class="p-4 sm:p-6 border-b">
                <div class="flex flex-col md:flex-row gap-4 md:justify-between items-start md:items-center">
                    <div class="flex-1 min-w-0">
                        <div class="flex flex-wrap gap-2 items-center mb-2 text-xs sm:text-sm text-gray-600">
                            <i class="fi fi-rr-book-alt"></i>
                            <span class="min-w-0 truncate">{{ $studentTask->task->classroom->name }}</span>
                            <i class="fi fi-rr-angle-right"></i>
                            <span class="min-w-0 truncate">Tasks</span>
                        </div>

                        <!-- Title: allow wrapping on small screens, prevent overflow -->
                        <h1 class="text-lg sm:text-2xl md:text-3xl font-bold text-gray-900 break-words leading-tight">
                            {{ $studentTask->task->name }}
                        </h1>
                    </div>

                    <div class="flex flex-row sm:flex-col items-center sm:items-end gap-2 mt-3 md:mt-0">
                        <div class="badge {{ $studentTask->status === 'submitted' ? 'badge-success' : 'badge-warning' }} badge-sm sm:badge-md">
                            {{ ucfirst($studentTask->status) }}
                        </div>
                        <div class="text-xs sm:text-sm text-gray-500">
                            {{ $studentTask->score ?? '0' }}/{{ $studentTask->task->points ?? '100' }} points
                        </div>
                    </div>
                </div>
            </div>

            <!-- Task Details -->
            <div class="p-4 sm:p-6">
                <!-- Due Dates -->
                <div class="flex flex-col sm:flex-row sm:flex-wrap gap-2 sm:gap-4 mb-6 text-xs sm:text-sm">
                    <div class="flex gap-2 items-center min-w-0">
                        <i class="fi fi-rr-calendar text-accent"></i>
                        <span class="text-gray-600">Posted:</span>
                        <span class="font-medium truncate">{{ \Carbon\Carbon::parse($studentTask->task->created_at)->format('M d, Y') }}</span>
                    </div>
                    <div class="flex gap-2 items-center min-w-0">
                        <i class="fi fi-rr-hourglass-end text-accent"></i>
                        <span class="text-gray-600">Due:</span>
                        <span class="font-medium truncate">{{ \Carbon\Carbon::parse($studentTask->task->end_date)->format('M d, Y g:i A') }}</span>
                    </div>
                </div>

                <!-- Task Description: Fixed for mobile view -->
                <div class="mb-6 sm:mb-8">
                    <h3 class="text-sm sm:text-base font-semibold text-gray-700 mb-3">Description</h3>
                    <div class="bg-base-100 rounded-lg p-3 sm:p-4 border border-base-300">
                        <div class="text-xs sm:text-sm md:text-base text-gray-700 break-words whitespace-pre-wrap overflow-wrap-anywhere leading-relaxed">
                            {{ $studentTask->task->description }}
                        </div>
                    </div>
                </div>

                <!-- Task Attachments -->
                @if ($studentTask->task->attachments->count() > 0)
                    <div class="mb-6 sm:mb-8">
                        <h3 class="mb-3 text-xs sm:text-sm font-semibold text-gray-700">Task Materials</h3>
                        <div class="grid grid-cols-1 gap-2 sm:gap-3" x-data="generateThumbnail">
                            @foreach ($studentTask->task->attachments as $attachment)
                                <div class="flex items-center p-2 sm:p-3 bg-gray-50 rounded-lg transition-colors hover:bg-gray-100">
                                    <div class="flex flex-1 gap-2 sm:gap-3 items-center min-w-0">
                                        <img :src="getThumbnail('{{ $attachment->extension }}')"
                                            class="w-6 h-6 sm:w-8 sm:h-8 flex-shrink-0" alt="File icon">
                                        <div class="flex-1 min-w-0">
                                            <p class="text-xs sm:text-sm font-medium text-gray-900 break-words line-clamp-2">
                                                {{ $attachment->name }}
                                            </p>
                                        </div>
                                    </div>

                                    <div class="flex-shrink-0 ml-2 sm:ml-3 flex items-center gap-1 sm:gap-2">
                                        @if ($attachment->extension === 'url')
                                            <a href="{{ \App\Support\PublicFile::url($attachment->file) }}"
                                               class="btn btn-ghost btn-xs sm:btn-sm"
                                               target="_blank" rel="noopener noreferrer">
                                                <i class="fi fi-rr-eye text-accent text-sm sm:text-base"></i>
                                            </a>
                                        @else
                                            <a href="{{ \App\Support\PublicFile::url($attachment->file) }}"
                                               class="btn btn-ghost btn-xs sm:btn-sm"
                                               download>
                                                <i class="fi fi-rr-download text-accent text-sm sm:text-base"></i>
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Submission Section -->
                @if ($studentTask->status !== 'submitted')
                    <div class="p-4 sm:p-6 bg-white rounded-lg border">
                        <h3 class="mb-4 text-base sm:text-lg font-semibold">Your Work</h3>
                        <form action="{{ route('student.tasks.submit', $studentTask->id) }}" method="POST"
                            enctype="multipart/form-data" class="space-y-4">
                            @csrf
                            <div class="form-control">
                                <label class="label">
                                    <span class="font-medium label-text text-xs sm:text-sm">Add or Create</span>
                                </label>
                                <div class="flex flex-col sm:flex-row gap-3 sm:gap-4 items-stretch sm:items-center">
                                    <input type="file" name="attachments[]" multiple
                                        class="w-full file-input file-input-bordered file-input-accent file-input-sm sm:file-input-md" />
                                    <button type="submit" class="btn btn-accent btn-sm sm:btn-md w-full sm:w-auto">
                                        <i class="mr-2 fi fi-rr-upload"></i>
                                        Turn in
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                @else
                    <div class="p-4 sm:p-6 bg-white rounded-lg border">
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-4 gap-2 sm:gap-3">
                            <h3 class="text-base sm:text-lg font-semibold">Submitted Work</h3>
                            <div class="text-xs sm:text-sm text-gray-500">
                                Turned in {{ $studentTask->created_at->format('M d, Y g:i A') }}
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-2 sm:gap-3" x-data="generateThumbnail">
                            @foreach ($studentTask->attachments as $attachment)
                                <div class="flex items-center p-2 sm:p-3 bg-gray-50 rounded-lg transition-colors hover:bg-gray-100">
                                    <div class="flex flex-1 gap-2 sm:gap-3 items-center min-w-0">
                                        <img :src="getThumbnail('{{ $attachment->extension }}')"
                                            class="w-6 h-6 sm:w-8 sm:h-8 flex-shrink-0" alt="File icon">
                                        <div class="flex-1 min-w-0">
                                            <p class="text-xs sm:text-sm font-medium text-gray-900 break-words line-clamp-2">
                                                {{ $attachment->name }}
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex gap-1 sm:gap-2 ml-2">
                                        <a href="{{ \App\Support\PublicFile::url($attachment->file_dir) }}"
                                           class="btn btn-ghost btn-xs sm:btn-sm"
                                           target="_blank" rel="noopener noreferrer">
                                            <i class="fi fi-rr-eye text-accent text-sm sm:text-base"></i>
                                        </a>
                                        <a href="{{ \App\Support\PublicFile::url($attachment->file_dir) }}"
                                           class="btn btn-ghost btn-xs sm:btn-sm"
                                           download>
                                            <i class="fi fi-rr-download text-accent text-sm sm:text-base"></i>
                                        </a>
                                        <form action="{{ route('student.tasks.attachment.delete', $attachment->id) }}"
                                              method="POST"
                                              onsubmit="return confirm('Remove this attachment?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-ghost btn-xs sm:btn-sm text-error">
                                                <i class="fi fi-rr-cross text-sm sm:text-base"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <form action="{{ route('student.tasks.unsubmit', $studentTask->id) }}" method="POST"
                            class="mt-4">
                            @csrf
                            <button type="submit" class="btn btn-error btn-sm sm:btn-md w-full sm:w-auto">
                                Unsubmit
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </div>

        <!-- Comments Section -->
        <div class="mt-6 sm:mt-8 bg-white rounded-xl shadow-lg p-4 sm:p-6">
            <form action="{{ route('student.tasks.comments.store') }}" method="POST">
                @csrf
                <div class="form-control">
                    <label class="label">
                        <span class="font-medium label-text text-sm sm:text-base">Add a comment</span>
                    </label>
                    <input type="hidden" name="student_task_id" value="{{ $studentTask->id }}">
                    <textarea name="content"
                        class="textarea textarea-bordered textarea-sm sm:textarea-md min-h-[80px] sm:min-h-[100px] w-full @error('content') textarea-error @enderror"
                        placeholder="Write your comment here..."></textarea>
                    @error('content')
                        <label class="label">
                            <span class="label-text-alt text-error text-xs">{{ $message }}</span>
                        </label>
                    @enderror
                </div>
                <div class="flex justify-end mt-3 sm:mt-4">
                    <button type="submit" class="btn btn-accent btn-sm sm:btn-md w-full sm:w-auto">
                        <i class="mr-2 fi fi-rr-comment"></i>
                        Post Comment
                    </button>
                </div>
            </form>

            <div class="mt-6 sm:mt-8 space-y-4 sm:space-y-6">
                @forelse($studentTask->comments->sortByDesc('created_at') as $comment)
                    <x-commentThread :comment="$comment" :url="route('student.tasks.comments.reply', $comment->id)" />
                @empty
                    <div class="py-8 text-center text-gray-500">
                        <i class="mb-2 text-2xl sm:text-3xl fi fi-rr-comment-alt"></i>
                        <p class="text-xs sm:text-sm">No comments yet</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-dashboard.student.base>
