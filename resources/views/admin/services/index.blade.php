@extends('admin.layout')

@section('title', 'Service Management')

@section('content')
<div class="border-b border-slate-200 pb-5">
    <p class="text-xs uppercase tracking-widest text-[#F26422] font-semibold">Experiences</p>
    <h1 class="text-3xl font-bold">Service Management</h1>
</div>

<div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
    <h2 class="text-lg font-bold">Add New Service</h2>
    <form method="POST" action="{{ route('admin.services.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        @csrf
        <input type="text" name="title" required placeholder="Service Title *" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
        <input type="text" name="subtitle" placeholder="Subtitle" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
        <textarea name="description" rows="3" required placeholder="Description *" class="sm:col-span-2 rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></textarea>
        <input type="file" name="image" accept="image/*" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
        <button type="submit" class="px-6 py-2.5 rounded-full bg-[#F26422] text-white text-xs font-semibold w-fit">Add Service</button>
    </form>
</div>

<div class="space-y-4">
    @foreach($services as $service)
        <form method="POST" action="{{ route('admin.services.update', $service) }}" enctype="multipart/form-data" class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
            @csrf @method('PATCH')
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <input type="text" name="title" value="{{ $service->title }}" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm font-semibold">
                <input type="text" name="subtitle" value="{{ $service->subtitle }}" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                <textarea name="description" rows="2" required class="sm:col-span-2 rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ $service->description }}</textarea>
                <label class="sm:col-span-2 block">
                    <span class="block text-xs uppercase text-slate-500 mb-1">Who it suits</span>
                    <textarea name="suits" rows="2" maxlength="400" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ $service->suits }}</textarea>
                </label>
                <label class="sm:col-span-2 inline-flex items-center gap-2 text-xs font-semibold">
                    <input type="checkbox" name="suits_approved" value="1" {{ $service->suits_approved ? 'checked' : '' }}>
                    "Who it suits" is approved for the live site{{ $service->suitsIsDraft() ? ' (currently a draft: hidden on the live site)' : '' }}
                </label>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-4 text-xs">
                    <label class="inline-flex items-center gap-2 font-semibold">
                        <input type="checkbox" name="is_published" value="1" {{ $service->is_published ? 'checked' : '' }}> Visible on Website
                    </label>
                    <input type="file" name="image" accept="image/*" class="text-xs">
                </div>
                <button type="submit" class="px-5 py-2 rounded-full bg-[#18181B] text-white text-xs font-semibold hover:bg-[#F26422]">Save Changes</button>
            </div>
        </form>
    @endforeach
</div>
@endsection
