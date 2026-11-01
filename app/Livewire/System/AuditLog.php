<?php

namespace App\Livewire\System;

use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Activitylog\Models\Activity;

class AuditLog extends Component
{
    use WithPagination;

    public function mount(): void
    {
        Gate::authorize('view-audit-log');
    }

    public string $search = '';
    public string $logName = '';
    public string $event = '';
    public string $dateFrom = '';
    public string $dateTo = '';

    public ?int $selectedActivityId = null;
    public bool $showDetailModal = false;
    public ?array $selectedDetail = null;

    protected $queryString = [
        'search' => ['except' => ''],
        'logName' => ['except' => ''],
        'event' => ['except' => ''],
        'dateFrom' => ['except' => ''],
        'dateTo' => ['except' => ''],
    ];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingLogName(): void
    {
        $this->resetPage();
    }

    public function updatingEvent(): void
    {
        $this->resetPage();
    }

    public function updatingDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatingDateTo(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'logName', 'event', 'dateFrom', 'dateTo']);
        $this->resetPage();
    }

    /**
     * Buka modal rincian perubahan aktivitas audit trail.
     */
    public function viewDetails(int $activityId): void
    {
        Gate::authorize('view-audit-log');
        $activity = Activity::with('causer')->find($activityId);

        if (! $activity) {
            session()->flash('error', 'Catatan log aktivitas tidak ditemukan.');
            return;
        }

        $this->selectedActivityId = $activityId;
        $this->selectedDetail = [
            'id' => $activity->id,
            'log_name' => $activity->log_name,
            'description' => $activity->description,
            'event' => $activity->event ?? 'custom',
            'causer_name' => $activity->causer?->name ?? 'Sistem / Scheduler',
            'causer_email' => $activity->causer?->email ?? '-',
            'created_at' => $activity->created_at->translatedFormat('d F Y, H:i:s') . ' WIB',
            'properties' => $activity->properties?->toArray() ?? [],
            'subject_type' => $activity->subject_type ? class_basename($activity->subject_type) : '-',
            'subject_id' => $activity->subject_id ?? '-',
        ];

        $this->showDetailModal = true;
    }

    /**
     * Tutup modal rincian.
     */
    public function closeDetailModal(): void
    {
        $this->showDetailModal = false;
        $this->selectedActivityId = null;
        $this->selectedDetail = null;
    }

    /**
     * Render antarmuka Audit Trail.
     */
    public function render()
    {
        $query = Activity::with('causer')->latest('id');

        if (! empty($this->search)) {
            $search = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', $search)
                  ->orWhere('log_name', 'like', $search)
                  ->orWhereHasMorph('causer', ['App\Models\User'], function ($userQuery) use ($search) {
                      $userQuery->where('name', 'like', $search)
                                ->orWhere('username', 'like', $search);
                  });
            });
        }

        if (! empty($this->logName)) {
            $query->where('log_name', $this->logName);
        }

        if (! empty($this->event)) {
            $query->where('event', $this->event);
        }

        if (! empty($this->dateFrom)) {
            $query->whereDate('created_at', '>=', $this->dateFrom);
        }

        if (! empty($this->dateTo)) {
            $query->whereDate('created_at', '<=', $this->dateTo);
        }

        $activities = $query->paginate(15);

        // Ambil daftar log_name unik dan event unik untuk dropdown filter
        $availableLogNames = Activity::distinct()->pluck('log_name')->filter()->values();
        $availableEvents = Activity::distinct()->pluck('event')->filter()->values();

        return view('livewire.system.audit-log', [
            'activities' => $activities,
            'availableLogNames' => $availableLogNames,
            'availableEvents' => $availableEvents,
        ])->layout('layouts.app', [
            'header' => view('components.header-simple', [
                'title' => 'Audit Trail & Rekam Jejak Sistem (M9)',
                'subtitle' => 'Pemantauan Seluruh Tindakan Pengguna, Perubahan Data Master, dan Otorisasi Keamanan',
            ]),
        ]);
    }
}
