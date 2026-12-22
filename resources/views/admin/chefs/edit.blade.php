@extends('admin.layout')

@section('title', 'Edit Chef — ' . $chef->name)

@section('content')
<div class="flex items-center justify-between border-b border-slate-200 pb-5">
    <div>
        <p class="text-xs uppercase tracking-widest text-[#F26422] font-semibold">Culinary Roster</p>
        <h1 class="text-3xl font-bold">Edit {{ $chef->name }}</h1>
    </div>
    <a href="{{ route('admin.chefs.index') }}" class="text-xs font-semibold text-slate-600 hover:text-black">← Back to Chefs</a>
</div>

<form method="POST" action="{{ route('admin.chefs.update', $chef) }}" enctype="multipart/form-data" class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 space-y-5">
    @csrf
    @method('PATCH')

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs uppercase text-slate-500 mb-1">Chef Name *</label>
            <input type="text" name="name" required value="{{ old('name', $chef->name) }}" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
        </div>
        <div>
            <label class="block text-xs uppercase text-slate-500 mb-1">Title / Role *</label>
            <input type="text" name="title" required value="{{ old('title', $chef->title) }}" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
        </div>
        <div>
            <label class="block text-xs uppercase text-slate-500 mb-1">Years Experience *</label>
            <input type="number" name="experience_years" min="0" required value="{{ old('experience_years', $chef->experience_years) }}" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
        </div>
        <div>
            <label class="block text-xs uppercase text-slate-500 mb-1">Replace Photo</label>
            <input type="file" name="photo" accept="image/*" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs uppercase text-slate-500 mb-1">Specialties (comma separated)</label>
            <input type="text" name="specialties" value="{{ old('specialties', implode(', ', $chef->specialties ?? [])) }}" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
        </div>
        <div>
            <label class="block text-xs uppercase text-slate-500 mb-1">Cuisine Expertise (comma separated)</label>
            <input type="text" name="cuisine_expertise" value="{{ old('cuisine_expertise', implode(', ', $chef->cuisine_expertise ?? [])) }}" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
        </div>
    </div>

    <div>
        <label class="block text-xs uppercase text-slate-500 mb-1">Biography *</label>
        <textarea name="bio" rows="4" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">{{ old('bio', $chef->bio) }}</textarea>
    </div>

    <div>
        <label class="block text-xs uppercase text-slate-500 mb-1">Professional Background</label>
        <textarea name="background" rows="3" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">{{ old('background', $chef->background) }}</textarea>
    </div>

    <div class="flex flex-wrap items-center gap-6 text-xs font-semibold pt-2">
        <label class="inline-flex items-center gap-2">
            <input type="checkbox" name="is_published" value="1" {{ $chef->is_published ? 'checked' : '' }}> Published
        </label>
        <label class="inline-flex items-center gap-2">
            <input type="checkbox" name="is_featured" value="1" {{ $chef->is_featured ? 'checked' : '' }}> Featured on Homepage
        </label>
        <button type="submit" class="ml-auto px-7 py-3 rounded-full bg-[#F26422] text-white text-xs font-semibold hover:bg-[#FF7E42]">
            Save Chef Profile
        </button>
    </div>
</form>
@endsection
