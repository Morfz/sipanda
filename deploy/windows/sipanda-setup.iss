; ===============================================================================
; SIPANDA — Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
; Skrip Pemasang Windows Offline (Inno Setup 6)
; Menggunakan Pustaka PowerShell Bersama (deploy/windows/lib) Tanpa Duplikasi Logika
; ===============================================================================

#define MyAppName "SIPANDA"
#define MyAppFullName "SIPANDA — Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin"
#define MyAppVersion "1.0.0"
#define MyAppPublisher "Lapas Narkotika Kelas IIA Banjarmasin"
#define MyAppURL "https://lapasbanjarmasin.kemenkumham.go.id"

[Setup]
AppId={{E68A91F2-7A1B-4C2E-8A95-46D98C1234AB}
AppName={#MyAppName}
AppVersion={#MyAppVersion}
AppVerName={#MyAppFullName} v{#MyAppVersion}
AppPublisher={#MyAppPublisher}
AppPublisherURL={#MyAppURL}
AppSupportURL={#MyAppURL}
AppUpdatesURL={#MyAppURL}
DefaultDirName={autopf}\SIPANDA
DefaultGroupName=SIPANDA
DisableProgramGroupPage=yes
LicenseFile=
OutputDir=Output
OutputBaseFilename=SIPANDA-Setup-v{#MyAppVersion}
Compression=lzma2/ultra64
SolidCompression=yes
WizardStyle=modern
ArchitecturesAllowed=x64compatible
ArchitecturesInstallIn64BitMode=x64compatible
PrivilegesRequired=admin
PrivilegesRequiredOverridesAllowed=commandline
SetupIconFile=
UninstallDisplayIcon={app}\public\favicon.ico
CloseApplications=yes
RestartApplications=no

[Languages]
Name: "indonesian"; MessagesFile: "compiler:Default.isl"

[Messages]
indonesian.WelcomeLabel1=Selamat Datang di Pemasang SIPANDA
indonesian.WelcomeLabel2=Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin.%n%nPemasang ini akan menyiapkan aplikasi web lokal SIPANDA, web server Apache 2.4, modul PHP 8.3 ZTS, basis data SQLite (mode WAL), Task Scheduler, dan layanan Windows Service secara otomatis dan offline.
indonesian.ButtonNext=&Lanjut >
indonesian.ButtonBack=< &Kembali
indonesian.ButtonInstall=&Pasang
indonesian.ButtonCancel=&Batal
indonesian.ButtonFinish=&Selesai
indonesian.ExitSetupTitle=Batalkan Pemasangan SIPANDA
indonesian.ExitSetupMessage=Apakah Anda yakin ingin membatalkan pemasangan SIPANDA? Seluruh proses persiapan sistem akan dibatalkan.
indonesian.WizardSelectDir=Pemilihan Lokasi Instalasi
indonesian.SelectDirDesc=Tentukan folder tujuan pemasangan program SIPANDA.
indonesian.SelectDirLabel3=Pemasang akan memasang aplikasi SIPANDA ke dalam folder berikut:
indonesian.SelectDirBrowseLabel=Untuk melanjutkan, klik Lanjut. Jika Anda ingin memilih folder lain, klik Telusuri.
indonesian.ReadyLabel1=Pemasang siap memulai proses instalasi SIPANDA di komputer server Lapas.
indonesian.ReadyLabel2a=Klik Pasang untuk memulai instalasi.
indonesian.FinishedHeadingLabel=Pemasangan SIPANDA Selesai
indonesian.FinishedLabelNoIcons=Aplikasi SIPANDA telah berhasil dipasang di komputer Anda.%nLayanan Windows Service SIPANDA-Web (Apache 2.4) dan Task Scheduler telah diaktifkan secara otomatis.
indonesian.ClickFinish=Klik Selesai untuk menutup panduan pemasangan.

[Files]
; Seluruh berkas aplikasi SIPANDA (termasuk apache dan php)
Source: "bundle\*"; DestDir: "{app}"; Flags: ignoreversion recursesubdirs createallsubdirs
; Pustaka PowerShell bersama (Single Source of Truth)
Source: "lib\*"; DestDir: "{app}\tools\lib"; Flags: ignoreversion recursesubdirs createallsubdirs
Source: "lib\*"; DestDir: "{tmp}\lib"; Flags: ignoreversion recursesubdirs createallsubdirs
; Skrip utilitas mandiri dan klik-ganda
Source: "pasang.bat"; DestDir: "{app}"; Flags: ignoreversion
Source: "pasang.ps1"; DestDir: "{app}"; Flags: ignoreversion
Source: "perbarui.bat"; DestDir: "{app}"; Flags: ignoreversion
Source: "perbarui.ps1"; DestDir: "{app}"; Flags: ignoreversion
Source: "hapus.bat"; DestDir: "{app}"; Flags: ignoreversion
Source: "hapus.ps1"; DestDir: "{app}"; Flags: ignoreversion
Source: "cek.bat"; DestDir: "{app}"; Flags: ignoreversion
Source: "cek.ps1"; DestDir: "{app}"; Flags: ignoreversion
Source: "cek-prasyarat.ps1"; DestDir: "{app}\tools"; Flags: ignoreversion
Source: "cek-prasyarat.bat"; DestDir: "{app}\tools"; Flags: ignoreversion
Source: "perbaiki-sipanda.ps1"; DestDir: "{app}\tools"; Flags: ignoreversion
Source: "perbaiki-sipanda.bat"; DestDir: "{app}\tools"; Flags: ignoreversion
Source: "perbaiki-spion.ps1"; DestDir: "{app}\tools"; Flags: ignoreversion; DestName: "perbaiki-spion.ps1"
Source: "perbaiki-spion.bat"; DestDir: "{app}\tools"; Flags: ignoreversion; DestName: "perbaiki-spion.bat"
Source: "kirim-diagnosa.ps1"; DestDir: "{app}\tools"; Flags: ignoreversion
Source: "kirim-diagnosa.bat"; DestDir: "{app}\tools"; Flags: ignoreversion
Source: "pulihkan-backup.ps1"; DestDir: "{app}\tools"; Flags: ignoreversion
Source: "pulihkan-backup.bat"; DestDir: "{app}\tools"; Flags: ignoreversion
Source: "verifikasi-vm.ps1"; DestDir: "{app}\tools"; Flags: ignoreversion
Source: "verifikasi-vm.bat"; DestDir: "{app}\tools"; Flags: ignoreversion

[Dirs]
Name: "{code:GetDataDir}\database"; Permissions: admins-full system-full
Name: "{code:GetDataDir}\logs"; Permissions: admins-full system-full
Name: "{code:GetDataDir}\backups"; Permissions: admins-full system-full
Name: "{code:GetDataDir}\storage"; Permissions: admins-full system-full
Name: "{code:GetDataDir}\storage\app"; Permissions: admins-full system-full
Name: "{code:GetDataDir}\storage\app\private"; Permissions: admins-full system-full
Name: "{code:GetDataDir}\storage\framework"; Permissions: admins-full system-full
Name: "{code:GetDataDir}\storage\framework\cache"; Permissions: admins-full system-full
Name: "{code:GetDataDir}\storage\framework\sessions"; Permissions: admins-full system-full
Name: "{code:GetDataDir}\storage\framework\views"; Permissions: admins-full system-full

[Icons]
Name: "{autodesktop}\Buka SIPANDA"; Filename: "{code:GetAppUrl}"; IconFilename: "{app}\public\favicon.ico"
Name: "{autodesktop}\Layar Scan"; Filename: "{code:GetAppUrl}/scan"; IconFilename: "{app}\public\favicon.ico"
Name: "{autodesktop}\Perbaiki SIPANDA"; Filename: "{app}\tools\perbaiki-sipanda.bat"; IconFilename: "{sys}\shell32.dll"; IconIndex: 238
Name: "{autodesktop}\Pulihkan SIPANDA dari Cadangan"; Filename: "{app}\tools\pulihkan-backup.bat"; IconFilename: "{sys}\shell32.dll"; IconIndex: 238
Name: "{autodesktop}\Kirim Diagnosa"; Filename: "{app}\tools\kirim-diagnosa.bat"; IconFilename: "{sys}\shell32.dll"; IconIndex: 172
Name: "{autoprograms}\SIPANDA\Buka SIPANDA"; Filename: "{code:GetAppUrl}"
Name: "{autoprograms}\SIPANDA\Layar Scan"; Filename: "{code:GetAppUrl}/scan"
Name: "{autoprograms}\SIPANDA\Perbaiki SIPANDA"; Filename: "{app}\tools\perbaiki-sipanda.bat"
Name: "{autoprograms}\SIPANDA\Pulihkan SIPANDA dari Cadangan"; Filename: "{app}\tools\pulihkan-backup.bat"
Name: "{autoprograms}\SIPANDA\Kirim Diagnosa"; Filename: "{app}\tools\kirim-diagnosa.bat"
Name: "{autoprograms}\SIPANDA\Hapus SIPANDA (Uninstall)"; Filename: "{uninstallexe}"

[Run]
; Buka browser pada akhir instalasi bila dipilih
Filename: "{code:GetAppUrl}"; Flags: shellexec postinstall nowait skipifsilent; Description: "Buka SIPANDA di Peramban Web Sekarang"

[Code]
var
  ConfigPage: TInputQueryWizardPage;
  DataDirPage: TInputDirWizardPage;
  PortPage: TOutputMsgWizardPage;
  UpgradeNoticePage: TOutputMsgWizardPage;
  DetectedPort: Integer;
  DetectedIP: String;
  SelectedDataDir: String;
  IsUpgradeMode: Boolean;

// Dapatkan alamat IP LAN utama
function GetLocalIPAddress(): String;
var
  ResultCode: Integer;
  TempFile: String;
  Lines: TArrayOfString;
  I: Integer;
  Line: String;
begin
  Result := '127.0.0.1';
  TempFile := ExpandConstant('{tmp}\ip_check.txt');
  Exec('cmd.exe', Format('/c powershell -NoProfile -Command "(Get-NetIPAddress -AddressFamily IPv4 | Where-Object { $_.InterfaceAlias -notmatch ''Loopback|vEthernet|Virtual'' -and $_.IPAddress -notlike ''169.254*'' } | Select-Object -First 1).IPAddress" > "%s"', [TempFile]), '', SW_HIDE, ewWaitUntilTerminated, ResultCode);
  if FileExists(TempFile) then
  begin
    if LoadStringsFromFile(TempFile, Lines) then
    begin
      for I := 0 to GetArrayLength(Lines) - 1 do
      begin
        Line := Trim(Lines[I]);
        if (Length(Line) >= 7) and (Pos('.', Line) > 0) then
        begin
          Result := Line;
          Break;
        end;
      end;
    end;
    DeleteFile(TempFile);
  end;
end;

// Deteksi port 80 / 8080 menggunakan netstat
function IsPortInUse(Port: Integer): Boolean;
var
  ResultCode: Integer;
  TempFile: String;
  Lines: TArrayOfString;
begin
  Result := False;
  TempFile := ExpandConstant('{tmp}\port_check.txt');
  Exec('cmd.exe', Format('/c netstat -ano | findstr /R /C:":%d " > "%s"', [Port, TempFile]), '', SW_HIDE, ewWaitUntilTerminated, ResultCode);
  if FileExists(TempFile) then
  begin
    if LoadStringsFromFile(TempFile, Lines) then
      Result := (GetArrayLength(Lines) > 0);
    DeleteFile(TempFile);
  end;
end;

// Deteksi apakah instalasi sebelumnya sudah ada di sistem
function CheckIsUpgrade(): Boolean;
var
  InstalledDir: String;
begin
  Result := False;
  if RegQueryStringValue(HKLM, 'SOFTWARE\Microsoft\Windows\CurrentVersion\Uninstall\{#SetupSetting("AppId")}_is1', 'InstallLocation', InstalledDir) then
  begin
    if (InstalledDir <> '') and DirExists(InstalledDir) then
      Result := True;
  end;

  if not Result then
  begin
    if FileExists(ExpandConstant('{autopf}\SIPANDA\datadir.txt')) or FileExists(ExpandConstant('{autopf}\SPION\datadir.txt')) or
       FileExists('C:\SIPANDA-Data\database\database.sqlite') or FileExists('C:\SPION-Data\database\database.sqlite') then
      Result := True;
  end;
end;

procedure CheckPrerequisitesCli();
var
  ResultCode: Integer;
  ScriptPath: String;
begin
  ScriptPath := ExpandConstant('{src}\cek.ps1');
  if not FileExists(ScriptPath) then
    ScriptPath := ExpandConstant('{src}\cek-prasyarat.ps1');
  if not FileExists(ScriptPath) then
    ScriptPath := ExpandConstant('{app}\tools\cek-prasyarat.ps1');

  if FileExists(ScriptPath) then
  begin
    Exec('powershell.exe', Format('-NoProfile -ExecutionPolicy Bypass -File "%s"', [ScriptPath]), '', SW_SHOW, ewWaitUntilTerminated, ResultCode);
  end
  else
  begin
    MsgBox('Skrip pemeriksa prasyarat tidak ditemukan.', mbError, MB_OK);
  end;
end;

procedure InitializeWizard();
var
  PortStatusText: String;
  PortSuffix: String;
  ExistingDataDirFile: String;
  ExistingPortFile: String;
  ExistingPortStr: String;
  ExistingDataDirStr: String;
begin
  DetectedIP := GetLocalIPAddress();
  SelectedDataDir := 'C:\SIPANDA-Data';
  IsUpgradeMode := CheckIsUpgrade();

  if IsUpgradeMode then
  begin
    ExistingDataDirFile := ExpandConstant('{autopf}\SIPANDA\datadir.txt');
    if not FileExists(ExistingDataDirFile) then
      ExistingDataDirFile := ExpandConstant('{autopf}\SPION\datadir.txt');

    if FileExists(ExistingDataDirFile) then
    begin
      if LoadStringFromFile(ExistingDataDirFile, ExistingDataDirStr) then
      begin
        ExistingDataDirStr := Trim(ExistingDataDirStr);
        if ExistingDataDirStr <> '' then
          SelectedDataDir := ExistingDataDirStr;
      end;
    end
    else if DirExists('C:\SPION-Data') and not DirExists('C:\SIPANDA-Data') then
    begin
      SelectedDataDir := 'C:\SPION-Data';
    end;

    ExistingPortFile := ExpandConstant('{autopf}\SIPANDA\port.txt');
    if not FileExists(ExistingPortFile) then
      ExistingPortFile := ExpandConstant('{autopf}\SPION\port.txt');

    if FileExists(ExistingPortFile) then
    begin
      if LoadStringFromFile(ExistingPortFile, ExistingPortStr) then
      begin
        ExistingPortStr := Trim(ExistingPortStr);
        if StrToIntDef(ExistingPortStr, 0) > 0 then
          DetectedPort := StrToInt(ExistingPortStr);
      end;
    end;
  end;

  if DetectedPort = 0 then
  begin
    if not IsPortInUse(80) then
    begin
      DetectedPort := 80;
      PortStatusText := 'Port 80 TERSEDIA dan siap digunakan sebagai port utama HTTP LAN Lapas.';
      PortSuffix := '';
    end
    else
    begin
      DetectedPort := 8080;
      PortStatusText := 'PERHATIAN: Port 80 sedang digunakan oleh aplikasi lain.' + #13#10 +
                        'SIPANDA secara otomatis dialihkan menggunakan Port 8080 agar tidak bentrok.';
      PortSuffix := ':8080';
    end;
  end
  else
  begin
    PortStatusText := Format('Menggunakan konfigurasi port aktif dari instalasi sebelumnya: Port %d.', [DetectedPort]);
    if DetectedPort = 80 then
      PortSuffix := ''
    else
      PortSuffix := Format(':%d', [DetectedPort]);
  end;

  PortPage := CreateOutputMsgPage(wpSelectDir,
    'Deteksi Port Jaringan & IP LAN',
    'Hasil pemindaian port server lokal untuk layanan SIPANDA',
    Format('Alamat IP Server LAN : %s' + #13#10 +
           'Port Web Terpilih     : %d' + #13#10#13#10 +
           '%s' + #13#10#13#10 +
           'Alamat akses aplikasi dari PC Pos Jaga P2U nantinya adalah:' + #13#10 +
           'http://%s%s', [DetectedIP, DetectedPort, PortStatusText, DetectedIP, PortSuffix]
    ));

  UpgradeNoticePage := CreateOutputMsgPage(PortPage.ID,
    'Pemberitahuan Mode Pembaruan Sistem (In-Place Upgrade)',
    'Sistem mendeteksi instalasi SIPANDA/SPION versi sebelumnya di komputer ini',
    'INFORMASI PEMBARUAN VERSI:' + #13#10#13#10 +
    '- Pemasang akan memperbarui berkas program, biner web server Apache, dan skrip sistem.' + #13#10 +
    '- Basis data SQLite dan data operasional pengawasan dipertahankan 100% aman.' + #13#10 +
    '- Sebelum pembaruan dieksekusi, sistem otomatis membuat cadangan pra-pembaruan (pre-upgrade backup).' + #13#10 +
    '- Migrasi skema basis data dijalankan otomatis dengan mekanisme rollback bila terjadi kegagalan.' + #13#10 +
    '- Akun dan kata sandi administrator lama tetap aktif tanpa perlu diatur ulang.'
  );

  ConfigPage := CreateInputQueryPage(UpgradeNoticePage.ID,
    'Pengaturan Akun & Instansi Lapas',
    'Lengkapi parameter identitas server dan kata sandi awal administrator SIPANDA',
    'Informasi ini digunakan untuk menginisialisasi sistem pengawasan handphone.');

  ConfigPage.Add('Nama Satuan Kerja / Lapas:', False);
  ConfigPage.Values[0] := 'Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin';

  ConfigPage.Add('Kata Sandi Super Administrator (admin@sipanda.local):', True);
  ConfigPage.Values[1] := '';

  DataDirPage := CreateInputDirPage(ConfigPage.ID,
    'Lokasi Penyimpanan Data & Basis Data SQLite',
    'Tentukan lokasi folder penyimpanan basis data, log, dan cadangan (backup)',
    'Data operasional disimpan terpisah dari folder aplikasi agar aman saat pembaruan versi SIPANDA.',
    False, '');

  DataDirPage.Add('Folder Data Utama:');
  DataDirPage.Values[0] := SelectedDataDir;

  DataDirPage.Add('Folder Cadangan Kedua (Opsional / Drive Eksternal):');
  DataDirPage.Values[1] := 'D:\SIPANDA-Backup';
end;

function ShouldSkipPage(PageID: Integer): Boolean;
begin
  Result := False;
  if IsUpgradeMode then
  begin
    if PageID = ConfigPage.ID then
      Result := True;
  end
  else
  begin
    if PageID = UpgradeNoticePage.ID then
      Result := True;
  end;
end;

function NextButtonClick(CurPageID: Integer): Boolean;
var
  Pass: String;
begin
  Result := True;

  if (not IsUpgradeMode) and (CurPageID = ConfigPage.ID) then
  begin
    Pass := Trim(ConfigPage.Values[1]);
    if Length(Pass) < 10 then
    begin
      MsgBox('Kata sandi administrator wajib terdiri dari minimal 10 karakter untuk keamanan sistem Lapas.', mbError, MB_OK);
      Result := False;
      Exit;
    end;
  end;

  if CurPageID = DataDirPage.ID then
  begin
    SelectedDataDir := Trim(DataDirPage.Values[0]);
    if SelectedDataDir = '' then
      SelectedDataDir := 'C:\SIPANDA-Data';
  end;
end;

function GetDataDir(Param: String): String;
begin
  Result := SelectedDataDir;
end;

function GetAppUrl(Param: String): String;
begin
  if DetectedPort = 80 then
    Result := 'http://localhost'
  else
    Result := Format('http://localhost:%d', [DetectedPort]);
end;

// Penanganan Langkah Instalasi: Delegasi Penuh ke PowerShell Library (lib)
procedure CurStepChanged(CurStep: TSetupStep);
var
  ResultCode: Integer;
  AppDir, ScriptPath, HelperParams, InitPassFile: String;
  UpgradeFlag: Integer;
begin
  AppDir := ExpandConstant('{app}');
  UpgradeFlag := 0;
  if IsUpgradeMode then UpgradeFlag := 1;

  // ---------------------------------------------------------------------------
  // TAHAP 1: ssInstall (Sebelum Berkas Disalin)
  // Menjalankan PreInstall via PowerShell Setup-Helper di folder {tmp}\lib
  // ---------------------------------------------------------------------------
  if CurStep = ssInstall then
  begin
    ScriptPath := ExpandConstant('{tmp}\lib\Setup-Helper.ps1');
    if FileExists(ScriptPath) then
    begin
      HelperParams := Format('-NoProfile -ExecutionPolicy Bypass -File "%s" -Action PreInstall -AppDir "%s" -DataDir "%s" -IsUpgrade %d',
        [ScriptPath, AppDir, SelectedDataDir, UpgradeFlag]);
      Exec('powershell.exe', HelperParams, '', SW_HIDE, ewWaitUntilTerminated, ResultCode);
    end;
  end;

  // ---------------------------------------------------------------------------
  // TAHAP 2: ssPostInstall (Setelah Berkas Disalin)
  // Menjalankan PostInstall via PowerShell Setup-Helper di {app}\tools\lib
  // ---------------------------------------------------------------------------
  if CurStep = ssPostInstall then
  begin
    InitPassFile := '';
    if not IsUpgradeMode then
    begin
      InitPassFile := ExpandConstant('{tmp}\sipanda_init_pass.tmp');
      SaveStringToFile(InitPassFile, ConfigPage.Values[1], False);
      Exec('icacls.exe', Format('"%s" /inheritance:r /grant:r "*S-1-5-32-544:(F)" "*S-1-5-18:(F)"', [InitPassFile]), '', SW_HIDE, ewWaitUntilTerminated, ResultCode);
    end;

    ScriptPath := AppDir + '\tools\lib\Setup-Helper.ps1';
    if not FileExists(ScriptPath) then
      ScriptPath := ExpandConstant('{tmp}\lib\Setup-Helper.ps1');

    HelperParams := Format('-NoProfile -ExecutionPolicy Bypass -File "%s" -Action PostInstall -AppDir "%s" -DataDir "%s" -Port %d -InstitutionName "%s" -PasswordFile "%s" -IsUpgrade %d',
      [ScriptPath, AppDir, SelectedDataDir, DetectedPort, ConfigPage.Values[0], InitPassFile, UpgradeFlag]);

    Exec('powershell.exe', HelperParams, '', SW_HIDE, ewWaitUntilTerminated, ResultCode);

    if (InitPassFile <> '') and FileExists(InitPassFile) then
      DeleteFile(InitPassFile);

    if ResultCode <> 0 then
    begin
      MsgBox(Format('PERINGATAN PEMASANGAN SISTEM:' + #13#10#13#10 +
                    'Konfigurasi sistem melalui skrip PowerShell mengalami kendala (Kode: %d).' + #13#10 +
                    'Periksa catatan log lengkap di: %s\logs\install.log', [ResultCode, SelectedDataDir]),
             mbError, MB_OK);
    end;
  end;
end;

// Prosedur Pencopotan Program (Uninstall) yang Aman bagi Data Operasional (Data-Safe)
procedure CurUninstallStepChanged(CurUninstallStep: TUninstallStep);
var
  DataDir, AppDir, ScriptPath, HelperParams: String;
  KeepData: Integer;
  ConfirmDelete: Integer;
  KeepDataFlag, ResultCode: Integer;
begin
  if CurUninstallStep = usUninstall then
  begin
    AppDir := ExpandConstant('{app}');
    DataDir := 'C:\SIPANDA-Data';
    if FileExists(ExpandConstant('{app}\datadir.txt')) then
      LoadStringFromFile(ExpandConstant('{app}\datadir.txt'), DataDir);
    DataDir := Trim(DataDir);
    if DataDir = '' then DataDir := 'C:\SIPANDA-Data';

    KeepData := MsgBox(
      Format('PEMBERITAHUAN PENYIMPANAN DATA PENGGUNA:' + #13#10#13#10 +
             'Apakah Anda ingin TETAP MEMPERTAHANKAN seluruh basis data, log pengawasan, dan berkas cadangan SIPANDA di "%s"?' + #13#10#13#10 +
             'Klik [YA] untuk mempertahankan data operasional (Disarankan agar riwayat pengawasan tidak hilang jika SIPANDA dipasang kembali).' + #13#10#13#10 +
             'Klik [TIDAK] hanya jika Anda berniat menghapus seluruh data secara permanen.', [DataDir]),
      mbConfirmation, MB_YESNO);

    KeepDataFlag := 1;
    if KeepData = IDNO then
    begin
      ConfirmDelete := MsgBox(
        Format('PERINGATAN KERUSAKAN DATA TIDAK BISA DIKEMBALIKAN:' + #13#10#13#10 +
               'Seluruh riwayat scan, identitas handphone, data pelanggaran, dan berkas cadangan di "%s" akan DIHAPUS PERMANEN.' + #13#10#13#10 +
               'Apakah Anda benar-benar yakin ingin menghapus data tersebut?', [DataDir]),
        mbError, MB_YESNO);
      if ConfirmDelete = IDYES then
        KeepDataFlag := 0;
    end;

    ScriptPath := AppDir + '\tools\lib\Setup-Helper.ps1';
    if not FileExists(ScriptPath) then
      ScriptPath := AppDir + '\lib\Setup-Helper.ps1';

    if FileExists(ScriptPath) then
    begin
      HelperParams := Format('-NoProfile -ExecutionPolicy Bypass -File "%s" -Action Uninstall -AppDir "%s" -DataDir "%s" -KeepData %d',
        [ScriptPath, AppDir, DataDir, KeepDataFlag]);
      Exec('powershell.exe', HelperParams, '', SW_HIDE, ewWaitUntilTerminated, ResultCode);
    end;
  end;
end;

function InitializeSetup(): Boolean;
var
  Version: TWindowsVersion;
begin
  Result := True;
  GetWindowsVersionEx(Version);

  if (Version.Major < 10) or ((Version.Major = 10) and (Version.Build < 17763)) then
  begin
    MsgBox('PERINGATAN SISTEM OPERASI:' + #13#10 +
           'SIPANDA direkomendasikan berjalan pada Windows 10/11 64-bit (Build 17763 ke atas) atau Windows Server 2019 ke atas.' + #13#10#13#10 +
           'Versi Windows Anda terdeteksi: ' + IntToStr(Version.Major) + '.' + IntToStr(Version.Minor) + ' Build ' + IntToStr(Version.Build) + '.' + #13#10 +
           'Instalasi akan tetap dilanjutkan. Pastikan runtime Microsoft Visual C++ 2015-2022 Redistributable (x64) telah terpasang.', mbInformation, MB_OK);
  end;

  if Pos('/cek', Lowercase(GetCmdTail)) > 0 then
  begin
    CheckPrerequisitesCli();
    Result := False;
  end;
end;
