@props([
    'label' => null,
    'name' => 'content',
    'value' => null,
    'placeholder' => 'Tulis konten artikel di sini...',
    'required' => false,
    'helper' => null,
    'error' => null,
    'minHeight' => '160px',
])

@php
    $id = $attributes->get('id') ?? ($name ?? 'wysiwyg_'.uniqid());
    $hasError = $error || ($name && isset($errors) && $errors->has($name));
    $errorMessage = $error ?? ($name && isset($errors) ? $errors->first($name) : null);
    $rawContent = $name ? old($name, $value) : $value;
    $initialContent = is_array($rawContent) ? '' : ($rawContent ?? '');
@endphp

<div
    class="w-full space-y-1.5"
    x-data="{
        editor: null,
        content: @js($initialContent),
        initTipTap() {
            if (window.TipTapEditor && window.TipTapStarterKit) {
                this.editor = new window.TipTapEditor({
                    element: this.$refs.editorContainer,
                    extensions: [
                        window.TipTapStarterKit,
                    ],
                    content: this.content,
                    editorProps: {
                        attributes: {
                            class: 'prose prose-slate max-w-none focus:outline-none p-5 text-slate-800 text-sm sm:text-base leading-relaxed',
                            style: 'min-height: {{ $minHeight }}',
                        },
                    },
                    onUpdate: ({ editor }) => {
                        this.content = editor.getHTML();
                        this.$refs.hiddenInput.value = this.content;
                    },
                });
            }
        },
        toggleBold() { this.editor?.chain().focus().toggleBold().run() },
        toggleItalic() { this.editor?.chain().focus().toggleItalic().run() },
        toggleStrike() { this.editor?.chain().focus().toggleStrike().run() },
        toggleHeading(level) { this.editor?.chain().focus().toggleHeading({ level }).run() },
        toggleBulletList() { this.editor?.chain().focus().toggleBulletList().run() },
        toggleOrderedList() { this.editor?.chain().focus().toggleOrderedList().run() },
        toggleBlockquote() { this.editor?.chain().focus().toggleBlockquote().run() },
        toggleCodeBlock() { this.editor?.chain().focus().toggleCodeBlock().run() },
        undo() { this.editor?.chain().focus().undo().run() },
        redo() { this.editor?.chain().focus().redo().run() },
        isActive(name, attrs = {}) { return this.editor ? this.editor.isActive(name, attrs) : false }
    }"
    x-init="initTipTap()"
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
        class="w-full rounded-2xl bg-white dark:bg-slate-900 border transition-all duration-150 overflow-hidden shadow-xs {{ $hasError ? 'border-rose-500 ring-2 ring-rose-500/20' : 'border-slate-200 dark:border-slate-700 focus-within:border-[#00B7FF] focus-within:ring-2 focus-within:ring-[#00B7FF]/20' }}"
    >
        <!-- Toolbar -->
        <div class="flex flex-wrap items-center gap-1 p-2 bg-slate-50/90 dark:bg-slate-800/80 border-b border-slate-100 dark:border-slate-800 text-slate-600 dark:text-slate-300">
            <button
                type="button"
                @click="toggleBold()"
                :class="{ 'bg-slate-200 dark:bg-slate-700 text-[#00B7FF] font-bold': isActive('bold') }"
                class="p-1.5 rounded-lg hover:bg-slate-200 dark:hover:bg-slate-700 text-xs transition-colors"
                title="Bold"
            >
                <strong>B</strong>
            </button>
            <button
                type="button"
                @click="toggleItalic()"
                :class="{ 'bg-slate-200 dark:bg-slate-700 text-[#00B7FF]': isActive('italic') }"
                class="p-1.5 rounded-lg hover:bg-slate-200 dark:hover:bg-slate-700 text-xs italic transition-colors"
                title="Italic"
            >
                <em>I</em>
            </button>
            <button
                type="button"
                @click="toggleStrike()"
                :class="{ 'bg-slate-200 dark:bg-slate-700 text-[#00B7FF]': isActive('strike') }"
                class="p-1.5 rounded-lg hover:bg-slate-200 dark:hover:bg-slate-700 text-xs line-through transition-colors"
                title="Strikethrough"
            >
                S
            </button>

            <span class="w-px h-4 bg-slate-300 dark:bg-slate-700 mx-1"></span>

            <button
                type="button"
                @click="toggleHeading(1)"
                :class="{ 'bg-slate-200 dark:bg-slate-700 text-[#00B7FF] font-bold': isActive('heading', { level: 1 }) }"
                class="px-2 py-1 rounded-lg hover:bg-slate-200 dark:hover:bg-slate-700 text-xs font-bold"
                title="Heading 1"
            >
                H1
            </button>
            <button
                type="button"
                @click="toggleHeading(2)"
                :class="{ 'bg-slate-200 dark:bg-slate-700 text-[#00B7FF] font-bold': isActive('heading', { level: 2 }) }"
                class="px-2 py-1 rounded-lg hover:bg-slate-200 dark:hover:bg-slate-700 text-xs font-bold"
                title="Heading 2"
            >
                H2
            </button>
            <button
                type="button"
                @click="toggleHeading(3)"
                :class="{ 'bg-slate-200 dark:bg-slate-700 text-[#00B7FF] font-bold': isActive('heading', { level: 3 }) }"
                class="px-2 py-1 rounded-lg hover:bg-slate-200 dark:hover:bg-slate-700 text-xs font-bold"
                title="Heading 3"
            >
                H3
            </button>

            <span class="w-px h-4 bg-slate-300 dark:bg-slate-700 mx-1"></span>

            <button
                type="button"
                @click="toggleBulletList()"
                :class="{ 'bg-slate-200 dark:bg-slate-700 text-[#00B7FF]': isActive('bulletList') }"
                class="p-1.5 rounded-lg hover:bg-slate-200 dark:hover:bg-slate-700 text-xs"
                title="Bullet List"
            >
                &bull; List
            </button>
            <button
                type="button"
                @click="toggleOrderedList()"
                :class="{ 'bg-slate-200 dark:bg-slate-700 text-[#00B7FF]': isActive('orderedList') }"
                class="p-1.5 rounded-lg hover:bg-slate-200 dark:hover:bg-slate-700 text-xs"
                title="Numbered List"
            >
                1. List
            </button>
            <button
                type="button"
                @click="toggleBlockquote()"
                :class="{ 'bg-slate-200 dark:bg-slate-700 text-[#00B7FF]': isActive('blockquote') }"
                class="p-1.5 rounded-lg hover:bg-slate-200 dark:hover:bg-slate-700 text-xs"
                title="Quote"
            >
                &ldquo; Quote
            </button>
            <button
                type="button"
                @click="toggleCodeBlock()"
                :class="{ 'bg-slate-200 dark:bg-slate-700 text-[#00B7FF]': isActive('codeBlock') }"
                class="p-1.5 rounded-lg hover:bg-slate-200 dark:hover:bg-slate-700 text-xs font-mono"
                title="Code"
            >
                &lt;/&gt;
            </button>

            <span class="w-px h-4 bg-slate-300 dark:bg-slate-700 mx-1"></span>

            <button
                type="button"
                @click="undo()"
                class="p-1.5 rounded-lg hover:bg-slate-200 dark:hover:bg-slate-700 text-xs"
                title="Undo"
            >
                &larr;
            </button>
            <button
                type="button"
                @click="redo()"
                class="p-1.5 rounded-lg hover:bg-slate-200 dark:hover:bg-slate-700 text-xs"
                title="Redo"
            >
                &rarr;
            </button>
        </div>

        <!-- TipTap Editor Element -->
        <div x-ref="editorContainer"></div>

        <!-- Hidden input for form submit -->
        <input
            type="hidden"
            x-ref="hiddenInput"
            name="{{ $name }}"
            :value="content"
            {{ $required ? 'required' : '' }}
        />
    </div>

    @if ($hasError)
        <p class="text-xs text-rose-500 flex items-center gap-1 font-medium mt-1">
            <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
            </svg>
            <span>{{ $errorMessage }}</span>
        </p>
    @elseif ($helper)
        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $helper }}</p>
    @endif
</div>
