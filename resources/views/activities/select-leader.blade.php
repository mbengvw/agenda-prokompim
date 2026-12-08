<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-xl text-primary-900 leading-tight truncate text-center">
            {{ __('Pilih Pimpinan') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <div class="text-center mb-10">
                <h3 class="text-2xl font-extrabold text-gray-900">Kelola Agenda Kegiatan</h3>
                <p class="mt-2 text-sm text-gray-600">Silakan pilih pimpinan terlebih dahulu untuk mengelola agenda kegiatan.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 sm:gap-8">
                @php
                    $fallbackIcon = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />';
                    $quickLeaders = collect($mainLeaders ?? [])->map(fn ($leader) => [
                        'id' => $leader->position,
                        'label' => $leader->displayTitle(),
                        'image' => $leader->photoPath() ? asset($leader->photoPath()) : null,
                    ]);
                @endphp
                
                @foreach($quickLeaders as $ql)
                <a href="{{ route('activities.index', ['leader' => $ql['id'], 'date' => $dateFilter]) }}" 
                   class="flex flex-col items-center justify-center p-8 bg-white rounded-3xl shadow-lg border border-gray-100 hover:border-primary-300 hover:shadow-2xl hover:-translate-y-2 transition-all duration-300 group">
                    <div class="w-24 h-24 rounded-full overflow-hidden flex items-center justify-center mb-6 bg-primary-50 text-primary-500 group-hover:bg-gradient-to-br group-hover:from-primary-500 group-hover:to-primary-600 group-hover:text-white transition-all duration-300 shadow-inner group-hover:shadow-primary-500/50 relative">
                        @if($ql['image'])
                            <img src="{{ $ql['image'] }}" alt="{{ $ql['label'] }}" class="w-full h-full object-cover">
                        @else
                            <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                {!! $fallbackIcon !!}
                            </svg>
                        @endif
                    </div>
                    <span class="font-extrabold text-lg text-gray-800 tracking-wider uppercase group-hover:text-primary-700 transition-colors text-center leading-tight">
                        {{ $ql['label'] }}
                    </span>
                    
                    <div class="mt-4 opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                        <span class="inline-flex items-center px-4 py-1.5 rounded-full text-xs font-bold bg-primary-100 text-primary-700">
                            Kelola Agenda &rarr;
                        </span>
                    </div>
                </a>
                @endforeach
            </div>

            <div class="mt-12 text-center">
                <a href="{{ route('dashboard') }}" class="text-sm font-medium text-gray-500 hover:text-primary-600 transition-colors">
                    &larr; Kembali ke Dashboard
                </a>
            </div>

        </div>
    </div>
</x-app-layout>
