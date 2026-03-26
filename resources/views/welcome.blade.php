<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>School Service Monitoring System</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-light">

    <div class="container py-5">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-lg-6 col-md-8">
                <div class="card shadow border-0">
                    <div class="card-body p-5 text-center">
                        <h1 class="display-6 fw-bold mb-3">School Service Monitoring System</h1>
                        <p class="text-muted mb-4">
                            Register as a student or parent, or log in to access your account.
                        </p>

                        <div class="d-grid gap-3">
                            <a href="{{ route('student.register.create') }}" class="btn btn-primary btn-lg">
                                Register as a Student
                            </a>

                            <a href="{{ route('parent.register.create') }}" class="btn btn-success btn-lg">
                                Register as a Parent
                            </a>

                            <a href="{{ route('login') }}" class="btn btn-dark btn-lg">
                                Log In
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>