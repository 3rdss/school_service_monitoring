@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h1 class="mb-3">Driver Dashboard</h1>
            <p class="text-muted mb-0">
                Welcome, {{ auth()->user()->name }}.
            </p>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <h3 class="h5 mb-3">Assigned Bus Information</h3>
            <p class="mb-2 text-muted">
                Bus assignment, trip controls, live GPS tracking, wait requests, QR scanning, and route map
                will be added in later steps.
            </p>

            
        </div>
    </div>
</div>
@endsection