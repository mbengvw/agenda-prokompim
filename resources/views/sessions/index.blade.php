<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-xl text-primary-800 leading-tight">
            {{ __('Sesi & Perangkat') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            @if(session('success'))
                <div class="bg-primary-100 border-l-4 border-primary-500 text-primary-800 p-4 rounded shadow-sm" role="alert">
                    <p>{{ session('success') }}</p>
                </div>
            @endif

            @if(session('error'))
                <div class="bg-red-100 border-l-4 border-red-500 text-red-800 p-4 rounded shadow-sm" role="alert">
                    <p>{{ session('error') }}</p>
                </div>
            @endif

            <div class="bg-secondary-100 border-l-4 border-secondary-500 text-primary-900 p-4 rounded shadow-sm">
                <p class="text-sm">
                    Pengguna yang memilih <strong>Tetap masuk di perangkat ini</strong> saat login tidak perlu memasukkan ulang kata sandi hingga 400 hari.
                    Gunakan tombol <strong>Cabut akses</strong> jika perangkat hilang, dipakai bergantian, atau pengguna tidak lagi berwenang.
                    Tombol ini juga membatalkan akses tersimpan pada perangkat yang sedang tidak aktif.
                </p>
            </div>

            @forelse($users as $user)
                <div class="bg-white rounded-xl shadow-sm border border-primary-100 overflow-hidden">
                    <div class="p-4 sm:px-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between border-b border-primary-100">
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-primary-900">{{ $user->name }}</p>
                            <p class="text-xs text-primary-800 break-all">{{ $user->email }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            @if($user->sessions->isNotEmpty())
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium bg-primary-100 text-primary-800 whitespace-nowrap">
                                    {{ $user->sessions->count() }} sesi aktif
                                </span>
                            @else
                                <span class="text-xs text-gray-500 whitespace-nowrap">Tidak ada sesi aktif</span>
                            @endif
                            @if($user->id !== auth()->id())
                                <form method="POST" action="{{ route('users.sessions.destroy', $user->id) }}" onsubmit="return confirm('Cabut akses pengguna ini dari semua perangkat? Pengguna harus login ulang, termasuk pada perangkat yang diingat.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-red-600 hover:text-red-800 bg-red-50 hover:bg-red-100 px-3 py-1.5 rounded-md transition-colors">
                                        Cabut akses
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    <ul class="divide-y divide-primary-50">
                        @forelse($user->sessions as $session)
                            <li class="px-4 sm:px-6 py-3 flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="text-sm font-medium text-primary-900">{{ $session->device }}</span>
                                    @if($session->id === $currentSessionId)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium bg-green-100 text-green-800 whitespace-nowrap">
                                            Sesi ini
                                        </span>
                                    @endif
                                </div>
                                <div class="text-xs text-gray-500 flex flex-wrap gap-x-4 gap-y-1">
                                    <span>IP: {{ $session->ip_address ?: '-' }}</span>
                                    <span>Terakhir aktif {{ $session->last_activity_at->diffForHumans() }}</span>
                                </div>
                            </li>
                        @empty
                            <li class="px-4 sm:px-6 py-3 text-xs text-gray-500">
                                Tidak ada sesi aktif saat ini.
                            </li>
                        @endforelse
                    </ul>
                </div>
            @empty
                <div class="bg-white rounded-xl shadow-sm border border-primary-100 p-8 text-center">
                    <p class="text-sm text-gray-500">Belum ada pengguna yang sedang login.</p>
                </div>
            @endforelse
        </div>
    </div>
</x-app-layout>
