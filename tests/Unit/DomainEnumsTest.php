<?php

namespace Tests\Unit;

use App\Enums\AnomalyType;
use App\Enums\Direction;
use App\Enums\InspectionResult;
use App\Enums\PhoneStatus;
use App\Enums\UserRole;
use App\Enums\ValidationStatus;
use PHPUnit\Framework\TestCase;

class DomainEnumsTest extends TestCase
{
    public function test_anomaly_type_cases_and_indonesian_labels(): void
    {
        $this->assertSame('UNKNOWN_QR', AnomalyType::UNKNOWN_QR->value);
        $this->assertSame('INACTIVE_PHONE', AnomalyType::INACTIVE_PHONE->value);
        $this->assertSame('DOUBLE_SCAN', AnomalyType::DOUBLE_SCAN->value);
        $this->assertSame('STILL_INSIDE', AnomalyType::STILL_INSIDE->value);
        $this->assertSame('OVER_LIMIT', AnomalyType::OVER_LIMIT->value);
        $this->assertSame('MANUAL_FLAG', AnomalyType::MANUAL_FLAG->value);

        $this->assertSame('QR Tidak Dikenal', AnomalyType::UNKNOWN_QR->label());
        $this->assertSame('HP Belum Disetujui / Dicabut', AnomalyType::INACTIVE_PHONE->label());
    }

    public function test_direction_cases_and_indonesian_labels(): void
    {
        $this->assertSame('IN', Direction::IN->value);
        $this->assertSame('OUT', Direction::OUT->value);

        $this->assertSame('Masuk', Direction::IN->label());
        $this->assertSame('Keluar', Direction::OUT->label());
    }

    public function test_inspection_result_cases_and_indonesian_labels(): void
    {
        $this->assertSame('OK', InspectionResult::OK->value);
        $this->assertSame('FLAGGED', InspectionResult::FLAGGED->value);

        $this->assertSame('Sesuai (Lolos)', InspectionResult::OK->label());
    }

    public function test_phone_status_cases_and_indonesian_labels(): void
    {
        $this->assertSame('PENDING', PhoneStatus::PENDING->value);
        $this->assertSame('APPROVED', PhoneStatus::APPROVED->value);
        $this->assertSame('REJECTED', PhoneStatus::REJECTED->value);
        $this->assertSame('REVOKED', PhoneStatus::REVOKED->value);

        $this->assertSame('Aktif', PhoneStatus::APPROVED->label());
    }

    public function test_user_role_matches_spatie_convention(): void
    {
        $this->assertSame('super_admin', UserRole::SUPER_ADMIN->value);
        $this->assertSame('admin_spion', UserRole::ADMIN_SPION->value);
        $this->assertSame('petugas_p2u', UserRole::PETUGAS_P2U->value);
        $this->assertSame('validator', UserRole::VALIDATOR->value);
        $this->assertSame('pimpinan', UserRole::PIMPINAN->value);
        $this->assertSame('pegawai', UserRole::PEGAWAI->value);

        $this->assertSame('Petugas P2U', UserRole::PETUGAS_P2U->label());
        $this->assertSame('Admin', UserRole::ADMIN_SPION->label());
        $this->assertSame('Kasubsi Keamanan', UserRole::VALIDATOR->label());
    }

    public function test_validation_status_cases_and_indonesian_labels(): void
    {
        $this->assertSame('PENDING', ValidationStatus::PENDING->value);
        $this->assertSame('VALIDATED', ValidationStatus::VALIDATED->value);
        $this->assertSame('REJECTED', ValidationStatus::REJECTED->value);

        $this->assertSame('Divalidasi', ValidationStatus::VALIDATED->label());
    }
}
