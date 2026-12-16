{{-- Phones and tablets: a slim bar. Everything else is in the tab bar. --}}
<header class="pt-safe sticky top-0 z-30 bg-canvas lg:hidden">
    <div class="flex h-14 items-center gap-1 px-4 sm:px-6">
        <a href="{{ route('dashboard') }}" aria-label="DukanIQ home" class="mr-auto"><x-logo /></a>
        <button type="button" @click="$dispatch('open-jump')" class="btn btn-tertiary btn-icon" aria-label="Search or jump"><x-icon name="search" class="h-5 w-5" /></button>
        <a href="{{ route('profile.edit') }}" aria-label="Settings" class="grid h-11 w-11 place-items-center"><span class="avatar h-9 w-9 text-sm">{{ $initials }}</span></a>
    </div>
</header>
