<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Interface languages
    |--------------------------------------------------------------------------
    |
    | "oz" is Uzbek in Cyrillic script, "uz" is Uzbek in Latin script. The
    | first entry is used when nothing else is selected (see APP_LOCALE).
    | "carbon" is the locale used for month and weekday names.
    |
    */

    'locales' => [
        'oz' => ['label' => 'Ўзбекча', 'short' => 'ЎЗ', 'carbon' => 'uz_Cyrl', 'html' => 'uz-Cyrl'],
        'uz' => ['label' => "O'zbekcha", 'short' => 'UZ', 'carbon' => 'uz_Latn', 'html' => 'uz-Latn'],
        'ru' => ['label' => 'Русский', 'short' => 'РУ', 'carbon' => 'ru', 'html' => 'ru'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Company defaults
    |--------------------------------------------------------------------------
    |
    | Used until the values are changed in the admin panel (Settings page).
    |
    */

    'company' => [
        'name' => 'Fair Value',
        'legal_name' => '"FAIR VALUE" MChJ',
        'phone' => '+998 90 159-01-02',
        'phone2' => '',
        'email' => 'info@fairvalue.uz',
        'address' => '',
        'working_hours' => '09:00 – 18:00',
        'telegram' => '',
        'instagram' => 'fairvalueuz',
        'license' => '',
        'inn' => '',
        'bank_account' => '',
        'bank_name' => '',
        'bank_mfo' => '',
        'director' => '',
        'map_url' => '',
        // Printed on the valuation reports.
        'legal_name_ru' => 'Общество с ограниченной ответственностью "FAIR VALUE"',
        'oked' => '',
        'membership' => '',
        'report_city' => 'Toshkent',
        // Printed on service contracts and invoices.
        'insurance_policy' => '',
        'chief_accountant' => '',
        // Numbering of contracts and reports: {n} or {nnnn} (0001), {yy}, {yyyy}.
        'contract_number_format' => '{n}-{yy}',
        'report_number_format' => '{yyyy}/{nnnn}',
        // 1: reports are completed only when the director (an administrator) approves them.
        'require_approval' => '0',
        // VAT rate in percent; 0 when the company is not a VAT payer.
        'vat_rate' => '0',
        // Alphabet of new reports: latn or cyrl (each object can still choose).
        'report_script' => 'latn',
        // Look of the admin panel: classic (like the valuation portal the appraisers know) or modern,
        // and the colour of the classic menu: azure (light blue) or orange.
        'admin_theme' => 'classic',
        'admin_color' => 'azure',
        // Numbers on the home page; empty ones are not shown.
        'stat_years' => '',
        'stat_reports' => '',
        'stat_clients' => '',
        'stat_banks' => '',
        'labor_rate' => '120000',
    ],

    /*
    |--------------------------------------------------------------------------
    | Currency rates
    |--------------------------------------------------------------------------
    |
    | Official rates are taken from the Central Bank of Uzbekistan.
    |
    */

    'currency' => [
        'source' => env('CBU_RATES_URL', 'https://cbu.uz/uz/arkhiv-kursov-valyut/json/'),
        'codes' => ['USD', 'EUR', 'RUB', 'GBP', 'CNY', 'KZT'],
        'refresh_minutes' => 180,
        // Rates of past dates (valuation date, dates of offers) are downloaded from the archive.
        'history' => (bool) env('CBU_HISTORY', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | First administrator
    |--------------------------------------------------------------------------
    |
    | Created by "php artisan db:seed". When no password is set a random one
    | is generated and printed to the console.
    |
    */

    'admin' => [
        'email' => env('ADMIN_EMAIL', 'admin@fairvalue.uz'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Demo mode
    |--------------------------------------------------------------------------
    |
    | Shows the demo account on the sign-in page. Turned on by
    | "composer demo" and in Codespaces; never enable it on the real site.
    |
    */

    'demo' => (bool) env('DEMO_MODE', false),

    // The public website of the company (home, services, contacts, requests). Off: the address opens the
    // work panel. Settings → "Public website" overrides this once it is set there.
    'public_site' => (bool) env('PUBLIC_SITE', false),

    /*
    |--------------------------------------------------------------------------
    | A temporary link to this computer
    |--------------------------------------------------------------------------
    |
    | "php artisan share" (LINK-OCHISH.bat on Windows) opens the system that
    | runs on this computer to the internet through a Cloudflare quick tunnel.
    | cloudflared is looked for beside the system and on the PATH, and
    | downloaded once when it is not found; CLOUDFLARED_PATH points to it.
    |
    */

    'share' => [
        'cloudflared' => env('CLOUDFLARED_PATH'),
        // The tunnel of the company's own Cloudflare account (php artisan share:token): the same address
        // every time, set in Cloudflare, in place of a new trycloudflare.com link.
        'token' => env('CLOUDFLARE_TUNNEL_TOKEN'),
        'url' => env('SHARE_URL'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Analogues for the comparative approach
    |--------------------------------------------------------------------------
    |
    | Sale offers are read only from these sites (and their subdomains).
    | Adjustments are percentages suggested for every analogue; the appraiser
    | can change each of them.
    |
    */

    'analogs' => [
        'domains' => array_values(array_filter(array_map('trim', explode(',', (string) env(
            'ANALOG_DOMAINS', 'olx.uz,uybor.uz,realt24.uz,domtut.uz'
        ))))),
        'max_links' => 10,
        'search_results' => 8,
        'bargain' => -5.0,           // asking price → sale price (0.95, as on the portal)
        // Size coefficient by the total area, m² (up to, coefficient; null — any bigger): the adjustment for
        // area is the difference of the object's and the analogue's. The portal's values seen so far.
        'size_coefficients' => [[100, 0.31], [null, 0.26]],
        'communication_step' => 1.0, // % for each engineering communication the analogue lacks
        'outlier' => 0.35,           // further than ±35 % from the median → left out
    ],

    /*
    |--------------------------------------------------------------------------
    | Audit log
    |--------------------------------------------------------------------------
    |
    | Records older than this are removed every night (php artisan audit:prune).
    |
    */

    'ai' => [
        // Reading scans of passports and cadastral extracts with Claude (sends the scans to Anthropic).
        'documents' => (bool) env('AI_DOCUMENTS', true),
    ],

    'audit' => [
        'retention_days' => (int) env('AUDIT_RETENTION_DAYS', 1095),
    ],

    'uploads' => [
        'max_kb' => 20480,
        'mimes' => 'pdf,doc,docx,xls,xlsx,jpg,jpeg,png,webp,heic,zip,rar,txt',
    ],

    /*
    |--------------------------------------------------------------------------
    | Map
    |--------------------------------------------------------------------------
    |
    | Tiles of the maps where the location of real estate is marked and
    | printed. OpenStreetMap by default; its attribution must stay visible.
    |
    */

    'map' => [
        'tiles' => env('MAP_TILES', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
        'attribution' => env('MAP_ATTRIBUTION', '© OpenStreetMap'),
        // Address search (Nominatim API).
        'search' => env('MAP_SEARCH', 'https://nominatim.openstreetmap.org/search'),
        // Landmarks of a district (Overpass API), tried in this order.
        'overpass' => array_values(array_filter(array_map('trim', explode(',', (string) env(
            'MAP_OVERPASS', 'https://overpass-api.de/api/interpreter,https://overpass.kumi.systems/api/interpreter'
        ))))),
        'center' => [41.3111, 69.2797],
    ],

    /*
    |--------------------------------------------------------------------------
    | PDF files
    |--------------------------------------------------------------------------
    |
    | The report and the contract are printed into PDF files by Chromium on
    | the server (apt install chromium). Without it the buttons open the
    | page with the print dialog. PDF_CHROME names a Chromium in another place.
    |
    */

    'pdf' => [
        'chrome' => env('PDF_CHROME', ''),
    ],
];
