@extends('admin.layout')

@section('title', 'Chef Management')

@section('content')
<div class="border-b border-slate-200 pb-5">
    <p class="text-xs uppercase tracking-widest text-[#F26422] font-semibold">Culinary Roster</p>
    <h1 class="text-3xl font-bold">Chef Management</h1>
</div>

<div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
    <h2 class="text-lg font-bold">Add New Chef Profile</h2>
    <form method="POST" action="{{ route('admin.chefs.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        @csrf
        <input type="text" name="name" required placeholder="Chef Name *" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
        <input type="text" name="title" required value="Private Chef" placeholder="Role / Title *" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
        <input type="number" name="experience_years" min="0" value="5" placeholder="Years Experience *" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
        <input type="file" name="photo" accept="image/*" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
        <input type="text" name="specialties" placeholder="Specialties (comma separated)" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
        <input type="text" name="cuisine_expertise" placeholder="Cuisine Expertise (comma separated)" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
        <textarea name="bio" rows="3" required placeholder="Biography *" class="sm:col-span-2 rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></textarea>
        <textarea name="background" rows="2" placeholder="Professional Background" class="sm:col-span-2 rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></textarea>
        <div class="sm:col-span-2 flex flex-wrap items-center gap-6 text-xs font-semibold">
            <label class="inline-flex items-center gap-2"><input type="checkbox" name="is_published" value="1" checked> Published</label>
            <label class="inline-flex items-center gap-2"><input type="checkbox" name="is_featured" value="1"> Featured on Homepage</label>
            <button type="submit" class="ml-auto px-6 py-2.5 rounded-full bg-[#F26422] text-white text-xs font-semibold">Add Chef</button>
        </div>
    </form>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    @forelse($chefs as $chef)
        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden flex flex-col justify-between">
            <div>
                <div class="aspect-[4/3] bg-slate-100">
                    @if($chef->photo_url)
                        <img src="{{ $chef->photo_url }}" alt="{{ $chef->name }}" class="w-full h-full object-cover">
                    @endif
                </div>
                <div class="p-5 space-y-2">
                    <div class="flex justify-between items-center text-xs">
                        <span class="text-[#F26422] font-semibold">{{ $chef->title }}</span>
                        <span class="px-2 py-0.5 rounded-full {{ $chef->is_published ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                            {{ $chef->is_published ? 'Published' : 'Draft' }}
                        </span>
                    </div>
                    <h3 class="text-xl font-bold">{{ $chef->name }}</h3>
                    <p class="text-xs text-slate-500 line-clamp-2">{{ $chef->bio }}</p>
                </div>
            </div>
            <div class="p-4 border-t border-slate-100 flex justify-between items-center text-xs">
                <div class="flex items-center gap-3">
                    <a href="{{ route('admin.chefs.edit', $chef) }}" class="font-semibold text-[#F26422] hover:underline">Edit</a>
                    <form method="POST" action="{{ route('admin.chefs.toggle', $chef) }}">
                        @csrf @method('PATCH')
                        <button type="submit" class="font-semibold hover:text-[#F26422]">{{ $chef->is_published ? 'Unpublish' : 'Publish' }}</button>
                    </form>
                </div>
                <form method="POST" action="{{ route('admin.chefs.destroy', $chef) }}" onsubmit="return confirm('Remove this chef?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-rose-600 font-semibold">Remove</button>
                </form>
            </div>
        </div>
    @empty
        <div class="md:col-span-3 bg-white rounded-2xl border border-slate-200 p-10 text-center text-sm text-slate-500">
            No chef profiles added yet.
        </div>
    @endforelse
</div>
@endsection
