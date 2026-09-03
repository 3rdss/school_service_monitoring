<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirm Password</title>
    @include('partials.brand-head')
    @vite('resources/js/app.js')
</head>
<body class="bg-light">

    <div class="container py-5">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-lg-5 col-md-7">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4 p-md-5">
                        <div class="text-center mb-4">
                            <div class="mb-3">
                                @include('partials.brand-logo', ['size' => 80, 'class' => 'mx-auto'])
                            </div>
                            <h1 class="h2 fw-bold mb-2">Confirm Password</h1>
                            <p class="text-muted mb-0">
                                Please confirm your password before continuing.
                            </p>
                        </div>

                        @if ($errors->any())
                            <div class="alert alert-danger" role="alert">
                                @if ($errors->count() === 1)
                                    <div data-error-message>{{ $errors->first() }}</div>
                                @else
                                    <ul class="mb-0">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        @endif

                        <form method="POST" action="{{ route('password.confirm') }}" data-submit-guard="true">
                            @csrf

                            <div class="mb-4">
                                <label for="password" class="form-label">Password</label>
                                <input
                                    id="password"
                                    type="password"
                                    name="password"
                                    class="form-control @error('password') is-invalid @enderror"
                                    required
                                    autocomplete="current-password"
                                    autofocus
                                >
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-dark btn-lg" data-submitting-text="Confirming...">
                                    Confirm
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @include('partials.submit-guard')
</body>
</html>
