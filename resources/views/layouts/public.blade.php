<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ getApplicationName() }} | Laundry Ordering</title>
    <link rel="icon" type="image/png" href="{{ asset(getFavIcon()) }}">
    <link href="{{ asset('assets/css/poppinsfont.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/nucleo-icons.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/nucleo-svg.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/vendors/font-awesome/css/font-awesome.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/argon-dashboard.min28b5.css?v=2.0.0') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/style.css') }}" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    @livewireStyles
    @livewireScripts
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body class="bg-gray-100">
    <nav class="navbar navbar-expand-lg bg-white shadow-sm px-3 px-md-5">
        <a class="navbar-brand fw-bold" href="{{ route('online.shop') }}">{{ getApplicationName() }}</a>
        <div class="ms-auto d-flex align-items-center gap-3">
            <a href="{{ route('online.cart') }}">Cart ({{ array_sum(session(\App\Services\OnlineCart::SESSION_KEY, [])) }})</a>
            @if (Auth::check() && (int) Auth::user()->user_type === \App\Models\User::TYPE_CUSTOMER)
                <a href="{{ route('customer.orders') }}">My orders</a>
                <form method="POST" action="{{ route('customer.logout') }}">
                    @csrf
                    <button class="btn btn-link p-0" type="submit">Log out</button>
                </form>
            @elseif (Auth::check() && (int) Auth::user()->user_type === \App\Models\User::TYPE_DELIVERY)
                <a href="{{ route('delivery.dashboard') }}">Assigned orders</a>
                <form method="POST" action="{{ route('delivery.logout') }}">
                    @csrf
                    <button class="btn btn-link p-0" type="submit">Log out</button>
                </form>
            @else
                <a href="{{ route('customer.login') }}">Log in</a>
            @endif
        </div>
    </nav>
    <main class="container py-4 py-md-5">
        {{ $slot }}
    </main>
    <footer class="container pb-4 text-muted small">
        Map tiles on location pages are provided by OpenStreetMap; map requests may reveal the viewed coordinates to its tile servers.
    </footer>
    <script src="{{ asset('assets/js/jquery-3.6.0.min.js') }}"></script>
    <script src="{{ asset('assets/js/core/popper.min.js') }}"></script>
    <script src="{{ asset('assets/js/core/bootstrap.min.js') }}"></script>
    @stack('js')
</body>
</html>
