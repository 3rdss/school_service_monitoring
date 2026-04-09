@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="mb-4">
        <h1 class="mb-1">Announcements</h1>
        <p class="text-muted mb-0">Manage announcements for your barangay only.</p>
    </div>

    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <strong>Create Announcement</strong>
        </div>
        <div class="card-body">
            <form action="{{ route('admin.announcements.store') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label for="title" class="form-label">Title</label>
                    <input
                        type="text"
                        name="title"
                        id="title"
                        class="form-control @error('title') is-invalid @enderror"
                        value="{{ old('title') }}"
                        required
                    >
                    @error('title')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="message" class="form-label">Message</label>
                    <textarea
                        name="message"
                        id="message"
                        rows="4"
                        class="form-control @error('message') is-invalid @enderror"
                        required
                    >{{ old('message') }}</textarea>
                    @error('message')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <button type="submit" class="btn btn-primary">
                    Post Announcement
                </button>
            </form>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <strong>Published Announcements</strong>
        </div>
        <div class="card-body">
            @if ($announcements->isEmpty())
                <p class="text-muted mb-0">No announcements found.</p>
            @else
                <div class="d-grid gap-3">
                    @foreach ($announcements as $announcement)
                        <div class="border rounded p-3">
                            <div class="d-flex justify-content-between align-items-start gap-3">
                                <div>
                                    <h2 class="h5 mb-1">{{ $announcement->title }}</h2>
                                    <div class="text-muted small mb-2">
                                        Published: {{ optional($announcement->published_at)->format('M d, Y h:i A') ?? '—' }}
                                    </div>
                                    <p class="mb-0">{{ $announcement->message }}</p>
                                </div>

                                <form action="{{ route('admin.announcements.destroy', $announcement) }}" method="POST" onsubmit="return confirm('Delete this announcement?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">
        Back to Dashboard
    </a>
</div>
@endsection