@props([
    'label' => null,
    'name' => 'file',
    'accept' => 'image/*',
    'maxSize' => '5MB',
    'helper' => 'PNG, JPG, SVG atau WebP hingga 5MB',
    'preview' => null,
    'required' => false,
    'error' => null,
])

@php
    $id = $attributes->get('id') ?? ($name ?? 'file_'.uniqid());
    $hasError = $error || ($name && isset($errors) && $errors->has($name));
    $errorMessage = $error ?? ($name && isset($errors) ? $errors->first($name) : null);
@endphp

<div
    class="w-full space-y-1.5"
    x-data="{
        previewUrl: '{{ $preview }}',
        fileName: null,
        fileSize: null,
        isDragging: false,
        handleFiles(files) {
            if (files && files[0]) {
                const file = files[0];
                this.fileName = file.name;
                this.fileSize = (file.size / 1024 / 1024).toFixed(2) + ' MB';
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = (e) => this.previewUrl = e.target.result;
                    reader.readAsDataURL(file);
                } else {
                    this.previewUrl = null;
                }
            }
        },
        removeFile() {
            this.previewUrl = null;
            this.fileName = null;
            this.fileSize = null;
            $refs.fileInput.value = '';
        }
    }"
>
    @if ($label)
        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300">
            {{ $label }}
            @if ($required)
                <span class="text-[#FF8383] font-bold">*</span>
            @endif
        </label>
    @endif

    <div
        @dragover.prevent="isDragging = true"
        @dragleave.prevent="isDragging = false"
        @drop.prevent="isDragging = false; handleFiles($event.dataTransfer.files); $refs.fileInput.files = $event.dataTransfer.files"
        :class="{
            'border-[#00B7FF] bg-[#00B7FF]/5': isDragging,
            'border-rose-500 bg-rose-50/20': {{ $hasError ? 'true' : 'false' }},
            'border-slate-300 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-900/30 hover:border-slate-400': !isDragging && !{{ $hasError ? 'true' : 'false' }}
        }"
        class="relative border-2 border-dashed rounded-2xl p-6 transition-all duration-150 flex flex-col items-center justify-center text-center group cursor-pointer"
        @click="$refs.fileInput.click()"
    >
        <input
            x-ref="fileInput"
            id="{{ $id }}"
            type="file"
            name="{{ $name }}"
            accept="{{ $accept }}"
            class="hidden"
            @change="handleFiles($event.target.files)"
            {{ $required ? 'required' : '' }}
        />

        <!-- Preview Image if available -->
        <template x-if="previewUrl">
            <div class="relative mb-3 group/preview">
                <img :src="previewUrl" class="w-32 h-32 object-cover rounded-xl shadow-md border border-slate-200 dark:border-slate-700">
                <button
                    type="button"
                    @click.stop="removeFile()"
                    class="absolute -top-2 -right-2 p-1 bg-rose-600 hover:bg-rose-700 text-white rounded-full shadow-md focus:outline-none transition-transform hover:scale-110"
                    title="Hapus berkas"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </template>

        <!-- Default icon if no preview -->
        <template x-if="!previewUrl">
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-[#00B7FF]/10 to-[#FF8383]/10 border border-[#00B7FF]/20 flex items-center justify-center mb-3 text-[#00B7FF] group-hover:scale-105 transition-transform">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                </svg>
            </div>
        </template>

        <p class="text-xs font-semibold text-slate-700 dark:text-slate-200">
            <span class="text-[#00B7FF] underline underline-offset-2">Klik untuk unggah</span> atau drag & drop file
        </p>
        <p class="text-[11px] text-slate-400 mt-1" x-text="fileName ? (fileName + ' (' + fileSize + ')') : '{{ $helper }}'"></p>
    </div>

    @if ($hasError)
        <p class="text-xs text-rose-500 flex items-center gap-1 font-medium mt-1">
            <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
            </svg>
            <span>{{ $errorMessage }}</span>
        </p>
    @endif
</div>
