<?php

namespace App\Filament\Teacher\Pages;

use App\Models\ClassTermApproval;
use App\Models\Classroom;
use App\Models\ClassTeacherAssignment;
use App\Models\Score;
use App\Models\Session;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\SubjectResult;
use App\Models\TeacherSubjectAssignment;
use App\Models\Term;
use App\Models\TermResult;
use App\Services\AttendanceService;
use App\Services\ClassRemarksSpreadsheetService;
use App\Services\ClassTraitsSpreadsheetService;
use App\Services\ResultCalculationService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\WithFileUploads;

class ProcessClassResults extends Page
{
    use WithFileUploads;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-check-badge';

    protected static string | \UnitEnum | null $navigationGroup = 'Results';

    protected static ?string $navigationLabel = 'Process Class Results';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.teacher.pages.process-class-results';

    public static function canAccess(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        if ($user->canAccessAdminPage('process_class_results')) {
            return true;
        }

        return ClassTeacherAssignment::where('teacher_id', $user->id)->exists();
    }

    public ?int $session_id = null;
    public ?int $term_id = null;
    public ?int $classroom_id = null;

    // ── Table Filtering & Sorting state ──────────────────────────────────────
    public string $sortBy = 'name'; // 'name', 'position', 'mark_obtained', 'percentage', 'admission_number'
    public string $sortDirection = 'asc'; // 'asc', 'desc'
    public string $search = '';

    public string $divisionFilter = 'all';

    // ── Student Remarks & Attendance state ───────────────────────────────────
    /** @var array<int, array{times_present: int|string|null, class_teacher_comment: string}> */
    public array $remarks = [];

    // ── Behavioral Traits & Skills Rating state ──────────────────────────────
    /** @var array<int, array{affective: array<string, int|string|null>, psychomotor: array<string, int|string|null>}> */
    public array $traits = [];

    // ── Spreadsheet file uploads ─────────────────────────────────────────────
    public $uploadFile = null;
    public $traitsFile = null;

    // ── Admin Final Approval state ───────────────────────────────────────────
    public ?int $times_school_opened = null;
    public ?string $next_term_begins = null;
    public bool $showMissingMidtermModal = false;

    /** @var array<string, array<int, array{name: string, reason: string}>> */
    public array $missingMidtermDetails = [];

    public string $missingMidtermClassName = '';

    public string $approvalStatus = 'pending';
    public ?string $approvedAt = null;
    public ?string $approvedByName = null;

    public function mount(): void
    {
        $activeSession = Session::where('is_active', true)->first();
        if ($activeSession) {
            $this->session_id = $activeSession->id;
            $activeTerm = Term::where('session_id', $activeSession->id)
                ->where('is_active', true)
                ->first();
            if ($activeTerm) {
                $this->term_id = $activeTerm->id;
            }
        }

        $user = Auth::user();
        if ($user && $user->isTeacher()) {
            $assignedClassId = ClassTeacherAssignment::where('teacher_id', $user->id)
                ->where('session_id', $this->session_id)
                ->value('class_id');
            if ($assignedClassId) {
                $this->classroom_id = $assignedClassId;
            }
        }

        if (request()->has('session_id')) {
            $this->session_id = (int) request()->query('session_id');
        }
        if (request()->has('term_id')) {
            $this->term_id = (int) request()->query('term_id');
        }
        if (request()->has('classroom_id')) {
            $this->classroom_id = (int) request()->query('classroom_id');
        }

        $this->loadClassData();
    }

    public function updatedSessionId(): void
    {
        $this->term_id = null;
        $this->classroom_id = null;
        $this->loadClassData();
    }

    public function updatedTermId(): void
    {
        $this->classroom_id = null;
        $this->loadClassData();
    }

    public function updatedClassroomId(): void
    {
        $this->loadClassData();
    }

    public function loadClassData(): void
    {
        $this->remarks = [];

        if (! $this->session_id || ! $this->term_id || ! $this->classroom_id) {
            $this->times_school_opened = null;
            $this->next_term_begins = null;
            $this->approvalStatus = 'pending';
            $this->approvedAt = null;
            $this->approvedByName = null;
            return;
        }

        // Load existing term results for student remarks
        $termResults = TermResult::where('classroom_id', $this->classroom_id)
            ->where('session_id', $this->session_id)
            ->where('term_id', $this->term_id)
            ->get()
            ->keyBy('student_id');

        $enrolledIds = StudentEnrollment::where('classroom_id', $this->classroom_id)
            ->where('session_id', $this->session_id)
            ->pluck('student_id');

        $this->remarks = [];
        $this->traits = [];

        $attendanceService = app(AttendanceService::class);

        foreach ($enrolledIds as $studentId) {
            $tr = $termResults->get($studentId);
            $timesPresent = $tr?->times_present;

            // Auto-calculate from Attendance records if unset
            if ($timesPresent === null) {
                $stats = $attendanceService->calculateStudentAttendance($studentId, $this->term_id, $this->session_id);
                if ($stats['total_recorded'] > 0) {
                    $timesPresent = $stats['times_present'];
                }
            }

            $this->remarks[$studentId] = [
                'times_present'         => $timesPresent,
                'class_teacher_comment' => $tr?->class_teacher_comment ?? '',
                'principal_comment'     => $tr?->principal_comment ?? '',
            ];

            $this->traits[$studentId] = [
                'affective'   => is_array($tr?->affective_domain) ? $tr->affective_domain : [],
                'psychomotor' => is_array($tr?->psychomotor_skills) ? $tr->psychomotor_skills : [],
            ];
        }

        // Load approval record
        $approval = ClassTermApproval::where('classroom_id', $this->classroom_id)
            ->where('session_id', $this->session_id)
            ->where('term_id', $this->term_id)
            ->with('approvedBy')
            ->first();

        if ($approval) {
            $this->times_school_opened = $approval->times_school_opened;
            $this->next_term_begins    = $approval->next_term_begins;
            $this->approvalStatus      = $approval->status;
            $this->approvedAt          = $approval->approved_at?->format('d M Y, h:i A');
            $this->approvedByName      = $approval->approvedBy?->name;
        } else {
            // Default calculated school days from attendance
            $classDays = $attendanceService->calculateClassSchoolDays($this->classroom_id, $this->term_id);
            $this->times_school_opened = $classDays > 0 ? $classDays : null;
            $this->next_term_begins    = null;
            $this->approvalStatus      = 'pending';
            $this->approvedAt          = null;
            $this->approvedByName      = null;
        }
    }

    /**
     * Force synchronization of student attendance and school days from daily attendance records.
     */
    public function syncFromAttendance(): void
    {
        if (! $this->session_id || ! $this->term_id || ! $this->classroom_id) {
            Notification::make()->title('Please select session, term, and classroom first.')->warning()->send();
            return;
        }

        $service = app(AttendanceService::class);
        $updatedCount = 0;

        foreach ($this->remarks as $studentId => $data) {
            $stats = $service->calculateStudentAttendance($studentId, $this->term_id, $this->session_id);
            if ($stats['total_recorded'] > 0) {
                $this->remarks[$studentId]['times_present'] = $stats['times_present'];
                $updatedCount++;
            }
        }

        $classDays = $service->calculateClassSchoolDays($this->classroom_id, $this->term_id);
        if ($classDays > 0) {
            $this->times_school_opened = $classDays;
        }

        Notification::make()
            ->title('Attendance metrics synchronized!')
            ->body("Updated attendance for {$updatedCount} students based on daily roll-call records.")
            ->success()
            ->send();
    }

    public function getSessionsProperty()
    {
        return Session::orderByDesc('start_year')->get();
    }

    public function getTermsProperty()
    {
        if (! $this->session_id) {
            return collect();
        }

        return Term::where('session_id', $this->session_id)
            ->orderBy('order')
            ->get();
    }

    public function getClassroomsProperty()
    {
        $user = Auth::user();
        if ($user->canManageAcademics()) {
            return Classroom::orderBy('name')->get();
        }

        $assignedIds = ClassTeacherAssignment::where('teacher_id', $user->id)
            ->where('session_id', $this->session_id)
            ->pluck('class_id');

        return Classroom::whereIn('id', $assignedIds)->orderBy('name')->get();
    }

    public function getSubjectStatusListProperty(): array
    {
        if (! $this->session_id || ! $this->term_id || ! $this->classroom_id) {
            return [];
        }

        $classroom = Classroom::find($this->classroom_id);
        if (! $classroom) {
            return [];
        }

        $classroomSubjectIds = $classroom->subjects()
            ->where('is_active', true)
            ->pluck('subjects.id')
            ->toArray();

        if (! empty($classroomSubjectIds)) {
            $validSubjectIds = $classroomSubjectIds;
        } else {
            $assignedSubjectIds = TeacherSubjectAssignment::where('classroom_id', $this->classroom_id)
                ->where('session_id', $this->session_id)
                ->where('term_id', $this->term_id)
                ->pluck('subject_id')
                ->unique()
                ->toArray();

            $validSubjectIds = ! empty($assignedSubjectIds)
                ? $assignedSubjectIds
                : SubjectResult::where('classroom_id', $this->classroom_id)
                    ->where('session_id', $this->session_id)
                    ->where('term_id', $this->term_id)
                    ->pluck('subject_id')
                    ->unique()
                    ->toArray();
        }

        $subjects = Subject::whereIn('id', $validSubjectIds)->active()->orderBy('name')->get();
        $activeSubjectIds = $subjects->pluck('id')->toArray();

        $publishedSubjectIds = SubjectResult::where('classroom_id', $this->classroom_id)
            ->where('session_id', $this->session_id)
            ->where('term_id', $this->term_id)
            ->where('is_published', true)
            ->whereIn('subject_id', $activeSubjectIds)
            ->distinct()
            ->pluck('subject_id')
            ->toArray();

        $list = [];
        foreach ($subjects as $subject) {
            $isPublished = in_array($subject->id, $publishedSubjectIds);
            $list[] = [
                'id'           => $subject->id,
                'name'         => $subject->name,
                'code'         => $subject->code ?? '',
                'is_published' => $isPublished,
            ];
        }

        return $list;
    }

    public function getDivisionFilterOptionsProperty(): array
    {
        $options = ['all' => 'All Class'];

        if (! $this->session_id || ! $this->classroom_id) {
            return $options;
        }

        $enrollments = StudentEnrollment::where('classroom_id', $this->classroom_id)
            ->where('session_id', $this->session_id)
            ->with(['classArm:id,name', 'department:id,name'])
            ->get();

        $arms = $enrollments->pluck('classArm')->filter()->unique('id')->sortBy('name');
        foreach ($arms as $arm) {
            $options['arm:' . $arm->id] = 'Arm: ' . $arm->name;
        }

        $depts = $enrollments->pluck('department')->filter()->unique('id')->sortBy('name');
        foreach ($depts as $dept) {
            $options['dept:' . $dept->id] = 'Dept: ' . $dept->name;
        }

        return $options;
    }

    public function setSort(string $column): void
    {
        if ($this->sortBy === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDirection = in_array($column, ['mark_obtained', 'percentage']) ? 'desc' : 'asc';
        }
    }

    public function toggleSortDirection(): void
    {
        $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
    }

    public function updatedSortBy(string $value): void
    {
        if (in_array($value, ['mark_obtained', 'percentage'])) {
            $this->sortDirection = 'desc';
        } else {
            $this->sortDirection = 'asc';
        }
    }

    public function formatOrdinal($number): string
    {
        if ($number === null || $number === '' || $number === '—') {
            return '—';
        }
        if (! is_numeric($number)) {
            return (string) $number;
        }
        $num = (int) $number;
        if ($num <= 0) {
            return '—';
        }
        if ($num % 100 >= 11 && $num % 100 <= 13) {
            return $num . 'th';
        }
        return match ($num % 10) {
            1 => $num . 'st',
            2 => $num . 'nd',
            3 => $num . 'rd',
            default => $num . 'th',
        };
    }

    public function getStudentsListProperty(): array
    {
        if (! $this->session_id || ! $this->term_id || ! $this->classroom_id) {
            return [];
        }

        $user = Auth::user();
        $assignment = null;
        if ($user && ! $user->canManageAcademics()) {
            $assignment = ClassTeacherAssignment::where('teacher_id', $user->id)
                ->where('class_id', $this->classroom_id)
                ->where('session_id', $this->session_id)
                ->first();
        }

        $query = StudentEnrollment::where('classroom_id', $this->classroom_id)
            ->where('session_id', $this->session_id)
            ->with(['student.user', 'department', 'classArm']);

        if ($assignment?->department_id) {
            $query->where('department_id', $assignment->department_id);
        } elseif ($assignment?->class_arm_id) {
            $query->where('class_arm_id', $assignment->class_arm_id);
        }

        $enrollments = $query->get();

        $termResults = TermResult::where('classroom_id', $this->classroom_id)
            ->where('session_id', $this->session_id)
            ->where('term_id', $this->term_id)
            ->get()
            ->keyBy('student_id');

        $list = [];
        foreach ($enrollments as $enrollment) {
            $student = $enrollment->student;
            if (! $student) {
                continue;
            }

            $tr = $termResults->get($student->id);

            // Determine effective position for display and sorting
            $effectivePosition = null;
            if ($assignment?->department_id && $tr?->department_position) {
                $effectivePosition = $tr->department_position;
            } elseif ($assignment?->class_arm_id && $tr?->arm_position) {
                $effectivePosition = $tr->arm_position;
            } elseif ($tr?->overall_position) {
                $effectivePosition = $tr->overall_position;
            } elseif ($tr?->department_position) {
                $effectivePosition = $tr->department_position;
            } elseif ($tr?->arm_position) {
                $effectivePosition = $tr->arm_position;
            }

            $list[] = [
                'student_id'            => $student->id,
                'admission_number'      => $student->admission_number ?? '—',
                'full_name'             => $student->full_name,
                'department_id'         => $enrollment->department_id,
                'department'            => $enrollment->department?->name ?? null,
                'arm_id'                => $enrollment->class_arm_id,
                'arm'                   => $enrollment->classArm?->name ?? null,
                'average'               => $tr ? (float) $tr->average : null,
                'position'              => $tr?->overall_position,
                'effective_position'    => $effectivePosition,
                'class_population'      => $tr?->class_population,
                'department_position'   => $tr?->department_position,
                'department_population' => $tr?->department_population,
                'arm_position'          => $tr?->arm_position,
                'arm_population'        => $tr?->arm_population,
                'grade'                 => $tr?->grade,
                'grand_total'           => $tr ? (float) $tr->grand_total : null,
                'subjects_count'        => $tr?->subjects_count ?? 0,
                'principal_comment'     => $tr?->principal_comment ?? null,
                'is_finalized'          => (bool) ($tr?->is_finalized ?? false),
            ];
        }

        // Apply division filter (Arm / Department)
        if ($this->divisionFilter !== 'all') {
            if (str_starts_with($this->divisionFilter, 'arm:')) {
                $armId = (int) substr($this->divisionFilter, 4);
                $list = array_values(array_filter($list, fn ($item) => (int) ($item['arm_id'] ?? 0) === $armId));
            } elseif (str_starts_with($this->divisionFilter, 'dept:')) {
                $deptId = (int) substr($this->divisionFilter, 5);
                $list = array_values(array_filter($list, fn ($item) => (int) ($item['department_id'] ?? 0) === $deptId));
            }
        }

        // Apply search filter
        if (! empty(trim($this->search))) {
            $searchLower = mb_strtolower(trim($this->search));
            $list = array_values(array_filter($list, function ($item) use ($searchLower) {
                return str_contains(mb_strtolower($item['full_name'] ?? ''), $searchLower)
                    || str_contains(mb_strtolower($item['admission_number'] ?? ''), $searchLower);
            }));
        }

        // Apply sorting
        usort($list, function ($a, $b) {
            $dir = $this->sortDirection === 'desc' ? -1 : 1;

            switch ($this->sortBy) {
                case 'position':
                    $posA = $a['effective_position'] ?? $a['position'];
                    $posB = $b['effective_position'] ?? $b['position'];
                    if ($posA === null && $posB === null) return strnatcasecmp($a['full_name'], $b['full_name']);
                    if ($posA === null) return 1;
                    if ($posB === null) return -1;
                    if ($posA === $posB) return strnatcasecmp($a['full_name'], $b['full_name']);
                    return ($posA <=> $posB) * $dir;

                case 'mark_obtained':
                    $markA = $a['grand_total'];
                    $markB = $b['grand_total'];
                    if ($markA === null && $markB === null) return strnatcasecmp($a['full_name'], $b['full_name']);
                    if ($markA === null) return 1;
                    if ($markB === null) return -1;
                    if ($markA == $markB) return strnatcasecmp($a['full_name'], $b['full_name']);
                    return ($markA <=> $markB) * $dir;

                case 'percentage':
                    $pctA = $a['average'];
                    $pctB = $b['average'];
                    if ($pctA === null && $pctB === null) return strnatcasecmp($a['full_name'], $b['full_name']);
                    if ($pctA === null) return 1;
                    if ($pctB === null) return -1;
                    if ($pctA == $pctB) return strnatcasecmp($a['full_name'], $b['full_name']);
                    return ($pctA <=> $pctB) * $dir;

                case 'admission_number':
                    return strnatcasecmp((string) $a['admission_number'], (string) $b['admission_number']) * $dir;

                case 'name':
                default:
                    return strnatcasecmp($a['full_name'], $b['full_name']) * $dir;
            }
        });

        return $list;
    }

    public function getIsClassFinalizedProperty(): bool
    {
        if (! $this->session_id || ! $this->term_id || ! $this->classroom_id) {
            return false;
        }

        return TermResult::where('classroom_id', $this->classroom_id)
            ->where('session_id', $this->session_id)
            ->where('term_id', $this->term_id)
            ->where('is_finalized', true)
            ->exists();
    }

    public function getCanApproveProperty(): bool
    {
        $user = Auth::user();
        return $user && $user->canManageAcademics();
    }

    public function processClassResults(): void
    {
        if (! $this->session_id || ! $this->term_id || ! $this->classroom_id) {
            Notification::make()->title('Please select session, term, and classroom.')->warning()->send();
            return;
        }

        $isApproved = ($this->approvalStatus === 'approved') || ClassTermApproval::where('classroom_id', $this->classroom_id)
            ->where('session_id', $this->session_id)
            ->where('term_id', $this->term_id)
            ->where('status', 'approved')
            ->exists();

        if ($isApproved) {
            Notification::make()
                ->title('Results Already Released')
                ->body('Class results are currently approved and released to students. Please revert approval before recalculating.')
                ->warning()
                ->send();
            return;
        }

        try {
            app(ResultCalculationService::class)->calculateForClass(
                $this->classroom_id,
                $this->session_id,
                $this->term_id
            );

            $this->loadClassData();

            $hasErrors = SubjectResult::where('classroom_id', $this->classroom_id)
                ->where('session_id', $this->session_id)
                ->where('term_id', $this->term_id)
                ->where('has_error', true)
                ->exists();

            if ($hasErrors) {
                Notification::make()
                    ->title('Results Processed with Calculation Errors')
                    ->body('Some subject results have calculation errors (e.g., prior term results have errors or scores exceed limits). These have been excluded from publication until resolved.')
                    ->warning()
                    ->send();
            } else {
                Notification::make()
                    ->title('Class results processed and published successfully!')
                    ->body('Scores calculated. You can now enter student remarks & attendance.')
                    ->success()
                    ->send();
            }
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Processing Failed')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    /**
     * Revert an unapproved class calculation back to Pending Calculation.
     * Preserves entered subject scores as well as any saved remarks, attendance, or traits.
     */
    public function resetCalculation(): void
    {
        if (! $this->session_id || ! $this->term_id || ! $this->classroom_id) {
            Notification::make()->title('Please select session, term, and classroom.')->warning()->send();
            return;
        }

        if (! $this->classrooms->contains('id', (int) $this->classroom_id)) {
            Notification::make()->title('Unauthorized action for this classroom.')->danger()->send();
            return;
        }

        $isApproved = ClassTermApproval::where('classroom_id', $this->classroom_id)
            ->where('session_id', $this->session_id)
            ->where('term_id', $this->term_id)
            ->where('status', 'approved')
            ->exists();

        if ($isApproved) {
            $this->loadClassData();
            unset($this->isClassFinalized, $this->studentsList, $this->subjectStatusList);

            Notification::make()
                ->title('Cannot reset approved results')
                ->body('Results have already been approved and released. Revert approval first before resetting calculation.')
                ->warning()
                ->send();
            return;
        }

        $hasFinalized = TermResult::where('classroom_id', $this->classroom_id)
            ->where('session_id', $this->session_id)
            ->where('term_id', $this->term_id)
            ->where('is_finalized', true)
            ->exists();

        if (! $hasFinalized) {
            Notification::make()
                ->title('Calculation is already pending')
                ->info()
                ->send();
            return;
        }

        $hasAffective = Schema::hasColumn('term_results', 'affective_domain');
        $hasPsychomotor = Schema::hasColumn('term_results', 'psychomotor_skills');
        $resultCalc = app(ResultCalculationService::class);

        DB::transaction(function () use ($hasAffective, $hasPsychomotor, $resultCalc): void {
            $termResults = TermResult::where('classroom_id', $this->classroom_id)
                ->where('session_id', $this->session_id)
                ->where('term_id', $this->term_id)
                ->get();

            foreach ($termResults as $termResult) {
                $hasManualData = $termResult->times_present !== null
                    || filled($termResult->class_teacher_comment)
                    || ($hasAffective && ! empty($termResult->affective_domain))
                    || ($hasPsychomotor && ! empty($termResult->psychomotor_skills));

                if ($hasManualData) {
                    $updateData = [
                        'subjects_count' => 0,
                        'grand_total' => 0,
                        'average' => 0,
                        'grade' => '',
                        'remark' => '',
                        'principal_comment' => null,
                        'overall_position' => null,
                        'arm_position' => null,
                        'department_position' => null,
                        'class_population' => null,
                        'arm_population' => null,
                        'department_population' => null,
                        'is_finalized' => false,
                    ];

                    $termResult->update($updateData);
                } else {
                    $termResult->delete();
                }
            }
        });

        $this->loadClassData();
        unset($this->isClassFinalized, $this->studentsList, $this->subjectStatusList);

        Notification::make()
            ->title('Calculation reset to pending')
            ->body('Overall totals and positions have been cleared. Subject scores, remarks, and attendance remain intact.')
            ->success()
            ->send();
    }

    public function updatedRemarks(mixed $value, ?string $key = null): void
    {
        if (! $this->session_id || ! $this->term_id || ! $this->classroom_id || $key === null) {
            return;
        }

        $parts = explode('.', $key, 2);
        if (count($parts) !== 2 || ! is_numeric($parts[0])) {
            return;
        }

        $studentId = (int) $parts[0];
        $field = $parts[1];

        if (! in_array($field, ['times_present', 'class_teacher_comment', 'principal_comment'], true)) {
            return;
        }

        if ($field === 'principal_comment' && ! $this->canApprove) {
            return;
        }

        $termResult = TermResult::firstOrNew([
            'student_id' => $studentId,
            'session_id' => $this->session_id,
            'term_id'    => $this->term_id,
        ]);

        if (! $termResult->exists) {
            $termResult->classroom_id = $this->classroom_id;
            $termResult->is_finalized = false;
        }

        if ($field === 'times_present') {
            $termResult->times_present = ($value !== null && $value !== '' && is_numeric($value)) ? (int) $value : null;
        } else {
            $trimmed = is_string($value) ? trim($value) : '';
            $termResult->{$field} = $trimmed !== '' ? $trimmed : null;
        }

        $termResult->save();
    }

    public function updatedTraits(mixed $value, ?string $key = null): void
    {
        if (! $this->session_id || ! $this->term_id || ! $this->classroom_id || $key === null) {
            return;
        }

        $parts = explode('.', $key, 3);
        if (count($parts) !== 3 || ! is_numeric($parts[0])) {
            return;
        }

        $studentId = (int) $parts[0];
        $domain = $parts[1];
        $traitKey = $parts[2];

        if (! in_array($domain, ['affective', 'psychomotor'], true)) {
            return;
        }

        $column = $domain === 'affective' ? 'affective_domain' : 'psychomotor_skills';

        $termResult = TermResult::firstOrNew([
            'student_id' => $studentId,
            'session_id' => $this->session_id,
            'term_id'    => $this->term_id,
        ]);

        if (! $termResult->exists) {
            $termResult->classroom_id = $this->classroom_id;
            $termResult->is_finalized = false;
        }

        $current = is_array($termResult->{$column}) ? $termResult->{$column} : [];

        if ($value !== null && $value !== '' && is_numeric($value)) {
            $intVal = (int) $value;
            if ($intVal >= 1 && $intVal <= 5) {
                $current[$traitKey] = $intVal;
            }
        } else {
            unset($current[$traitKey]);
        }

        $termResult->{$column} = ! empty($current) ? $current : null;
        $termResult->save();
    }

    public function saveRemarks(): void
    {
        if (! $this->session_id || ! $this->term_id || ! $this->classroom_id) {
            Notification::make()->title('Please select session, term, and classroom.')->warning()->send();
            return;
        }

        foreach ($this->remarks as $studentId => $data) {
            $timesPresent = isset($data['times_present']) && $data['times_present'] !== ''
                ? (int) $data['times_present']
                : null;
            $comment = isset($data['class_teacher_comment']) && trim($data['class_teacher_comment']) !== ''
                ? trim($data['class_teacher_comment'])
                : null;
            $principalComment = isset($data['principal_comment']) && trim($data['principal_comment']) !== ''
                ? trim($data['principal_comment'])
                : null;

            $termResult = TermResult::where('student_id', $studentId)
                ->where('session_id', $this->session_id)
                ->where('term_id', $this->term_id)
                ->first();

            if (! $termResult) {
                $termResult = new TermResult([
                    'student_id'   => $studentId,
                    'classroom_id' => $this->classroom_id,
                    'session_id'   => $this->session_id,
                    'term_id'      => $this->term_id,
                    'is_finalized' => false,
                ]);
            }

            $termResult->times_present = $timesPresent;
            $termResult->class_teacher_comment = $comment;
            if ($this->canApprove && $principalComment !== null) {
                $termResult->principal_comment = $principalComment;
            } elseif (! $termResult->principal_comment && $termResult->is_finalized && $termResult->average !== null) {
                $grading = app(ResultCalculationService::class)->resolveGrade((float) $termResult->average);
                $termResult->principal_comment = $grading['principal_comment'] ?? null;
            }
            $termResult->save();
        }

        Notification::make()
            ->title('Student remarks & attendance saved successfully!')
            ->success()
            ->send();
    }

    public function exportRemarksSpreadsheet()
    {
        if (! $this->session_id || ! $this->term_id || ! $this->classroom_id) {
            Notification::make()->title('Please select session, term, and classroom first.')->warning()->send();
            return null;
        }

        try {
            $service = app(ClassRemarksSpreadsheetService::class);
            $tempPath = $service->exportToTempFile(
                $this->classroom_id,
                $this->session_id,
                $this->term_id
            );

            $classroom = Classroom::find($this->classroom_id);
            $session   = Session::find($this->session_id);
            $term      = Term::find($this->term_id);

            $cleanClass = preg_replace('/[^A-Za-z0-9_\-]/', '_', $classroom?->name ?? 'Class');
            $cleanTerm  = preg_replace('/[^A-Za-z0-9_\-]/', '_', $term?->name ?? 'Term');
            $cleanSess  = preg_replace('/[^A-Za-z0-9_\-]/', '_', $session?->name ?? 'Session');

            $fileName = "Remarks_Attendance_{$cleanClass}_{$cleanTerm}_{$cleanSess}.xlsx";

            return response()->download($tempPath, $fileName, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);
        } catch (\Throwable $e) {
            Notification::make()->title('Export Failed')->body($e->getMessage())->danger()->send();
            return null;
        }
    }

    public function updatedUploadFile(): void
    {
        if (! $this->uploadFile) {
            return;
        }

        if (! $this->session_id || ! $this->term_id || ! $this->classroom_id) {
            Notification::make()->title('Please select session, term, and classroom first.')->warning()->send();
            $this->uploadFile = null;
            return;
        }

        try {
            $service = app(ClassRemarksSpreadsheetService::class);
            $result = $service->importSpreadsheet(
                $this->uploadFile->getRealPath(),
                $this->classroom_id,
                $this->session_id,
                $this->term_id
            );

            $this->loadClassData();
            $this->uploadFile = null;

            if (! empty($result['errors'])) {
                Notification::make()
                    ->title("Import Completed with {$result['updated']} updated students")
                    ->body(implode(' ', array_slice($result['errors'], 0, 3)))
                    ->warning()
                    ->send();
            } else {
                Notification::make()
                    ->title("Successfully imported remarks & attendance for {$result['updated']} students!")
                    ->success()
                    ->send();
            }
        } catch (\Throwable $e) {
            $this->uploadFile = null;
            Notification::make()->title('Import Failed')->body($e->getMessage())->danger()->send();
        }
    }

    /**
     * Pre-fill all affective traits and psychomotor skills with a default rating (e.g., 5).
     */
    public function prefillAllTraits(int $default = 5): void
    {
        $affKeys = array_keys(ClassTraitsSpreadsheetService::getAffectiveTraits());
        $psyKeys = array_keys(ClassTraitsSpreadsheetService::getPsychomotorSkills());

        foreach ($this->traits as $studentId => $data) {
            $aff = [];
            foreach ($affKeys as $k) {
                $aff[$k] = $default;
            }

            $psy = [];
            foreach ($psyKeys as $k) {
                $psy[$k] = $default;
            }

            $this->traits[$studentId] = [
                'affective'   => $aff,
                'psychomotor' => $psy,
            ];
        }

        Notification::make()
            ->title("All traits pre-filled with {$default}!")
            ->body('Click "Save Traits & Skills" to persist these baseline ratings, or adjust individuals as needed.')
            ->info()
            ->send();
    }

    /**
     * Save online behavioral traits and psychomotor ratings to database.
     */
    public function saveTraits(): void
    {
        if (! $this->session_id || ! $this->term_id || ! $this->classroom_id) {
            Notification::make()->title('Please select session, term, and classroom.')->warning()->send();
            return;
        }

        $affKeys = array_keys(ClassTraitsSpreadsheetService::getAffectiveTraits());
        $psyKeys = array_keys(ClassTraitsSpreadsheetService::getPsychomotorSkills());

        foreach ($this->traits as $studentId => $data) {
            $cleanAff = [];
            if (! empty($data['affective']) && is_array($data['affective'])) {
                foreach ($affKeys as $k) {
                    $val = $data['affective'][$k] ?? null;
                    if ($val !== null && $val !== '' && is_numeric($val)) {
                        $intVal = (int) $val;
                        if ($intVal >= 1 && $intVal <= 5) {
                            $cleanAff[$k] = $intVal;
                        }
                    }
                }
            }

            $cleanPsy = [];
            if (! empty($data['psychomotor']) && is_array($data['psychomotor'])) {
                foreach ($psyKeys as $k) {
                    $val = $data['psychomotor'][$k] ?? null;
                    if ($val !== null && $val !== '' && is_numeric($val)) {
                        $intVal = (int) $val;
                        if ($intVal >= 1 && $intVal <= 5) {
                            $cleanPsy[$k] = $intVal;
                        }
                    }
                }
            }

            $termResult = TermResult::where('student_id', $studentId)
                ->where('session_id', $this->session_id)
                ->where('term_id', $this->term_id)
                ->first();

            if (! $termResult) {
                $termResult = new TermResult([
                    'student_id'   => $studentId,
                    'classroom_id' => $this->classroom_id,
                    'session_id'   => $this->session_id,
                    'term_id'      => $this->term_id,
                    'is_finalized' => false,
                ]);
            }

            $termResult->affective_domain = ! empty($cleanAff) ? $cleanAff : null;
            $termResult->psychomotor_skills = ! empty($cleanPsy) ? $cleanPsy : null;
            $termResult->save();
        }

        Notification::make()
            ->title('Behavioral traits & skills ratings saved successfully!')
            ->success()
            ->send();
    }

    /**
     * Export Behavioral Traits & Psychomotor Skills spreadsheet template.
     */
    public function exportTraitsSpreadsheet()
    {
        if (! $this->session_id || ! $this->term_id || ! $this->classroom_id) {
            Notification::make()->title('Please select session, term, and classroom first.')->warning()->send();
            return null;
        }

        try {
            $service = app(ClassTraitsSpreadsheetService::class);
            $tempPath = $service->exportToTempFile(
                $this->classroom_id,
                $this->session_id,
                $this->term_id
            );

            $classroom = Classroom::find($this->classroom_id);
            $session   = Session::find($this->session_id);
            $term      = Term::find($this->term_id);

            $cleanClass = preg_replace('/[^A-Za-z0-9_\-]/', '_', $classroom?->name ?? 'Class');
            $cleanTerm  = preg_replace('/[^A-Za-z0-9_\-]/', '_', $term?->name ?? 'Term');
            $cleanSess  = preg_replace('/[^A-Za-z0-9_\-]/', '_', $session?->name ?? 'Session');

            $fileName = "Behavioral_Traits_{$cleanClass}_{$cleanTerm}_{$cleanSess}.xlsx";

            return response()->download($tempPath, $fileName, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);
        } catch (\Throwable $e) {
            Notification::make()->title('Export Failed')->body($e->getMessage())->danger()->send();
            return null;
        }
    }

    /**
     * Import Behavioral Traits from uploaded Excel spreadsheet.
     */
    public function updatedTraitsFile(): void
    {
        if (! $this->traitsFile) {
            return;
        }

        if (! $this->session_id || ! $this->term_id || ! $this->classroom_id) {
            Notification::make()->title('Please select session, term, and classroom first.')->warning()->send();
            $this->traitsFile = null;
            return;
        }

        try {
            $service = app(ClassTraitsSpreadsheetService::class);
            $result = $service->importSpreadsheet(
                $this->traitsFile->getRealPath(),
                $this->classroom_id,
                $this->session_id,
                $this->term_id
            );

            $this->loadClassData();
            $this->traitsFile = null;

            if (! empty($result['errors'])) {
                Notification::make()
                    ->title("Import Completed with {$result['updated']} updated students")
                    ->body(implode(' ', array_slice($result['errors'], 0, 3)))
                    ->warning()
                    ->send();
            } else {
                Notification::make()
                    ->title("Successfully imported traits & skills for {$result['updated']} students!")
                    ->success()
                    ->send();
            }
        } catch (\Throwable $e) {
            $this->traitsFile = null;
            Notification::make()->title('Import Failed')->body($e->getMessage())->danger()->send();
        }
    }

    public function approveClassResults(): void
    {
        if (! $this->canApprove) {
            Notification::make()->title('Unauthorized action. Admin privileges required.')->danger()->send();
            return;
        }

        if (! $this->session_id || ! $this->term_id || ! $this->classroom_id) {
            Notification::make()->title('Please select session, term, and classroom first.')->warning()->send();
            return;
        }

        $isApproved = ($this->approvalStatus === 'approved') || ClassTermApproval::where('classroom_id', $this->classroom_id)
            ->where('session_id', $this->session_id)
            ->where('term_id', $this->term_id)
            ->where('status', 'approved')
            ->exists();

        if ($isApproved) {
            Notification::make()
                ->title('Results Already Released')
                ->body('Class results are already released to students. Please revert approval first if you need to update dates or change release settings.')
                ->warning()
                ->send();
            return;
        }

        $this->validate([
            'times_school_opened' => 'required|integer|min:1',
            'next_term_begins'    => 'required|string|max:100',
        ], [
            'times_school_opened.required' => 'Please enter the number of times school opened for this class.',
            'next_term_begins.required'    => 'Please enter the date or description when next term begins.',
        ]);

        // Guard for midterm-mode classes: Midterm MUST be locked and complete before final approval
        $snapshot = \App\Models\TermScoringSnapshot::where('classroom_id', $this->classroom_id)
            ->where('session_id', $this->session_id)
            ->where('term_id', $this->term_id)
            ->first();

        $isMidtermMode = ($snapshot && $snapshot->mode === 'midterm');
        if (! $isMidtermMode) {
            $useMidterm = filter_var(\App\Models\Setting::where('key', 'use_midterm_results')->value('value'), FILTER_VALIDATE_BOOLEAN);
            $hasMidtermConfig = \App\Models\ClassMidtermConfig::where('classroom_id', $this->classroom_id)->exists();
            $isMidtermMode = ($useMidterm && $hasMidtermConfig);
        }

        if ($isMidtermMode) {
            $midtermApproval = \App\Models\MidtermClassTermApproval::where('classroom_id', $this->classroom_id)
                ->where('session_id', $this->session_id)
                ->where('term_id', $this->term_id)
                ->first();

            if (! $midtermApproval || ! $midtermApproval->is_locked) {
                Notification::make()
                    ->title('Cannot Approve Final Results')
                    ->body('Mid-term results for this class and term must be locked before final results can be approved and released.')
                    ->danger()
                    ->send();
                return;
            }

            $missingMidtermRows = \App\Models\MidtermSubjectResult::with(['student.user', 'subject', 'classroom'])
                ->whereHas('student')
                ->where('classroom_id', $this->classroom_id)
                ->where('session_id', $this->session_id)
                ->where('term_id', $this->term_id)
                ->where('status', 'missing')
                ->get();

            $missingSubjectResultRows = \App\Models\SubjectResult::with(['student.user', 'subject', 'classroom'])
                ->whereHas('student')
                ->where('classroom_id', $this->classroom_id)
                ->where('session_id', $this->session_id)
                ->where('term_id', $this->term_id)
                ->where('has_missing_midterm', true)
                ->where('total', '>', 0)
                ->get();

            if ($missingMidtermRows->isNotEmpty() || $missingSubjectResultRows->isNotEmpty()) {
                $grouped = [];
                $classroomName = $missingMidtermRows->first()?->classroom?->name
                    ?? $missingSubjectResultRows->first()?->classroom?->name
                    ?? \App\Models\Classroom::find($this->classroom_id)?->name
                    ?? 'Selected Class';

                $studentSubjectPairs = [];
                foreach ($missingMidtermRows->concat($missingSubjectResultRows) as $row) {
                    $subjectName = $row->subject?->name ?? "Subject #{$row->subject_id}";
                    $studentName = $row->student?->full_name ?? "Student #{$row->student_id}";
                    $studentSubjectPairs[$subjectName][$row->student_id] = [
                        'name'       => $studentName,
                        'subject_id' => $row->subject_id,
                        'student_id' => $row->student_id,
                    ];
                }

                $details = [];
                foreach ($studentSubjectPairs as $subjectName => $studentsMap) {
                    foreach ($studentsMap as $sid => $info) {
                        $mid = \App\Models\MidtermSubjectResult::where('student_id', $sid)
                            ->where('classroom_id', $this->classroom_id)
                            ->where('session_id', $this->session_id)
                            ->where('term_id', $this->term_id)
                            ->where('subject_id', $info['subject_id'])
                            ->first();
                        $exam = \App\Models\SubjectResult::where('student_id', $sid)
                            ->where('classroom_id', $this->classroom_id)
                            ->where('session_id', $this->session_id)
                            ->where('term_id', $this->term_id)
                            ->where('subject_id', $info['subject_id'])
                            ->first();

                        $reasons = [];
                        if (! $mid || $mid->status === 'missing') {
                            $reasons[] = 'no mid-term score';
                        }
                        if (! $exam || $exam->total === null || (float) $exam->total == 0.0) {
                            $reasons[] = 'no exam score';
                        }

                        $details[$subjectName][] = [
                            'name'   => $info['name'],
                            'reason' => implode(', ', $reasons) ?: 'missing mid-term',
                        ];
                        $grouped[$subjectName][$sid] = $info['name'];
                    }
                }

                $this->missingMidtermClassName = $classroomName;
                $this->missingMidtermDetails = $details;

                $lines = ["Missing mid-term scores in {$classroomName}:"];
                $subjectLimit = 4;
                $shownSubjects = 0;

                foreach ($grouped as $subjectName => $studentsMap) {
                    if ($shownSubjects >= $subjectLimit) {
                        $remainingSubjects = count($grouped) - $subjectLimit;
                        $lines[] = "...and {$remainingSubjects} more subject(s).";
                        break;
                    }

                    $studentNames = array_values($studentsMap);
                    $studentLimit = 3;
                    $preview = implode(', ', array_slice($studentNames, 0, $studentLimit));
                    if (count($studentNames) > $studentLimit) {
                        $preview .= ' (+' . (count($studentNames) - $studentLimit) . ' more)';
                    }

                    $lines[] = "• {$subjectName}: {$preview}";
                    $shownSubjects++;
                }

                Notification::make()
                    ->title('Cannot Approve Final Results')
                    ->body(implode("\n", $lines))
                    ->danger()
                    ->persistent()
                    ->actions([
                        \Filament\Actions\Action::make('view_missing_midterm')
                            ->label('View Missing Details')
                            ->button()
                            ->color('danger')
                            ->dispatch('open-missing-midterm-modal'),
                    ])
                    ->send();
                return;
            }
        }

        $hasErrors = \App\Models\SubjectResult::where('classroom_id', $this->classroom_id)
            ->where('session_id', $this->session_id)
            ->where('term_id', $this->term_id)
            ->where('has_error', true)
            ->exists();

        if ($hasErrors) {
            Notification::make()
                ->title('Cannot Approve Final Results')
                ->body('One or more subjects have calculation errors. All errors must be resolved before final approval.')
                ->danger()
                ->send();
            return;
        }

        ClassTermApproval::updateOrCreate(
            [
                'classroom_id' => $this->classroom_id,
                'session_id'   => $this->session_id,
                'term_id'      => $this->term_id,
            ],
            [
                'times_school_opened' => $this->times_school_opened,
                'next_term_begins'    => $this->next_term_begins,
                'status'              => 'approved',
                'approved_by'         => Auth::id(),
                'approved_at'         => now(),
            ]
        );

        // Ensure term results are marked as finalized
        TermResult::where('classroom_id', $this->classroom_id)
            ->where('session_id', $this->session_id)
            ->where('term_id', $this->term_id)
            ->update(['is_finalized' => true]);

        $this->loadClassData();

        Notification::make()
            ->title('Class results approved and released to students!')
            ->body('Students and parents can now view their report cards on the portal.')
            ->success()
            ->send();
    }

    public function unapproveClassResults(): void
    {
        if (! $this->canApprove) {
            Notification::make()->title('Unauthorized action. Admin privileges required.')->danger()->send();
            return;
        }

        if (! $this->session_id || ! $this->term_id || ! $this->classroom_id) {
            return;
        }

        $approval = ClassTermApproval::where('classroom_id', $this->classroom_id)
            ->where('session_id', $this->session_id)
            ->where('term_id', $this->term_id)
            ->first();

        if ($approval) {
            $approval->update([
                'status'      => 'pending',
                'approved_by' => null,
                'approved_at' => null,
            ]);
        }

        TermResult::where('classroom_id', $this->classroom_id)
            ->where('session_id', $this->session_id)
            ->where('term_id', $this->term_id)
            ->update(['is_finalized' => false]);

        $this->loadClassData();

        Notification::make()
            ->title('Class result approval reverted.')
            ->body('Results are now hidden from students until re-approved.')
            ->warning()
            ->send();
    }
}
