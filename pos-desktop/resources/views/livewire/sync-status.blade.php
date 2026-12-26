<div class="flex items-center gap-2">
    @if ($statusMessage !== '')
        <span
            class="text-xs font-medium {{ $statusType === 'error' ? 'text-red-600' : 'text-emerald-600' }} max-w-[220px] truncate"
            title="{{ $statusMessage }}"
        >
            {{ $statusMessage }}
        </span>
    @endif

    <button
        type="button"
        wire:click="sync"
        wire:loading.attr="disabled"
        class="inline-flex items-center gap-1.5 rounded-md bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500 disabled:opacity-60 cursor-pointer"
    >
        <span wire:loading.remove wire:target="sync">Sync Now</span>
        <span wire:loading wire:target="sync">Syncing...</span>

        @if ($pendingCount > 0)
            <span class="rounded-full bg-white/20 px-1.5 py-0.5 text-[10px] leading-none">
                {{ $pendingCount }}
            </span>
        @endif
    </button>
</div>
