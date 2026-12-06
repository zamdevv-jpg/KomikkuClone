@props(['user'])

@php($avatar = $user->avatar_url)

<span {{ $attributes->merge(['class' => 'avatar']) }}>
    @if ($avatar)
        <img src="{{ $avatar }}" alt="" loading="lazy" onerror="this.remove()">
    @endif
    <span class="avatar__fallback">{{ $user->initial }}</span>
</span>
