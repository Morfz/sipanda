; ===============================================================================
; SPION — Sistem Pengawasan Internal Handphone
; Skrip Pemasang Windows Offline (Inno Setup 6)
; Lembaga Pemasyarakatan Narkotika Kelas IIA Cirebon
; ===============================================================================

#define MyAppName "SPION"
#define MyAppFullName "SPION — Sistem Pengawasan Internal Handphone"
#define MyAppVersion "1.0.0"
#define MyAppPublisher "Lapas Narkotika Kelas IIA Cirebon"
#define MyAppURL "https://lapascirebon.kemenkumham.go.id"
#define MyAppExeName "spion-service.exe"

[Setup]
AppId={{E68A91F2-7A1B-4C2E-8A95-46D98C1234AB}
AppName={#MyAppName}
AppVersion={#MyAppVersion}
AppVerName={#MyAppFullName} v{#MyAppVersion}
AppPublisher={#MyAppPublisher}
AppPublisherURL={#MyAppURL}
AppSupportURL={#MyAppURL}
AppUpdatesURL={#MyAppURL}
DefaultDirName={autopf}\SPION
DefaultGroupName=SPION
DisableProgramGroupPage=yes
LicenseFile=
OutputDir=Output
OutputBaseFilename=SPION-Setup-v{#MyAppVersion}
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
indonesian.WelcomeLabel1=Selamat Datang di Pemasang SPION
indonesian.WelcomeLabel2=Sistem Pengawasan Internal Handphone Pegawai%nLembaga Pemasyarakatan Narkotika Kelas IIA Cirebon.%n%nPemasang ini akan menyiapkan aplikasi web lokal, runtime PHP, basis data SQLite (mode WAL), dan layanan Windows Service secara otomatis dan offline.
indonesian.ButtonNext=&Lanjut >
indonesian.ButtonBack=< &Kembali
indonesian.ButtonInstall=&Pasang
indonesian.ButtonCancel=&Batal
indonesian.ButtonFinish=&Selesai
indonesian.ExitSetupTitle=Batalkan Pemasangan SPION
indonesian.ExitSetupMessage=Apakah Anda yakin ingin membatalkan pemasangan SPION? Seluruh proses persiapan sistem akan dibatalkan.
indonesian.WizardSelectDir=Pemilihan Lokasi Instalasi
indonesian.SelectDirDesc=Tentukan folder tujuan pemasangan program SPION.
indonesian.SelectDirLabel3=Pemasang akan memasang aplikasi SPION ke dalam folder berikut:
indonesian.SelectDirBrowseLabel=Untuk melanjutkan, klik Lanjut. Jika Anda ingin memilih folder lain, klik Telusuri.
indonesian.ReadyLabel1=Pemasang siap memulai proses instalasi SPION di komputer server Lapas.
indonesian.ReadyLabel2a=Klik Pasang untuk memulai instalasi.
indonesian.FinishedHeadingLabel=Pemasangan SPION Selesai
indonesian.FinishedLabelNoIcons=Aplikasi SPION telah berhasil dipasang di komputer Anda.%nLayanan Windows Service SPION telah diaktifkan secara otomatis.
indonesian.ClickFinish=Klik Selesai untuk menutup panduan pemasangan.

[Files]
; Seluruh berkas aplikasi SPION
Source: "bundle\*"; DestDir: "{app}"; Flags: ignoreversion recursesubdirs createallsubdirs
; Skrip utilitas mandiri
Source: "cek-prasyarat.ps1"; DestDir: "{app}\tools"; Flags: ignoreversion
Source: "cek-prasyarat.bat"; DestDir: "{app}\tools"; Flags: ignoreversion
Source: "perbaiki-spion.ps1"; DestDir: "{app}\tools"; Flags: ignoreversion
Source: "perbaiki-spion.bat"; DestDir: "{app}\tools"; Flags: ignoreversion
Source: "kirim-diagnosa.ps1"; DestDir: "{app}\tools"; Flags: ignoreversion
Source: "kirim-diagnosa.bat"; DestDir: "{app}\tools"; Flags: ignoreversion

[Dirs]
Name: "{code:GetDataDir}\database"; Permissions: admins-full system-full
Name: "{code:GetDataDir}\logs"; Permissions: admins-full system-full
Name: "{code:GetDataDir}\backups"; Permissions: admins-full system-full

[Icons]
Name: "{autodesktop}\Buka SPION"; Filename: "{code:GetAppUrl}"; IconFilename: "{app}\public\favicon.ico"
Name: "{autodesktop}\Layar Scan SPION"; Filename: "{code:GetAppUrl}/scan"; IconFilename: "{app}\public\favicon.ico"
Name: "{autodesktop}\Perbaiki SPION"; Filename: "{app}\tools\perbaiki-spion.bat"; IconFilename: "{sys}\shell32.dll"; IconIndex: 238
Name: "{autodesktop}\Kirim Diagnosa SPION"; Filename: "{app}\tools\kirim-diagnosa.bat"; IconFilename: "{sys}\shell32.dll"; IconIndex: 172
Name: "{autoprograms}\SPION\Buka SPION"; Filename: "{code:GetAppUrl}"
Name: "{autoprograms}\SPION\Perbaiki SPION"; Filename: "{app}\tools\perbaiki-spion.bat"
Name: "{autoprograms}\SPION\Kirim Diagnosa"; Filename: "{app}\tools\kirim-diagnosa.bat"
Name: "{autoprograms}\SPION\Hapus SPION (Uninstall)"; Filename: "{uninstallexe}"

[Run]
; Registrasi & Jalankan Windows Service
Filename: "{app}\{#MyAppExeName}"; Parameters: "install"; Flags: runhidden; StatusMsg: "Mendaftarkan Windows Service SPION..."
Filename: "{app}\{#MyAppExeName}"; Parameters: "start"; Flags: runhidden; StatusMsg: "Memulai layanan web SPION..."
; Buka browser pada akhir instalasi bila dipilih
Filename: "{code:GetAppUrl}"; Flags: shellexec postinstall nowait skipifsilent; Description: "Buka SPION di Peramban Web Sekarang"

[UninstallRun]
Filename: "{app}\{#MyAppExeName}"; Parameters: "stop"; Flags: runhidden
Filename: "{app}\{#MyAppExeName}"; Parameters: "uninstall"; Flags: runhidden

; ===============================================================================
; PASCAL SCRIPTING LOGIC
; ===============================================================================
[Code]
var
  ConfigPage: TInputQueryWizardPage;
  DataDirPage: TInputDirWizardPage;
  DetectedPort: Integer;
  DetectedIP: String;
  SelectedDataDir: String;

// Deteksi apakah Port tertentu sedang aktif
function IsPortActive(Port: Integer): Boolean;
var
  ResultCode: Integer;
  Command: String;
begin
  Command := Format('powershell -Command "try { $t = New-Object System.Net.Sockets.TcpClient; $t.Connect(''127.0.0.1'', %d); $t.Close(); exit 0 } catch { exit 1 }"', [Port]);
  Exec('cmd.exe', '/C ' + Command, '', SW_HIDE, ewWaitUntilTerminated, ResultCode);
  Result := (ResultCode = 0);
end;

// Dapatkan IP LAN Lokal
function QueryLocalIP(): String;
var
  ResultCode: Integer;
  TempFile: String;
  Lines: TArrayOfString;
begin
  TempFile := ExpandConstant('{tmp}\local_ip.txt');
  Exec('cmd.exe', '/C powershell -Command "[System.Net.Dns]::GetHostAddresses([System.Net.Dns]::GetHostName()) | Where-Object { $_.AddressFamily -eq ''InterNetwork'' -and $_.IPAddressToString -notlike ''127.*'' } | Select-Object -ExpandProperty IPAddressToString -First 1 | Out-File -FilePath ''' + TempFile + ''' -Encoding ascii"', '', SW_HIDE, ewWaitUntilTerminated, ResultCode);
  
  if FileExists(TempFile) and LoadStringsFromFile(TempFile, Lines) and (GetArrayLength(Lines) > 0) then
    Result := Trim(Lines[0])
  else
    Result := '127.0.0.1';
end;

// Mode --cek via Command Line
function CheckPrerequisitesCli(): Boolean;
var
  ResultCode: Integer;
begin
  Result := True;
  if WizardIsTaskSelected('cek') or (Pos('/cek', Lowercase(GetCmdTail)) > 0) then
  begin
    Exec('powershell.exe', '-NoProfile -ExecutionPolicy Bypass -File "' + ExpandConstant('{src}\cek-prasyarat.ps1') + '"', '', SW_SHOW, ewWaitUntilTerminated, ResultCode);
    Result := False; // Keluar setelah cek
  end;
end;

procedure InitializeWizard();
begin
  // Deteksi Port Otomatis (80 default, fallback ke 8080)
  if IsPortActive(80) then
    DetectedPort := 8080
  else
    DetectedPort := 80;

  DetectedIP := QueryLocalIP();
  SelectedDataDir := 'C:\SPION-Data';

  // Halaman Kustom 1: Nama Instansi & Password Admin
  ConfigPage := CreateInputQueryPage(wpWelcome,
    'Pengaturan Instansi & Keamanan Awal',
    'Konfigurasi identitas Lapas dan kata sandi administrator awal.',
    'Silakan isi identitas instansi dan tentukan kata sandi akun super_admin (minimal 10 karakter):');

  ConfigPage.Add('Nama Instansi Lapas:', False);
  ConfigPage.Values[0] := 'Lembaga Pemasyarakatan Narkotika Kelas IIA Cirebon';

  ConfigPage.Add('Kata Sandi Awal Super Admin (min 10 karakter):', True);
  ConfigPage.Values[1] := '';

  // Halaman Kustom 2: Pemilihan Folder Data & Cadangan
  DataDirPage := CreateInputDirPage(ConfigPage.ID,
    'Pemilihan Lokasi Basis Data & Pencadangan',
    'Tentukan folder penyimpanan database SQLite dan folder cadangan berkala.',
    'Folder data utama menyimpan seluruh riwayat pemindaian dan log pengawasan (disarankan drive lokal C:\ atau D:\):',
    False, '');

  DataDirPage.Add('Folder Data Utama:');
  DataDirPage.Values[0] := SelectedDataDir;

  DataDirPage.Add('Folder Cadangan Kedua (Opsional / Drive Eksternal):');
  DataDirPage.Values[1] := 'D:\SPION-Backup';
end;

function NextButtonClick(CurPageID: Integer): Boolean;
var
  Pass: String;
begin
  Result := True;

  // Validasi Password di Halaman Konfigurasi
  if CurPageID = ConfigPage.ID then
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

// Simpan File ALAMAT-SPION.txt di Desktop & Konfigurasi Firewall/Database pasca instalasi
procedure CurStepChanged(CurStep: TSetupStep);
var
  ResultCode: Integer;
  DesktopPath, InfoFile, UrlPublic: String;
  InfoContent, EnvFile, DbFile, PhpExe, ArtisanApp: String;
  InstallLogFile: String;
begin
  if CurStep = ssPostInstall then
  begin
    // 1. Tentukan URL Publik LAN
    if DetectedPort = 80 then
      UrlPublic := Format('http://%s', [DetectedIP])
    else
      UrlPublic := Format('http://%s:%d', [DetectedIP, DetectedPort]);

    // 2. Simpan port.txt & datadir.txt di direktori aplikasi
    SaveStringToFile(ExpandConstant('{app}\port.txt'), IntToStr(DetectedPort), False);
    SaveStringToFile(ExpandConstant('{app}\datadir.txt'), SelectedDataDir, False);

    // 3. Siapkan folder data utama
    ForceDirectories(SelectedDataDir + '\database');
    ForceDirectories(SelectedDataDir + '\logs');
    ForceDirectories(SelectedDataDir + '\backups');

    DbFile := SelectedDataDir + '\database\database.sqlite';
    if not FileExists(DbFile) then
      SaveStringToFile(DbFile, '', False);

    // 4. Konfigurasi berkas .env
    EnvFile := ExpandConstant('{app}\.env');
    UpdateEnvKey(EnvFile, 'APP_ENV', 'production');
    UpdateEnvKey(EnvFile, 'APP_DEBUG', 'false');
    UpdateEnvKey(EnvFile, 'APP_URL', GetAppUrl(''));
    UpdateEnvKey(EnvFile, 'DB_CONNECTION', 'sqlite');
    UpdateEnvKey(EnvFile, 'DB_DATABASE', DbFile);
    UpdateEnvKey(EnvFile, 'SPION_INSTITUTION_NAME', '"' + ConfigPage.Values[0] + '"');

    // 5. Inisialisasi Kunci Aplikasi, Migrasi, & Akun Super Admin
    PhpExe := ExpandConstant('{app}\php\php.exe');
    ArtisanApp := ExpandConstant('{app}');

    if FileExists(PhpExe) then
    begin
      // Generate APP_KEY
      Exec(PhpExe, 'artisan key:generate --force', ArtisanApp, SW_HIDE, ewWaitUntilTerminated, ResultCode);

      // Jalankan migrasi dan buat super_admin
      Exec(PhpExe, Format('artisan spion:init-admin --password="%s" --institution="%s"', [ConfigPage.Values[1], ConfigPage.Values[0]]), ArtisanApp, SW_HIDE, ewWaitUntilTerminated, ResultCode);

      // Cache konfigurasi untuk performa produksi
      Exec(PhpExe, 'artisan config:cache', ArtisanApp, SW_HIDE, ewWaitUntilTerminated, ResultCode);
      Exec(PhpExe, 'artisan route:cache', ArtisanApp, SW_HIDE, ewWaitUntilTerminated, ResultCode);
    end;

    // 6. Buat File ALAMAT-SPION.txt di Desktop
    DesktopPath := ExpandConstant('{autodesktop}');
    InfoFile := DesktopPath + '\ALAMAT-SPION.txt';

    InfoContent := '===============================================================================' + #13#10 +
                   '                  ALAMAT AKSES APLIKASI SPION (LAN POS JAGA)                   ' + #13#10 +
                   '              Lembaga Pemasyarakatan Narkotika Kelas IIA Cirebon               ' + #13#10 +
                   '===============================================================================' + #13#10 + #13#10 +
                   'Alamat untuk PC ini (Server)   : ' + GetAppUrl('') + #13#10 +
                   'Alamat untuk PC Pos Jaga (P2U) : ' + UrlPublic + #13#10 +
                   'Alamat Layar Scan Langsung     : ' + UrlPublic + '/scan' + #13#10 + #13#10 +
                   'Kredensial Super Admin Awal:' + #13#10 +
                   '- Email    : admin@spion.local' + #13#10 +
                   '- Password : (Sesuai kata sandi yang diisi saat instalasi)' + #13#10 + #13#10 +
                   'CARA MENGAKSES DARI PC POS JAGA / KLIEN LAIN:' + #13#10 +
                   '1. Pastikan PC Pos Jaga dan PC Server terhubung ke kabel LAN / switch yang sama.' + #13#10 +
                   '2. Buka peramban Google Chrome atau Microsoft Edge di PC Pos Jaga.' + #13#10 +
                   '3. Ketikkan alamat di atas: ' + UrlPublic + #13#10 +
                   '4. Buat bookmark di browser untuk memudahkan petugas jaga P2U.' + #13#10 + #13#10 +
                   '===============================================================================' + #13#10 +
                   'Waktu Pemasangan : ' + GetDateTimeString('yyyy-mm-dd hh:nn:ss', '-', ':') + #13#10;

    SaveStringToFile(InfoFile, InfoContent, False);

    // 7. Konfigurasi Windows Firewall Otomatis
    Exec('netsh.exe', Format('advfirewall firewall add rule name="SPION Web Service (Port %d)" dir=in action=allow protocol=TCP localport=%d profile=private,domain', [DetectedPort, DetectedPort]), '', SW_HIDE, ewWaitUntilTerminated, ResultCode);

    // 8. Catat Log Pemasangan di <SelectedDataDir>\logs\install.log
    InstallLogFile := SelectedDataDir + '\logs\install.log';
    SaveStringToFile(InstallLogFile, '[INFO] Pemasangan SPION v1.0.0 berhasil pada ' + GetDateTimeString('yyyy-mm-dd hh:nn:ss', '-', ':') + ' dengan Port: ' + IntToStr(DetectedPort) + #13#10, True);
  end;
end;

function InitializeSetup(): Boolean;
begin
  Result := True;
  // Cek jika dijalankan dengan parameter /cek
  if Pos('/cek', Lowercase(GetCmdTail)) > 0 then
  begin
    CheckPrerequisitesCli();
    Result := False; // Batalkan wizard instalasi setelah cek
  end;
end;
