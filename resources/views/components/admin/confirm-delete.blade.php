{{--
    Delete with a confirmation tick-box (works without JavaScript).
    <x-admin.confirm-delete :action="route('admin.chefs.destroy', $chef)" label="Delete this chef" />
--}}
@props(['action', 'label' => 'Delete', 'note' => 'This can’t be undone.', 'id' => 'del-' . substr(md5($action), 0, 8)])
<details {{ $attributes->class('group') }}>
    <summary class="btn-danger btn-sm cursor-pointer list-none [&::-webkit-details-marker]:hidden">{{ $label }}…</summary>
    <form method="POST" action="{{ $action }}" class="mt-3 space-y-3 rounded-2xl border-2 border-ember bg-white p-4" data-once>
        @csrf
        @method('DELETE')
        <label class="adm-check border-0 p-0" for="{{ $id }}">
            <input type="checkbox" id="{{ $id }}" name="understood" value="1" required>
            <span>I understand. {{ $note }}</span>
        </label>
        <button type="submit" class="btn-danger btn-sm">{{ $label }}</button>
    </form>
</details>
