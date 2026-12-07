{{--
 * FileHost Addon for ClientXCMS V2
 * Author: Corentin WebSite
 * Year: 2026
 * License: Open Source
 *
 * Disclaimer: La maintenance de fonctionnement est assurée par Corentin WebSite.
 * En cas de modification du code par un tiers, l'auteur décline toute responsabilité
 * si le logiciel ne fonctionne plus correctement.
 --}}
@extends('admin/settings/sidebar')

@section('title', __('file-host::messages.title'))

@section('setting')
@php($prefix = \App\Addons\FileHost\Models\FileHost::PREFIX)
<style>
    /* Styles scopés : les classes Tailwind arbitraires/opacité ne sont pas garanties dans le CSS compilé du CMS. */
    .fh-dropzone { border: 2px dashed #e5e7eb; transition: border-color .15s, background-color .15s; }
    .fh-dropzone:hover, .fh-dropzone.fh-over { border-color: #9ca3af; background-color: #f9fafb; }
    .dark .fh-dropzone { border-color: #374151; }
    .dark .fh-dropzone:hover, .dark .fh-dropzone.fh-over { border-color: #6b7280; background-color: rgba(30, 41, 59, .6); }

    .fh-thumb { width: 2.5rem; height: 2.5rem; flex-shrink: 0; }
    .fh-thumb img { width: 100%; height: 100%; object-fit: cover; }

    .fh-icon-btn { display: inline-flex; align-items: center; justify-content: center; width: 2rem; height: 2rem; border-radius: .5rem; color: #6b7280; transition: background-color .15s, color .15s; }
    .fh-icon-btn:hover { background-color: #f3f4f6; color: #1f2937; }
    .dark .fh-icon-btn { color: #9ca3af; }
    .dark .fh-icon-btn:hover { background-color: #1e293b; color: #f3f4f6; }
    .fh-icon-btn.fh-danger { color: #ef4444; }
    .fh-icon-btn.fh-danger:hover { background-color: #fef2f2; color: #b91c1c; }
    .dark .fh-icon-btn.fh-danger:hover { background-color: rgba(127, 29, 29, .35); color: #fca5a5; }

    .fh-backdrop { position: fixed; inset: 0; z-index: 2000; display: none; align-items: center; justify-content: center; padding: 1rem; }
    .fh-backdrop.fh-open { display: flex; }
    .fh-backdrop-preview { background: rgba(0, 0, 0, .9); flex-direction: column; }
    .fh-backdrop-edit { background: rgba(15, 23, 42, .6); backdrop-filter: blur(4px); }

    .fh-preview-content { width: 100%; max-width: 64rem; max-height: 80vh; display: flex; align-items: center; justify-content: center; overflow: hidden; border-radius: 1rem; background: rgba(255, 255, 255, .05); border: 1px solid rgba(255, 255, 255, .1); }
    .fh-preview-content.fh-pdf { height: 80vh; }
    .fh-preview-content img, .fh-preview-content video { max-width: 100%; max-height: 80vh; object-fit: contain; }
    .fh-preview-content iframe { width: 100%; height: 100%; border: 0; }
    .fh-preview-btn { display: inline-flex; align-items: center; gap: .5rem; padding: .5rem 1rem; border-radius: .75rem; font-size: .875rem; font-weight: 600; color: #f1f5f9; background: rgba(255, 255, 255, .1); border: 1px solid rgba(255, 255, 255, .1); transition: background-color .15s; }
    .fh-preview-btn:hover { background: rgba(255, 255, 255, .2); }

    .fh-modal { width: 100%; max-width: 32rem; border-radius: 1rem; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, .35); }

    .fh-toast { position: fixed; right: 1.5rem; bottom: 1.5rem; z-index: 9999; opacity: 0; transform: translateY(1rem); pointer-events: none; transition: opacity .2s, transform .2s; }
    .fh-toast.fh-show { opacity: 1; transform: translateY(0); }
</style>

<div class="card">
    <div class="card-heading">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200">
                <i class="bi bi-hdd mr-2"></i>{{ __('file-host::messages.title') }}
            </h2>
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('file-host::messages.subtitle') }}</p>
        </div>
        <span class="text-sm font-medium text-gray-500 dark:text-gray-400">
            {{ $files->total() }} {{ __('file-host::messages.file') }}(s)
        </span>
    </div>

    {{-- Upload --}}
    <form action="{{ route('admin.file-host.upload') }}" method="POST" enctype="multipart/form-data" class="mb-4">
        @csrf
        <input type="file" name="file" id="fh-file-input" class="hidden" onchange="fhOnFileChosen(this)" required>

        <div id="fh-dropzone" class="fh-dropzone rounded-lg p-6 text-center cursor-pointer"
             onclick="document.getElementById('fh-file-input').click()"
             ondragover="event.preventDefault(); this.classList.add('fh-over')"
             ondragleave="this.classList.remove('fh-over')"
             ondrop="fhHandleDrop(event)">
            <div id="fh-dz-icon" class="text-4xl text-gray-300 dark:text-gray-600 mb-2">
                <i class="bi bi-cloud-arrow-up-fill"></i>
            </div>
            <div id="fh-dz-title" class="text-sm font-semibold text-gray-700 dark:text-gray-200">{{ __('file-host::messages.drop_files') }}</div>
            <div id="fh-dz-sub" class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                {{ __('file-host::messages.click_to_choose') }} — {{ __('file-host::messages.max_size') }}
            </div>
            <div id="fh-dz-file" class="hidden mt-3">
                <div class="inline-flex items-center gap-2 rounded-lg px-3 py-1.5 bg-gray-100 border border-gray-200 dark:bg-slate-800 dark:border-gray-700">
                    <i class="bi bi-file-earmark-check text-green-500"></i>
                    <span id="fh-dz-filename" class="text-xs font-bold text-gray-700 dark:text-gray-200 truncate"></span>
                    <span id="fh-dz-filesize" class="text-xs text-gray-500 dark:text-gray-400"></span>
                </div>
            </div>
        </div>

        <div class="mt-3 flex items-center justify-between gap-2">
            <span class="text-xs text-gray-500 dark:text-gray-400">
                <i class="bi bi-lock mr-1"></i>{{ __('file-host::messages.private_hosting') }}
            </span>
            <div id="fh-dz-actions" class="hidden items-center gap-2">
                <button type="button" onclick="fhResetUpload()" class="btn btn-secondary text-sm">{{ __('file-host::messages.cancel') }}</button>
                <button type="submit" class="btn btn-primary text-sm">
                    <i class="bi bi-upload mr-1"></i>{{ __('file-host::messages.submit_upload') }}
                </button>
            </div>
        </div>
    </form>

    {{-- Liste --}}
    <div class="border rounded-lg overflow-x-auto dark:border-gray-700">
        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
            <thead class="bg-gray-50 dark:bg-slate-800">
                <tr>
                    @foreach (['file', 'link', 'size', 'views', 'date', 'actions'] as $col)
                        <th scope="col" class="px-6 py-3 text-start text-xs font-semibold uppercase tracking-wide text-gray-800 dark:text-gray-200">
                            {{ __('file-host::messages.' . $col) }}
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @forelse ($files as $file)
                    @php
                        $mime = $file->mime_type ?? '';
                        $previewType = str_starts_with($mime, 'image/') ? 'image'
                            : ($mime === 'application/pdf' ? 'pdf'
                            : (str_starts_with($mime, 'video/') ? 'video' : null));
                        $previewJs = $previewType
                            ? 'fhOpenPreview(' . \Illuminate\Support\Js::from($file->url) . ', ' . \Illuminate\Support\Js::from($file->original_name) . ', \'' . $previewType . '\')'
                            : null;
                    @endphp
                    <tr class="bg-white hover:bg-gray-50 dark:bg-slate-900 dark:hover:bg-slate-800">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="fh-thumb rounded-lg overflow-hidden flex items-center justify-center text-xl border border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-slate-800 {{ $previewJs ? 'cursor-pointer' : '' }}"
                                     @if ($previewJs) onclick="{{ $previewJs }}" title="{{ __('file-host::messages.preview') }}" @endif>
                                    @if ($previewType === 'image')
                                        <img src="{{ $file->url }}" alt="{{ $file->original_name }}" loading="lazy">
                                    @elseif ($previewType === 'pdf')
                                        <i class="bi bi-file-earmark-pdf text-red-500"></i>
                                    @elseif ($previewType === 'video')
                                        <i class="bi bi-file-earmark-play text-orange-400"></i>
                                    @elseif (str_starts_with($mime, 'audio/'))
                                        <i class="bi bi-file-earmark-music text-gray-400"></i>
                                    @elseif (str_contains($mime, 'zip') || str_contains($mime, 'rar'))
                                        <i class="bi bi-file-earmark-zip text-gray-400"></i>
                                    @else
                                        <i class="bi bi-file-earmark text-gray-400"></i>
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    @if ($previewJs)
                                        <button type="button" onclick="{{ $previewJs }}" title="{{ __('file-host::messages.click_preview') }}"
                                                class="flex items-center gap-1 text-sm font-medium text-gray-800 dark:text-gray-200 hover:underline">
                                            <span class="truncate" style="max-width: 200px">{{ $file->original_name }}</span>
                                            <i class="bi bi-eye text-xs text-gray-400"></i>
                                        </button>
                                    @else
                                        <span class="block truncate text-sm font-medium text-gray-800 dark:text-gray-200" style="max-width: 200px">{{ $file->original_name }}</span>
                                    @endif
                                    <span class="text-xs uppercase text-gray-500 dark:text-gray-400">
                                        {{ explode('/', $mime)[1] ?? '—' }}
                                        @if ($previewJs)
                                            <span class="normal-case text-gray-400 dark:text-gray-500">· {{ __('file-host::messages.preview_available') }}</span>
                                        @endif
                                    </span>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <code class="block truncate text-xs px-2 py-1 rounded bg-gray-100 text-gray-600 dark:bg-slate-800 dark:text-gray-300" style="max-width: 180px" title="{{ $file->url }}">
                                /{{ $prefix }}/{{ $file->uuid }}
                            </code>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 dark:text-gray-400">{{ $file->human_size }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 dark:text-gray-400">
                            <i class="bi bi-eye mr-1"></i>{{ $file->views }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 dark:text-gray-400">
                            {{ $file->created_at?->format('d/m/Y H:i') ?? '—' }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center gap-1">
                                @if ($previewJs)
                                    <button type="button" class="fh-icon-btn" title="{{ __('file-host::messages.preview') }}" onclick="{{ $previewJs }}">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                @endif
                                <button type="button" class="fh-icon-btn" title="{{ __('file-host::messages.edit') }}"
                                        onclick="fhOpenEdit({{ $file->id }}, {{ \Illuminate\Support\Js::from($file->original_name) }}, {{ \Illuminate\Support\Js::from($file->uuid) }})">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button type="button" class="fh-icon-btn" title="{{ __('file-host::messages.copy_link') }}"
                                        onclick="fhCopyLink({{ \Illuminate\Support\Js::from($file->url) }})">
                                    <i class="bi bi-clipboard"></i>
                                </button>
                                <a href="{{ $file->url }}" target="_blank" rel="noopener" class="fh-icon-btn" title="{{ __('file-host::messages.open') }}">
                                    <i class="bi bi-box-arrow-up-right"></i>
                                </a>
                                <form action="{{ route('admin.file-host.destroy', $file->id) }}" method="POST" class="inline"
                                      onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('file-host::messages.confirm_delete')) }});">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="fh-icon-btn fh-danger" title="{{ __('file-host::messages.delete') }}">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr class="bg-white dark:bg-slate-900">
                        <td colspan="6" class="px-6 py-12 text-center">
                            <i class="bi bi-cloud-upload text-4xl text-gray-300 dark:text-gray-600"></i>
                            <p class="mt-2 text-gray-500 dark:text-gray-400">{{ __('file-host::messages.no_files') }}</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($files->hasPages())
        <div class="py-1 px-4 mx-auto">
            {{ $files->links('pagination::tailwind') }}
        </div>
    @endif
</div>

{{-- Toast --}}
<div id="fh-toast" class="fh-toast flex items-center gap-2 px-5 py-3 rounded-xl text-sm font-bold shadow-lg bg-slate-800 text-slate-50 dark:bg-slate-100 dark:text-slate-900">
    <i class="bi bi-check-circle-fill text-green-500"></i> {{ __('file-host::messages.link_copied') }}
</div>

{{-- Aperçu --}}
<div id="fh-preview" class="fh-backdrop fh-backdrop-preview" onclick="if (event.target === this) fhClosePreview()">
    <div class="flex items-center justify-between w-full max-w-5xl mb-4 gap-4">
        <div class="min-w-0">
            <div id="fh-preview-name" class="text-lg font-bold text-slate-50 truncate"></div>
            <div id="fh-preview-meta" class="text-xs uppercase tracking-wider text-slate-400 mt-1"></div>
        </div>
        <div class="flex items-center gap-3">
            <a id="fh-preview-open" href="#" target="_blank" rel="noopener" class="fh-preview-btn">
                <i class="bi bi-box-arrow-up-right"></i> {{ __('file-host::messages.open') }}
            </a>
            <button type="button" onclick="fhClosePreview()" class="fh-preview-btn" aria-label="{{ __('file-host::messages.cancel') }}">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
    </div>
    <div id="fh-preview-content" class="fh-preview-content"></div>
</div>

{{-- Édition --}}
<div id="fh-edit" class="fh-backdrop fh-backdrop-edit" onclick="if (event.target === this) fhCloseEdit()">
    <div class="fh-modal bg-white border border-gray-200 dark:bg-slate-900 dark:border-gray-700">
        <div class="px-6 py-4 flex items-center gap-3 border-b border-gray-200 dark:border-gray-700">
            <i class="bi bi-pencil-square text-lg text-gray-600 dark:text-gray-300"></i>
            <span class="font-semibold text-gray-800 dark:text-gray-200">{{ __('file-host::messages.edit_file') }}</span>
        </div>
        <form id="fh-edit-form" method="POST" action="">
            @csrf
            @method('PUT')
            <div class="p-6 flex flex-col gap-4">
                <div>
                    <label for="fh-edit-name" class="block text-sm font-medium mb-2 text-gray-800 dark:text-gray-200">{{ __('file-host::messages.file_name') }}</label>
                    <input type="text" name="original_name" id="fh-edit-name" class="input-text" required>
                </div>
                <div>
                    <label for="fh-edit-uuid" class="block text-sm font-medium mb-2 text-gray-800 dark:text-gray-200">{{ __('file-host::messages.link') }}</label>
                    <div class="flex items-stretch">
                        <span class="flex items-center px-3 text-sm whitespace-nowrap rounded-l-lg border border-r-0 border-gray-200 bg-gray-50 text-gray-500 dark:border-gray-700 dark:bg-slate-800 dark:text-gray-400">
                            /{{ $prefix }}/
                        </span>
                        <input type="text" name="uuid" id="fh-edit-uuid" class="input-text rounded-l-none" required>
                    </div>
                </div>
            </div>
            <div class="flex justify-end gap-3 px-6 py-4 border-t border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-slate-800">
                <button type="button" onclick="fhCloseEdit()" class="btn btn-secondary">{{ __('file-host::messages.cancel') }}</button>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg mr-1"></i>{{ __('file-host::messages.save_changes') }}
                </button>
            </div>
        </form>
    </div>
</div>

<script>
(() => {
    const updateUrl = @js(route('admin.file-host.update', '__ID__'));
    const dropLabels = {
        title: @js(__('file-host::messages.drop_files')),
        sub: @js(__('file-host::messages.click_to_choose') . ' — ' . __('file-host::messages.max_size')),
    };
    const $ = (id) => document.getElementById(id);
    const toggle = (el, show, display = 'block') => {
        el.classList.toggle('hidden', !show);
        el.style.display = show ? display : '';
    };

    window.fhCopyLink = (url) => {
        navigator.clipboard.writeText(url).then(() => {
            const t = $('fh-toast');
            t.classList.add('fh-show');
            setTimeout(() => t.classList.remove('fh-show'), 2500);
        });
    };

    window.fhOpenPreview = (url, name, type) => {
        $('fh-preview-name').textContent = name;
        $('fh-preview-meta').textContent = type;
        $('fh-preview-open').href = url;

        const c = $('fh-preview-content');
        c.replaceChildren();
        c.classList.toggle('fh-pdf', type === 'pdf');

        let el;
        if (type === 'image') {
            el = document.createElement('img');
            el.alt = name;
        } else if (type === 'pdf') {
            el = document.createElement('iframe');
        } else {
            el = document.createElement('video');
            el.controls = true;
            el.autoplay = true;
        }
        el.src = url;
        c.appendChild(el);

        $('fh-preview').classList.add('fh-open');
        document.body.style.overflow = 'hidden';
    };

    window.fhClosePreview = () => {
        $('fh-preview').classList.remove('fh-open');
        $('fh-preview-content').replaceChildren();
        document.body.style.overflow = '';
    };

    window.fhOpenEdit = (id, name, uuid) => {
        $('fh-edit-form').action = updateUrl.replace('__ID__', id);
        $('fh-edit-name').value = name;
        $('fh-edit-uuid').value = uuid;
        $('fh-edit').classList.add('fh-open');
    };

    window.fhCloseEdit = () => $('fh-edit').classList.remove('fh-open');

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            fhClosePreview();
            fhCloseEdit();
        }
    });

    const showFile = (f) => {
        const kb = f.size / 1024;
        $('fh-dz-filename').textContent = f.name;
        $('fh-dz-filesize').textContent = kb >= 1024 ? `(${(kb / 1024).toFixed(2)} Mo)` : `(${Math.round(kb)} Ko)`;
        $('fh-dz-title').textContent = '';
        $('fh-dz-sub').textContent = '';
        $('fh-dz-icon').innerHTML = '<i class="bi bi-check-circle-fill text-green-500"></i>';
        toggle($('fh-dz-file'), true);
        toggle($('fh-dz-actions'), true, 'flex');
    };

    window.fhOnFileChosen = (input) => {
        if (input.files && input.files[0]) showFile(input.files[0]);
    };

    window.fhHandleDrop = (e) => {
        e.preventDefault();
        $('fh-dropzone').classList.remove('fh-over');
        const f = e.dataTransfer.files;
        if (!f || !f[0]) return;
        const dt = new DataTransfer();
        dt.items.add(f[0]);
        $('fh-file-input').files = dt.files;
        showFile(f[0]);
    };

    window.fhResetUpload = () => {
        $('fh-file-input').value = '';
        $('fh-dz-title').textContent = dropLabels.title;
        $('fh-dz-sub').textContent = dropLabels.sub;
        $('fh-dz-icon').innerHTML = '<i class="bi bi-cloud-arrow-up-fill"></i>';
        toggle($('fh-dz-file'), false);
        toggle($('fh-dz-actions'), false);
    };
})();
</script>
@endsection
