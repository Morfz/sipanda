<?php

namespace App\Livewire\Employees;

use App\Imports\EmployeesImport;
use App\Models\Employee;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class Index extends Component
{
    use WithPagination, WithFileUploads;

    public function mount(): void
    {
        Gate::authorize('manage-employees');
    }

    // Filter & Pencarian
    public string $search = '';
    public string $filterUnit = '';
    public string $filterStatus = '';
    public int $perPage = 10;

    // State Modal
    public bool $showFormModal = false;
    public bool $showImportModal = false;
    public bool $showDeleteModal = false;
    public bool $showResultModal = false;

    // Form Pegawai
    public ?int $employeeId = null;
    public string $nip = '';
    public string $full_name = '';
    public string $position = '';
    public string $unit = '';
    public string $phone_number = '';
    public bool $is_active = true;
    public $photo = null;
    public ?string $existingPhoto = null;

    // Impor Data
    public $importFile = null;
    public int $importSuccessCount = 0;
    public array $importErrors = [];

    // Hapus Pegawai
    public ?int $deletingEmployeeId = null;
    public ?string $deletingEmployeeName = null;

    // Notifikasi Flash
    public ?string $flashMessage = null;
    public string $flashType = 'success'; // success, error, info

    /**
     * Aturan validasi input form pegawai.
     */
    protected function rules(): array
    {
        return [
            'nip' => [
                'required',
                'string',
                'min:8',
                'max:30',
                Rule::unique('employees', 'nip')->ignore($this->employeeId)->whereNull('deleted_at'),
            ],
            'full_name' => ['required', 'string', 'min:2', 'max:100'],
            'position' => ['required', 'string', 'max:100'],
            'unit' => ['required', 'string', 'max:100'],
            'phone_number' => ['nullable', 'string', 'max:25'],
            'is_active' => ['boolean'],
            'photo' => ['nullable', 'image', 'max:2048'], // Maks 2MB
        ];
    }

    /**
     * Pesan validasi Bahasa Indonesia formal.
     */
    protected function messages(): array
    {
        return [
            'nip.required' => 'NIP wajib diisi.',
            'nip.min' => 'NIP minimal 8 karakter.',
            'nip.max' => 'NIP maksimal 30 karakter.',
            'nip.unique' => 'NIP ini sudah terdaftar di sistem SIPANDA.',
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'full_name.min' => 'Nama lengkap minimal 2 karakter.',
            'position.required' => 'Jabatan wajib diisi.',
            'unit.required' => 'Unit / Seksi kerja wajib diisi.',
            'photo.image' => 'Berkas foto harus berupa gambar valid (JPG, JPEG, PNG, WEBP).',
            'photo.max' => 'Ukuran berkas foto maksimal 2 MB.',
        ];
    }

    /**
     * Reset pagination saat filter diubah.
     */
    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterUnit(): void
    {
        $this->resetPage();
    }

    public function updatingFilterStatus(): void
    {
        $this->resetPage();
    }

    /**
     * Buka modal untuk menambah pegawai baru.
     */
    public function openCreateModal(): void
    {
        Gate::authorize('manage-employees');
        $this->resetValidation();
        $this->reset([
            'employeeId',
            'nip',
            'full_name',
            'position',
            'unit',
            'phone_number',
            'is_active',
            'photo',
            'existingPhoto',
        ]);
        $this->is_active = true;
        $this->unit = 'KPLP'; // Nilai default unit umum
        $this->showFormModal = true;
    }

    /**
     * Buka modal untuk mengedit data pegawai.
     */
    public function openEditModal(int $id): void
    {
        Gate::authorize('manage-employees');
        $this->resetValidation();
        $employee = Employee::findOrFail($id);

        $this->employeeId = $employee->id;
        $this->nip = $employee->nip;
        $this->full_name = $employee->full_name;
        $this->position = $employee->position;
        $this->unit = $employee->unit;
        $this->phone_number = $employee->phone_number ?? '';
        $this->is_active = (bool) $employee->is_active;
        $this->existingPhoto = $employee->photo_path;
        $this->photo = null;

        $this->showFormModal = true;
    }

    /**
     * Simpan data pegawai (Create / Update).
     */
    public function saveEmployee(): void
    {
        Gate::authorize('manage-employees');
        $this->validate();

        $photoPath = $this->existingPhoto;

        if ($this->photo) {
            // Hapus foto lama jika ada
            if ($this->existingPhoto && Storage::disk('private')->exists($this->existingPhoto)) {
                Storage::disk('private')->delete($this->existingPhoto);
            } elseif ($this->existingPhoto && Storage::disk('public')->exists($this->existingPhoto)) {
                Storage::disk('public')->delete($this->existingPhoto);
            }
            $photoPath = $this->photo->store('employees/photos', 'private');
        }

        $isNew = is_null($this->employeeId);

        $employee = Employee::updateOrCreate(
            ['id' => $this->employeeId],
            [
                'nip' => trim($this->nip),
                'full_name' => trim($this->full_name),
                'position' => trim($this->position),
                'unit' => trim($this->unit),
                'phone_number' => trim($this->phone_number) ?: null,
                'photo_path' => $photoPath,
                'is_active' => $this->is_active,
            ]
        );

        $this->showFormModal = false;
        $actionText = $isNew ? 'berhasil ditambahkan' : 'berhasil diperbarui';
        $this->setFlash("Data pegawai '{$employee->full_name}' {$actionText}.", 'success');
    }

    /**
     * Alihkan status aktif/nonaktif pegawai.
     */
    public function toggleStatus(int $id): void
    {
        Gate::authorize('manage-employees');
        $employee = Employee::findOrFail($id);
        $employee->is_active = !$employee->is_active;
        $employee->save();

        $statusLabel = $employee->is_active ? 'diaktifkan' : 'dinonaktifkan';
        $this->setFlash("Status pegawai '{$employee->full_name}' berhasil {$statusLabel}.", 'info');
    }

    /**
     * Konfirmasi hapus pegawai (Soft delete).
     */
    public function confirmDelete(int $id): void
    {
        Gate::authorize('manage-employees');
        $employee = Employee::findOrFail($id);
        $this->deletingEmployeeId = $employee->id;
        $this->deletingEmployeeName = $employee->full_name;
        $this->showDeleteModal = true;
    }

    /**
     * Eksekusi soft delete pegawai.
     */
    public function deleteEmployee(): void
    {
        Gate::authorize('manage-employees');
        if ($this->deletingEmployeeId) {
            $employee = Employee::findOrFail($this->deletingEmployeeId);
            $name = $employee->full_name;
            $employee->delete();

            $this->showDeleteModal = false;
            $this->reset(['deletingEmployeeId', 'deletingEmployeeName']);
            $this->setFlash("Data pegawai '{$name}' berhasil dihapus dari sistem (arsip tersimpan).", 'info');
        }
    }

    /**
     * Buka modal impor Excel / CSV.
     */
    public function openImportModal(): void
    {
        Gate::authorize('manage-employees');
        $this->resetValidation();
        $this->reset(['importFile', 'importSuccessCount', 'importErrors']);
        $this->showImportModal = true;
    }

    /**
     * Proses pengunggahan dan impor data massal.
     */
    public function processImport(): void
    {
        Gate::authorize('manage-employees');
        $this->validate([
            'importFile' => [
                'required',
                'file',
                'mimes:xlsx,xls,csv,txt',
                'max:10240', // Maksimal 10MB
            ],
        ], [
            'importFile.required' => 'Pilih berkas Excel (.xlsx, .xls) atau CSV untuk diimpor.',
            'importFile.mimes' => 'Format berkas harus berupa Excel (.xlsx, .xls) atau CSV.',
            'importFile.max' => 'Ukuran berkas tidak boleh melebihi 10 MB.',
        ]);

        $import = new EmployeesImport();

        try {
            Excel::import($import, $this->importFile->getRealPath());

            $this->importSuccessCount = $import->getSuccessCount();
            $this->importErrors = $import->getErrors();

            $this->showImportModal = false;
            $this->showResultModal = true;

            $this->reset('importFile');
        } catch (\Throwable $e) {
            $this->addError('importFile', 'Terjadi kesalahan saat memproses berkas impor: ' . $e->getMessage());
        }
    }

    /**
     * Tutup modal ringkasan impor.
     */
    public function closeResultModal(): void
    {
        $this->showResultModal = false;
        $this->reset(['importSuccessCount', 'importErrors']);
        $this->resetPage();
    }

    /**
     * Tampilkan pesan kilas (flash message).
     */
    protected function setFlash(string $message, string $type = 'success'): void
    {
        $this->flashMessage = $message;
        $this->flashType = $type;
    }

    /**
     * Hapus pesan kilas.
     */
    public function dismissFlash(): void
    {
        $this->flashMessage = null;
    }

    /**
     * Render komponen antarmuka.
     */
    public function render(): View
    {
        $query = Employee::query();

        // Filter status
        if ($this->filterStatus === '1') {
            $query->where('is_active', true);
        } elseif ($this->filterStatus === '0') {
            $query->where('is_active', false);
        }

        // Filter unit
        if (!empty($this->filterUnit)) {
            $query->unit($this->filterUnit);
        }

        // Pencarian nama / NIP
        if (!empty($this->search)) {
            $query->search($this->search);
        }

        $employees = $query->latest('id')->paginate($this->perPage);

        // Daftar unit untuk filter
        $availableUnits = [
            'KPLP',
            'Kamtib',
            'Binadik',
            'Giatja',
            'Tata Usaha',
        ];

        // Statistik singkat
        $totalEmployees = Employee::count();
        $totalActive = Employee::where('is_active', true)->count();
        $totalInactive = Employee::where('is_active', false)->count();

        return view('livewire.employees.index', [
            'employees' => $employees,
            'availableUnits' => $availableUnits,
            'totalEmployees' => $totalEmployees,
            'totalActive' => $totalActive,
            'totalInactive' => $totalInactive,
        ])->layout('layouts.app', [
            'title' => 'Master Data Pegawai — SIPANDA',
        ]);
    }
}
