@props(['role'])
<span class="badge text-bg-{{ $role->badge() }}">{{ $role->label() }}</span>
