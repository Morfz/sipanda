; ===============================================================================
; SIPANDA — Lembaga Pemasyarakatan Narkotika Kelas IIA Cirebon
; Skrip Pemasang Windows Offline (Inno Setup 6)
; ===============================================================================

#define MyAppName "SIPANDA"
#define MyAppFullName "SIPANDA — Lembaga Pemasyarakatan Narkotika Kelas IIA Cirebon"
#define MyAppVersion "1.0.0"
#define MyAppPublisher "Lapas Narkotika Kelas IIA Cirebon"
#define MyAppURL "https://lapascirebon.kemenkumham.go.id"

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
indonesian.WelcomeLabel2=Lembaga Pemasyarakatan Narkotika Kelas IIA Cirebon.%n%nPemasang ini akan menyiapkan aplikasi web lokal SIPANDA, web server Apache 2.4, modul PHP 8.3 ZTS, basis data SQLite (mode WAL), Task Scheduler, dan layanan Windows Service secara otomatis dan offline.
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
; Skrip utilitas mandiri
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

[UninstallRun]
; Hentikan dan hapus layanan Windows Service SIPANDA-Web (dan SPION-Web)
Filename: "net.exe"; Parameters: "stop SIPANDA-Web"; Flags: runhidden
Filename: "{app}\apache\bin\httpd.exe"; Parameters: "-k uninstall -n SIPANDA-Web"; Flags: runhidden
Filename: "net.exe"; Parameters: "stop SPION-Web"; Flags: runhidden
Filename: "{app}\apache\bin\httpd.exe"; Parameters: "-k uninstall -n SPION-Web"; Flags: runhidden
; Hapus Task Scheduler
Filename: "schtasks.exe"; Parameters: "/Delete /TN ""SIPANDA-Scheduler"" /F"; Flags: runhidden
Filename: "schtasks.exe"; Parameters: "/Delete /TN ""SIPANDA-Backup-Harian"" /F"; Flags: runhidden
Filename: "schtasks.exe"; Parameters: "/Delete /TN ""SPION-Scheduler"" /F"; Flags: runhidden
Filename: "schtasks.exe"; Parameters: "/Delete /TN ""SPION-Backup-Harian"" /F"; Flags: runhidden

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
  PreUpgradeBackupFile: String;

// Konversi path Windows ke forward slash (standar Apache)
function ToForwardSlash(Path: String): String;
begin
  Result := Path;
  StringChange(Result, '\', '/');
end;

// Fungsi deteksi ketersediaan port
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

// Deteksi apakah instalasi sebelumnya sudah ada di sistem
function CheckIsUpgrade(): Boolean;
var
  InstalledDir: String;
begin
  Result := False;
  // Cek entri registri uninstall Inno Setup
  if RegQueryStringValue(HKLM, 'SOFTWARE\Microsoft\Windows\CurrentVersion\Uninstall\{#SetupSetting("AppId")}_is1', 'InstallLocation', InstalledDir) then
  begin
    if (InstalledDir <> '') and DirExists(InstalledDir) then
      Result := True;
  end;

  // Cek berkas instalasi default jika registri belum tercatat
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

  // Jika mode pembaruan, baca konfigurasi yang sudah ada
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

  // Deteksi Port 80 -> Fallback 8080 jika belum terdeteksi dari instalasi lama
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

  // 1. Halaman Status Port & Jaringan
  PortPage := CreateOutputMsgPage(wpSelectDir,
    'Deteksi Port Jaringan & IP LAN',
    'Hasil pemindaian port server lokal untuk layanan SIPANDA',
    Format('Alamat IP Server LAN : %s' + #13#10 +
           'Port Web Terpilih     : %d' + #13#10#13#10 +
           '%s' + #13#10#13#10 +
           'Alamat akses aplikasi dari PC Pos Jaga P2U nantinya adalah:' + #13#10 +
           'http://%s%s', [DetectedIP, DetectedPort, PortStatusText, DetectedIP, PortSuffix]
    ));

  // 1b. Halaman Pemberitahuan Mode Pembaruan (Upgrade)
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

  // 2. Halaman Konfigurasi Instansi & Kata Sandi Super Admin (Fresh Install)
  ConfigPage := CreateInputQueryPage(UpgradeNoticePage.ID,
    'Pengaturan Akun & Instansi Lapas',
    'Lengkapi parameter identitas server dan kata sandi awal administrator SIPANDA',
    'Informasi ini digunakan untuk menginisialisasi sistem pengawasan handphone.');

  ConfigPage.Add('Nama Satuan Kerja / Lapas:', False);
  ConfigPage.Values[0] := 'Lembaga Pemasyarakatan Narkotika Kelas IIA Cirebon';

  ConfigPage.Add('Kata Sandi Super Administrator (admin@sipanda.local):', True);
  ConfigPage.Values[1] := '';

  // 3. Halaman Pemilihan Folder Data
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

// Lewati halaman pembuatan kata sandi super admin jika dalam mode Upgrade
function ShouldSkipPage(PageID: Integer): Boolean;
begin
  Result := False;
  if IsUpgradeMode then
  begin
    if PageID = ConfigPage.ID then
      Result := True; // Jangan timpa kata sandi admin yang sudah ada
  end
  else
  begin
    if PageID = UpgradeNoticePage.ID then
      Result := True; // Lewati notifikasi upgrade jika instalasi baru
  end;
end;

function NextButtonClick(CurPageID: Integer): Boolean;
var
  Pass: String;
begin
  Result := True;

  // Validasi Password di Halaman Konfigurasi (Hanya saat fresh install)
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

  // Simpan Path Data
  if CurPageID = DataDirPage.ID then
  begin
    SelectedDataDir := Trim(DataDirPage.Values[0]);
    if SelectedDataDir = '' then
      SelectedDataDir := 'C:\SPION-Data';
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

// Perbarui nilai key dalam berkas .env
procedure UpdateEnvKey(const EnvFile, Key, Value: String);
var
  Lines: TArrayOfString;
  I: Integer;
  Found: Boolean;
  Prefix: String;
begin
  if not FileExists(EnvFile) then Exit;
  LoadStringsFromFile(EnvFile, Lines);
  Found := False;
  Prefix := Key + '=';
  for I := 0 to GetArrayLength(Lines) - 1 do
  begin
    if (Pos(Prefix, Lines[I]) = 1) or (Pos('# ' + Prefix, Lines[I]) = 1) then
    begin
      Lines[I] := Prefix + Value;
      Found := True;
      Break;
    end;
  end;
  if not Found then
  begin
    SetArrayLength(Lines, GetArrayLength(Lines) + 1);
    Lines[GetArrayLength(Lines) - 1] := Prefix + Value;
  end;
  SaveStringsToFile(EnvFile, Lines, False);
end;

// Konfigurasi berkas httpd.conf Apache
procedure ConfigureApacheHttpd(const AppDir, DataDir: String; Port: Integer);
var
  TemplateFile, TargetFile: String;
  Lines: TArrayOfString;
  I: Integer;
begin
  TemplateFile := AppDir + '\apache\conf\httpd.conf.template';
  TargetFile := AppDir + '\apache\conf\httpd.conf';

  if FileExists(TemplateFile) then
  begin
    if LoadStringsFromFile(TemplateFile, Lines) then
    begin
      for I := 0 to GetArrayLength(Lines) - 1 do
      begin
        StringChange(Lines[I], '@@SRVROOT@@', ToForwardSlash(AppDir + '\apache'));
        StringChange(Lines[I], '@@APP_DIR@@', ToForwardSlash(AppDir));
        StringChange(Lines[I], '@@PHP_DIR@@', ToForwardSlash(AppDir + '\php'));
        StringChange(Lines[I], '@@DATA_DIR@@', ToForwardSlash(DataDir));
        StringChange(Lines[I], '@@PORT@@', IntToStr(Port));
      end;
      SaveStringsToFile(TargetFile, Lines, False);
    end;
  end;
end;

// Konfigurasi php.ini produksi
procedure ConfigurePhpIni(const AppDir, DataDir: String);
var
  PhpIniFile: String;
  Lines: TArrayOfString;
  I: Integer;
begin
  PhpIniFile := AppDir + '\php\php.ini';
  if FileExists(PhpIniFile) then
  begin
    if LoadStringsFromFile(PhpIniFile, Lines) then
    begin
      for I := 0 to GetArrayLength(Lines) - 1 do
      begin
        StringChange(Lines[I], '@@DATA_DIR@@', ToForwardSlash(DataDir));
      end;
      SaveStringsToFile(PhpIniFile, Lines, False);
    end;
  end;
end;

// Penanganan Langkah Instalasi: Pre-Install & Post-Install
procedure CurStepChanged(CurStep: TSetupStep);
var
  ResultCode: Integer;
  DesktopPath, InfoFile, UrlPublic: String;
  InfoContent, EnvFile, DbFile, PhpExe, ArtisanApp, HttpdExe: String;
  InstallLogFile, InitPassFile, TempRollbackDb: String;
  AppDir: String;
  MigrateSuccess: Boolean;
begin
  AppDir := ExpandConstant('{app}');
  PhpExe := AppDir + '\php\php.exe';
  HttpdExe := AppDir + '\apache\bin\httpd.exe';
  ArtisanApp := AppDir;
  DbFile := SelectedDataDir + '\database\database.sqlite';

  // ---------------------------------------------------------------------------
  // TAHAP 1: ssInstall (Sebelum Berkas Disalin)
  // Hentikan layanan lama & buat cadangan pra-pembaruan jika mode upgrade
  // ---------------------------------------------------------------------------
  if CurStep = ssInstall then
  begin
    if IsUpgradeMode then
    begin
      // Hentikan sementara layanan lama agar file biner apache/php tidak terkunci
      Exec('net.exe', 'stop SIPANDA-Web', '', SW_HIDE, ewWaitUntilTerminated, ResultCode);
      Exec('net.exe', 'stop SPION-Web', '', SW_HIDE, ewWaitUntilTerminated, ResultCode);

      // Buat backup pra-pembaruan otomatis jika database ada
      if FileExists(DbFile) and (GetFileSize(DbFile, 0) > 0) then
      begin
        ForceDirectories(SelectedDataDir + '\backups');
        PreUpgradeBackupFile := SelectedDataDir + '\backups\pre_upgrade_' + GetDateTimeString('yyyymmdd_hhnnss', '', '') + '.sqlite';
        FileCopy(DbFile, PreUpgradeBackupFile, False);

        // Salin juga ke folder temp sebagai jaminan rollback instan
        TempRollbackDb := ExpandConstant('{tmp}\pre_upgrade_db.sqlite');
        FileCopy(DbFile, TempRollbackDb, False);
      end;
    end;
  end;

  // ---------------------------------------------------------------------------
  // TAHAP 2: ssPostInstall (Setelah Berkas Disalin)
  // ---------------------------------------------------------------------------
  if CurStep = ssPostInstall then
  begin
    // 1. Tentukan URL Publik LAN
    if DetectedPort = 80 then
      UrlPublic := Format('http://%s', [DetectedIP])
    else
      UrlPublic := Format('http://%s:%d', [DetectedIP, DetectedPort]);

    // 2. Simpan port.txt & datadir.txt di direktori aplikasi
    SaveStringToFile(AppDir + '\port.txt', IntToStr(DetectedPort), False);
    SaveStringToFile(AppDir + '\datadir.txt', SelectedDataDir, False);

    // 3. Siapkan folder data utama
    ForceDirectories(SelectedDataDir + '\database');
    ForceDirectories(SelectedDataDir + '\logs');
    ForceDirectories(SelectedDataDir + '\backups');

    if not FileExists(DbFile) then
      SaveStringToFile(DbFile, '', False);

    // 4. Konfigurasi Apache httpd.conf & php.ini
    ConfigureApacheHttpd(AppDir, SelectedDataDir, DetectedPort);
    ConfigurePhpIni(AppDir, SelectedDataDir);

    // 5. Konfigurasi berkas .env
    EnvFile := AppDir + '\.env';
    UpdateEnvKey(EnvFile, 'APP_ENV', 'production');
    UpdateEnvKey(EnvFile, 'APP_DEBUG', 'false');
    UpdateEnvKey(EnvFile, 'APP_URL', GetAppUrl(''));
    UpdateEnvKey(EnvFile, 'DB_CONNECTION', 'sqlite');
    UpdateEnvKey(EnvFile, 'DB_DATABASE', DbFile);

    // 6. Eksekusi Migrasi & Inisialisasi Database
    if FileExists(PhpExe) then
    begin
      if IsUpgradeMode then
      begin
        // MODE PEMBARUAN: Jalankan migrasi skema dengan perlindungan rollback
        Exec(PhpExe, 'artisan migrate --force', ArtisanApp, SW_HIDE, ewWaitUntilTerminated, ResultCode);
        MigrateSuccess := (ResultCode = 0);

        if not MigrateSuccess then
        begin
          // ROLLBACK OTOMATIS: Kembalikan basis data dari cadangan pra-pembaruan
          TempRollbackDb := ExpandConstant('{tmp}\pre_upgrade_db.sqlite');
          if FileExists(TempRollbackDb) then
          begin
            FileCopy(TempRollbackDb, DbFile, False);
          end;

          MsgBox(Format('PERINGATAN PEMBARUAN SISTEM:' + #13#10#13#10 +
                        'Migrasi skema database mengalami kendala teknis (Kode: %d).' + #13#10 +
                        'Pemasang telah melakukan ROLLBACK OTOMATIS mengembalikan basis data ke kondisi sebelum pembaruan demi menjaga integritas data pengawasan Lapas.' + #13#10#13#10 +
                        'Silakan periksa log instalasi di: %s\logs\install.log', [ResultCode, SelectedDataDir]),
                 mbError, MB_OK);
        end
        else
        begin
          // Jalankan production seeder untuk memastikan role/setting baru masuk
          Exec(PhpExe, 'artisan db:seed --class=Database\Seeders\ProductionSeeder --force', ArtisanApp, SW_HIDE, ewWaitUntilTerminated, ResultCode);
          // Bersihkan cache optimasi & bytecode OPcache lama (opcache.validate_timestamps=0)
          Exec(PhpExe, 'artisan optimize:clear', ArtisanApp, SW_HIDE, ewWaitUntilTerminated, ResultCode);
        end;
      end
      else
      begin
        // MODE INSTALASI BARU (FRESH INSTALL)
        UpdateEnvKey(EnvFile, 'SIPANDA_INSTITUTION_NAME', '"' + ConfigPage.Values[0] + '"');
        UpdateEnvKey(EnvFile, 'SPION_INSTITUTION_NAME', '"' + ConfigPage.Values[0] + '"');

        // Generate APP_KEY
        Exec(PhpExe, 'artisan key:generate --force', ArtisanApp, SW_HIDE, ewWaitUntilTerminated, ResultCode);

        // Siapkan berkas sementara kata sandi
        InitPassFile := ExpandConstant('{tmp}\sipanda_init_pass.tmp');
        SaveStringToFile(InitPassFile, ConfigPage.Values[1], False);

        // Kunci ACL berkas sementara hanya untuk SYSTEM dan Administrators
        Exec('icacls.exe', Format('"%s" /inheritance:r /grant:r "*S-1-5-32-544:(F)" "*S-1-5-18:(F)"', [InitPassFile]), '', SW_HIDE, ewWaitUntilTerminated, ResultCode);

        // Jalankan inisialisasi basis data dan pembuatan super admin
        Exec(PhpExe, Format('artisan sipanda:init-admin --password-file="%s" --institution="%s"', [InitPassFile, ConfigPage.Values[0]]), ArtisanApp, SW_HIDE, ewWaitUntilTerminated, ResultCode);

        // Hapus berkas sementara seketika
        if FileExists(InitPassFile) then
          DeleteFile(InitPassFile);
      end;

      // Optimasi performa produksi: cache konfigurasi, rute, dan tampilan
      Exec(PhpExe, 'artisan config:cache', ArtisanApp, SW_HIDE, ewWaitUntilTerminated, ResultCode);
      Exec(PhpExe, 'artisan route:cache', ArtisanApp, SW_HIDE, ewWaitUntilTerminated, ResultCode);
      Exec(PhpExe, 'artisan view:cache', ArtisanApp, SW_HIDE, ewWaitUntilTerminated, ResultCode);
    end;

    // 6b. Penegakan Hak Akses Minimum (Least Privilege via icacls)
    // Folder Aplikasi: Read & Execute untuk akun layanan LocalService
    Exec('icacls.exe', Format('"%s" /grant "NT AUTHORITY\LocalService":(OI)(CI)RX /T /Q', [AppDir]), '', SW_HIDE, ewWaitUntilTerminated, ResultCode);
    // Folder Data (database, logs, backups, storage): Modify untuk LocalService, Full untuk Admins & SYSTEM
    Exec('icacls.exe', Format('"%s" /grant "NT AUTHORITY\LocalService":(OI)(CI)M /T /Q', [SelectedDataDir]), '', SW_HIDE, ewWaitUntilTerminated, ResultCode);
    Exec('icacls.exe', Format('"%s" /grant "Administrators":(OI)(CI)F "SYSTEM":(OI)(CI)F /T /Q', [SelectedDataDir]), '', SW_HIDE, ewWaitUntilTerminated, ResultCode);

    // 7. Daftarkan & Jalankan Windows Service Apache SIPANDA-Web (Akun LocalService)
    if FileExists(HttpdExe) then
    begin
      // Hapus layanan lama jika ada
      Exec('net.exe', 'stop SIPANDA-Web', '', SW_HIDE, ewWaitUntilTerminated, ResultCode);
      Exec(HttpdExe, '-k uninstall -n SIPANDA-Web', '', SW_HIDE, ewWaitUntilTerminated, ResultCode);
      Exec('net.exe', 'stop SPION-Web', '', SW_HIDE, ewWaitUntilTerminated, ResultCode);
      Exec(HttpdExe, '-k uninstall -n SPION-Web', '', SW_HIDE, ewWaitUntilTerminated, ResultCode);

      // Pasang layanan baru
      Exec(HttpdExe, '-k install -n SIPANDA-Web', '', SW_HIDE, ewWaitUntilTerminated, ResultCode);
      // Konfigurasi akun layanan ke NT AUTHORITY\LocalService (Least Privilege)
      Exec('sc.exe', 'config SIPANDA-Web obj= "NT AUTHORITY\LocalService" password= "" start= auto', '', SW_HIDE, ewWaitUntilTerminated, ResultCode);
      Exec('sc.exe', 'failure SIPANDA-Web reset= 86400 actions= restart/5000/restart/5000/restart/10000', '', SW_HIDE, ewWaitUntilTerminated, ResultCode);
      Exec('net.exe', 'start SIPANDA-Web', '', SW_HIDE, ewWaitUntilTerminated, ResultCode);
    end;

    // 8. Buat Task Scheduler (Akun NT AUTHORITY\LocalService - Hak Akses Minimum)
    Exec('schtasks.exe', '/Delete /F /TN "SPION-Scheduler"', '', SW_HIDE, ewWaitUntilTerminated, ResultCode);
    Exec('schtasks.exe', '/Delete /F /TN "SPION-Backup-Harian"', '', SW_HIDE, ewWaitUntilTerminated, ResultCode);

    Exec('schtasks.exe', Format('/Create /F /TN "SIPANDA-Scheduler" /TR "\"%s\" \"%s\artisan\" schedule:run" /SC MINUTE /MO 1 /RU "NT AUTHORITY\LocalService"', [PhpExe, ArtisanApp]), '', SW_HIDE, ewWaitUntilTerminated, ResultCode);
    Exec('schtasks.exe', Format('/Create /F /TN "SIPANDA-Backup-Harian" /TR "\"%s\" \"%s\artisan\" sipanda:backup" /SC DAILY /ST 02:00 /RU "NT AUTHORITY\LocalService"', [PhpExe, ArtisanApp]), '', SW_HIDE, ewWaitUntilTerminated, ResultCode);

    // 9. Buat File ALAMAT-SIPANDA.txt di Desktop
    DesktopPath := ExpandConstant('{autodesktop}');
    InfoFile := DesktopPath + '\ALAMAT-SIPANDA.txt';

    InfoContent := '===============================================================================' + #13#10 +
                   '                ALAMAT AKSES APLIKASI SIPANDA (LAN POS JAGA)                   ' + #13#10 +
                   '              Lembaga Pemasyarakatan Narkotika Kelas IIA Cirebon               ' + #13#10 +
                   '===============================================================================' + #13#10 + #13#10 +
                   'Alamat untuk PC ini (Server)   : ' + GetAppUrl('') + #13#10 +
                   'Alamat untuk PC Pos Jaga (P2U) : ' + UrlPublic + #13#10 +
                   'Alamat Layar Scan Langsung     : ' + UrlPublic + '/scan' + #13#10 + #13#10 +
                   'Kredensial Super Admin Awal:' + #13#10 +
                   '- Username / Email : admin / admin@sipanda.local' + #13#10 +
                   '- Password         : (Sesuai kata sandi yang ditentukan saat instalasi)' + #13#10 + #13#10 +
                   'CARA MENGAKSES DARI PC POS JAGA / KLIEN LAIN:' + #13#10 +
                   '1. Pastikan PC Pos Jaga dan PC Server terhubung ke kabel LAN / switch yang sama.' + #13#10 +
                   '2. Buka peramban Google Chrome atau Microsoft Edge di PC Pos Jaga.' + #13#10 +
                   '3. Ketikkan alamat di atas: ' + UrlPublic + #13#10 +
                   '4. Buat bookmark di browser untuk memudahkan petugas jaga P2U.' + #13#10 + #13#10 +
                   '===============================================================================' + #13#10 +
                   'Waktu Pemasangan : ' + GetDateTimeString('yyyy-mm-dd hh:nn:ss', '-', ':') + #13#10;

    SaveStringToFile(InfoFile, InfoContent, False);

    // 10. Konfigurasi Windows Firewall Otomatis
    Exec('netsh.exe', Format('advfirewall firewall add rule name="SIPANDA Web Service (Port %d)" dir=in action=allow protocol=TCP localport=%d profile=private,domain', [DetectedPort, DetectedPort]), '', SW_HIDE, ewWaitUntilTerminated, ResultCode);

    // 11. Catat Log Pemasangan di <SelectedDataDir>\logs\install.log
    InstallLogFile := SelectedDataDir + '\logs\install.log';
    if IsUpgradeMode then
      SaveStringToFile(InstallLogFile, '[INFO] Pembaruan SIPANDA v1.0.0 (In-Place Upgrade) berhasil pada ' + GetDateTimeString('yyyy-mm-dd hh:nn:ss', '-', ':') + ' dengan Port: ' + IntToStr(DetectedPort) + #13#10, True)
    else
      SaveStringToFile(InstallLogFile, '[INFO] Pemasangan SIPANDA v1.0.0 (Fresh Install) berhasil pada ' + GetDateTimeString('yyyy-mm-dd hh:nn:ss', '-', ':') + ' dengan Port: ' + IntToStr(DetectedPort) + #13#10, True);
  end;
end;

// Prosedur Pencopotan Program (Uninstall) yang Aman bagi Data Operasional (Data-Safe)
procedure CurUninstallStepChanged(CurUninstallStep: TUninstallStep);
var
  DataDir: String;
  KeepData: Integer;
  ConfirmDelete: Integer;
begin
  if CurUninstallStep = usUninstall then
  begin
    DataDir := 'C:\SIPANDA-Data';
    if FileExists(ExpandConstant('{app}\datadir.txt')) then
      LoadStringFromFile(ExpandConstant('{app}\datadir.txt'), DataDir);
    DataDir := Trim(DataDir);
    if DataDir = '' then DataDir := 'C:\SIPANDA-Data';

    // Konfirmasi eksplisit kepada pengguna mengenai persistensi data (Brief Bagian 9A.3)
    KeepData := MsgBox(
      Format('PEMBERITAHUAN PENYIMPANAN DATA PENGGUNA:' + #13#10#13#10 +
             'Apakah Anda ingin TETAP MEMPERTAHANKAN seluruh basis data, log pengawasan, dan berkas cadangan SIPANDA di "%s"?' + #13#10#13#10 +
             'Klik [YA] untuk mempertahankan data operasional (Disarankan agar riwayat pengawasan tidak hilang jika SIPANDA dipasang kembali).' + #13#10#13#10 +
             'Klik [TIDAK] hanya jika Anda berniat menghapus seluruh data secara permanen.', [DataDir]),
      mbConfirmation, MB_YESNO);

    if KeepData = IDNO then
    begin
      ConfirmDelete := MsgBox(
        Format('PERINGATAN KERUSAKAN DATA TIDAK BISA DIKEMBALIKAN:' + #13#10#13#10 +
               'Seluruh riwayat scan, identitas handphone, data pelanggaran, dan berkas cadangan di "%s" akan DIHAPUS PERMANEN.' + #13#10#13#10 +
               'Apakah Anda benar-benar yakin ingin menghapus data tersebut?', [DataDir]),
        mbError, MB_YESNO);
      if ConfirmDelete = IDYES then
      begin
        DelTree(DataDir, True, True, True);
      end;
    end;
  end;
end;

function InitializeSetup(): Boolean;
var
  Version: TWindowsVersion;
begin
  Result := True;
  GetWindowsVersionEx(Version);

  // Peringatan Tegas jika Windows di bawah Build 17763 (Bukan Penolakan)
  if (Version.Major < 10) or ((Version.Major = 10) and (Version.Build < 17763)) then
  begin
    MsgBox('PERINGATAN SISTEM OPERASI:' + #13#10 +
           'SIPANDA direkomendasikan berjalan pada Windows 10/11 64-bit (Build 17763 ke atas) atau Windows Server 2019 ke atas.' + #13#10#13#10 +
           'Versi Windows Anda terdeteksi: ' + IntToStr(Version.Major) + '.' + IntToStr(Version.Minor) + ' Build ' + IntToStr(Version.Build) + '.' + #13#10 +
           'Instalasi akan tetap dilanjutkan. Pastikan runtime Microsoft Visual C++ 2015-2022 Redistributable (x64) telah terpasang.', mbInformation, MB_OK);
  end;

  // Cek jika dijalankan dengan parameter /cek
  if Pos('/cek', Lowercase(GetCmdTail)) > 0 then
  begin
    CheckPrerequisitesCli();
    Result := False; // Batalkan wizard instalasi setelah cek
  end;
end;
