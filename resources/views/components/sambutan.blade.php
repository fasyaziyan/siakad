{{-- Kotak pembuka di dashboard. --}}
<div class="relative mb-6 overflow-hidden rounded-box bg-gradient-to-br from-emerald-700 via-emerald-600 to-teal-500 p-6 text-white sm:p-8">
    <div class="relative z-10 max-w-2xl">
        <h2 class="text-xl font-bold sm:text-2xl">{{ $judul }}</h2>
        <p class="mt-2 text-emerald-50/90">{{ $slot }}</p>
    </div>
    <span class="icon-[lucide--graduation-cap] pointer-events-none absolute -right-6 -bottom-10 size-48 text-white/10"></span>
</div>
