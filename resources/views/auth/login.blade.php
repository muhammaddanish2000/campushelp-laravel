<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Sign In | CampusHelp</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: #f1f5f9;
            color: #172b4d;
        }

        .container {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1fr 1fr;
        }

        .intro {
            background: linear-gradient(
                145deg,
                #071c38,
                #143e70
            );
            color: white;
            padding: 12%;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .brand {
            font-size: 30px;
            font-weight: 700;
            margin-bottom: 65px;
        }

        .brand span {
            color: #f9c94b;
        }

        .intro h1 {
            font-size: clamp(32px, 4vw, 54px);
            line-height: 1.15;
            margin: 0 0 24px;
        }

        .intro p {
            color: #d1dced;
            font-size: 17px;
            line-height: 1.8;
        }

        .accent {
            width: 64px;
            height: 4px;
            background: #f9c94b;
            margin-bottom: 28px;
        }

        .login-section {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 36px;
        }

        .login-card {
            width: 100%;
            max-width: 440px;
            background: white;
            padding: 40px;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 12px 35px
                rgba(15, 23, 42, 0.07);
        }

        h2 {
            margin: 0 0 12px;
            font-size: 28px;
        }

        .subtitle {
            color: #64748b;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 28px;
        }

        .form-group {
            margin-bottom: 22px;
        }

        label {
            display: block;
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 9px;
        }

        input {
            width: 100%;
            padding: 14px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 16px;
        }

        input:focus {
            outline: 3px solid #bfdbfe;
            border-color: #2563eb;
        }

        button {
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 8px;
            background: #123763;
            color: white;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
        }

        button:hover {
            background: #0a2546;
        }

        .alert {
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            line-height: 1.5;
        }

        .error {
            background: #fef2f2;
            color: #991b1b;
        }

        .success {
            background: #ecfdf5;
            color: #166534;
        }

        .footer {
            text-align: center;
            color: #64748b;
            font-size: 12px;
            margin-top: 28px;
        }

        @media (max-width: 768px) {
            .container {
                grid-template-columns: 1fr;
            }

            .intro {
                padding: 32px 24px;
            }

            .brand {
                margin-bottom: 28px;
            }

            .intro h1 {
                font-size: 30px;
            }

            .login-section {
                padding: 24px 16px;
            }

            .login-card {
                padding: 26px;
            }
        }
    </style>
</head>

<body>

<main class="container">

    <section class="intro">

        <div class="brand">
            Campus<span>Help</span>
        </div>

        <div class="accent"></div>

        <h1>
            University ICT
            Service Desk
        </h1>

        <p>
            Submit technical issues, track service
            requests and communicate with your
            ICT support team.
        </p>

    </section>

    <section class="login-section">

        <div class="login-card">

            <h2>Welcome back</h2>

            <p class="subtitle">
                Sign in to access your CampusHelp account.
            </p>

            @if ($errors->any())
                <div class="alert error" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            @if (session('success'))
                <div class="alert success" role="status">
                    {{ session('success') }}
                </div>
            @endif

            <form method="POST"
                  action="{{ route('login.submit') }}">

                @csrf

                <div class="form-group">

                    <label for="email">
                        Email address
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="you@example.edu"
                        autocomplete="username"
                        maxlength="255"
                        required
                        autofocus
                    >

                </div>

                <div class="form-group">

                    <label for="password">
                        Password
                    </label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required
                    >

                </div>

                <button type="submit">
                    Sign In
                </button>

            </form>

            <div class="footer">
                &copy; {{ date('Y') }} CampusHelp
            </div>

        </div>

    </section>

</main>

</body>
</html>
