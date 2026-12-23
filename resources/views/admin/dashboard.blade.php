<x-layouts.admin title="Dashboard Admin">
    <div class="container mx-auto p-10">
        <h1 class="text-3xl font-semibold mb-4">Dashboard Admin</h1>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-5">
            <div class="card bg-base-100 card-sm shadow-xs p-2">
                <div class="card-body">
                    <h2 class="card-title text-md">Total Event</h2>
                    <p class="font-bold text-4xl">{{ $totalEvents ?? 0 }}</p>
                </div>
            </div>
            <div class="card bg-base-100 card-sm shadow-xs p-2">
                <div class="card-body">
                    <h2 class="card-title text-md">Kategori</h2>
                    <p class="font-bold text-4xl">{{ $totalCategories ?? 0 }}</p>
                </div>
            </div>
            <div class="card bg-base-100 card-sm shadow-xs p-2">
                <div class="card-body">
                    <h2 class="card-title text-md">Total Transaksi</h2>
                    <p class="font-bold text-4xl">{{ $totalOrders ?? 0 }}</p>
                </div>
            </div>
        </div>

        <div class="mt-10">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-2xl font-semibold">Event yang Sedang Aktif</h2>
                    <p class="text-sm text-base-content/60 mt-1">Event terdekat yang masih berlangsung atau akan datang</p>
                </div>
                <span class="badge badge-primary badge-lg">{{ $activeEvents->count() }} Event</span>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                @forelse ($activeEvents as $event)
                    <a href="{{ route('admin.events.show', $event->id) }}"
                        class="group card card-side bg-base-100 shadow-sm border border-base-200 overflow-hidden hover:shadow-lg hover:-translate-y-0.5 transition-all">
                        <figure class="w-40 sm:w-52 shrink-0 bg-base-200">
                            @if ($event->gambar)
                                <img src="{{ asset('images/events/' . $event->gambar) }}"
                                    alt="{{ $event->judul }}"
                                    class="h-full w-full object-cover" />
                            @else
                                <div class="h-full min-h-44 w-full flex items-center justify-center text-base-content/40">
                                    Tidak ada gambar
                                </div>
                            @endif
                        </figure>
                        <div class="card-body p-5 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="badge badge-success badge-sm gap-1">
                                    <span class="w-1.5 h-1.5 rounded-full bg-success-content"></span>
                                    Aktif
                                </span>
                                @if ($event->kategori)
                                    <span class="badge badge-ghost badge-sm">{{ $event->kategori->nama }}</span>
                                @endif
                            </div>
                            <h3 class="card-title text-lg leading-tight group-hover:text-primary transition-colors">
                                {{ $event->judul }}
                            </h3>
                            <div class="space-y-1.5 text-sm text-base-content/70">
                                <p class="flex items-center gap-2">
                                    <span aria-hidden="true">📅</span>
                                    {{ $event->tanggal_waktu->format('d M Y, H:i') }}
                                </p>
                                <p class="flex items-center gap-2">
                                    <span aria-hidden="true">📍</span>
                                    <span class="truncate">{{ $event->lokasi }}</span>
                                </p>
                            </div>
                            <div class="card-actions justify-end mt-auto">
                                <span class="text-sm font-semibold text-primary">Lihat Detail →</span>
                            </div>
                        </div>
                    </a>
                @empty
                    <div class="lg:col-span-2 card bg-base-100 border border-dashed border-base-300">
                        <div class="card-body items-center text-center py-10">
                            <p class="text-lg font-semibold">Tidak ada event aktif</p>
                            <p class="text-sm text-base-content/60">Event yang jadwalnya hari ini atau mendatang akan tampil di sini.</p>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.admin>
