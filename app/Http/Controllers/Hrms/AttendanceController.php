<?php

namespace App\Http\Controllers\Hrms;

use App\Domains\Hrms\Models\Attendance;
use App\Domains\Hrms\Models\Department;
use App\Domains\Hrms\Models\Employee;
use App\Domains\Hrms\Services\AttendanceCalculator;
use App\Http\Controllers\Controller;
use App\Support\AuditLogService;
use App\Support\Traits\SortableAndSearchable;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceController extends Controller
{
    use SortableAndSearchable;

    public function __construct(
        protected AuditLogService $auditLogService,
        protected AttendanceCalculator $attendanceCalculator
    ) {}

    public function index(Request $request): View|StreamedResponse
    {
        // KPI Type is the only status filter source (ignore leftover ?status= from old links).
        $kpiType = trim((string) $request->input('kpi_type', ''));
        $allowedKpiTypes = ['present', 'absent', 'half_day', 'late', 'on_leave'];
        if ($kpiType !== '' && ! in_array($kpiType, $allowedKpiTypes, true)) {
            $kpiType = '';
        }

        $query = Attendance::query()
            ->with(['employee.department', 'recorder'])
            ->when($request->filled('employee_id'), fn ($q) => $q->where('employee_id', $request->employee_id))
            ->when($request->filled('date'), fn ($q) => $q->whereDate('attendance_date', $request->date))
            ->when($kpiType !== '', fn ($q) => $q->where('status', $kpiType))
            ->when($request->filled('department_id'), function ($q) use ($request) {
                $q->whereHas('employee', fn ($eq) => $eq->where('department_id', $request->department_id));
            })
            ->when($request->filled('month'), function ($q) use ($request) {
                $parts = explode('-', $request->month);
                if (count($parts) === 2) {
                    $q->whereYear('attendance_date', $parts[0])->whereMonth('attendance_date', $parts[1]);
                }
            }, function ($q) use ($request) {
                if (! $request->filled('date')) {
                    $q->whereMonth('attendance_date', now()->month)->whereYear('attendance_date', now()->year);
                }
            });

        $this->applySearch(
            $query,
            $request->input('search'),
            ['status', 'notes'],
            ['employee' => ['name', 'employee_code']]
        );

        if ($request->input('export') === 'csv') {
            return $this->exportCsv($query->get());
        }

        // KPI card stats ignore the active KPI/status filter so cards stay clickable and meaningful.
        $statsQuery = Attendance::query()
            ->when($request->filled('employee_id'), fn ($q) => $q->where('employee_id', $request->employee_id))
            ->when($request->filled('date'), fn ($q) => $q->whereDate('attendance_date', $request->date))
            ->when($request->filled('department_id'), function ($q) use ($request) {
                $q->whereHas('employee', fn ($eq) => $eq->where('department_id', $request->department_id));
            })
            ->when($request->filled('month'), function ($q) use ($request) {
                $parts = explode('-', $request->month);
                if (count($parts) === 2) {
                    $q->whereYear('attendance_date', $parts[0])->whereMonth('attendance_date', $parts[1]);
                }
            }, function ($q) use ($request) {
                if (! $request->filled('date')) {
                    $q->whereMonth('attendance_date', now()->month)->whereYear('attendance_date', now()->year);
                }
            });

        $this->applySearch(
            $statsQuery,
            $request->input('search'),
            ['status', 'notes'],
            ['employee' => ['name', 'employee_code']]
        );

        $stats = [
            'total' => (clone $statsQuery)->count(),
            'present' => (clone $statsQuery)->where('status', 'present')->count(),
            'absent' => (clone $statsQuery)->where('status', 'absent')->count(),
            'half_day' => (clone $statsQuery)->where('status', 'half_day')->count(),
            'late' => (clone $statsQuery)->where('status', 'late')->count(),
        ];

        $allowedSorts = [
            'attendance_date' => 'attendance_date',
            'status' => 'status',
            'hours_worked' => 'hours_worked',
            'employee' => function ($q, $dir) {
                $q->join('employees', 'attendances.employee_id', '=', 'employees.id')
                  ->orderBy('employees.name', $dir)
                  ->select('attendances.*');
            },
        ];

        $sortData = $this->applySorting(
            $query,
            $request,
            $allowedSorts,
            defaultSort: 'attendance_date',
            defaultDirection: 'desc'
        );

        $items = $query->paginate(20)->withQueryString();

        $myEmployee = auth()->user()?->employee;
        $todayAttendance = $myEmployee
            ? Attendance::where('employee_id', $myEmployee->id)->whereDate('attendance_date', today())->first()
            : null;

        return view('hrms.attendances.index', [
            'items' => $items,
            'stats' => $stats,
            'employees' => Employee::where('status', 'active')->orderBy('name')->get(),
            'departments' => Department::where('is_active', true)->orderBy('name')->get(),
            'myEmployee' => $myEmployee,
            'todayAttendance' => $todayAttendance,
            'filters' => array_filter([
                'search' => $request->input('search'),
                'month' => $request->input('month'),
                'date' => $request->input('date'),
                'department_id' => $request->input('department_id'),
                'employee_id' => $request->input('employee_id'),
                'kpi_type' => $kpiType !== '' ? $kpiType : null,
            ], fn ($v) => $v !== null && $v !== ''),
            'activeKpiType' => $kpiType !== '' ? $kpiType : null,
            'sort' => $sortData['sort'],
            'direction' => $sortData['direction'],
        ]);
    }

    public function show(Attendance $attendance): View
    {
        $attendance->load(['employee.department', 'employee.designation', 'shift', 'recorder']);

        return view('hrms.attendances.show', [
            'item' => $attendance,
        ]);
    }

    public function create(): View
    {
        return view('hrms.attendances.form', [
            'item' => new Attendance([
                'attendance_date' => now()->toDateString(),
                'status' => 'present',
            ]),
            'employees' => Employee::where('status', 'active')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $employee = Employee::findOrFail($data['employee_id']);
        $attendance = $this->attendanceCalculator->upsertDay(
            $employee,
            Carbon::parse($data['attendance_date']),
            $data['check_in'] ?? null,
            $data['check_out'] ?? null,
            'manual'
        );
        $attendance->update([
            'notes' => $data['notes'] ?? $attendance->notes,
            'recorded_by' => auth()->id(),
            'status' => $data['status'] ?? $attendance->status,
        ]);

        $this->auditLogService->record($attendance, 'saved');

        return $this->flashSuccess('Attendance record saved.', 'hrms.attendances.index');
    }

    public function edit(Attendance $attendance): View
    {
        return view('hrms.attendances.form', [
            'item' => $attendance,
            'employees' => Employee::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Attendance $attendance): RedirectResponse
    {
        $data = $this->validatedData($request, $attendance);
        $attendance->update($data);

        $this->auditLogService->record($attendance, 'updated');

        return $this->flashSuccess('Attendance record corrected.', 'hrms.attendances.index');
    }

    public function destroy(Attendance $attendance): RedirectResponse
    {
        $this->auditLogService->record($attendance, 'deleted');
        $attendance->delete();

        return $this->flashSuccess('Attendance record deleted.', 'hrms.attendances.index');
    }

    public function bulkCreate(Request $request): View
    {
        $dateFrom = $request->input('date_from', $request->input('date', now()->toDateString()));
        $dateTo = $request->input('date_to', $dateFrom);
        $departmentId = $request->input('department_id');

        try {
            $from = Carbon::parse($dateFrom)->startOfDay();
            $to = Carbon::parse($dateTo)->startOfDay();
        } catch (\Throwable) {
            $from = now()->startOfDay();
            $to = $from->copy();
            $dateFrom = $from->toDateString();
            $dateTo = $dateFrom;
        }

        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
            $dateFrom = $from->toDateString();
            $dateTo = $to->toDateString();
        }

        // Guard extreme ranges (e.g. multi-year mistype).
        if ($from->diffInDays($to) > 400) {
            $to = $from->copy()->addDays(400);
            $dateTo = $to->toDateString();
        }

        $employees = Employee::query()
            ->where('status', 'active')
            ->when($departmentId, fn ($q) => $q->where('department_id', $departmentId))
            ->orderBy('name')
            ->get();

        return view('hrms.attendances.bulk', [
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'departmentId' => $departmentId,
            'departments' => Department::where('is_active', true)->orderBy('name')->get(),
            'employees' => $employees,
        ]);
    }

    public function bulkStore(Request $request): RedirectResponse
    {
        $records = $request->input('records', []);
        if (is_array($records)) {
            foreach ($records as $index => $record) {
                if (! is_array($record)) {
                    continue;
                }
                $records[$index]['check_in'] = $this->resolveBulkTime($record, 'check_in');
                $records[$index]['check_out'] = $this->resolveBulkTime($record, 'check_out');
            }
            $request->merge(['records' => $records]);
        }

        // Backward compatible: single attendance_date still works.
        if ($request->filled('attendance_date') && ! $request->filled('date_from')) {
            $request->merge([
                'date_from' => $request->input('attendance_date'),
                'date_to' => $request->input('attendance_date'),
            ]);
        }

        $data = $request->validate([
            'date_from' => 'required|date',
            'date_to' => 'required|date|after_or_equal:date_from',
            'records' => 'required|array|min:1',
            'records.*.employee_id' => 'required|exists:employees,id',
            'records.*.absent_days' => 'nullable|integer|min:0',
            'records.*.absent_dates' => 'nullable|string',
            'records.*.check_in' => 'nullable|date_format:H:i',
            'records.*.check_out' => 'nullable|date_format:H:i',
            'records.*.notes' => 'nullable|string',
            // legacy single-day status field (ignored for range mode)
            'records.*.status' => 'nullable|string|in:present,absent,half_day,late,on_leave',
        ]);

        $from = Carbon::parse($data['date_from'])->startOfDay();
        $to = Carbon::parse($data['date_to'])->startOfDay();
        $totalDays = $from->diffInDays($to) + 1;

        if ($totalDays > 400) {
            return back()->withErrors(['date_to' => 'Date range cannot exceed 400 days.'])->withInput();
        }

        $rangeDates = [];
        for ($cursor = $from->copy(); $cursor->lte($to); $cursor->addDay()) {
            $rangeDates[] = $cursor->toDateString();
        }

        $created = 0;

        DB::transaction(function () use ($data, $rangeDates, $totalDays, &$created) {
            foreach ($data['records'] as $record) {
                $employee = Employee::find($record['employee_id']);
                if (! $employee) {
                    continue;
                }

                $absentSet = $this->resolveAbsentDatesForRange(
                    $rangeDates,
                    (int) ($record['absent_days'] ?? 0),
                    (string) ($record['absent_dates'] ?? ''),
                    $totalDays
                );

                $checkIn = $record['check_in'] ?? null;
                $checkOut = $record['check_out'] ?? null;
                $notes = $record['notes'] ?? null;

                foreach ($rangeDates as $day) {
                    $isAbsent = isset($absentSet[$day]);
                    $attendance = $this->attendanceCalculator->upsertDay(
                        $employee,
                        Carbon::parse($day),
                        $isAbsent ? null : $checkIn,
                        $isAbsent ? null : $checkOut,
                        'manual'
                    );
                    $attendance->update([
                        'status' => $isAbsent ? 'absent' : 'present',
                        'check_in' => $isAbsent ? null : $checkIn,
                        'check_out' => $isAbsent ? null : $checkOut,
                        'hours_worked' => $isAbsent ? 0 : $attendance->hours_worked,
                        'notes' => $notes,
                        'recorded_by' => auth()->id(),
                    ]);
                    $created++;
                }
            }
        });

        return $this->flashSuccess(
            "Range attendance saved ({$created} day records) from {$data['date_from']} to {$data['date_to']}.",
            'hrms.attendances.index',
            ['date' => $data['date_from']]
        );
    }

    /**
     * Build the set of absent Y-m-d dates inside the range.
     * Prefer explicit absent_dates; otherwise use the first N days of the range.
     *
     * @param  list<string>  $rangeDates
     * @return array<string, true>
     */
    protected function resolveAbsentDatesForRange(array $rangeDates, int $absentDays, string $absentDatesRaw, int $totalDays): array
    {
        $absentSet = [];
        $raw = trim($absentDatesRaw);

        if ($raw !== '') {
            $parts = preg_split('/[\s,;]+/', $raw) ?: [];
            foreach ($parts as $part) {
                $part = trim($part);
                if ($part === '') {
                    continue;
                }
                try {
                    $day = Carbon::parse($part)->toDateString();
                } catch (\Throwable) {
                    continue;
                }
                if (in_array($day, $rangeDates, true)) {
                    $absentSet[$day] = true;
                }
            }

            return $absentSet;
        }

        $absentDays = max(0, min($absentDays, $totalDays));
        foreach (array_slice($rangeDates, 0, $absentDays) as $day) {
            $absentSet[$day] = true;
        }

        return $absentSet;
    }

    public function punch(): RedirectResponse
    {
        $employee = auth()->user()?->employee;

        if (! $employee) {
            return $this->flashError('Your login account is not linked to any active employee profile.');
        }

        $today = today()->toDateString();
        $record = Attendance::where('employee_id', $employee->id)->whereDate('attendance_date', $today)->first();

        if (! $record) {
            // Punch In
            $checkIn = now()->format('H:i');
            $attendance = Attendance::create([
                'employee_id' => $employee->id,
                'attendance_date' => $today,
                'check_in' => $checkIn,
                'status' => 'present',
                'recorded_by' => auth()->id(),
            ]);

            $this->auditLogService->record($attendance, 'punch_in');

            return $this->flashSuccess('Punched in at ' . now()->format('h:i A') . '.', 'hrms.attendances.index');
        }

        if (empty($record->check_out)) {
            // Punch Out
            $checkOut = now()->format('H:i');
            $in = Carbon::parse($record->check_in);
            $out = Carbon::parse($checkOut);
            $hours = $out->greaterThan($in) ? round($in->diffInMinutes($out) / 60, 2) : 0;

            $record->update([
                'check_out' => $checkOut,
                'hours_worked' => $hours,
            ]);

            $this->auditLogService->record($record, 'punch_out');

            return $this->flashSuccess('Punched out at ' . now()->format('h:i A') . " ({$hours} hrs worked).", 'hrms.attendances.index');
        }

        return $this->flashError('You have already punched out for today.');
    }

    protected function validatedData(Request $request, ?Attendance $attendance = null): array
    {
        $request->merge([
            'check_in' => $this->resolveTimeInput($request, 'check_in'),
            'check_out' => $this->resolveTimeInput($request, 'check_out'),
        ]);

        $data = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'attendance_date' => 'required|date',
            'check_in' => 'nullable|date_format:H:i',
            'check_out' => 'nullable|date_format:H:i',
            'status' => 'required|string|in:present,absent,half_day,late,on_leave',
            'hours_worked' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        if (empty($data['hours_worked']) && ! empty($data['check_in']) && ! empty($data['check_out'])) {
            $in = Carbon::parse($data['check_in']);
            $out = Carbon::parse($data['check_out']);
            if ($out->greaterThan($in)) {
                $data['hours_worked'] = round($in->diffInMinutes($out) / 60, 2);
            }
        }

        return $data;
    }

    /**
     * Accept either a direct H:i value or 12-hour parts (hour/minute/period).
     */
    protected function resolveTimeInput(Request $request, string $field): ?string
    {
        $hour = $request->input("{$field}_hour");
        $minute = $request->input("{$field}_minute");

        if ($hour !== null && $hour !== '' && $minute !== null && $minute !== '') {
            return $this->parse12HourTime(
                (int) $hour,
                (string) $minute,
                (string) $request->input("{$field}_period", 'AM')
            );
        }

        $value = $request->input($field);

        return ($value !== null && $value !== '') ? (string) $value : null;
    }

    protected function resolveBulkTime(array $record, string $field): ?string
    {
        $hour = $record["{$field}_hour"] ?? null;
        $minute = $record["{$field}_minute"] ?? null;

        if ($hour !== null && $hour !== '' && $minute !== null && $minute !== '') {
            return $this->parse12HourTime(
                (int) $hour,
                (string) $minute,
                (string) ($record["{$field}_period"] ?? 'AM')
            );
        }

        $value = $record[$field] ?? null;

        return ($value !== null && $value !== '') ? (string) $value : null;
    }

    protected function parse12HourTime(int $hour, string $minute, string $period): ?string
    {
        if ($hour < 1 || $hour > 12) {
            return null;
        }

        if (! preg_match('/^\d{1,2}$/', $minute)) {
            return null;
        }

        $minuteInt = (int) $minute;
        if ($minuteInt < 0 || $minuteInt > 59) {
            return null;
        }

        $period = strtoupper(trim($period)) === 'PM' ? 'PM' : 'AM';

        if ($period === 'AM') {
            $hour24 = $hour === 12 ? 0 : $hour;
        } else {
            $hour24 = $hour === 12 ? 12 : $hour + 12;
        }

        return sprintf('%02d:%02d', $hour24, $minuteInt);
    }

    protected function exportCsv($records): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="attendance_' . now()->format('Ymd_His') . '.csv"',
        ];

        return response()->stream(function () use ($records) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Employee Code', 'Employee Name', 'Department', 'Date', 'Check In', 'Check Out', 'Status', 'Hours Worked', 'Notes']);

            foreach ($records as $r) {
                fputcsv($handle, [
                    $r->employee?->employee_code,
                    $r->employee?->name,
                    $r->employee?->department?->name,
                    $r->attendance_date->format('Y-m-d'),
                    Attendance::formatTime12($r->check_in) === '—' ? '' : Attendance::formatTime12($r->check_in),
                    Attendance::formatTime12($r->check_out) === '—' ? '' : Attendance::formatTime12($r->check_out),
                    $r->status,
                    $r->hours_worked,
                    $r->notes,
                ]);
            }
            fclose($handle);
        }, 200, $headers);
    }
}
