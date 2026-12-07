@extends('layouts.admin')

@section('title', 'Categories — Admin')
@section('heading', 'Manage Categories (Full CRUD)')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <search>
            <form action="{{ route('admin.categories.index') }}" method="GET" class="flex gap-2">
                <label for="cat-q" class="sr-only">Search categories</label>
                <input id="cat-q" type="search" name="q" value="{{ request('q') }}" placeholder="Search category or slug..."
                    class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm">
                <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white cursor-pointer">Search</button>
                @if(request('q'))
                    <a href="{{ route('admin.categories.index') }}" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-600">Reset</a>
                @endif
            </form>
        </search>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Create Form --}}
        <div class="lg:col-span-4">
            <form action="{{ route('admin.categories.store') }}" method="POST" enctype="multipart/form-data" class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                @csrf
                <h2 class="text-base font-extrabold text-slate-900">Create Category</h2>
                <div>
                    <label for="c-name" class="block text-xs font-bold uppercase text-slate-600 mb-1">Name *</label>
                    <input id="c-name" type="text" name="name" value="{{ old('name') }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label for="c-slug" class="block text-xs font-bold uppercase text-slate-600 mb-1">Slug (Optional)</label>
                    <input id="c-slug" type="text" name="slug" value="{{ old('slug') }}" placeholder="fashion-jamdani" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-mono">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="c-icon" class="block text-xs font-bold uppercase text-slate-600 mb-1">Emoji Icon</label>
                        <input id="c-icon" type="text" name="icon" value="{{ old('icon', '🛍️') }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label for="c-sort" class="block text-xs font-bold uppercase text-slate-600 mb-1">Sort Order</label>
                        <input id="c-sort" type="number" name="sort_order" value="{{ old('sort_order', 0) }}" min="0" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>
                </div>
                <div>
                    <label for="c-img-file" class="block text-xs font-bold uppercase text-slate-600 mb-1">Category Image Upload</label>
                    <input id="c-img-file" type="file" name="image_file" accept="image/*" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div>
                    <label for="c-img-url" class="block text-xs font-bold uppercase text-slate-600 mb-1">Or Image Path / URL</label>
                    <input id="c-img-url" type="text" name="image_url" value="{{ old('image_url') }}" placeholder="/images/products/jamdani.svg" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-xs font-mono">
                </div>
                <div>
                    <label for="c-desc" class="block text-xs font-bold uppercase text-slate-600 mb-1">Description</label>
                    <textarea id="c-desc" name="description" rows="2" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">{{ old('description') }}</textarea>
                </div>
                <label class="inline-flex items-center gap-2 text-sm font-semibold">
                    <input type="checkbox" name="is_featured" value="1" checked class="accent-emerald-700 h-4 w-4">
                    Show on Homepage
                </label>
                <button type="submit" class="w-full rounded-xl bg-emerald-800 py-2.5 text-sm font-bold text-white hover:bg-emerald-700 transition cursor-pointer">
                    + Create Category
                </button>
            </form>
        </div>

        {{-- Read / Edit / Delete Table --}}
        <div class="lg:col-span-8 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="table-wrapper" tabindex="0" role="region" aria-label="Categories List">
                <table class="responsive-table text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-bold uppercase text-slate-500">
                        <tr>
                            <th class="p-3">Category</th>
                            <th class="p-3">Order</th>
                            <th class="p-3">Products</th>
                            <th class="p-3">Featured</th>
                            <th class="p-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($categories as $category)
                            <tr class="hover:bg-slate-50/70">
                                <td data-label="Category" class="p-3">
                                    <div class="flex items-center gap-3">
                                        @if($category->imageUrl())
                                            <img src="{{ $category->imageUrl() }}" alt="" class="h-10 w-10 rounded-xl object-cover border border-slate-200 shrink-0">
                                        @else
                                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-xl shrink-0">{{ $category->icon }}</span>
                                        @endif
                                        <div>
                                            <span class="font-bold text-slate-900">{{ $category->icon }} {{ $category->name }}</span>
                                            <span class="block font-mono text-[11px] text-slate-400">{{ $category->slug }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Order" class="p-3 text-slate-600">{{ $category->sort_order }}</td>
                                <td data-label="Products" class="p-3 font-bold">{{ $category->products_count }}</td>
                                <td data-label="Featured" class="p-3">
                                    <form action="{{ route('admin.categories.toggle-featured', $category) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-full px-2.5 py-1 text-xs font-bold cursor-pointer {{ $category->is_featured ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">
                                            {{ $category->is_featured ? 'Yes' : 'No' }}
                                        </button>
                                    </form>
                                </td>
                                <td data-label="Actions" class="p-3 text-right space-x-2">
                                    <button type="button"
                                        class="js-edit-category rounded-lg border border-slate-300 bg-white px-3 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100 cursor-pointer"
                                        data-action="{{ route('admin.categories.update', $category) }}"
                                        data-name="{{ $category->name }}"
                                        data-slug="{{ $category->slug }}"
                                        data-icon="{{ $category->icon }}"
                                        data-image="{{ $category->image }}"
                                        data-sort="{{ $category->sort_order }}"
                                        data-description="{{ $category->description }}"
                                        data-featured="{{ $category->is_featured ? '1' : '0' }}">
                                        Edit
                                    </button>
                                    <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" class="inline" onsubmit="return confirm('Delete this category and all its products?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg bg-rose-50 px-3 py-1 text-xs font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-8 text-center text-slate-500">No categories match your search.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Accessible Edit Category Modal --}}
    <dialog id="edit-category-modal" class="CrudModal" closedby="any" aria-labelledby="edit-cat-title">
        <form id="edit-category-form" method="POST" enctype="multipart/form-data" class="p-6 sm:p-7 space-y-4">
            @csrf
            @method('PUT')
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <h1 id="edit-cat-title" class="text-lg font-extrabold text-slate-900">Edit Category</h1>
                <button type="button" onclick="this.closest('dialog').close()" aria-label="Close modal" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-800 cursor-pointer">✕</button>
            </div>
            <div>
                <label for="edit-c-name" class="block text-xs font-bold uppercase text-slate-600 mb-1">Name *</label>
                <input id="edit-c-name" type="text" name="name" required autofocus class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label for="edit-c-slug" class="block text-xs font-bold uppercase text-slate-600 mb-1">Slug</label>
                <input id="edit-c-slug" type="text" name="slug" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-mono">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="edit-c-icon" class="block text-xs font-bold uppercase text-slate-600 mb-1">Emoji Icon</label>
                    <input id="edit-c-icon" type="text" name="icon" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label for="edit-c-sort" class="block text-xs font-bold uppercase text-slate-600 mb-1">Sort Order</label>
                    <input id="edit-c-sort" type="number" name="sort_order" min="0" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
            </div>
            <div>
                <label for="edit-c-img-file" class="block text-xs font-bold uppercase text-slate-600 mb-1">Replace Image Upload (Optional)</label>
                <input id="edit-c-img-file" type="file" name="image_file" accept="image/*" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
            </div>
            <div>
                <label for="edit-c-img-url" class="block text-xs font-bold uppercase text-slate-600 mb-1">Image Path / URL</label>
                <input id="edit-c-img-url" type="text" name="image_url" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-xs font-mono">
            </div>
            <div>
                <label for="edit-c-desc" class="block text-xs font-bold uppercase text-slate-600 mb-1">Description</label>
                <textarea id="edit-c-desc" name="description" rows="2" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"></textarea>
            </div>
            <label class="inline-flex items-center gap-2 text-sm font-semibold">
                <input id="edit-c-featured" type="checkbox" name="is_featured" value="1" class="accent-emerald-700 h-4 w-4">
                Show on Homepage
            </label>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="this.closest('dialog').close()" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100 cursor-pointer">Cancel</button>
                <button type="submit" class="rounded-xl bg-emerald-800 px-5 py-2 text-xs font-extrabold text-white hover:bg-emerald-700 cursor-pointer">Save Changes</button>
            </div>
        </form>
    </dialog>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const modal = document.getElementById('edit-category-modal');
        const form = document.getElementById('edit-category-form');
        document.querySelectorAll('.js-edit-category').forEach((btn) => {
            btn.addEventListener('click', () => {
                form.action = btn.dataset.action;
                document.getElementById('edit-c-name').value = btn.dataset.name || '';
                document.getElementById('edit-c-slug').value = btn.dataset.slug || '';
                document.getElementById('edit-c-icon').value = btn.dataset.icon || '';
                document.getElementById('edit-c-img-url').value = btn.dataset.image || '';
                document.getElementById('edit-c-sort').value = btn.dataset.sort || '0';
                document.getElementById('edit-c-desc').value = btn.dataset.description || '';
                document.getElementById('edit-c-featured').checked = btn.dataset.featured === '1';
                modal.showModal();
            });
        });
    });
    </script>
@endsection
