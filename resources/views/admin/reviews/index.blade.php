@extends('layouts.admin')

@section('title', 'Reviews — Admin')
@section('heading', 'Customer Reviews (Full CRUD)')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <search>
            <form action="{{ route('admin.reviews.index') }}" method="GET" class="flex flex-wrap gap-2">
                <label for="rev-q" class="sr-only">Search reviews</label>
                <input id="rev-q" type="search" name="q" value="{{ request('q') }}" placeholder="Author, product, or comment..."
                    class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm">
                <label for="rev-rating-filter" class="sr-only">Filter rating</label>
                <select id="rev-rating-filter" name="rating" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                    <option value="">All Ratings</option>
                    @foreach([5, 4, 3, 2, 1] as $star)
                        <option value="{{ $star }}" @selected(request('rating') == $star)>{{ $star }} Stars</option>
                    @endforeach
                </select>
                <label for="rev-status-filter" class="sr-only">Filter status</label>
                <select id="rev-status-filter" name="status" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                    <option value="">All Visibility</option>
                    <option value="approved" @selected(request('status') === 'approved')>Approved</option>
                    <option value="hidden" @selected(request('status') === 'hidden')>Hidden</option>
                </select>
                <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white cursor-pointer">Filter</button>
                @if(request()->hasAny(['q', 'rating', 'status']))
                    <a href="{{ route('admin.reviews.index') }}" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-600">Reset</a>
                @endif
            </form>
        </search>

        <button type="button" id="open-create-review" class="rounded-xl bg-emerald-800 px-5 py-2.5 text-sm font-bold text-white shadow hover:bg-emerald-700 transition cursor-pointer">
            + Add Review
        </button>
    </div>

    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="table-wrapper" tabindex="0" role="region" aria-label="Reviews Table">
            <table class="responsive-table text-sm">
                <thead class="bg-slate-50 text-left text-xs font-bold uppercase text-slate-500">
                    <tr>
                        <th class="p-3">Product</th>
                        <th class="p-3">Author</th>
                        <th class="p-3">Rating</th>
                        <th class="p-3">Comment</th>
                        <th class="p-3">Visibility</th>
                        <th class="p-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($reviews as $review)
                        <tr class="hover:bg-slate-50/70">
                            <td data-label="Product" class="p-3 font-bold">{{ $review->product->name ?? 'Deleted Product' }}</td>
                            <td data-label="Author" class="p-3">{{ $review->author_name }}</td>
                            <td data-label="Rating" class="p-3 text-amber-500 font-bold">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</td>
                            <td data-label="Comment" class="p-3 max-w-xs text-slate-600">{{ $review->comment }}</td>
                            <td data-label="Visibility" class="p-3">
                                <form action="{{ route('admin.reviews.toggle', $review) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="rounded-full px-2.5 py-1 text-xs font-bold cursor-pointer {{ $review->is_approved ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">
                                        {{ $review->is_approved ? 'Approved' : 'Hidden' }}
                                    </button>
                                </form>
                            </td>
                            <td data-label="Actions" class="p-3 text-right space-x-1.5">
                                <button type="button"
                                    class="js-edit-review rounded-lg border border-slate-300 bg-white px-3 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100 cursor-pointer"
                                    data-action="{{ route('admin.reviews.update', $review) }}"
                                    data-product="{{ $review->product_id }}"
                                    data-author="{{ $review->author_name }}"
                                    data-rating="{{ $review->rating }}"
                                    data-comment="{{ $review->comment }}"
                                    data-approved="{{ $review->is_approved ? '1' : '0' }}">
                                    Edit
                                </button>
                                <form action="{{ route('admin.reviews.destroy', $review) }}" method="POST" class="inline" onsubmit="return confirm('Delete this review?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg bg-rose-50 px-3 py-1 text-xs font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-8 text-center text-slate-500">No reviews match your criteria.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-5">{{ $reviews->links() }}</div>
    </div>

    {{-- Create Review Modal --}}
    <dialog id="create-review-modal" class="CrudModal" closedby="any" aria-labelledby="create-rev-title">
        <form action="{{ route('admin.reviews.store') }}" method="POST" class="p-6 sm:p-7 space-y-4">
            @csrf
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <h1 id="create-rev-title" class="text-lg font-extrabold text-slate-900">Add Product Review</h1>
                <button type="button" onclick="this.closest('dialog').close()" aria-label="Close modal" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 cursor-pointer">✕</button>
            </div>
            <div>
                <label for="new-rv-prod" class="block text-xs font-bold uppercase text-slate-600 mb-1">Product *</label>
                <select id="new-rv-prod" name="product_id" required autofocus class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white">
                    @foreach($products as $prod)
                        <option value="{{ $prod->id }}">{{ $prod->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="new-rv-author" class="block text-xs font-bold uppercase text-slate-600 mb-1">Author Name *</label>
                    <input id="new-rv-author" type="text" name="author_name" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label for="new-rv-rating" class="block text-xs font-bold uppercase text-slate-600 mb-1">Rating *</label>
                    <select id="new-rv-rating" name="rating" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white">
                        <option value="5">5 Stars</option>
                        <option value="4">4 Stars</option>
                        <option value="3">3 Stars</option>
                        <option value="2">2 Stars</option>
                        <option value="1">1 Star</option>
                    </select>
                </div>
            </div>
            <div>
                <label for="new-rv-comment" class="block text-xs font-bold uppercase text-slate-600 mb-1">Comment *</label>
                <textarea id="new-rv-comment" name="comment" rows="3" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></textarea>
            </div>
            <label class="inline-flex items-center gap-2 text-sm font-semibold">
                <input type="checkbox" name="is_approved" value="1" checked class="accent-emerald-700 h-4 w-4">
                Approved &amp; Visible
            </label>
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="this.closest('dialog').close()" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-600 cursor-pointer">Cancel</button>
                <button type="submit" class="rounded-xl bg-emerald-800 px-5 py-2 text-xs font-extrabold text-white hover:bg-emerald-700 cursor-pointer">Add Review</button>
            </div>
        </form>
    </dialog>

    {{-- Edit Review Modal --}}
    <dialog id="edit-review-modal" class="CrudModal" closedby="any" aria-labelledby="edit-rev-title">
        <form id="edit-review-form" method="POST" class="p-6 sm:p-7 space-y-4">
            @csrf
            @method('PUT')
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <h1 id="edit-rev-title" class="text-lg font-extrabold text-slate-900">Edit Product Review</h1>
                <button type="button" onclick="this.closest('dialog').close()" aria-label="Close modal" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 cursor-pointer">✕</button>
            </div>
            <div>
                <label for="edit-rv-prod" class="block text-xs font-bold uppercase text-slate-600 mb-1">Product *</label>
                <select id="edit-rv-prod" name="product_id" required autofocus class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white">
                    @foreach($products as $prod)
                        <option value="{{ $prod->id }}">{{ $prod->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="edit-rv-author" class="block text-xs font-bold uppercase text-slate-600 mb-1">Author Name *</label>
                    <input id="edit-rv-author" type="text" name="author_name" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label for="edit-rv-rating" class="block text-xs font-bold uppercase text-slate-600 mb-1">Rating *</label>
                    <select id="edit-rv-rating" name="rating" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white">
                        <option value="5">5 Stars</option>
                        <option value="4">4 Stars</option>
                        <option value="3">3 Stars</option>
                        <option value="2">2 Stars</option>
                        <option value="1">1 Star</option>
                    </select>
                </div>
            </div>
            <div>
                <label for="edit-rv-comment" class="block text-xs font-bold uppercase text-slate-600 mb-1">Comment *</label>
                <textarea id="edit-rv-comment" name="comment" rows="3" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></textarea>
            </div>
            <label class="inline-flex items-center gap-2 text-sm font-semibold">
                <input id="edit-rv-approved" type="checkbox" name="is_approved" value="1" class="accent-emerald-700 h-4 w-4">
                Approved &amp; Visible
            </label>
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="this.closest('dialog').close()" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-600 cursor-pointer">Cancel</button>
                <button type="submit" class="rounded-xl bg-emerald-800 px-5 py-2 text-xs font-extrabold text-white hover:bg-emerald-700 cursor-pointer">Save Changes</button>
            </div>
        </form>
    </dialog>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        document.getElementById('open-create-review').addEventListener('click', () => {
            document.getElementById('create-review-modal').showModal();
        });

        const editModal = document.getElementById('edit-review-modal');
        const editForm = document.getElementById('edit-review-form');
        document.querySelectorAll('.js-edit-review').forEach((btn) => {
            btn.addEventListener('click', () => {
                editForm.action = btn.dataset.action;
                document.getElementById('edit-rv-prod').value = btn.dataset.product || '';
                document.getElementById('edit-rv-author').value = btn.dataset.author || '';
                document.getElementById('edit-rv-rating').value = btn.dataset.rating || '5';
                document.getElementById('edit-rv-comment').value = btn.dataset.comment || '';
                document.getElementById('edit-rv-approved').checked = btn.dataset.approved === '1';
                editModal.showModal();
            });
        });
    });
    </script>
@endsection
