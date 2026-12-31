{{-- Data terstruktur toko (Organization + WebSite) supaya mesin pencari dan agen AI paham siapa Neoskara. --}}
@php
    $organization = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => ['Organization', 'ClothingStore'],
                '@id' => url('/').'#organization',
                'name' => config('app.name'),
                'url' => url('/'),
                'logo' => asset('images/brand/logo.png'),
                'description' => __('store.meta_description'),
                'address' => [
                    '@type' => 'PostalAddress',
                    'addressLocality' => 'Barabai',
                    'addressRegion' => 'Kalimantan Selatan',
                    'addressCountry' => 'ID',
                ],
                'sameAs' => ['https://www.instagram.com/neoskara/'],
            ],
            [
                '@type' => 'WebSite',
                '@id' => url('/').'#website',
                'name' => config('app.name'),
                'url' => url('/'),
                'inLanguage' => 'id-ID',
                'publisher' => ['@id' => url('/').'#organization'],
            ],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($organization, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
