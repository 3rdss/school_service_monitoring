@php
    $academicStudent = $student ?? null;
    $controlSize = $controlSize ?? '';
    $inputClass = trim('form-control ' . ($controlSize ? "form-control-{$controlSize}" : ''));
    $selectClass = trim('form-select ' . ($controlSize ? "form-select-{$controlSize}" : ''));
    // Legacy rows without an education level are College registrations.
    $educationLevel = old('education_level', $academicStudent?->education_level ?? 'college');
    $gradeParts = $academicStudent?->gradeLevelParts() ?? ['grade' => null, 'strand' => null];
    $gradeLevel = old('grade_level', $gradeParts['grade']);
    $strand = old('shs_strand', $gradeParts['strand']);
@endphp

<div class="col-12" data-education-level-group>
    <span class="form-label fw-semibold d-block" id="education_level_label">Education Level</span>
    <div class="d-flex flex-wrap gap-4" role="radiogroup" aria-labelledby="education_level_label">
        @foreach (\App\Models\Student::EDUCATION_LEVELS as $value => $label)
            <div class="form-check">
                <input class="form-check-input" type="radio" name="education_level" id="education_level_{{ $value }}" value="{{ $value }}" @checked($educationLevel === $value) required>
                <label class="form-check-label" for="education_level_{{ $value }}">{{ $label }}</label>
            </div>
        @endforeach
    </div>
    @error('education_level')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>

<div class="col-md-6" data-academic-section="college">
    <label for="course" class="form-label fw-semibold">Course</label>
    <input type="text" name="course" id="course" class="{{ $inputClass }} @error('course') is-invalid @enderror" value="{{ old('course', $academicStudent?->course) }}" placeholder="BSIT" maxlength="255" required>
    @error('course')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="col-md-6" data-academic-section="college">
    <label for="year_level" class="form-label fw-semibold">Year Level</label>
    <select name="year_level" id="year_level" class="{{ $selectClass }} @error('year_level') is-invalid @enderror" required>
        <option value="">-- Select Year Level --</option>
        @foreach (\App\Models\Student::YEAR_LEVELS as $yearLevel)
            <option value="{{ $yearLevel }}" @selected(old('year_level', $academicStudent?->year_level) === $yearLevel)>{{ $yearLevel }}</option>
        @endforeach
    </select>
    @error('year_level')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="col-md-6" data-academic-section="high_school">
    <label for="grade_level" class="form-label fw-semibold">Grade Level</label>
    <select name="grade_level" id="grade_level" class="{{ $selectClass }} @error('grade_level') is-invalid @enderror" required>
        <option value="">-- Select Grade Level --</option>
        @foreach (\App\Models\Student::GRADE_LEVELS as $grade)
            <option value="{{ $grade }}" @selected($gradeLevel === $grade)>{{ $grade }}</option>
        @endforeach
    </select>
    @error('grade_level')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="col-md-6" data-academic-section="senior_high">
    <label for="shs_strand" class="form-label fw-semibold">Strand</label>
    <select name="shs_strand" id="shs_strand" class="{{ $selectClass }} @error('shs_strand') is-invalid @enderror" required>
        <option value="">-- Select Strand --</option>
        @foreach (\App\Models\Student::SHS_STRANDS as $strandOption)
            <option value="{{ $strandOption }}" @selected($strand === $strandOption)>{{ $strandOption }}</option>
        @endforeach
    </select>
    @error('shs_strand')<div class="invalid-feedback">{{ $message }}</div>@enderror
    <div class="form-text">Required for Grade 11 and Grade 12.</div>
</div>

<script>
    (function () {
        var group = document.querySelector('[data-education-level-group]');
        var form = group?.closest('form');

        if (!form) {
            return;
        }

        var seniorHighGrades = @json(\App\Models\Student::SENIOR_HIGH_GRADE_LEVELS);
        var gradeSelect = form.querySelector('#grade_level');

        // Hidden sections are disabled so they are neither validated in the browser nor submitted.
        function syncAcademicSections() {
            var level = form.querySelector('input[name="education_level"]:checked')?.value || 'college';
            var visible = {
                college: level === 'college',
                high_school: level === 'high_school',
                senior_high: level === 'high_school' && seniorHighGrades.includes(gradeSelect?.value),
            };

            form.querySelectorAll('[data-academic-section]').forEach(function (section) {
                var show = visible[section.dataset.academicSection] === true;
                section.hidden = !show;
                section.querySelectorAll('input, select').forEach(function (field) {
                    field.disabled = !show;
                });
            });
        }

        form.querySelectorAll('input[name="education_level"]').forEach(function (radio) {
            radio.addEventListener('change', syncAcademicSections);
        });
        gradeSelect?.addEventListener('change', syncAcademicSections);
        syncAcademicSections();
    })();
</script>
