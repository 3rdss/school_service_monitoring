<section class="privacy-section">
    <div class="d-flex gap-3">
        <span class="privacy-section-icon">1</span>
        <div>
            <h2 class="fw-bold mb-2">Personal Information We Collect</h2>
            <p class="mb-0">
                The system collects account and registration details such as name, email address, contact number,
                barangay, student ID number, course, year level, parent relationship details, driver license details,
                and account status. These records are used for registration review, transport monitoring, account
                management, and school service operations.
            </p>
        </div>
    </div>
</section>

<section class="privacy-section">
    <div class="d-flex gap-3">
        <span class="privacy-section-icon">2</span>
        <div>
            <h2 class="fw-bold mb-2">Student School Proof and Parent Proof Uploads</h2>
            <p class="mb-0">
                A Student ID image or a cropped COR Student General Information/header section showing the student's
                full name and Student ID number, including the same minimal student school proof submitted with a
                Parent/Guardian registration, are used only to verify registration requests and the linked student.
                Users should crop or cover grades, subjects, units, schedules, payment details, and other information
                not needed for verification. Sensitive uploads are stored in private Laravel storage and are accessible
                only to authorized users for review and verification.
            </p>
        </div>
    </div>
</section>

<section class="privacy-section">
    <div class="d-flex gap-3">
        <span class="privacy-section-icon">3</span>
        <div>
            <h2 class="fw-bold mb-2">Live Bus and Driver Location Tracking</h2>
            <p class="mb-0">
                Live bus tracking is used to help approved students, parents, drivers, and barangay personnel monitor
                active school service trips. Driver GPS/location updates may be processed during active trip workflows
                for live tracking, arrival detection, delay checks, overspeed monitoring, trip history, and safety records.
            </p>
        </div>
    </div>
</section>

<section class="privacy-section">
    <div class="d-flex gap-3">
        <span class="privacy-section-icon">4</span>
        <div>
            <h2 class="fw-bold mb-2">QR Boarding, Wait Request, and I'm Here Actions</h2>
            <p class="mb-0">
                QR boarding validation, Wait Request, and I'm Here actions are recorded to support safe boarding,
                pickup coordination, driver responses, audit logs, and parent/student transport status updates.
                Users must use these features only for real school service activity.
            </p>
        </div>
    </div>
</section>

<section class="privacy-section">
    <div class="d-flex gap-3">
        <span class="privacy-section-icon">5</span>
        <div>
            <h2 class="fw-bold mb-2">Notifications, Announcements, Feedback, and Reports</h2>
            <p class="mb-0">
                The system may send account, transport, boarding, waiting-state, trip, announcement, and safety
                notifications. Student feedback and reports may be reviewed by authorized barangay personnel for
                service improvement, follow-up, and issue handling.
            </p>
        </div>
    </div>
</section>

<section class="privacy-section">
    <div class="d-flex gap-3">
        <span class="privacy-section-icon">6</span>
        <div>
            <h2 class="fw-bold mb-2">Admin and Super Admin Access</h2>
            <p class="mb-0">
                Barangay admins and super admins may access relevant records based on their role and barangay
                permissions. Access is intended only for account approval, transport operations, safety monitoring,
                support, reporting, and system administration.
            </p>
        </div>
    </div>
</section>

<section class="privacy-section">
    <div class="d-flex gap-3">
        <span class="privacy-section-icon">7</span>
        <div>
            <h2 class="fw-bold mb-2">User Responsibilities</h2>
            <ul class="mb-0 ps-3">
                <li>Provide true and updated registration information.</li>
                <li>Use QR, waiting-state, feedback, and tracking features only for legitimate school service use.</li>
                <li>Keep account credentials private and do not share access with others.</li>
                <li>Respect student, parent, driver, and barangay data shown inside the system.</li>
                <li>Report incorrect information, suspicious access, or transport safety concerns promptly.</li>
            </ul>
        </div>
    </div>
</section>

<section class="privacy-section">
    <div class="d-flex gap-3">
        <span class="privacy-section-icon">8</span>
        <div>
            <h2 class="fw-bold mb-2">Data Protection Statement</h2>
            <p class="mb-0">
                The system keeps MySQL as the source of truth for official records. Laravel handles validation,
                writes, approvals, logs, and business rules. Firestore is used only for selected live operational
                tracking data. Client-side direct writes to Firestore are not allowed for official business records.
            </p>
        </div>
    </div>
</section>

@if (config('features.public_contact_requests'))
    <section class="privacy-section">
        <div class="d-flex gap-3">
            <span class="privacy-section-icon">9</span>
            <div>
                <h2 class="fw-bold mb-2">Contact Request Privacy Notice</h2>
                <p class="mb-0">
                    When a visitor submits the public contact form, the provided contact details and message are used
                    only to respond to the request and discuss possible system access or support.
                </p>
            </div>
        </div>
    </section>
@endif
