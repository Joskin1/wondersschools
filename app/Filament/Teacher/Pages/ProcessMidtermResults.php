<?php

namespace App\Filament\Teacher\Pages;

use App\Models\ClassMidtermConfig;
use App\Models\Classroom;
use App\Models\ClassTeacherAssignment;
use App\Models\MidtermClassTermApproval;
use App\Models\MidtermSubjectResult;
use App\Models\MidtermTermResult;
use App\Models\Session;
use App\Models\Setting;
use App\Models\Score;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\SubjectResult;
use App\Models\Term;
use App\Models\TermScoringSnapshot;
use App\Services\MidtermCalculationService;
use App\Services\ResultCalculationService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class ProcessMidtermResults extends Page
{
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-check-badge';

    protected static string | \UnitEnum | null $navigationGroup = 'Results';

    protected static ?string $navigationLabel = 'Process Mid-Term Results';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.teacher.pages.process-midterm-results';

    public static function canAccess(): bool
    {
        $useMidterm = filter_var(Setting::where('key', 'use_midterm_results')->value('value'), FILTER_VALIDATE_BOOLEAN);
        if (! $useMidterm) {
            return false;
        }

        $user = Auth::user();
        if (! $user) {
            return false;
        }

        if ($user->canAccessAdminPage('process_class_results') || $user->canAccessAdminPage('process_midterm_results')) {
            return true;
        }

        return ClassTeacherAssignment::where('teacher_id', $user->id)->exists();
    }

    public ?int $session_id = null;
    public ?int $term_id = null;
    public ?int $classroom_id = null;

    // ── Table Filtering & Sorting state ──────────────────────────────────────
    public string $sortBy = 'name'; // 'name', 'mark_obtained', 'percentage', 'admission_number'
    public string $sortDirection = 'asc'; // 'asc', 'desc'
    public string $search = '';

    public string $divisionFilter = 'all';

    /** @var array<int, array{teacher_comment: string, head_teacher_comment: string}> */
    public array $comments = [];

    public bool $showUnscoredLockWarning = false;
    public string $unscoredClassSubjectsText = '';

    // Approval / Lock state
    public bool $isLocked = false;
    public ?string $lockedAt = null;
    public ?string $lockedByName = null;
    public bool $isPublished = false;
    public ?string $publishedAt = null;
    public ?string $publishedByName = null;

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
        if ($user && $user->isTeacher() && ! $user->canManageAcademics()) {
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
        $this->comments = [];

        if (! $this->session_id || ! $this->term_id || ! $this->classroom_id) {
            $this->isLocked = false;
            $this->lockedAt = null;
            $this->lockedByName = null;
            $this->isPublished = false;
            $this->publishedAt = null;
            $this->publishedByName = null;
            return;
        }

        $approval = MidtermClassTermApproval::where('classroom_id', $this->classroom_id)
            ->where('session_id', $this->session_id)
            ->where('term_id', $this->term_id)
            ->with(['lockedBy', 'publishedBy'])
            ->first();

        if ($approval) {
            $this->isLocked = (bool) $approval->is_locked;
            $this->lockedAt = $approval->locked_at?->format('d M Y, h:i A');
            $this->lockedByName = $approval->lockedBy?->name;
            $this->isPublished = (bool) $approval->is_published;
            $this->publishedAt = $approval->published_at?->format('d M Y, h:i A');
            $this->publishedByName = $approval->publishedBy?->name;
        } else {
            $this->isLocked = false;
            $this->lockedAt = null;
            $this->lockedByName = null;
            $this->isPublished = false;
            $this->publishedAt = null;
            $this->publishedByName = null;
        }

        $termResults = MidtermTermResult::where('classroom_id', $this->classroom_id)
            ->where('session_id', $this->session_id)
            ->where('term_id', $this->term_id)
            ->get()
            ->keyBy('student_id');

        $enrolledIds = StudentEnrollment::where('classroom_id', $this->classroom_id)
            ->where('session_id', $this->session_id)
            ->pluck('student_id');

        foreach ($enrolledIds as $studentId) {
            $tr = $termResults->get($studentId);
            $this->comments[$studentId] = [
                'teacher_comment'      => $tr?->teacher_comment ?? '',
                'head_teacher_comment' => $tr?->head_teacher_comment ?? '',
            ];
        }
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
        if ($user && $user->canManageAcademics()) {
            return Classroom::orderBy('name')->get();
        }

        $assignedIds = ClassTeacherAssignment::where('teacher_id', $user?->id)
            ->where('session_id', $this->session_id)
            ->pluck('class_id');

        return Classroom::whereIn('id', $assignedIds)->orderBy('name')->get();
    }

    public function getCanApproveProperty(): bool
    {
        $user = Auth::user();
        return (bool) ($user && $user->canManageAcademics());
    }

    public function getSnapshotProperty(): ?TermScoringSnapshot
    {
        if (! $this->session_id || ! $this->term_id || ! $this->classroom_id) {
            return null;
        }

        return TermScoringSnapshot::where('classroom_id', $this->classroom_id)
            ->where('session_id', $this->session_id)
            ->where('term_id', $this->term_id)
            ->first();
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

        $enrollments = $query->get()->sortBy(fn ($e) => $e->student?->full_name ?? '');

        $termResults = MidtermTermResult::where('classroom_id', $this->classroom_id)
            ->where('session_id', $this->session_id)
            ->where('term_id', $this->term_id)
            ->get()
            ->keyBy('student_id');

        $subjectResults = MidtermSubjectResult::where('classroom_id', $this->classroom_id)
            ->where('session_id', $this->session_id)
            ->where('term_id', $this->term_id)
            ->whereExists(function ($query) {
                $query->select(\Illuminate\Support\Facades\DB::raw(1))
                    ->from('scores')
                    ->whereColumn('scores.student_id', 'midterm_subject_results.student_id')
                    ->whereColumn('scores.subject_id', 'midterm_subject_results.subject_id')
                    ->whereColumn('scores.classroom_id', 'midterm_subject_results.classroom_id')
                    ->whereColumn('scores.session_id', 'midterm_subject_results.session_id')
                    ->whereColumn('scores.term_id', 'midterm_subject_results.term_id');
            })
            ->get()
            ->groupBy('student_id');

        $list = [];
        foreach ($enrollments as $enrollment) {
            $student = $enrollment->student;
            if (! $student) {
                continue;
            }

            $tr = $termResults->get($student->id);
            $sResults = $subjectResults->get($student->id, collect());

            $missingSubjectResults = $sResults->where('status', 'missing');
            $missingCount = $missingSubjectResults->count();
            $absentCount = $sResults->where('status', 'absent')->count();
            $completeCount = $sResults->where('status', 'complete')->count();

            $missingSubjectNames = $missingSubjectResults
                ->map(fn ($r) => $r->subject?->name)
                ->filter()
                ->values()
                ->toArray();

            $list[] = [
                'student_id'       => $student->id,
                'admission_number' => $student->admission_number ?? '—',
                'full_name'        => $student->full_name,
                'department'       => $enrollment->department?->name ?? null,
                'arm'              => $enrollment->classArm?->name ?? null,
                'arm_id'           => $enrollment->class_arm_id,
                'department_id'    => $enrollment->department_id,
                'subjects_count'   => $tr?->subjects_count ?? $sResults->count(),
                'total_obtainable' => $tr ? (float) $tr->total_obtainable : null,
                'total_obtained'   => $tr ? (float) $tr->total_obtained : null,
                'percentage'       => $tr ? (float) $tr->percentage : null,
                'position'         => null,
                'effective_position' => null,
                'class_population' => null,
                'grade'            => $tr?->grade ?? '—',
                'remark'           => $tr?->remark ?? '—',
                'missing_count'    => $missingCount,
                'missing_subjects' => $missingSubjectNames,
                'absent_count'     => $absentCount,
                'complete_count'   => $completeCount,
                'has_missing'      => $missingCount > 0,
            ];
        }

        // Dynamically compute rankings using competition ranking by percentage / total_obtained
        $toRank = collect($list)
            ->filter(fn ($st) => $st['percentage'] !== null || $st['total_obtained'] !== null)
            ->sortByDesc(fn ($st) => $st['percentage'] ?? $st['total_obtained'])
            ->values();

        $totalClassPop = $toRank->count();
        $prevScore = null;
        $currentRank = 0;
        $actualPos = 0;
        $cohortRanks = [];

        foreach ($toRank as $item) {
            $actualPos++;
            $score = $item['percentage'] ?? $item['total_obtained'];
            if ($prevScore === null || (float) $score !== (float) $prevScore) {
                $currentRank = $actualPos;
            }
            $prevScore = $score;
            $cohortRanks[$item['student_id']] = [
                'rank' => $currentRank,
                'population' => $totalClassPop,
            ];
        }

        foreach ($list as &$st) {
            $sid = $st['student_id'];
            if (isset($cohortRanks[$sid])) {
                $st['position'] = $cohortRanks[$sid]['rank'];
                $st['effective_position'] = $cohortRanks[$sid]['rank'];
                $st['class_population'] = $cohortRanks[$sid]['population'];
            }
        }
        unset($st);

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
                    $markA = $a['total_obtained'];
                    $markB = $b['total_obtained'];
                    if ($markA === null && $markB === null) return strnatcasecmp($a['full_name'], $b['full_name']);
                    if ($markA === null) return 1;
                    if ($markB === null) return -1;
                    if ($markA == $markB) return strnatcasecmp($a['full_name'], $b['full_name']);
                    return ($markA <=> $markB) * $dir;

                case 'percentage':
                    $pctA = $a['percentage'];
                    $pctB = $b['percentage'];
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

    public function getMissingScoresBreakdownProperty(): array
    {
        if (! $this->session_id || ! $this->term_id || ! $this->classroom_id) {
            return [];
        }

        $missingResults = MidtermSubjectResult::where('classroom_id', $this->classroom_id)
            ->where('session_id', $this->session_id)
            ->where('term_id', $this->term_id)
            ->where('status', 'missing')
            ->whereExists(function ($query) {
                $query->select(\Illuminate\Support\Facades\DB::raw(1))
                    ->from('scores')
                    ->whereColumn('scores.student_id', 'midterm_subject_results.student_id')
                    ->whereColumn('scores.subject_id', 'midterm_subject_results.subject_id')
                    ->whereColumn('scores.classroom_id', 'midterm_subject_results.classroom_id')
                    ->whereColumn('scores.session_id', 'midterm_subject_results.session_id')
                    ->whereColumn('scores.term_id', 'midterm_subject_results.term_id');
            })
            ->with(['student', 'subject'])
            ->get();

        if ($missingResults->isEmpty()) {
            return [];
        }

        $snapshot = $this->snapshot;
        $expectedHeads = $snapshot?->midterm_heads ?? [];

        $studentIds = $missingResults->pluck('student_id')->unique();
        $subjectIds = $missingResults->pluck('subject_id')->unique();

        $scores = Score::where('classroom_id', $this->classroom_id)
            ->where('session_id', $this->session_id)
            ->where('term_id', $this->term_id)
            ->whereIn('student_id', $studentIds)
            ->whereIn('subject_id', $subjectIds)
            ->get()
            ->groupBy(fn ($s) => "{$s->student_id}_{$s->subject_id}");

        $breakdown = [];
        foreach ($missingResults as $res) {
            $key = "{$res->student_id}_{$res->subject_id}";
            $studentScores = $scores->get($key, collect())->keyBy('score_head_id');

            // If student has NO scores at all for this subject, it's not an incomplete score, it's unoffered!
            if ($studentScores->isEmpty()) {
                $res->delete();
                continue;
            }

            $missingHeads = [];
            foreach ($expectedHeads as $head) {
                $headId = (int) ($head['id'] ?? $head['score_head_id']);
                $scoreRow = $studentScores->get($headId);
                if (! $scoreRow || ($scoreRow->score === null && ! $scoreRow->is_absent)) {
                    $maxScore = $head['effective_max'] ?? $head['max_score'] ?? null;
                    $missingHeads[] = ($head['name'] ?? "Head #{$headId}") . ($maxScore ? " (Max: {$maxScore})" : '');
                }
            }

            $breakdown[] = [
                'student_id'       => $res->student_id,
                'student_name'     => $res->student?->full_name ?? "Student #{$res->student_id}",
                'admission_number' => $res->student?->admission_number ?? '—',
                'subject_id'       => $res->subject_id,
                'subject_name'     => $res->subject?->name ?? "Subject #{$res->subject_id}",
                'missing_heads'    => $missingHeads,
                'url'              => EnterMidtermScores::getUrl([
                    'session_id'   => $this->session_id,
                    'term_id'      => $this->term_id,
                    'classroom_id' => $this->classroom_id,
                    'subject_id'   => $res->subject_id,
                ]),
            ];
        }

        usort($breakdown, function ($a, $b) {
            $cmp = strcmp($a['student_name'], $b['student_name']);
            return $cmp !== 0 ? $cmp : strcmp($a['subject_name'], $b['subject_name']);
        });

        return $breakdown;
    }

    public function calculateMidtermResults(): void
    {
        if (! $this->session_id || ! $this->term_id || ! $this->classroom_id) {
            Notification::make()->title('Please select session, term, and classroom.')->warning()->send();
            return;
        }

        if ($this->isLocked) {
            Notification::make()
                ->title('Class Mid-Term is Locked')
                ->body('Cannot recalculate scores while results are locked. Admin must unlock first.')
                ->danger()
                ->send();
            return;
        }

        try {
            $calcService = app(MidtermCalculationService::class);
            $snapshot = $this->snapshot;

            if (! $snapshot) {
                $snapshot = $calcService->getOrCreateSnapshot($this->classroom_id, $this->session_id, $this->term_id, Auth::id());
            }

            if ($snapshot->mode !== 'midterm') {
                Notification::make()
                    ->title('Class is not in Mid-Term mode')
                    ->body('This class does not have an active mid-term configuration.')
                    ->warning()
                    ->send();
                return;
            }

            $classroom = Classroom::with('subjects')->find($this->classroom_id);
            $subjectIds = $classroom ? $classroom->subjects->pluck('id')->toArray() : [];

            // Also include subjects that have scores entered
            $scoredSubjectIds = \App\Models\Score::where('classroom_id', $this->classroom_id)
                ->where('session_id', $this->session_id)
                ->where('term_id', $this->term_id)
                ->distinct()
                ->pluck('subject_id')
                ->toArray();

            $allSubjectIds = array_unique(array_merge($subjectIds, $scoredSubjectIds));

            $enrolledStudentIds = StudentEnrollment::where('classroom_id', $this->classroom_id)
                ->where('session_id', $this->session_id)
                ->pluck('student_id');

            $absentPolicy = (string) (Setting::where('key', 'midterm_absent_policy')->value('value') ?? 'count_as_zero');
            $decimalPlaces = (int) (Setting::where('key', 'result_decimal_places')->value('value') ?? 2);
            $roundingRule = (string) (Setting::where('key', 'result_rounding_rule')->value('value') ?? 'half_up');

            foreach ($enrolledStudentIds as $studentId) {
                foreach ($allSubjectIds as $subjectId) {
                    $calcService->computeStudentSubjectMidterm(
                        $studentId,
                        $subjectId,
                        $this->classroom_id,
                        $this->session_id,
                        $this->term_id,
                        $snapshot,
                        $absentPolicy,
                        $decimalPlaces,
                        $roundingRule
                    );
                }
            }

            $calcService->computeClassMidtermSummary(
                $this->classroom_id,
                $this->session_id,
                $this->term_id,
                $snapshot,
                $decimalPlaces,
                $roundingRule
            );

            $this->loadClassData();

            Notification::make()
                ->title('Mid-term results calculated successfully!')
                ->body('Individual subject scaled scores and class summaries have been updated.')
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Calculation Failed')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function saveComments(): void
    {
        if (! $this->session_id || ! $this->term_id || ! $this->classroom_id) {
            Notification::make()->title('Please select session, term, and classroom.')->warning()->send();
            return;
        }

        if ($this->isLocked) {
            Notification::make()->title('Cannot edit comments while results are locked.')->danger()->send();
            return;
        }

        foreach ($this->comments as $studentId => $data) {
            $teacherComment = isset($data['teacher_comment']) && trim($data['teacher_comment']) !== ''
                ? trim($data['teacher_comment'])
                : null;
            $headTeacherComment = isset($data['head_teacher_comment']) && trim($data['head_teacher_comment']) !== ''
                ? trim($data['head_teacher_comment'])
                : null;

            $termResult = MidtermTermResult::where('student_id', $studentId)
                ->where('session_id', $this->session_id)
                ->where('term_id', $this->term_id)
                ->first();

            if (! $termResult) {
                $termResult = new MidtermTermResult([
                    'student_id'   => $studentId,
                    'classroom_id' => $this->classroom_id,
                    'session_id'   => $this->session_id,
                    'term_id'      => $this->term_id,
                ]);
            }

            $termResult->teacher_comment = $teacherComment;
            if ($this->canApprove) {
                $termResult->head_teacher_comment = $headTeacherComment;
            }

            $termResult->save();
        }

        Notification::make()
            ->title('Comments saved successfully!')
            ->success()
            ->send();
    }

    public function lockMidtermResults(bool $forceConfirm = false): void
    {
        if (! $this->session_id || ! $this->term_id || ! $this->classroom_id) {
            Notification::make()->title('Please select session, term, and classroom.')->warning()->send();
            return;
        }

        // Completeness check: check if any student has missing scores
        $hasMissing = MidtermSubjectResult::where('classroom_id', $this->classroom_id)
            ->where('session_id', $this->session_id)
            ->where('term_id', $this->term_id)
            ->where('status', 'missing')
            ->exists();

        if ($hasMissing) {
            Notification::make()
                ->title('Cannot Lock Results')
                ->body('One or more students have incomplete or missing mid-term scores. Ensure all scores are entered or marked absent before locking.')
                ->danger()
                ->send();
            return;
        }

        // Lock warning for class subjects with no scores for ANY student, requiring admin confirmation
        $classroom = Classroom::find($this->classroom_id);
        if ($classroom && ! $forceConfirm) {
            $classSubjectIds = $classroom->subjects()->pluck('subjects.id');
            $scoredSubjectIds = Score::where('classroom_id', $this->classroom_id)
                ->where('session_id', $this->session_id)
                ->where('term_id', $this->term_id)
                ->distinct()
                ->pluck('subject_id');

            $unscoredSubjectIds = $classSubjectIds->diff($scoredSubjectIds);
            if ($unscoredSubjectIds->isNotEmpty()) {
                $unscoredNames = Subject::whereIn('id', $unscoredSubjectIds)->pluck('name')->implode(', ');
                $this->unscoredClassSubjectsText = $unscoredNames;
                $this->showUnscoredLockWarning = true;

                Notification::make()
                    ->title('Warning: Unscored Subjects Detected')
                    ->body("The following class subject(s) have no scores for any student: {$unscoredNames}. Please confirm to proceed with locking.")
                    ->warning()
                    ->send();
                return;
            }
        }

        $this->showUnscoredLockWarning = false;

        MidtermClassTermApproval::updateOrCreate(
            [
                'classroom_id' => $this->classroom_id,
                'session_id'   => $this->session_id,
                'term_id'      => $this->term_id,
            ],
            [
                'is_locked' => true,
                'locked_at' => now(),
                'locked_by' => Auth::id(),
            ]
        );

        $this->loadClassData();

        Notification::make()
            ->title('Mid-Term Results Locked')
            ->body('Scores are now locked against further edits.')
            ->success()
            ->send();
    }

    public function confirmLockWithUnscored(): void
    {
        $this->lockMidtermResults(true);
    }

    public function cancelLockWithUnscored(): void
    {
        $this->showUnscoredLockWarning = false;
    }

    public function unlockMidtermResults(): void
    {
        if (! $this->canApprove) {
            Notification::make()->title('Unauthorized. Only Admins can unlock results.')->danger()->send();
            return;
        }

        if (! $this->session_id || ! $this->term_id || ! $this->classroom_id) {
            return;
        }

        $approval = MidtermClassTermApproval::where('classroom_id', $this->classroom_id)
            ->where('session_id', $this->session_id)
            ->where('term_id', $this->term_id)
            ->first();

        if ($approval) {
            $approval->update([
                'is_locked'    => false,
                'locked_at'    => null,
                'locked_by'    => null,
                'is_published' => false,
                'published_at' => null,
                'published_by' => null,
            ]);
        }

        // Resync terminal results if they exist for this class & term
        $hasTerminal = SubjectResult::where('classroom_id', $this->classroom_id)
            ->where('session_id', $this->session_id)
            ->where('term_id', $this->term_id)
            ->whereNotNull('midterm_score')
            ->exists();

        if ($hasTerminal) {
            try {
                app(ResultCalculationService::class)->calculateForClass(
                    $this->classroom_id,
                    $this->session_id,
                    $this->term_id
                );
            } catch (\Throwable $e) {
                // Silently continue or notify
            }
        }

        $this->loadClassData();

        Notification::make()
            ->title('Mid-Term Results Unlocked')
            ->body('Scores can now be modified. Any terminal results will be re-synced.')
            ->warning()
            ->send();
    }

    public function publishMidtermResults(): void
    {
        if (! $this->canApprove) {
            Notification::make()->title('Unauthorized. Only Admins can publish mid-term reports.')->danger()->send();
            return;
        }

        if (! $this->session_id || ! $this->term_id || ! $this->classroom_id) {
            return;
        }

        // Completeness check
        $hasMissing = MidtermSubjectResult::where('classroom_id', $this->classroom_id)
            ->where('session_id', $this->session_id)
            ->where('term_id', $this->term_id)
            ->where('status', 'missing')
            ->exists();

        if ($hasMissing) {
            Notification::make()
                ->title('Cannot Publish Mid-Term Reports')
                ->body('One or more students have incomplete scores. All scores must be entered or marked absent prior to release.')
                ->danger()
                ->send();
            return;
        }

        MidtermClassTermApproval::updateOrCreate(
            [
                'classroom_id' => $this->classroom_id,
                'session_id'   => $this->session_id,
                'term_id'      => $this->term_id,
            ],
            [
                'is_locked'    => true,
                'locked_at'    => now(),
                'locked_by'    => Auth::id(),
                'is_published' => true,
                'published_at' => now(),
                'published_by' => Auth::id(),
            ]
        );

        $this->loadClassData();

        Notification::make()
            ->title('Mid-Term Reports Published!')
            ->body('Mid-term progress reports are now accessible to students on the portal.')
            ->success()
            ->send();
    }

    public function unpublishMidtermResults(): void
    {
        if (! $this->canApprove) {
            Notification::make()->title('Unauthorized.')->danger()->send();
            return;
        }

        if (! $this->session_id || ! $this->term_id || ! $this->classroom_id) {
            return;
        }

        $approval = MidtermClassTermApproval::where('classroom_id', $this->classroom_id)
            ->where('session_id', $this->session_id)
            ->where('term_id', $this->term_id)
            ->first();

        if ($approval) {
            $approval->update([
                'is_published' => false,
                'published_at' => null,
                'published_by' => null,
            ]);
        }

        $this->loadClassData();

        Notification::make()
            ->title('Mid-Term Reports Unpublished')
            ->body('Reports are no longer visible on the student portal.')
            ->warning()
            ->send();
    }
}
