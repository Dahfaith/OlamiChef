@extends('admin.layout')

@section('title', 'Gallery Management')

@section('content')
<div class="border-b border-slate-200 pb-5">
    <p class="text-xs uppercase tracking-widest text-[#F26422] font-semibold">Visual Portfolio</p>
    <h1 class="text-3xl font-bold">Gallery Management</h1>
</div>

<div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
    <h2 class="text-lg font-bold">Upload Gallery Image</h2>
    <form method="POST" action="{{ route('admin.gallery.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        @csrf
        <input type="text" name="title" required placeholder="Title *" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
        <select name="category" required class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
            @foreach($categories as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
        </select>
        <input type="text" name="alt_text" required placeholder="SEO Alt Text *" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
        <input type="file" name="image" required accept="image/*" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
        <textarea name="caption" rows="2" placeholder="Optional caption" class="sm:col-span-2 rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></textarea>
        <div class="sm:col-span-2 flex items-center justify-between">
            <label class="inline-flex items-center gap-2 text-xs font-semibold"><input type="checkbox" name="is_featured" value="1"> Feature on Homepage</label>
            <button type="submit" class="px-6 py-2.5 rounded-full bg-[#F26422] text-white text-xs font-semibold">Upload Image</button>
        </div>
    </form>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
    @forelse($items as $item)
        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="aspect-[4/3] bg-slate-100">
                <img src="{{ $item->image_url }}" alt="{{ $item->alt_text }}" class="w-full h-full object-cover">
            </div>
            <div class="p-4 flex items-center justify-between">
                <div>
                    <p class="text-[11px] uppercase text-[#F26422] font-semibold">{{ $categories[$item->category] ?? $item->category }}</p>
                    <h3 class="font-bold">{{ $item->title }}</h3>
                </div>
                <form method="POST" action="{{ route('admin.gallery.destroy', $item) }}" onsubmit="return confirm('Delete image?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-xs text-rose-600 font-semibold">Delete</button>
                </form>
            </div>
        </div>
    @empty
        <div class="sm:col-span-3 bg-white rounded-2xl border border-slate-200 p-10 text-center text-sm text-slate-500">
            No gallery images uploaded yet.
        </div>
    @endforelse
</div>
@endsection
