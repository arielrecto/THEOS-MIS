<x-dashboard.admin.base>
    <x-notification-message />
    <x-dashboard.page-title :title="__('Create Announcement')" :back_url="route('admin.general-announcements.index')" />

    <form action="{{ route('admin.general-announcements.store') }}" class="content-card" enctype="multipart/form-data" method="POST">
        @csrf


        <div x-data="imageHandler">

            <template x-if="imageSrc">
                <a :href="imageSrc" target="_blank"
                    class="flex justify-center items-center w-full rounded-lg border-2 border-gray-300 border-dashed cursor-pointer dark:hover:bg-gray-800 dark:bg-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:hover:border-gray-500 dark:hover:bg-gray-600">
                    <img :src="imageSrc" class="w-full h-64 object-cover">
                </a>
            </template>


            <div class="flex md:justify-center md:items-center w-full" x-show="!imageSrc">
                <label for="dropzone-file"
                    class="flex flex-col justify-center items-center w-5/6  md:w-full h-64 bg-gray-50 rounded-lg border-2 border-gray-300 border-dashed cursor-pointer dark:hover:bg-gray-800 dark:bg-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:hover:border-gray-500 dark:hover:bg-gray-600">
                    <div class="flex flex-col justify-center items-center pt-5 pb-6">
                        <svg class="mb-4 w-8 h-8 text-gray-500 dark:text-gray-400" aria-hidden="true"
                            xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 20 16">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M13 13h3a3 3 0 0 0 0-6h-.025A5.56 5.56 0 0 0 16 6.5 5.5 5.5 0 0 0 5.207 5.021C5.137 5.017 5.071 5 5 5a4 4 0 0 0 0 8h2.167M10 15V6m0 0L8 8m2-2 2 2" />
                        </svg>
                        <p class="mb-2 text-sm text-gray-500 dark:text-gray-400"><span class="font-semibold">Click
                                to
                                upload</span> or drag and drop</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">SVG, PNG, JPG or GIF (MAX. 800x400px)
                        </p>
                    </div>
                    <input id="dropzone-file" type="file" name="image" @change="uploadHandler($event)"
                        class="hidden" />
                </label>
            </div>



        </div>



        <div class="flex flex-col gap-2">
            <div class="form-control">
                <label for="title">{{ __('Title') }}</label>
                <input type="text" name="title" id="title" value="{{ old('title') }}" class="w-full input input-primary" required>
            </div>
            <div class="flex flex-col gap-2">
                <label for="description">{{ __('Description') }}</label>
                <textarea name="description" id="description" class="w-full textarea textarea-primary" required>{{ old('description') }}</textarea>
            </div>
        </div>

        <div class="flex flex-col gap-2 py-2">
            <label for="is_posted">{{ __('Is Posted') }}</label>
            <input class="checkbox checkbox-primary" type="checkbox" name="is_posted" id="is_posted" @checked(old('is_posted'))>
            @error('is_posted')
                <p class="text-sm text-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="py-2 space-y-3" x-data="{
            all: @js($classrooms->pluck('id')),
            assigned: @js(array_map('intval', (array) old('classroom_ids', []))),
            toggle(id) {
                this.assigned = this.assigned.includes(id) ? this.assigned.filter(item => item !== id) : [...this.assigned, id];
            },
        }">
            <div class="flex flex-wrap gap-2 justify-between items-center">
                <div>
                    <p>Assign Classrooms</p>
                    <p class="text-sm text-gray-500"
                        x-text="assigned.length ? `Posts to Classroom Announcements only (${assigned.length} assigned).` : 'No classroom assigned. Posts to General Announcements.'"></p>
                </div>
                @if ($classrooms->isNotEmpty())
                    <button type="button" class="btn btn-sm btn-accent"
                        @click="assigned = assigned.length === all.length ? [] : [...all]"
                        x-text="assigned.length === all.length ? 'Remove All' : 'Assign to All'">Assign to All</button>
                @endif
            </div>
            @error('classroom_ids.*')
                <p class="text-sm text-error">{{ $message }}</p>
            @enderror

            <template x-for="id in assigned" :key="id">
                <input type="hidden" name="classroom_ids[]" :value="id">
            </template>

            <div class="overflow-auto max-h-96 bg-white rounded-lg border">
                <table class="table w-full">
                    <thead class="sticky top-0 text-white bg-accent">
                        <tr>
                            <th>Classroom</th>
                            <th class="hidden sm:table-cell">Grade Level</th>
                            <th class="hidden md:table-cell">Teacher</th>
                            <th class="hidden md:table-cell">School Year</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($classrooms as $classroom)
                            <tr>
                                <td>
                                    <p class="font-medium">{{ $classroom->name }}</p>
                                    <p class="text-xs text-gray-500">{{ $classroom->subject?->name }}</p>
                                </td>
                                <td class="hidden sm:table-cell">{{ $classroom->strand?->name }}</td>
                                <td class="hidden md:table-cell">{{ $classroom->teacher?->name }}</td>
                                <td class="hidden md:table-cell">{{ $classroom->academicYear?->name }}</td>
                                <td class="text-right">
                                    <button type="button" class="btn btn-sm" @click="toggle({{ $classroom->id }})"
                                        :class="assigned.includes({{ $classroom->id }}) ? 'btn-error' : 'btn-accent'"
                                        x-text="assigned.includes({{ $classroom->id }}) ? 'Remove' : 'Assign'">Assign</button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-gray-500">No classrooms yet</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="flex flex-col gap-2 py-2">
            <label for="attachments">{{ __('Attachments') }}</label>
            <input type="file" class="file-input file-input-accent" name="attachments[]" id="attachments" multiple>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-accent">{{ __('Create') }}</button>
        </div>
    </form>

</x-dashboard.admin.base>
