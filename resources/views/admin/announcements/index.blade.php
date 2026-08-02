@extends('layouts.app')

@section('content')
@include('partials.admin-announcement-styles')
<div class="container py-5 announcement-admin-page">
    <div class="announcement-admin-header d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
        <div class="announcement-admin-heading">
            <span class="announcement-admin-icon">@include('partials.admin-dashboard-icon', ['name' => 'announcement'])</span>
            <div>
                <div class="announcement-admin-eyebrow mb-1">Barangay Updates</div>
                <h1 class="h2 fw-bold mb-1">Announcements</h1>
                <p class="text-muted mb-0">Post and manage transport updates for students and parents.</p>
            </div>
        </div>

        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">
            Back to Dashboard
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    <div class="card announcement-admin-panel mb-4">
        <div class="card-header bg-white">
            <strong>Create Announcement</strong>
        </div>
        <div class="card-body">
            <div class="announcement-admin-recipient-note p-3 mb-3"><strong>Recipients:</strong> Approved active students and parents in your barangay are notified when a new announcement is posted.</div>
            <form action="{{ route('admin.announcements.store') }}" method="POST" data-submit-guard="true">
                @csrf

                <div class="mb-3">
                    <label for="title" class="form-label">Title</label>
                    <input
                        type="text"
                        name="title"
                        id="title"
                        class="form-control @error('title') is-invalid @enderror"
                        value="{{ old('title') }}"
                        maxlength="255"
                        required
                    >
                    @error('title')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="message" class="form-label">Message</label>
                    <textarea
                        name="message"
                        id="message"
                        rows="4"
                        class="form-control @error('message') is-invalid @enderror"
                        maxlength="5000"
                        required
                    >{{ old('message') }}</textarea>
                    @error('message')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
                <div class="form-text mb-3">Maximum 5,000 characters. Editing later does not resend the original notification.</div>

                <button type="submit" class="btn btn-success">
                    Post Announcement
                </button>
            </form>
        </div>
    </div>

    <div class="card announcement-admin-panel mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center gap-2">
            <strong>Published Announcements</strong>
            <span class="announcement-admin-count"><strong>{{ $announcements->count() }}</strong> published</span>
        </div>
        <div class="card-body">
            @if ($announcements->isEmpty())
                <p class="text-muted mb-0">No announcements found.</p>
            @else
                <div class="d-grid gap-3">
                    @foreach ($announcements as $announcement)
                        <article class="announcement-admin-record">
                            <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                                <div class="flex-grow-1">
                                    <h2 class="h5 mb-1 announcement-admin-record-title">{{ $announcement->title }}</h2>
                                    <div class="text-muted small mb-2">
                                        Published: {{ optional($announcement->published_at)->format('M d, Y h:i A') ?? '—' }}
                                    </div>
                                    <p class="mb-0 announcement-admin-message">{{ $announcement->message }}</p>
                                </div>

                                <div class="announcement-admin-record-actions">
                                    <a href="{{ route('admin.announcements.edit', $announcement) }}" class="btn btn-sm btn-warning">
                                        Edit
                                    </a>

                                    <button type="button" class="btn btn-outline-warning" data-bs-toggle="modal" data-bs-target="#archiveAnnouncementModal{{ $announcement->id }}">Archive</button>
                                </div>
                            </div>
                        </article>
                        <div class="modal fade" id="archiveAnnouncementModal{{ $announcement->id }}" tabindex="-1" aria-labelledby="archiveAnnouncementLabel{{ $announcement->id }}" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h2 class="modal-title fs-5" id="archiveAnnouncementLabel{{ $announcement->id }}">Archive announcement?</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body">Archive “{{ $announcement->title }}”? You can restore it later.</div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><form action="{{ route('admin.announcements.destroy', $announcement) }}" method="POST" data-submit-guard="true">@csrf @method('DELETE')<button type="submit" class="btn btn-warning">Archive Announcement</button></form></div></div></div></div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="card announcement-admin-panel mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center gap-2">
            <strong>Archived Announcements</strong>
            <span class="announcement-admin-count"><strong>{{ $deletedAnnouncements->count() }}</strong> archived</span>
        </div>
        <div class="card-body">
            @if ($deletedAnnouncements->isEmpty())
                <p class="text-muted mb-0">No archived announcements found.</p>
            @else
                <div class="d-grid gap-3">
                    @foreach ($deletedAnnouncements as $announcement)
                        <article class="announcement-admin-record">
                            <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                                <div class="flex-grow-1">
                                    <h2 class="h5 mb-1 announcement-admin-record-title">{{ $announcement->title }}</h2>
                                    <div class="text-muted small mb-2">
                                        Archived At: {{ optional($announcement->deleted_at)->format('M d, Y h:i A') ?? '—' }}
                                    </div>
                                    <p class="mb-0 announcement-admin-message">{{ $announcement->message }}</p>
                                </div>

                                <div class="announcement-admin-record-actions">
                                    <form action="{{ route('admin.announcements.restore', $announcement->id) }}" method="POST" data-submit-guard="true">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success">
                                            Restore
                                        </button>
                                    </form>

                                    <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteAnnouncementModal{{ $announcement->id }}">Delete</button>
                                </div>
                            </div>
                        </article>
                        <div class="modal fade" id="deleteAnnouncementModal{{ $announcement->id }}" tabindex="-1" aria-labelledby="deleteAnnouncementLabel{{ $announcement->id }}" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h2 class="modal-title fs-5" id="deleteAnnouncementLabel{{ $announcement->id }}">Permanently delete announcement?</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body">This permanently deletes “{{ $announcement->title }}” and cannot be undone.</div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><form action="{{ route('admin.announcements.forceDelete', $announcement->id) }}" method="POST" data-submit-guard="true">@csrf @method('DELETE')<button type="submit" class="btn btn-danger">Permanently Delete</button></form></div></div></div></div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
