<img src="{{ asset('icons/icon-192.png') }}?v={{ file_exists(public_path('icons/icon-192.png')) ? filemtime(public_path('icons/icon-192.png')) : '1' }}"
     alt="Logo Toko Istianah"
     {{ $attributes->merge(['class' => 'w-20 h-20 rounded-2xl object-cover shadow-sm']) }}>
