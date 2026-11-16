using System;
using System.Diagnostics;
using System.IO;
using System.ServiceProcess;
using System.Threading;

namespace Sipanda.WindowsService
{
    public class SipandaService : ServiceBase
    {
        public const string ServiceNameString = "SIPANDA-Web";
        public const string DisplayNameString = "SIPANDA — Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin";
        private Process _workerProcess;
        private Thread _monitorThread;
        private bool _isStopping = false;

        public SipandaService()
        {
            this.ServiceName = ServiceNameString;
            this.CanStop = true;
            this.CanShutdown = true;
        }

        protected override void OnStart(string[] args)
        {
            _isStopping = false;
            _monitorThread = new Thread(WorkerLoop)
            {
                IsBackground = true
            };
            _monitorThread.Start();
            Log("[INFO] SIPANDA Windows Service berhasil dimulai.");
        }

        protected override void OnStop()
        {
            _isStopping = true;
            StopWorkerProcess();
            Log("[INFO] SIPANDA Windows Service telah dihentikan.");
        }

        protected override void OnShutdown()
        {
            OnStop();
        }

        private static string GetDataDir()
        {
            try
            {
                string baseDir = AppDomain.CurrentDomain.BaseDirectory;
                string dataDirFile = Path.Combine(baseDir, "datadir.txt");
                if (File.Exists(dataDirFile))
                {
                    string dir = File.ReadAllText(dataDirFile).Trim();
                    if (!string.IsNullOrEmpty(dir)) return dir;
                }
            }
            catch {}
            return @"C:\SIPANDA-Data";
        }

        private void WorkerLoop()
        {
            string baseDir = AppDomain.CurrentDomain.BaseDirectory;
            string phpExe = Path.Combine(baseDir, "php", "php.exe");
            if (!File.Exists(phpExe))
            {
                phpExe = "php.exe";
            }

            int port = 80;
            string portFile = Path.Combine(baseDir, "port.txt");
            if (File.Exists(portFile))
            {
                int.TryParse(File.ReadAllText(portFile).Trim(), out port);
            }
            if (port <= 0) port = 80;

            string dataDir = GetDataDir();

            // Cek apakah web server terdedikasi (Caddy) tersedia
            string caddyExe = Path.Combine(baseDir, "caddy.exe");
            if (!File.Exists(caddyExe))
            {
                caddyExe = Path.Combine(baseDir, "caddy", "caddy.exe");
            }

            bool useCaddy = File.Exists(caddyExe);
            string serverExe = useCaddy ? caddyExe : phpExe;
            string arguments = useCaddy 
                ? string.Format("run --config \"{0}\"", Path.Combine(baseDir, "Caddyfile"))
                : string.Format("artisan serve --host=0.0.0.0 --port={0}", port);

            while (!_isStopping)
            {
                try
                {
                    ProcessStartInfo psi = new ProcessStartInfo
                    {
                        FileName = serverExe,
                        Arguments = arguments,
                        WorkingDirectory = baseDir,
                        CreateNoWindow = true,
                        UseShellExecute = false,
                        RedirectStandardOutput = true,
                        RedirectStandardError = true
                    };

                    psi.EnvironmentVariables["SIPANDA_PORT"] = port.ToString();
                    psi.EnvironmentVariables["SIPANDA_ROOT"] = baseDir;
                    psi.EnvironmentVariables["SIPANDA_DATA"] = dataDir;

                    // Fallback kompatibilitas
                    psi.EnvironmentVariables["SPION_PORT"] = port.ToString();
                    psi.EnvironmentVariables["SPION_ROOT"] = baseDir;
                    psi.EnvironmentVariables["SPION_DATA"] = dataDir;

                    _workerProcess = new Process { StartInfo = psi };
                    _workerProcess.OutputDataReceived += (s, e) => { if (e.Data != null) Log("[OUT] " + e.Data); };
                    _workerProcess.ErrorDataReceived += (s, e) => { if (e.Data != null) Log("[ERR] " + e.Data); };

                    _workerProcess.Start();
                    _workerProcess.BeginOutputReadLine();
                    _workerProcess.BeginErrorReadLine();

                    Log(string.Format("[INFO] Server web SIPANDA ({0}) berjalan di port {1} (PID: {2})", useCaddy ? "Caddy" : "PHP CLI", port, _workerProcess.Id));

                    _workerProcess.WaitForExit();

                    if (!_isStopping)
                    {
                        Log("[WARN] Server web terhenti tiba-tiba. Memulai ulang dalam 5 detik...");
                        Thread.Sleep(5000);
                    }
                }
                catch (Exception ex)
                {
                    Log("[ERROR] Galat pada service runner: " + ex.Message);
                    Thread.Sleep(10000);
                }
            }
        }

        private void StopWorkerProcess()
        {
            try
            {
                if (_workerProcess != null && !_workerProcess.HasExited)
                {
                    _workerProcess.Kill();
                    _workerProcess.Dispose();
                    _workerProcess = null;
                }
            }
            catch {}
        }

        private static void Log(string message)
        {
            try
            {
                string logDir = Path.Combine(GetDataDir(), "logs");
                if (!Directory.Exists(logDir))
                {
                    Directory.CreateDirectory(logDir);
                }
                string logFile = Path.Combine(logDir, "service.log");
                string line = string.Format("[{0:yyyy-MM-dd HH:mm:ss}] {1}{2}", DateTime.Now, message, Environment.NewLine);
                File.AppendAllText(logFile, line);
            }
            catch {}
        }

        public static void Main(string[] args)
        {
            if (args.Length > 0)
            {
                string cmd = args[0].ToLower().TrimStart('-', '/');
                string exePath = Process.GetCurrentProcess().MainModule.FileName;

                switch (cmd)
                {
                    case "install":
                        RunCmd("sc.exe", string.Format("create \"{0}\" binPath= \"\\\"{1}\\\"\" start= auto DisplayName= \"{2}\"", ServiceNameString, exePath, DisplayNameString));
                        RunCmd("sc.exe", string.Format("failure \"{0}\" reset= 3600 actions= restart/5000/restart/10000/restart/60000", ServiceNameString));
                        Console.WriteLine("Layanan SIPANDA berhasil didaftarkan sebagai Windows Service.");
                        return;

                    case "uninstall":
                        RunCmd("sc.exe", string.Format("stop \"{0}\"", ServiceNameString));
                        RunCmd("sc.exe", string.Format("delete \"{0}\"", ServiceNameString));
                        Console.WriteLine("Layanan SIPANDA berhasil dihapus dari Windows Service.");
                        return;

                    case "start":
                        RunCmd("sc.exe", string.Format("start \"{0}\"", ServiceNameString));
                        Console.WriteLine("Perintah start dikirimkan ke Windows Service.");
                        return;

                    case "stop":
                        RunCmd("sc.exe", string.Format("stop \"{0}\"", ServiceNameString));
                        Console.WriteLine("Perintah stop dikirimkan ke Windows Service.");
                        return;

                    case "run":
                    case "console":
                        // Jalankan langsung di console untuk debugging
                        SipandaService directService = new SipandaService();
                        directService.OnStart(args);
                        Console.WriteLine("SIPANDA berjalan di konsol. Tekan ENTER untuk keluar...");
                        Console.ReadLine();
                        directService.OnStop();
                        return;
                }
            }

            // Dijalankan oleh Windows Service Control Manager
            ServiceBase.Run(new SipandaService());
        }

        private static void RunCmd(string exe, string arguments)
        {
            try
            {
                ProcessStartInfo psi = new ProcessStartInfo(exe, arguments)
                {
                    CreateNoWindow = true,
                    UseShellExecute = false
                };
                Process p = Process.Start(psi);
                p.WaitForExit();
            }
            catch (Exception ex)
            {
                Console.WriteLine("Galat eksekusi: " + ex.Message);
            }
        }
    }
}
