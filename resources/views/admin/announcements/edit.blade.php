@extends('layouts.app')

@section('content')
@include('partials.admin-announcement-styles')
<div class="container py-5 announcement-admin-page">
    <div class="announcement-admin-header mb-4">
        <div class="announcement-admin-heading">
            <span class="announcement-admin-icon">@include('partials.admin-dashboard-icon', ['name' => 'announcement'])</span>
            <div>
                <div class="announcement-admin-eyebrow mb-1">Update Published Message</div>
                <h1 class="h2 fw-bold mb-1">Edit Announcement</h1>
                <p class="text-muted mb-0">Update the title or message without resending the original notification.</p>
            </div>
        </div>
    </div>

    <div class="card announcement-admin-panel">
        <div class="card-body">
            <form action="{{ route('admin.announcements.update', $announcement) }}" method="POST" data-submit-guard="true">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-12">
                        <label for="title" class="form-label">Title</label>
                        <input
                            type="text"
                            name="title"
                            id="title"
                            class="form-control @error('title') is-invalid @enderror"
                            value="{{ old('title', $announcement->title) }}"
                            maxlength="255"
                            required
                        >
                        @error('title')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label for="message" class="form-label">Message</label>
                        <textarea
                            name="message"
                            id="message"
                            rows="5"
                            class="form-control @error('message') is-invalid @enderror"
                            maxlength="5000"
                            required
                        >{{ old('message', $announcement->message) }}</textarea>
                        @error('message')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="form-text mt-2">Maximum 5,000 characters.</div>
                <div class="mt-4 d-flex gap-2 announcement-admin-form-actions">
                    <button type="submit" class="btn btn-success">Update Announcement</button>
                    <a href="{{ route('admin.announcements.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
