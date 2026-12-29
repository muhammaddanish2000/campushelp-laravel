<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Dashboard | CampusHelp</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f1f5f9;
            font-family: Arial, sans-serif;
            color: #172b4d;
        }

        header {
            background: #0a2546;
            color: white;
            padding: 20px 6%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .brand {
            font-size: 25px;
            font-weight: bold;
        }

        .brand span {
            color: #f9c94b;
        }

        main {
            max-width: 1100px;
            margin: 40px auto;
            padding: 0 24px;
        }

        .profile {
            background: white;
            padding: 28px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
        }

        .profile p {
            color: #475569;
            line-height: 1.7;
        }

        .cards {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 24px;
        }

        .card {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 24px;
        }

        .card h3 {
            font-size: 14px;
            color: #64748b;
            margin: 0 0 16px;
        }

        .number {
            font-size: 34px;
            font-weight: bold;
        }

        .overdue {
            color: #b91c1c;
        }

        button {
            background: #ffffff;
            color: #0a2546;
            padding: 11px 20px;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            font-weight: bold;
        }

        nav {
            display: flex;
            flex-wrap: wrap;
            gap: 18px;
            margin: 24px 0;
        }

        nav a {
            color: #174c8c;
            font-weight: 600;
        }

        h1 {
            font-size: 28px;
            margin-top: 0;
        }
    </style>
</head>

<body>

<header>

    <div class="brand">
        Campus<span>Help</span>
    </div>

    <form method="POST"
          action="{{ route('logout') }}">

        @csrf

        <button type="submit">
            Sign Out
        </button>

    </form>

</header>

<main>

    <nav>
        <a href="{{ route('tickets.index') }}">Tickets</a>

        <a href="{{ route('dashboard') }}">
            My Dashboard
        </a>

        @if (auth()->user()->isStaff())

            <a href="{{ route('staff.dashboard') }}">
                ICT Operations
            </a>

        @endif

        @if (auth()->user()->isAdmin())

            <a href="{{ route('admin.dashboard') }}">
                Administration
            </a>

        @endif

    </nav>

    <section class="profile">

        <h1>{{ $pageTitle }}</h1>

        <h2>Welcome, {{ auth()->user()->name }}</h2>

        <p>
            <strong>Email:</strong>
            {{ auth()->user()->email }}
        </p>

        <p>
            <strong>Role:</strong>

            @if (auth()->user()->isAdmin())
                Administrator
            @elseif (auth()->user()->isIctOfficer())
                ICT Officer
            @else
                Requester
            @endif
        </p>

        <p>
            <strong>Department:</strong>
            {{ auth()->user()->department ?? 'Not assigned' }}
        </p>

    </section>

    <section class="cards">

        <div class="card">
            <h3>Total Tickets</h3>
            <div class="number">
                {{ $totalTickets }}
            </div>
        </div>

        <div class="card">
            <h3>Open Tickets</h3>
            <div class="number">
                {{ $openTickets }}
            </div>
        </div>

        <div class="card">
            <h3>Resolved Tickets</h3>
            <div class="number">
                {{ $resolvedTickets }}
            </div>
        </div>

        <div class="card">
            <h3>Overdue Tickets</h3>
            <div class="number overdue">
                {{ $overdueTickets }}
            </div>
        </div>

    </section>

</main>

</body>
</html>
