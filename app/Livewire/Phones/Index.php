<?php

namespace App\Livewire\Phones;

use App\Enums\PhoneStatus;
use App\Models\Employee;
use App\Models\Phone;
use App\Models\Setting;
use App\Services\QrCodeService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public function mount(): void
    {
        Gate::authorize('manage-phones');
    }

    // Filter & Pencarian
    public string $search = '';
    public string $filterStatus = '';
    public string $filterUnit = '';
    public int $perPage = 10;

    // Checkbox Seleksi Stiker
    public array $selectedPhones = [];
    public bool $selectAll = false;

    // State Modal
    public bool $showFormModal = false;
    public bool $showDetailModal = false;
    public bool $showActionModal = false;
    public bool $showLimitModal = false;
    public bool $showDeleteModal = false;

    // Form Registrasi / Edit HP
    #[Locked]
    public ?int $phoneId = null;
    public string $employee_id = '';
    public string $brand = '';
    public string $model = '';
    public string $color = '';
    public string $imei = '';
    public string $phone_number = '';
    public string $notes = '';

    // Modal Detail
    public ?Phone $selectedPhone = null;
    public ?string $qrSvgUri = null;

    // Modal Aksi Pencabutan / Ganti QR
    #[Locked]
    public ?int $actionTargetId = null;
    public ?Phone $actionTargetPhone = null;
    public string $actionType = ''; // 'revoke', 'reissue'
    public string $actionReason = '';

    // Modal Pengaturan Batas Maksimal
    public int $maxPhonesLimit = 2;

    // Modal Hapus (Soft Delete)
    #[Locked]
    public ?int $deletingPhoneId = null;
    public ?string $deletingDeviceName = null;

    // Notifikasi Flash
    public ?string $flashMessage = null;
    public string $flashType = 'success';

    /**
     * Aturan validasi formulir HP.
     */
    protected function rules(): array
    {
        return [
            'employee_id' => ['required', 'exists:employees,id'],
            'brand' => ['required', 'string', 'min:2', 'max:50'],
            'model' => ['required', 'string', 'min:2', 'max:50'],
            'color' => ['required', 'string', 'max:30'],
            'imei' => ['nullable', 'string', 'max:50'],
            'phone_number' => ['nullable', 'string', 'max:25'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Pesan validasi Bahasa Indonesia formal.
     */
    protected function messages(): array
    {
        return [
            'employee_id.required' => 'Pilih pegawai pemilik handphone.',
            'employee_id.exists' => 'Pegawai yang dipilih tidak terdaftar di sistem.',
            'brand.required' => 'Merek handphone wajib diisi (contoh: Samsung, Xiaomi, iPhone).',
            'model.required' => 'Model / tipe handphone wajib diisi (contoh: Galaxy S23, Redmi Note 12).',
            'color.required' => 'Warna fisik handphone wajib diisi.',
        ];
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['search', 'filterStatus', 'filterUnit', 'perPage'], true)) {
            $this->resetPage();
            $this->deselectAll();
        }
    }

    /**
     * Buka modal pendaftaran HP baru.
     */
    public function openCreateModal(): void
    {
        Gate::authorize('manage-phones');
        $this->resetValidation();
        $this->reset([
            'phoneId',
            'employee_id',
            'brand',
            'model',
            'color',
            'imei',
            'phone_number',
            'notes',
        ]);
        $this->showFormModal = true;
    }

    /**
     * Buka modal edit data HP.
     */
    public function openEditModal(int $id): void
    {
        Gate::authorize('manage-phones');
        $this->resetValidation();
        $phone = Phone::findOrFail($id);

        $this->phoneId = $phone->id;
        $this->employee_id = (string) $phone->employee_id;
        $this->brand = $phone->brand;
        $this->model = $phone->model;
        $this->color = $phone->color;
        $this->imei = $phone->imei ?? '';
        $this->phone_number = $phone->phone_number ?? '';
        $this->notes = $phone->notes ?? '';

        $this->showFormModal = true;
    }

    /**
     * Simpan pendaftaran atau pembaruan data HP.
     */
    public function savePhone(): void
    {
        Gate::authorize('manage-phones');
        $this->validate();

        $maxLimit = Setting::maxPhonesPerEmployee();

        // Jika pendaftaran baru, periksa batas maksimal HP aktif/pending per pegawai
        if (is_null($this->phoneId)) {
            $existingCount = Phone::where('employee_id', $this->employee_id)
                ->whereIn('status', [PhoneStatus::APPROVED->value, PhoneStatus::PENDING->value])
                ->count();

            if ($existingCount >= $maxLimit) {
                $employee = Employee::find($this->employee_id);
                $name = $employee ? $employee->full_name : 'Pegawai ini';
                $this->addError(
                    'employee_id',
                    "{$name} telah mencapai batas maksimal ({$existingCount} dari {$maxLimit} HP terdaftar). Izin pendaftaran ditolak sesuai aturan Bagian 4 & AC M3."
                );
                return;
            }

            // Generate token QR kriptografis acak
            $qrToken = Phone::generateUniqueToken();

            $phone = Phone::create([
                'employee_id' => $this->employee_id,
                'brand' => trim($this->brand),
                'model' => trim($this->model),
                'color' => trim($this->color),
                'imei' => trim($this->imei) ?: null,
                'phone_number' => trim($this->phone_number) ?: null,
                'qr_token' => $qrToken,
                'status' => PhoneStatus::APPROVED,
                'approved_by' => auth()->id(),
                'approved_at' => now(),
                'current_location' => 'outside',
                'registered_at' => now(),
                'notes' => trim($this->notes) ?: null,
            ]);

            $this->showFormModal = false;
            $this->setFlash("Handphone '{$phone->device_name}' berhasil didaftarkan dan langsung aktif untuk pemindaian di Pos P2U.", 'success');
        } else {
            // Pembaruan data perangkat HP
            $phone = Phone::findOrFail($this->phoneId);
            $phone->update([
                'brand' => trim($this->brand),
                'model' => trim($this->model),
                'color' => trim($this->color),
                'imei' => trim($this->imei) ?: null,
                'phone_number' => trim($this->phone_number) ?: null,
                'notes' => trim($this->notes) ?: null,
            ]);

            $this->showFormModal = false;
            $this->setFlash("Data spesifikasi handphone '{$phone->device_name}' berhasil diperbarui.", 'success');
        }
    }

    /**
     * Buka modal rincian & pratinjau stiker QR.
     */
    public function showDetail(int $id, QrCodeService $qrService): void
    {
        Gate::authorize('manage-phones');
        $this->selectedPhone = Phone::with(['employee', 'approver'])->findOrFail($id);
        $this->qrSvgUri = $qrService->generateSvgDataUri($this->selectedPhone->qr_token, 200);
        $this->showDetailModal = true;
    }

    /**
     * Buka modal konfirmasi aksi (Approve / Reject / Revoke / Reissue Token).
     */
    public function confirmAction(int $id, string $type): void
    {
        Gate::authorize('manage-phones');
        $this->actionTargetId = $id;
        $this->actionTargetPhone = Phone::with('employee')->findOrFail($id);
        $this->actionType = $type;
        $this->actionReason = '';
        $this->showActionModal = true;
    }

    /**
     * Eksekusi pencabutan izin atau penerbitan ulang token QR.
     */
    public function executeAction(): void
    {
        Gate::authorize('manage-phones');
        if (!$this->actionTargetId) {
            return;
        }

        $phone = Phone::with('employee')->findOrFail($this->actionTargetId);

        switch ($this->actionType) {
            case 'revoke':
                $phone->status = PhoneStatus::REVOKED;
                if (!empty($this->actionReason)) {
                    $phone->notes = trim(($phone->notes ? $phone->notes . "\n" : '') . '[Dicabut: ' . $this->actionReason . ']');
                }
                $phone->save();
                $this->setFlash("Izin bawa handphone '{$phone->device_name}' berhasil dicabut (Revoked). Akses di Pos P2U otomatis ditolak.", 'error');
                break;

            case 'reissue':
                $oldToken = $phone->qr_token;
                $newToken = Phone::generateUniqueToken();
                $maskedOld = ! empty($oldToken) ? (substr($oldToken, 0, 10) . '****') : '-';
                $maskedNew = substr($newToken, 0, 10) . '****';
                $phone->qr_token = $newToken;
                $phone->notes = trim(($phone->notes ? $phone->notes . "\n" : '') . "[Ganti QR: {$maskedOld} -> {$maskedNew} pada " . now()->format('d/m/Y H:i') . ']');
                $phone->save();
                $this->setFlash("Token QR berhasil diganti dengan token baru ({$newToken}). Token lama otomatis tidak berlaku.", 'info');
                break;
        }

        $this->showActionModal = false;
        $this->reset(['actionTargetId', 'actionTargetPhone', 'actionType', 'actionReason']);
    }

    /**
     * Buka modal pengaturan batas maksimal HP per pegawai.
     */
    public function openLimitModal(): void
    {
        Gate::authorize('manage-phones');
        $this->maxPhonesLimit = Setting::maxPhonesPerEmployee();
        $this->showLimitModal = true;
    }

    /**
     * Simpan perubahan batas maksimal HP per pegawai.
     */
    public function saveLimit(): void
    {
        Gate::authorize('manage-phones');
        $this->validate([
            'maxPhonesLimit' => ['required', 'integer', 'min:1', 'max:5'],
        ], [
            'maxPhonesLimit.required' => 'Batas maksimal HP wajib diisi.',
            'maxPhonesLimit.min' => 'Batas minimal adalah 1 handphone per pegawai.',
            'maxPhonesLimit.max' => 'Batas maksimal tidak boleh melebihi 5 handphone per pegawai.',
        ]);

        Setting::set('max_phones_per_employee', $this->maxPhonesLimit, 'Batas maksimal jumlah handphone terdaftar per pegawai');

        $this->showLimitModal = false;
        $this->setFlash("Batas kepemilikan HP per pegawai berhasil diperbarui menjadi {$this->maxPhonesLimit} unit.", 'success');
    }

    /**
     * Konfirmasi hapus perangkat (Soft delete).
     */
    public function confirmDelete(int $id): void
    {
        Gate::authorize('manage-phones');
        $phone = Phone::findOrFail($id);
        $this->deletingPhoneId = $phone->id;
        $this->deletingDeviceName = $phone->device_name;
        $this->showDeleteModal = true;
    }

    /**
     * Eksekusi soft delete perangkat HP.
     */
    public function deletePhone(): void
    {
        Gate::authorize('manage-phones');
        if ($this->deletingPhoneId) {
            $phone = Phone::findOrFail($this->deletingPhoneId);
            $deviceName = $phone->device_name;
            $phone->delete();

            $this->showDeleteModal = false;
            $this->reset(['deletingPhoneId', 'deletingDeviceName']);
            $this->setFlash("Data handphone '{$deviceName}' berhasil dihapus (riwayat audit tetap aman tersimpan).", 'info');
        }
    }

    protected function setFlash(string $message, string $type = 'success'): void
    {
        $this->flashMessage = $message;
        $this->flashType = $type;
    }

    public function dismissFlash(): void
    {
        $this->flashMessage = null;
    }

    private function filteredApprovedPhonesQuery()
    {
        return Phone::query()->approved()
            ->when(! empty($this->filterUnit), fn ($q) => $q->whereHas('employee', fn ($sq) => $sq->where('unit', $this->filterUnit)))
            ->when(! empty($this->search), fn ($q) => $q->search($this->search));
    }

    private function isNonApprovedFilter(): bool
    {
        return ! empty($this->filterStatus) && strtoupper($this->filterStatus) !== PhoneStatus::APPROVED->value;
    }

    public function updatedSelectAll($value): void
    {
        if (! $value || $this->isNonApprovedFilter()) {
            $this->selectedPhones = [];
            $this->selectAll = false;
            return;
        }

        $this->selectedPhones = $this->filteredApprovedPhonesQuery()->pluck('id')->map(fn ($id) => (string) $id)->toArray();
    }

    public function updatedSelectedPhones(): void
    {
        if ($this->isNonApprovedFilter()) {
            $this->selectAll = false;
            return;
        }

        $approvedCount = $this->filteredApprovedPhonesQuery()->count();
        $this->selectAll = $approvedCount > 0 && count($this->selectedPhones) >= $approvedCount;
    }

    public function deselectAll(): void
    {
        $this->selectedPhones = [];
        $this->selectAll = false;
    }

    public function render(): View
    {
        $query = Phone::with(['employee', 'approver']);

        // Filter status
        if (!empty($this->filterStatus)) {
            $query->filterStatus($this->filterStatus);
        }

        // Filter unit kerja pegawai
        if (!empty($this->filterUnit)) {
            $query->whereHas('employee', fn ($q) => $q->where('unit', $this->filterUnit));
        }

        // Pencarian umum
        if (!empty($this->search)) {
            $query->search($this->search);
        }

        $phones = $query->latest('id')->paginate($this->perPage);

        // Statistik
        $totalPhones = Phone::count();
        $totalApproved = Phone::where('status', PhoneStatus::APPROVED->value)->count();
        $totalRevokedOrRejected = Phone::whereIn('status', [PhoneStatus::REVOKED->value, PhoneStatus::REJECTED->value])->count();
        $currentLimit = Setting::maxPhonesPerEmployee();

        // Daftar pegawai aktif untuk pemilihan pegawai pendaftaran (lengkap dengan NIP, unit, jabatan)
        $employeesList = Employee::active()->orderBy('full_name')->get(['id', 'nip', 'full_name', 'position', 'unit']);

        // Daftar unit
        $availableUnits = Employee::DEFAULT_UNITS;

        return view('livewire.phones.index', [
            'phones' => $phones,
            'totalPhones' => $totalPhones,
            'totalApproved' => $totalApproved,
            'totalRevokedOrRejected' => $totalRevokedOrRejected,
            'currentLimit' => $currentLimit,
            'employeesList' => $employeesList,
            'availableUnits' => $availableUnits,
        ])->layout('layouts.app', [
            'title' => 'Registrasi HP & Cetak QR — SIPANDA',
        ]);
    }
}
