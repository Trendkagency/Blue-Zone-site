{{-- Demo branch: the banner and mark styles the Filament panel needs while DEMO_MODE is on. --}}
<link rel="stylesheet" href="{{ asset('css/demo.css') }}?v={{ file_exists(public_path('css/demo.css')) ? filemtime(public_path('css/demo.css')) : time() }}">
