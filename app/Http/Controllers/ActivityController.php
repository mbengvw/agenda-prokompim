<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreActivityRequest;
use App\Http\Requests\UpdateActivityRequest;
use App\Models\Activity;
use App\Models\DressCode;
use App\Models\Leader;
use App\Models\Location;
use App\Models\Organization;
use App\Models\ProtocolOfficer;
use App\QueryServices\ActivityQueryService;
use App\Services\ActivityDispositionService;
use App\Services\ActivityService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ActivityController extends Controller
{
    public function __construct(
        protected ActivityQueryService $queryService,
        protected ActivityService $service
    ) {}

    public function exportPdf(Request $request)
    {
        $dateFilter = $request->input('date', Carbon::today()->toDateString());
        $leaderId = $request->input('leader_id');

        if (! $leaderId) {
            return redirect()->back()->withErrors('Pimpinan harus dipilih untuk mencetak PDF.');
        }

        $leader = Leader::findOrFail($leaderId);

        // Dihadiri:
        // Kegiatan yang bola akhirnya ada di dia dan dikonfirmasi 'hadir'
        $dihadiri = Activity::with(['leader', 'location', 'organization', 'protocolOfficer', 'companions'])
            ->whereDate('activity_date', $dateFilter)
            ->whereIn('status', ['approved', 'submitted'])
            ->where('leader_id', $leaderId)
            ->whereHas('dispositions', function ($q) use ($leaderId) {
                $q->where('from_leader_id', $leaderId)
                    ->where('status', 'hadir');
            })
            ->orderBy('start_time')
            ->get();

        // Didisposisi:
        // Kegiatan yang pernah dia disposisikan ke orang lain, dan bola akhirnya BUKAN di dia
        $didisposisi = Activity::with(['leader', 'location', 'organization', 'protocolOfficer', 'companions'])
            ->whereDate('activity_date', $dateFilter)
            ->whereIn('status', ['approved', 'submitted'])
            ->where('leader_id', '!=', $leaderId)
            ->whereHas('dispositions', function ($q) use ($leaderId) {
                $q->where('from_leader_id', $leaderId)
                    ->where('status', 'disposisi');
            })
            ->orderBy('start_time')
            ->get();

        $dateFormatted = Carbon::parse($dateFilter)->locale('id')->translatedFormat('l, j F Y');

        $pdf = Pdf::loadView('activities.pdf', compact('dihadiri', 'didisposisi', 'leader', 'dateFormatted'));

        $fileName = 'Agenda_'.str_replace(' ', '_', $leader->short_name ?: $leader->name)."_{$dateFilter}.pdf";

        return $pdf->download($fileName);
    }

    /**
     * Export semua agenda dalam format tabel untuk periode harian, mingguan, bulanan, tahunan, atau rentang tanggal.
     */
    public function exportPdfTable(Request $request)
    {
        $leaderId = $request->input('leader_id');

        if (! $leaderId) {
            return redirect()->back()->withErrors('Pimpinan harus dipilih untuk mencetak PDF.');
        }

        $periodInput = $this->resolvePeriodInput($request);

        if ($periodInput instanceof RedirectResponse) {
            return $periodInput;
        }

        $leader = Leader::findOrFail($leaderId);
        $period = $this->resolvePrintPeriod($periodInput['date'], $periodInput['period'], $request);

        $activities = Activity::with(['leader', 'location', 'organization', 'protocolOfficer', 'companions'])
            ->whereDate('activity_date', '>=', $period['start']->toDateString())
            ->whereDate('activity_date', '<=', $period['end']->toDateString())
            ->whereIn('status', ['approved', 'submitted', 'draft', 'revision'])
            ->where(function ($q) use ($leaderId) {
                // Agenda yang dimiliki leader, atau agenda di mana leader pernah terlibat sebagai original leader
                $q->where('leader_id', $leaderId)
                    ->orWhere('original_leader_id', $leaderId);
            })
            ->orderBy('activity_date')
            ->orderBy('start_time')
            ->get();

        $pdf = Pdf::loadView('activities.pdf-table', [
            'activities' => $activities,
            'leader' => $leader,
            'dateFormatted' => $period['label'],
            'period' => $period['period'],
        ])->setPaper('a4', 'landscape');

        $fileName = 'Tabel_Agenda_'.str_replace(' ', '_', $leader->short_name ?: $leader->name)
            ."_{$period['period']}_{$period['fileSuffix']}.pdf";

        return $pdf->download($fileName);
    }

    /**
     * Memvalidasi input periode export dan mengembalikan tanggal acuannya.
     *
     * @return array{date: Carbon, period: string}|RedirectResponse
     */
    private function resolvePeriodInput(Request $request): array|RedirectResponse
    {
        $dateFilter = Carbon::parse($request->input('date', Carbon::today()->toDateString()));
        $periodFilter = (string) $request->input('period', 'harian');

        if (! in_array($periodFilter, ['harian', 'mingguan', 'bulanan', 'tahunan', 'rentang'], true)) {
            $periodFilter = 'harian';
        }

        if ($periodFilter === 'rentang') {
            $startInput = $request->input('start_date');
            $endInput = $request->input('end_date');

            if (! $startInput || ! $endInput) {
                return redirect()->back()->with('error', 'Tanggal mulai dan tanggal akhir wajib diisi untuk rentang tanggal.');
            }

            try {
                $rangeStart = Carbon::parse($startInput);
                $rangeEnd = Carbon::parse($endInput);
            } catch (InvalidFormatException) {
                return redirect()->back()->with('error', 'Format tanggal rentang tidak valid.');
            }

            if ($rangeEnd->lt($rangeStart)) {
                return redirect()->back()->with('error', 'Tanggal akhir harus sama atau setelah tanggal mulai.');
            }
        }

        return [
            'date' => $dateFilter,
            'period' => $periodFilter,
        ];
    }

    /**
     * Menentukan rentang tanggal cetak berdasarkan periode yang dipilih.
     *
     * @return array{period: string, start: Carbon, end: Carbon, label: string, fileSuffix: string}
     */
    private function resolvePrintPeriod(Carbon $date, string $period, Request $request): array
    {
        if ($period === 'rentang') {
            $start = Carbon::parse($request->input('start_date'))->startOfDay();
            $end = Carbon::parse($request->input('end_date'))->endOfDay();
            $label = $start->translatedFormat('j F Y').' s.d. '.$end->translatedFormat('j F Y');
            $fileSuffix = $start->toDateString().'_'.$end->toDateString();
        } elseif ($period === 'mingguan') {
            $start = $date->copy()->startOfWeek(Carbon::MONDAY);
            $end = $date->copy()->endOfWeek(Carbon::SUNDAY);
            $label = $start->translatedFormat('j F Y').' s.d. '.$end->translatedFormat('j F Y');
            $fileSuffix = $date->toDateString();
        } elseif ($period === 'bulanan') {
            $start = $date->copy()->startOfMonth();
            $end = $date->copy()->endOfMonth();
            $label = $start->translatedFormat('F Y');
            $fileSuffix = $date->toDateString();
        } elseif ($period === 'tahunan') {
            $start = $date->copy()->startOfYear();
            $end = $date->copy()->endOfYear();
            $label = 'Tahun '.$start->translatedFormat('Y');
            $fileSuffix = $date->toDateString();
        } else {
            $period = 'harian';
            $start = $date->copy()->startOfDay();
            $end = $date->copy()->endOfDay();
            $label = $date->translatedFormat('l, j F Y');
            $fileSuffix = $date->toDateString();
        }

        return [
            'period' => $period,
            'start' => $start,
            'end' => $end,
            'label' => $label,
            'fileSuffix' => $fileSuffix,
        ];
    }

    /**
     * Export agenda ke CSV yang kompatibel dengan fitur import Google Calendar.
     */
    public function exportCsv(Request $request): StreamedResponse|RedirectResponse
    {
        $leaderId = $request->input('leader_id');

        if (! $leaderId) {
            return redirect()->back()->withErrors('Pimpinan harus dipilih untuk mengunduh CSV.');
        }

        $periodInput = $this->resolvePeriodInput($request);

        if ($periodInput instanceof RedirectResponse) {
            return $periodInput;
        }

        $leader = Leader::findOrFail($leaderId);
        $period = $this->resolvePrintPeriod($periodInput['date'], $periodInput['period'], $request);

        $activities = Activity::with(['leader', 'location', 'organization', 'protocolOfficer', 'companions'])
            ->whereDate('activity_date', '>=', $period['start']->toDateString())
            ->whereDate('activity_date', '<=', $period['end']->toDateString())
            ->whereIn('status', ['approved', 'submitted', 'draft', 'revision'])
            ->where(function ($q) use ($leaderId) {
                $q->where('leader_id', $leaderId)
                    ->orWhere('original_leader_id', $leaderId);
            })
            ->orderBy('activity_date')
            ->orderBy('start_time')
            ->get();

        $fileName = 'Agenda_Google_Calendar_'
            .str_replace(' ', '_', $leader->short_name ?: $leader->name)
            ."_{$period['period']}_{$period['fileSuffix']}.csv";

        return response()->streamDownload(function () use ($activities) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'Subject',
                'Start Date',
                'Start Time',
                'End Date',
                'End Time',
                'All Day Event',
                'Description',
                'Location',
                'Private',
            ], ',', '"', '');

            foreach ($activities as $activity) {
                fputcsv($handle, $this->toGoogleCalendarRow($activity), ',', '"', '');
            }

            fclose($handle);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Mengubah agenda menjadi satu baris CSV sesuai format Google Calendar.
     *
     * @return array<int, string>
     */
    private function toGoogleCalendarRow(Activity $activity): array
    {
        $isAllDay = $activity->is_tentative || ! $activity->start_time;

        $startDate = $activity->activity_date->copy();
        $endDate = $startDate->copy();
        $startTime = '';
        $endTime = '';

        if (! $isAllDay) {
            $start = Carbon::parse($activity->start_time);
            $end = $activity->end_time
                ? Carbon::parse($activity->end_time)
                : $start->copy()->addHour();

            if ($end->lessThan($start)) {
                $end->addDay();
            } elseif ($end->equalTo($start)) {
                $end->addHour();
            }

            if (! $end->isSameDay($start)) {
                $endDate->addDay();
            }

            $startTime = $start->format('g:i A');
            $endTime = $end->format('g:i A');
        }

        $location = $activity->location_id
            ? ($activity->location?->name ?? '')
            : ($activity->location_text ?? '');

        $organizer = $activity->organization_id
            ? ($activity->organization?->name ?? '')
            : ($activity->organizer_text ?? '');

        $description = [];

        if ($activity->description) {
            $description[] = $activity->description;
        }

        if ($activity->is_tentative) {
            $description[] = 'Waktu: Tentatif (belum ditentukan)';
        }

        if ($activity->leader) {
            $description[] = 'Pimpinan: '.$activity->leader->position;
        }

        if ($organizer) {
            $description[] = 'Penyelenggara: '.$organizer;
        }

        if ($activity->contact_person_name) {
            $contact = 'Narahubung: '.$activity->contact_person_name;

            if ($activity->contact_person_phone) {
                $contact .= ' ('.$activity->contact_person_phone.')';
            }

            $description[] = $contact;
        }

        if ($activity->dress_code) {
            $description[] = 'Pakaian: '.$activity->dress_code;
        }

        if ($activity->companions->isNotEmpty()) {
            $description[] = 'Pendamping: '.$activity->companions
                ->map(fn ($companion) => $companion->displayTitle())
                ->join(', ');
        }

        if ($activity->protocolOfficer) {
            $protocol = 'PIC Protokol: '.$activity->protocolOfficer->name;

            if ($activity->protocolOfficer->phone) {
                $protocol .= ' ('.$activity->protocolOfficer->phone.')';
            }

            $description[] = $protocol;
        }

        if ($activity->info) {
            $description[] = 'Info: '.$activity->info;
        }

        return [
            $activity->title,
            $startDate->format('m/d/Y'),
            $startTime,
            $endDate->format('m/d/Y'),
            $endTime,
            $isAllDay ? 'True' : 'False',
            implode("\n", $description),
            $location,
            'False',
        ];
    }

    /**
     * Export agenda ke format teks WhatsApp (JSON response).
     * Struktur mirip PDF: hanya agenda yang dikonfirmasi hadir + yang didisposisi.
     */
    public function exportWhatsapp(Request $request)
    {
        $dateFilter = $request->input('date', Carbon::today()->toDateString());
        $leaderId = $request->input('leader_id');

        if (! $leaderId) {
            return response()->json(['error' => 'Pimpinan harus dipilih.'], 422);
        }

        $leader = Leader::findOrFail($leaderId);

        $dihadiri = Activity::with(['leader', 'location', 'organization', 'protocolOfficer', 'companions', 'parentActivity:id,title,leader_id', 'parentActivity.leader:id,position'])
            ->whereDate('activity_date', $dateFilter)
            ->whereIn('status', ['approved', 'submitted', 'draft', 'revision'])
            ->where('leader_id', $leaderId)
            // ->whereHas('dispositions', function ($q) use ($leaderId) {
            //     $q->where('from_leader_id', $leaderId)->where('status', 'hadir');
            // })
            ->orderBy('start_time')
            ->get();

        $didisposisi = Activity::with(['leader', 'location', 'organization', 'protocolOfficer', 'companions', 'parentActivity:id,title,leader_id', 'parentActivity.leader:id,position'])
            ->whereDate('activity_date', $dateFilter)
            ->whereIn('status', ['approved', 'submitted'])
            ->where('leader_id', '!=', $leaderId)
            ->whereHas('dispositions', function ($q) use ($leaderId) {
                $q->where('from_leader_id', $leaderId)->where('status', 'disposisi');
            })
            ->orderBy('start_time')
            ->get();

        $dateFormatted = Carbon::parse($dateFilter)->locale('id')->translatedFormat('l, j F Y');

        $leaderTitle = $leader->agendaTitle();

        $formatActivity = function (Activity $activity, int $no, int $total): array {
            $rows = [];

            if ($activity->is_tentative || ! $activity->start_time) {
                $timeStr = 'Tentatif';
            } else {
                $start = Carbon::parse($activity->start_time);
                $end = $activity->end_time ? Carbon::parse($activity->end_time) : null;
                $dur = $end ? $start->diffInMinutes($end) : null;
                $tStr = 'Pkl. '.$start->format('H.i');
                $tStr .= $end ? '-'.$end->format('H.i').' WIB' : ' WIB';
                $tStr .= $dur ? " ({$dur}')" : '';
                $timeStr = $tStr;
            }

            $prefix = $total > 1 ? "({$no}). " : '';
            $location = $activity->location_id
                ? ($activity->location?->name ?? '-')
                : ($activity->location_text ?: '-');
            $organizer = $activity->organization_id
                ? ($activity->organization?->name ?? '-')
                : ($activity->organizer_text ?: '-');
            $companions = $activity->companions->count() > 0
                ? $activity->companions
                    ->map(fn ($companion) => $companion->displayTitle())
                    ->join(', ')
                : null;

            $rows[] = "{$prefix}{$timeStr}";
            $rows[] = '*'.($activity->parent_activity_id
                ? ($activity->parentActivity?->title ?? $activity->title)
                : $activity->title).'*';
            $rows[] = "Lokasi: {$location}";
            $rows[] = "Penyelenggara: {$organizer}";

            if ($activity->contact_person_name) {
                $cp = "Narahubung: {$activity->contact_person_name}";
                $rows[] = $cp;

                if ($activity->contact_person_phone) {
                    // $cp .= " ({$activity->contact_person_phone})";
                    $rows[] = "No. HP: {$activity->contact_person_phone}";
                }
            }

            if ($activity->dress_code) {
                $rows[] = "Pakaian: {$activity->dress_code}";
            }

            if ($companions) {
                $rows[] = "Pendamping: {$companions}";
            }

            if ($activity->protocolOfficer) {
                $prot = "PIC Protokol: {$activity->protocolOfficer->name}";
                $rows[] = $prot;

                if ($activity->protocolOfficer->phone) {
                    // $prot .= " ({$activity->protocolOfficer->phone})";
                    $rows[] = "No. HP: {$activity->protocolOfficer->phone}";
                }
            }

            if ($activity->parent_activity_id) {
                $rows[] = '*Mendampingi '.($activity->parentActivity?->leader?->displayTitle() ?? '-').'*';
            }

            return $rows;
        };

        $lines = [];
        $lines[] = '*AGENDA KEGIATAN '.strtoupper($leader->position).'*';
        $lines[] = $dateFormatted;
        // $lines[] = str_repeat('━', 30);

        if ($dihadiri->isNotEmpty()) {
            foreach ($dihadiri as $i => $activity) {
                $lines[] = '';
                foreach ($formatActivity($activity, $i + 1, $dihadiri->count()) as $row) {
                    $lines[] = $row;
                }
                if ($i < $dihadiri->count() - 1) {
                    // $lines[] = str_repeat('─', 20);
                }
            }
        }

        if ($didisposisi->isNotEmpty()) {
            $lines[] = '';
            // $lines[] = str_repeat('━', 30);
            $lines[] = '*DISPOSISI:*';

            foreach ($didisposisi as $i => $activity) {
                $lines[] = '';
                $dispRows = $formatActivity($activity, $i + 1, $didisposisi->count());
                $lines[] = $dispRows[0]; // waktu
                $lines[] = $dispRows[1]; // judul
                $lines[] = '↩ Disposisi ke: '.($activity->leader?->position ?? '-');
                foreach (array_slice($dispRows, 2) as $row) {
                    $lines[] = $row;
                }
                if ($i < $didisposisi->count() - 1) {
                    $lines[] = str_repeat('─', 20);
                }
            }
        }

        if ($dihadiri->isEmpty() && $didisposisi->isEmpty()) {
            $lines[] = '';
            $lines[] = '_Tidak ada agenda kegiatan pada tanggal ini._';
        }

        $allActivities = $dihadiri->concat($didisposisi);
        $adcNames = $allActivities->pluck('adc')->filter()->unique()->join(', ');

        $lines[] = '';
        // $lines[] = str_repeat('━', 30);
        $lines[] = 'Adc: '.($adcNames ?: '-');
        $lines[] = '';
        $lines[] = 'Demikian Disampaikan';
        $lines[] = 'Hatur Nuhun';
        $lines[] = '';
        $lines[] = 'Salam';
        $lines[] = "*Tim Sekpri {$leaderTitle}*";

        return response()->json(['text' => implode("\n", $lines)]);
    }

    public function index(Request $request)
    {
        $search = $request->input('search');
        $leaderFilter = $request->input('leader');
        $dateFilter = $request->input('date', Carbon::today()->toDateString());
        $statusFilter = $request->input('status');
        $user = auth()->user();
        $mainLeaders = Leader::where('is_active', true)
            ->where('hierarchy_level', '<=', Leader::MAIN_MAX_LEVEL)
            ->orderBy('hierarchy_level')
            ->get();

        if ($user->leader_id && $user->leader) {
            $leaderFilter = $user->leader->position;
        }
        if (! $user->leader_id && ! $leaderFilter) {
            return view('activities.select-leader', compact('dateFilter', 'mainLeaders'));
        }

        $activeLeader = $user->leader_id && $user->leader
            ? $user->leader
            : $mainLeaders->first(fn ($leader) => strcasecmp($leader->position, (string) $leaderFilter) === 0);

        $activities = $this->queryService->getPaginatedActivities(10, $search, $leaderFilter, $dateFilter, $statusFilter);
        $timelineData = $this->queryService->getTimelineData($dateFilter, null, $leaderFilter); // Status removed

        $leaders = Leader::where('is_active', true)->orderBy('name')->get();
        $locations = Location::orderBy('name')->get();
        $organizations = Organization::orderBy('name')->get();
        $protocolOfficers = ProtocolOfficer::where('is_active', true)->orderBy('name')->get();

        $initialView = $request->input('view', 'table');
        if (! in_array($initialView, ['table', 'card', 'timeline'], true)) {
            $initialView = 'table';
        }

        $viewData = compact('activities', 'timelineData', 'search', 'leaderFilter', 'dateFilter', 'statusFilter', 'leaders', 'mainLeaders', 'activeLeader', 'locations', 'organizations', 'protocolOfficers', 'initialView');

        if ($request->ajax()) {
            return response()->view('activities._content', $viewData);
        }

        return view('activities.index', $viewData);
    }

    public function create(Request $request)
    {
        $date = $request->query('date', Carbon::today()->toDateString());
        $leaderFilter = $request->query('leader');

        $leaders = Leader::where('is_active', true)->orderBy('hierarchy_level')->get();

        $user = auth()->user();
        $mainLeaders = $leaders->filter(function ($leader) use ($user) {
            if ($user->leader_id) {
                return $leader->id === $user->leader_id;
            }

            return $leader->isMainLeader();
        });

        $defaultLeaderId = null;
        if ($user->leader_id) {
            $defaultLeaderId = $user->leader_id;
        } elseif ($leaderFilter) {
            $matched = $mainLeaders->first(fn ($l) => strtolower($l->position) === strtolower($leaderFilter));
            if ($matched) {
                $defaultLeaderId = $matched->id;
            }
        }

        $locations = Location::orderBy('name')->get();
        $organizations = Organization::orderBy('name')->get();
        $protocolOfficers = ProtocolOfficer::where('is_active', true)->orderBy('name')->get();
        $dressCodes = DressCode::where('is_active', true)->orderBy('name')->pluck('name');

        return view('activities.create', compact('leaders', 'mainLeaders', 'locations', 'organizations', 'protocolOfficers', 'dressCodes', 'date', 'defaultLeaderId', 'leaderFilter'));
    }

    public function store(StoreActivityRequest $request)
    {
        $data = $request->validated();
        $data['is_disposition'] = $request->boolean('is_disposition');
        $data['is_tentative'] = $request->boolean('is_tentative');
        if ($data['is_tentative']) {
            $data['start_time'] = null;
            $data['end_time'] = null;
        }

        if (! empty($data['location_input'])) {
            $location = Location::where('name', $data['location_input'])->first();
            if ($location) {
                $data['location_id'] = $location->id;
                $data['location_text'] = null;
            } else {
                $data['location_id'] = null;
                $data['location_text'] = $data['location_input'];
            }
        }

        if (! empty($data['organizer_input'])) {
            $organizer = Organization::where('name', $data['organizer_input'])->first();
            if ($organizer) {
                $data['organization_id'] = $organizer->id;
                $data['organizer_text'] = null;
            } else {
                $data['organization_id'] = null;
                $data['organizer_text'] = $data['organizer_input'];
            }
        }

        unset($data['location_input'], $data['organizer_input']);

        $data['companion_ids'] = $request->input('companion_ids', []);

        $user = auth()->user();
        $data['created_by'] = $user?->id;

        $roleName = $user?->roles->first()?->name ?? '';
        $isAjudan = str_contains($roleName, 'ajudan_');
        $isSekpri = str_contains($roleName, 'sekpri_');

        if ($user?->leader_id && ($isAjudan || $isSekpri)) {
            $data['leader_id'] = $user->leader_id;
        }

        $data['status'] = ($isAjudan || $isSekpri) ? 'submitted' : 'draft';

        $activity = $this->service->createActivity($data);

        if ($isAjudan) {
            if ($activity->leader_id) {
                app(ActivityDispositionService::class)->handleDisposition(
                    $activity,
                    'hadir',
                    $activity->leader_id,
                    null,
                    'Dibuat langsung oleh Ajudan.'
                );
            }
        }

        if ($data['status'] === 'approved') {
            $msg = 'Agenda berhasil ditambahkan.';
        } elseif ($data['status'] === 'submitted') {
            $msg = 'Agenda berhasil ditambahkan dan menunggu verifikasi Prokompim.';
        } else {
            $msg = 'Agenda berhasil ditambahkan (Draf).';
        }

        return redirect()->route('activities.index', array_filter([
            'date' => $request->query('date'),
            'leader' => $request->query('leader'),
        ]))->with('success', $msg);
    }

    public function show(Request $request, Activity $activity)
    {
        $activity->load(['leader', 'companions', 'location', 'organization', 'protocolOfficer']);

        $activityLogs = \Spatie\Activitylog\Models\Activity::where('subject_type', Activity::class)
            ->where('subject_id', $activity->id)
            ->orderBy('created_at', 'desc')
            ->get();

        $dateFilter = $request->query('date');
        $leaderFilter = $request->query('leader');

        return view('activities.show', compact('activity', 'activityLogs', 'dateFilter', 'leaderFilter'));
    }

    public function edit(Request $request, Activity $activity)
    {
        $this->ensureCanManageActivity($activity);

        $leaders = Leader::where('is_active', true)->orderBy('hierarchy_level')->get();

        $user = auth()->user();
        $mainLeaders = $leaders->filter(function ($leader) use ($user) {
            if ($user->leader_id) {
                return $leader->id === $user->leader_id;
            }

            return $leader->isMainLeader();
        });

        $locations = Location::orderBy('name')->get();
        $organizations = Organization::orderBy('name')->get();
        $protocolOfficers = ProtocolOfficer::where('is_active', true)->orderBy('name')->get();
        $dressCodes = DressCode::where('is_active', true)->orderBy('name')->pluck('name');

        $dateFilter = $request->query('date');
        $leaderFilter = $request->query('leader');

        return view('activities.edit', compact('activity', 'leaders', 'mainLeaders', 'locations', 'organizations', 'protocolOfficers', 'dressCodes', 'dateFilter', 'leaderFilter'));
    }

    public function update(UpdateActivityRequest $request, Activity $activity)
    {
        $this->ensureCanManageActivity($activity);

        $data = $request->validated();
        $data['is_disposition'] = $request->boolean('is_disposition');
        $data['is_tentative'] = $request->boolean('is_tentative');
        if ($data['is_tentative']) {
            $data['start_time'] = null;
            $data['end_time'] = null;
        }

        if (array_key_exists('location_input', $data)) {
            if (empty($data['location_input'])) {
                $data['location_id'] = null;
                $data['location_text'] = null;
            } else {
                $location = Location::where('name', $data['location_input'])->first();
                if ($location) {
                    $data['location_id'] = $location->id;
                    $data['location_text'] = null;
                } else {
                    $data['location_id'] = null;
                    $data['location_text'] = $data['location_input'];
                }
            }
        }

        if (array_key_exists('organizer_input', $data)) {
            if (empty($data['organizer_input'])) {
                $data['organization_id'] = null;
                $data['organizer_text'] = null;
            } else {
                $organizer = Organization::where('name', $data['organizer_input'])->first();
                if ($organizer) {
                    $data['organization_id'] = $organizer->id;
                    $data['organizer_text'] = null;
                } else {
                    $data['organization_id'] = null;
                    $data['organizer_text'] = $data['organizer_input'];
                }
            }
        }

        unset($data['location_input'], $data['organizer_input']);

        $data['companion_ids'] = $request->input('companion_ids', []);

        $this->service->updateActivity($activity, $data);

        if ($request->filled('redirect_to')) {
            return redirect($request->input('redirect_to'))->with('success', 'Agenda berhasil diperbarui.');
        }

        return redirect()->route('activities.index', array_filter([
            'date' => $request->query('date'),
            'leader' => $request->query('leader'),
        ]))->with('success', 'Agenda berhasil diperbarui.');
    }

    public function updateStatus(Request $request, Activity $activity)
    {
        $this->ensureCanManageActivity($activity);

        $validated = $request->validate([
            'status' => 'required|in:draft,submitted,revision,approved,rejected,cancelled',
            'revision_notes' => 'nullable|string',
        ]);

        $this->service->updateStatus($activity, $validated['status'], $validated['revision_notes'] ?? null);

        $message = 'Status agenda diubah menjadi '.ucfirst($validated['status']);
        if ($validated['status'] === 'revision') {
            $message .= ' dengan catatan: '.$validated['revision_notes'];
        }

        activity()
            ->performedOn($activity)
            ->causedBy(auth()->user())
            ->log($message);

        return redirect()->back()->with('success', 'Status agenda berhasil diperbarui.');
    }

    public function destroy(Activity $activity)
    {
        $this->ensureCanManageActivity($activity);

        $user = auth()->user();
        $isCreator = $activity->created_by === $user->id;
        $roleName = $user->roles->first()?->name ?? '';
        $isAjudan = str_contains($roleName, 'ajudan_');
        $isSekpri = str_contains($roleName, 'sekpri_');
        $isOwnLeader = $user->leader_id === $activity->leader_id;

        if (! $isCreator && ! $isAjudan && ! ($isSekpri && $isOwnLeader)) {
            abort(403, 'Anda tidak diizinkan untuk menghapus agenda ini.');
        }

        $this->service->deleteActivity($activity);

        return redirect()->route('activities.index')->with('success', 'Agenda berhasil dihapus.');
    }

    public function disposition(Request $request, Activity $activity)
    {
        $validated = $request->validate([
            'disposition_to_id' => 'required|exists:leaders,id',
        ]);

        $activity->update([
            'is_disposition' => true,
            'disposition_to_id' => $validated['disposition_to_id'],
        ]);

        $leader = Leader::find($validated['disposition_to_id']);

        activity()
            ->performedOn($activity)
            ->causedBy(auth()->user())
            ->log('Mendisposisikan agenda ini kepada: '.$leader->name.' ('.$leader->position.')');

        return redirect()->back()->with('success', 'Agenda berhasil didisposisikan.');
    }

    /**
     * Batasi ajudan/sekpri agar hanya mengelola agenda pimpinannya sendiri.
     */
    private function ensureCanManageActivity(Activity $activity): void
    {
        $user = auth()->user();

        if ($user->hasRole('admin')) {
            return;
        }

        $roleName = $user->roles->first()?->name ?? '';
        $isAjudanOrSekpri = str_contains($roleName, 'ajudan_') || str_contains($roleName, 'sekpri_');

        if (! $isAjudanOrSekpri || ! $user->leader_id) {
            return;
        }

        $leaderIds = array_filter([
            (int) $activity->leader_id,
            (int) $activity->original_leader_id,
        ]);

        if (! in_array((int) $user->leader_id, $leaderIds, true)) {
            abort(403, 'Anda hanya dapat mengelola agenda pimpinan Anda.');
        }
    }
}
