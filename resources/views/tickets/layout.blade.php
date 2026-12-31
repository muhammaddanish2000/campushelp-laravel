<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | CampusHelp</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;background:#f3f6fa;color:#172b4d;font:16px/1.55 system-ui,sans-serif}
        header{background:#0a2546;color:white}
        nav,main{max-width:1120px;margin:auto;padding:20px}
        nav{display:flex;align-items:center;gap:20px;flex-wrap:wrap}
        nav strong{font-size:22px;margin-right:auto}nav span{color:#f9c94b}
        nav a{color:white}a{color:#135994;text-underline-offset:3px}
        article,aside{background:white;border:1px solid #dce4ee;border-radius:14px;padding:24px;min-width:0}
        .columns{display:grid;grid-template-columns:1.65fr 1fr;gap:20px;align-items:start}
        h1{font-size:28px}h2{font-size:19px;margin:0 0 16px}
        hr{border:0;border-top:1px solid #dce4ee;margin:22px 0}
        label{display:block;font-weight:600;margin-bottom:14px}
        input,textarea,select,button{font:inherit;border:1px solid #b7c4d4;border-radius:7px;padding:10px}
        input,textarea,select{display:block;width:100%;background:white;color:inherit;margin-top:5px}
        input[type=checkbox]{width:auto;display:inline}
        button{background:#154477;color:white;font-weight:600;cursor:pointer;padding:9px 17px}
        button:hover{background:#245d9d}nav button{border-color:#7892ad}
        .entry{border-top:1px solid #dae3ee;padding:16px 0}
        .entry a{font-weight:650}.entry small,small{display:block;color:#50647e}
        .note,.message,.error{padding:14px;border-radius:8px;margin:10px 0}
        .note{background:#fff4d6}.error{color:#86162a;background:#ffe7ec}.message{background:#dcf5e6;color:#165739}
        main{overflow-wrap:anywhere}.prose{white-space:pre-wrap}
        .paging{display:flex;justify-content:space-between;margin-top:14px}
        @media(max-width:760px){.columns{grid-template-columns:1fr}nav{gap:12px}nav strong{width:100%}article,aside{padding:18px}}
    </style>
</head>
<body>
<header>
    <nav>
        <strong>Campus<span>Help</span></strong>
        <a href="{{ route('dashboard') }}">Dashboard</a>
        <a href="{{ route('tickets.index') }}">Tickets</a>
        @if(auth()->user()->isAdmin())
            <a href="{{ route('admin.sla') }}">SLA report</a>
            <a href="{{ route('calendar.index') }}">Calendar</a>
            <a href="{{ route('sla.settings') }}">SLA settings</a>
        @endif
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button>Sign out</button>
        </form>
    </nav>
</header>
<main>
    @if (session('success'))
        <div class="message" role="status">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="error" role="alert">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif
    @yield('content')
</main>
</body>
</html>
