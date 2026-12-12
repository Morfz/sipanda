using System;
using System.Collections.Generic;
using System.Diagnostics;
using System.IO;
using System.Management;
using System.Net;
using System.Net.NetworkInformation;
using System.Net.Sockets;
using System.Reflection;
using System.Security.Cryptography;
using System.Security.Principal;
using System.ServiceProcess;
using System.Text;
using System.Text.RegularExpressions;
using System.Threading;
using System.Web.Script.Serialization;
using System.Windows;
using System.Windows.Controls;
using System.Windows.Input;
using System.Windows.Interop;
using System.Windows.Media;
using System.Windows.Media.Effects;
using System.Windows.Media.Imaging;
using System.Windows.Shapes;
using System.Windows.Threading;
using WinForms = System.Windows.Forms;
using Drawing = System.Drawing;

namespace SipandaPanel
{
    internal static class Program
    {
        private static readonly string AppVersion = ResolveAppVersion();
        private static readonly Encoding Utf8NoBom = new UTF8Encoding(false);
        private const string UpdateApiUrl = "https://api.github.com/repos/Morfz/sipanda/releases/latest";
        private const string ReleasesPageUrl = "https://github.com/Morfz/sipanda/releases/latest";

        private static string AppDir;
        private static string ToolsDir;
        private static string DataDir;
        private static int CurrentPort = 80;
        private static string CurrentTunnelUrl = "";
        private static bool AllowExit = false;
        private static bool TrayTipShown = false;
        private static bool SmokeTest = false;
        private static bool StartMinimized = false;
        private static bool TunnelStarting = false;
        private static int RefreshBusy = 0;
        private static string ScreenshotPath = "";
        private static string QrPreviewPath = "";
        private static string TestUpdateUrl = "";
        private static Mutex AppMutex;

        // Update Checker State
        private static Button UpdateBtn;
        private static bool UpdateCheckBusy = false;
        private static bool UpdateAvailable = false;
        private static string LatestVersionStr = "";
        private static string LatestReleaseNotes = "";
        private static string LatestReleasePageUrl = ReleasesPageUrl;
        private static string LatestInstallerUrl = "";
        private static string LatestInstallerName = "";
        private static string LatestInstallerSha256 = "";

        private static Window MainWin;
        private static Window WaQrWin;
        private static Grid OuterHost;
        private static Border RootShell;
        private static WinForms.NotifyIcon TrayIcon;
        private static WinForms.ContextMenuStrip TrayMenu;
        private static DispatcherTimer RefreshTimer;

        // Card Badges
        private static Border WebBadge;
        private static TextBlock WebBadgeText;
        private static Border WaBadge;
        private static TextBlock WaBadgeText;
        private static Border CfBadge;
        private static TextBlock CfBadgeText;

        // Sidebar Mini Statuses
        private static Ellipse SideWebDot;
        private static TextBlock SideWebStatus;
        private static Ellipse SideWaDot;
        private static TextBlock SideWaStatus;
        private static Ellipse SideCfDot;
        private static TextBlock SideCfStatus;

        private static System.Windows.Controls.TextBox CfUrlBox;
        private static Ellipse FeedbackDot;
        private static TextBlock FeedbackText;

        private static readonly Brush Slate900 = BrushHex("#0F172A");
        private static readonly Brush Slate800 = BrushHex("#1E293B");
        private static readonly Brush Slate600 = BrushHex("#475569");
        private static readonly Brush Slate500 = BrushHex("#64748B");
        private static readonly Brush Slate400 = BrushHex("#94A3B8");
        private static readonly Brush Slate200 = BrushHex("#E2E8F0");
        private static readonly Brush Slate100 = BrushHex("#F1F5F9");
        private static readonly Brush Slate50  = BrushHex("#F8FAFC");
        private static readonly Brush WhiteB   = Brushes.White;

        [STAThread]
        public static void Main(string[] args)
        {
            ServicePointManager.SecurityProtocol |= SecurityProtocolType.Tls12;
            ParseArgs(args);
            if (!SmokeTest && !IsAdministrator())
            {
                RelaunchElevated(args);
                return;
            }
            ResolveDirectories();

            if (!SmokeTest)
            {
                bool createdNew;
                AppMutex = new Mutex(true, "Global\\SIPANDA_ControlPanel_Mutex", out createdNew);
                if (!createdNew)
                {
                    WinForms.MessageBox.Show(
                        "Panel Kontrol SIPANDA sudah aktif di System Tray (pojok kanan bawah taskbar dekat jam).",
                        "SIPANDA — Panel Kontrol",
                        WinForms.MessageBoxButtons.OK,
                        WinForms.MessageBoxIcon.Information
                    );
                    return;
                }
            }

            Drawing.Icon trayIco = LoadTrayIcon();
            ImageSource winIcon = LoadWindowIconSource(trayIco);
            BuildWindow(winIcon);
            BuildTray(trayIco);

            if (SmokeTest)
            {
                RefreshStatuses();
                if (!string.IsNullOrEmpty(TestUpdateUrl))
                {
                    string uErrKind, uErrMsg;
                    bool okUpd = CheckUpdateSync(TestUpdateUrl, out uErrKind, out uErrMsg);
                    ApplyUpdateCheckResult(okUpd, false, uErrKind, uErrMsg);
                }
                if (!string.IsNullOrEmpty(ScreenshotPath))
                {
                    CaptureWindowScreenshot(ScreenshotPath);
                }
                if (!string.IsNullOrEmpty(QrPreviewPath))
                {
                    CaptureQrDialogPreview(QrPreviewPath);
                }
                Console.WriteLine(string.Format(
                    "SMOKE_TEST_OK web={0} wa={1} cf={2} port={3} tray={4} icon={5} update={6}",
                    WebBadgeText.Text,
                    WaBadgeText.Text,
                    CfBadgeText.Text,
                    CurrentPort,
                    (TrayIcon != null && TrayMenu != null && TrayMenu.Items.Count == 8),
                    (MainWin.Icon != null),
                    (UpdateAvailable ? LatestVersionStr : "none")
                ));
                CleanupResources();
                return;
            }

            RefreshStatuses();

            RefreshTimer = new DispatcherTimer();
            RefreshTimer.Interval = TimeSpan.FromSeconds(4);
            RefreshTimer.Tick += delegate { RefreshStatuses(); };
            RefreshTimer.Start();

            DispatcherTimer startupUpdateTimer = new DispatcherTimer();
            startupUpdateTimer.Interval = TimeSpan.FromSeconds(2);
            startupUpdateTimer.Tick += delegate
            {
                startupUpdateTimer.Stop();
                CheckForUpdatesAsync(false);
            };
            startupUpdateTimer.Start();

            if (StartMinimized)
            {
                MainWin.WindowState = WindowState.Minimized;
                MainWin.ShowInTaskbar = false;
                MainWin.Hide();
            }

            System.Windows.Application app = new System.Windows.Application();
            app.ShutdownMode = ShutdownMode.OnExplicitShutdown;
            if (!StartMinimized)
            {
                MainWin.Show();
            }
            app.Run();
        }

        private static bool IsAdministrator()
        {
            try
            {
                WindowsIdentity id = WindowsIdentity.GetCurrent();
                WindowsPrincipal principal = new WindowsPrincipal(id);
                return principal.IsInRole(WindowsBuiltInRole.Administrator);
            }
            catch { return false; }
        }

        private static void RelaunchElevated(string[] args)
        {
            try
            {
                ProcessStartInfo psi = new ProcessStartInfo(Assembly.GetExecutingAssembly().Location);
                psi.UseShellExecute = true;
                psi.Verb = "runas";
                if (args != null && args.Length > 0)
                {
                    List<string> quoted = new List<string>();
                    foreach (string a in args)
                    {
                        quoted.Add("\"" + a.Replace("\"", "\\\"") + "\"");
                    }
                    psi.Arguments = string.Join(" ", quoted.ToArray());
                }
                Process.Start(psi);
            }
            catch { }
        }

        private static void ParseArgs(string[] args)
        {
            for (int i = 0; i < args.Length; i++)
            {
                string a = args[i].Trim();
                string lower = a.ToLowerInvariant();
                if (lower == "--smoke-test" || lower == "-smoketest")
                {
                    SmokeTest = true;
                }
                else if (lower == "--minimized" || lower == "-minimized")
                {
                    StartMinimized = true;
                }
                else if ((lower == "--screenshot" || lower == "-screenshot") && i + 1 < args.Length)
                {
                    ScreenshotPath = args[++i];
                }
                else if ((lower == "--qr-preview" || lower == "-qrpreview") && i + 1 < args.Length)
                {
                    QrPreviewPath = args[++i];
                }
                else if ((lower == "--test-update-url" || lower == "-testupdateurl") && i + 1 < args.Length)
                {
                    TestUpdateUrl = args[++i];
                }
            }

            if (!SmokeTest)
            {
                TestUpdateUrl = "";
            }
        }

        private static void ResolveDirectories()
        {
            string exeDir = System.IO.Path.GetDirectoryName(Assembly.GetExecutingAssembly().Location);
            if (File.Exists(System.IO.Path.Combine(exeDir, "artisan")))
            {
                AppDir = exeDir;
            }
            else if (File.Exists(System.IO.Path.GetFullPath(System.IO.Path.Combine(exeDir, "..\\..\\artisan"))))
            {
                AppDir = System.IO.Path.GetFullPath(System.IO.Path.Combine(exeDir, "..\\.."));
            }
            else
            {
                AppDir = exeDir;
            }

            string candidateTools = System.IO.Path.Combine(AppDir, "tools");
            ToolsDir = Directory.Exists(candidateTools) ? candidateTools : System.IO.Path.Combine(AppDir, "deploy\\windows");

            DataDir = "C:\\SIPANDA-Data";
            string dataTxt = System.IO.Path.Combine(AppDir, "datadir.txt");
            if (File.Exists(dataTxt))
            {
                string raw = File.ReadAllText(dataTxt).Trim();
                if (!string.IsNullOrEmpty(raw)) DataDir = raw;
            }
        }

        private static Drawing.Icon LoadTrayIcon()
        {
            string icoFile = System.IO.Path.Combine(AppDir, "public\\favicon.ico");
            if (File.Exists(icoFile))
            {
                try
                {
                    return new Drawing.Icon(icoFile, new Drawing.Size(32, 32));
                }
                catch { }
            }

            try
            {
                string exePath = Assembly.GetExecutingAssembly().Location;
                Drawing.Icon ic = Drawing.Icon.ExtractAssociatedIcon(exePath);
                if (ic != null) return ic;
            }
            catch { }

            return Drawing.SystemIcons.Application;
        }

        private static ImageSource LoadWindowIconSource(Drawing.Icon fallbackIcon)
        {
            string icoFile = System.IO.Path.Combine(AppDir, "public\\favicon.ico");
            if (File.Exists(icoFile))
            {
                try
                {
                    using (FileStream fs = new FileStream(icoFile, FileMode.Open, FileAccess.Read, FileShare.Read))
                    {
                        IconBitmapDecoder decoder = new IconBitmapDecoder(fs, BitmapCreateOptions.PreservePixelFormat, BitmapCacheOption.OnLoad);
                        BitmapFrame best = null;
                        foreach (BitmapFrame f in decoder.Frames)
                        {
                            if (best == null || f.PixelWidth > best.PixelWidth)
                            {
                                best = f;
                            }
                        }
                        if (best != null)
                        {
                            best.Freeze();
                            return best;
                        }
                    }
                }
                catch { }
            }

            if (fallbackIcon != null)
            {
                try
                {
                    return Imaging.CreateBitmapSourceFromHIcon(
                        fallbackIcon.Handle,
                        Int32Rect.Empty,
                        BitmapSizeOptions.FromEmptyOptions()
                    );
                }
                catch { }
            }
            return null;
        }

        private static string ResolveAppVersion()
        {
            try
            {
                object[] attrs = Assembly.GetExecutingAssembly().GetCustomAttributes(typeof(AssemblyInformationalVersionAttribute), false);
                if (attrs != null && attrs.Length > 0)
                {
                    AssemblyInformationalVersionAttribute attr = attrs[0] as AssemblyInformationalVersionAttribute;
                    if (attr != null && !string.IsNullOrEmpty(attr.InformationalVersion))
                    {
                        return attr.InformationalVersion.Trim();
                    }
                }
            }
            catch { }
            return "1.4.2";
        }

        private static void BuildWindow(ImageSource winIcon)
        {
            MainWin = new Window();
            MainWin.Title = "Panel Kontrol SIPANDA — Lapas Kelas II Banjarmasin";
            MainWin.Width = 910;
            MainWin.SizeToContent = SizeToContent.Height;
            MainWin.ResizeMode = ResizeMode.NoResize;
            MainWin.WindowStyle = WindowStyle.None;
            MainWin.AllowsTransparency = true;
            MainWin.Background = Brushes.Transparent;
            MainWin.WindowStartupLocation = WindowStartupLocation.CenterScreen;
            MainWin.FontFamily = new FontFamily("Segoe UI");
            if (winIcon != null) MainWin.Icon = winIcon;

            OuterHost = new Grid();
            OuterHost.Background = Brushes.Transparent;

            RootShell = new Border();
            RootShell.Margin = new Thickness(12);
            RootShell.CornerRadius = new CornerRadius(14);
            RootShell.Background = Slate100;
            RootShell.BorderBrush = BrushHex("#CBD5E1");
            RootShell.BorderThickness = new Thickness(1);
            OuterHost.Children.Add(RootShell);

            DropShadowEffect winShadow = new DropShadowEffect();
            winShadow.BlurRadius = 18;
            winShadow.ShadowDepth = 4;
            winShadow.Direction = 270;
            winShadow.Opacity = 0.22;
            winShadow.Color = Colors.Black;
            RootShell.Effect = winShadow;

            Grid shellGrid = new Grid();
            shellGrid.ColumnDefinitions.Add(new ColumnDefinition { Width = new GridLength(226, GridUnitType.Pixel) });
            shellGrid.ColumnDefinitions.Add(new ColumnDefinition { Width = new GridLength(1, GridUnitType.Star) });
            RootShell.Child = shellGrid;

            Border sidebar = BuildSidebar();
            Grid.SetColumn(sidebar, 0);
            shellGrid.Children.Add(sidebar);

            Border rightShell = new Border();
            rightShell.CornerRadius = new CornerRadius(0, 13, 13, 0);
            rightShell.Background = Slate100;
            Grid.SetColumn(rightShell, 1);
            shellGrid.Children.Add(rightShell);

            DockPanel mainDock = new DockPanel();
            mainDock.LastChildFill = true;
            rightShell.Child = mainDock;

            Border topBar = BuildTopBar();
            DockPanel.SetDock(topBar, Dock.Top);
            mainDock.Children.Add(topBar);

            Border footer = BuildFooter();
            DockPanel.SetDock(footer, Dock.Bottom);
            mainDock.Children.Add(footer);

            mainDock.Children.Add(BuildDashboardCards());
            MainWin.Content = OuterHost;

            MainWin.StateChanged += delegate
            {
                if (MainWin.WindowState == WindowState.Minimized)
                {
                    MainWin.ShowInTaskbar = false;
                    MainWin.Hide();
                }
            };

            MainWin.Closing += delegate(object sender, System.ComponentModel.CancelEventArgs e)
            {
                if (!AllowExit && !SmokeTest)
                {
                    e.Cancel = true;
                    HideToTray(true);
                }
            };
        }

        private static Border BuildSidebar()
        {
            Border sidebar = new Border();
            sidebar.CornerRadius = new CornerRadius(13, 0, 0, 13);
            sidebar.Background = new LinearGradientBrush(ColorHex("#0A1628"), ColorHex("#13294B"), new Point(0, 0), new Point(0, 1));

            DockPanel sideDock = new DockPanel();
            sideDock.LastChildFill = true;
            sidebar.Child = sideDock;

            Border sideFoot = new Border();
            sideFoot.BorderBrush = BrushHex("#1E3A5F");
            sideFoot.BorderThickness = new Thickness(0, 1, 0, 0);
            sideFoot.Padding = new Thickness(16, 10, 16, 12);
            DockPanel.SetDock(sideFoot, Dock.Bottom);
            sideDock.Children.Add(sideFoot);

            StackPanel sideFootStack = new StackPanel();
            sideFoot.Child = sideFootStack;
            TextBlock appPathTb = new TextBlock { Text = "App: " + AppDir, FontSize = 10, Foreground = Slate400, TextTrimming = TextTrimming.CharacterEllipsis, ToolTip = AppDir };
            TextBlock dataPathTb = new TextBlock { Text = "Data: " + DataDir, FontSize = 10, Foreground = Slate400, Margin = new Thickness(0, 2, 0, 0), TextTrimming = TextTrimming.CharacterEllipsis, ToolTip = DataDir };
            sideFootStack.Children.Add(appPathTb);
            sideFootStack.Children.Add(dataPathTb);

            StackPanel sideBody = new StackPanel();
            sideBody.Margin = new Thickness(16, 16, 16, 12);
            sideDock.Children.Add(sideBody);

            StackPanel sideHeader = new StackPanel { Background = Brushes.Transparent };
            sideHeader.MouseLeftButtonDown += OnDragMoveMouseDown;
            sideBody.Children.Add(sideHeader);

            Border logoRing = new Border
            {
                Width = 74, Height = 74, CornerRadius = new CornerRadius(37),
                Background = BrushHex("#1AFFFFFF"), BorderBrush = BrushHex("#88D4AF37"),
                BorderThickness = new Thickness(1.5), HorizontalAlignment = HorizontalAlignment.Center,
                Margin = new Thickness(0, 0, 0, 10)
            };
            sideHeader.Children.Add(logoRing);

            string logoPng = System.IO.Path.Combine(AppDir, "public\\images\\logo-kemenimipas.png");
            if (File.Exists(logoPng))
            {
                try
                {
                    BitmapImage bmp = new BitmapImage();
                    bmp.BeginInit();
                    bmp.UriSource = new Uri(logoPng, UriKind.Absolute);
                    bmp.CacheOption = BitmapCacheOption.OnLoad;
                    bmp.DecodePixelWidth = 128;
                    bmp.EndInit();

                    Image img = new Image { Source = bmp, Width = 62, Height = 62, Clip = new EllipseGeometry(new Point(31, 31), 31, 31) };
                    RenderOptions.SetBitmapScalingMode(img, BitmapScalingMode.HighQuality);
                    logoRing.Child = img;
                }
                catch { logoRing.Child = MakeLogoFallback(); }
            }
            else
            {
                logoRing.Child = MakeLogoFallback();
            }

            sideHeader.Children.Add(new TextBlock { Text = "SIPANDA", FontSize = 18, FontWeight = FontWeights.Bold, Foreground = WhiteB, HorizontalAlignment = HorizontalAlignment.Center });
            sideHeader.Children.Add(new TextBlock { Text = "Lapas Kelas II Banjarmasin", FontSize = 11, Foreground = BrushHex("#CBD5E1"), HorizontalAlignment = HorizontalAlignment.Center, Margin = new Thickness(0, 2, 0, 8) });

            Border verPill = new Border
            {
                CornerRadius = new CornerRadius(10), Background = BrushHex("#22D4AF37"),
                BorderBrush = BrushHex("#44D4AF37"), BorderThickness = new Thickness(1),
                Padding = new Thickness(10, 3, 10, 3), HorizontalAlignment = HorizontalAlignment.Center,
                Margin = new Thickness(0, 0, 0, 14)
            };
            verPill.Child = new TextBlock { Text = "PANEL KONTROL • v" + AppVersion, FontSize = 9.5, FontWeight = FontWeights.Bold, Foreground = BrushHex("#FDE68A") };
            sideHeader.Children.Add(verPill);

            Border statusCard = new Border
            {
                Background = BrushHex("#14FFFFFF"), BorderBrush = BrushHex("#1EFFFFFF"),
                BorderThickness = new Thickness(1), CornerRadius = new CornerRadius(10),
                Padding = new Thickness(12, 10, 12, 10), Margin = new Thickness(0, 0, 0, 14)
            };
            sideBody.Children.Add(statusCard);

            StackPanel statusStack = new StackPanel();
            statusCard.Child = statusStack;
            statusStack.Children.Add(new TextBlock { Text = "STATUS RINGKAS", FontSize = 9.5, FontWeight = FontWeights.Bold, Foreground = BrushHex("#94A3B8"), Margin = new Thickness(0, 0, 0, 8) });
            statusStack.Children.Add(MakeSideStatusRow("Web Server", out SideWebDot, out SideWebStatus, 6));
            statusStack.Children.Add(MakeSideStatusRow("WhatsApp", out SideWaDot, out SideWaStatus, 6));
            statusStack.Children.Add(MakeSideStatusRow("Link Online", out SideCfDot, out SideCfStatus, 0));

            sideBody.Children.Add(new TextBlock { Text = "AKSES CEPAT", FontSize = 9.5, FontWeight = FontWeights.Bold, Foreground = BrushHex("#94A3B8"), Margin = new Thickness(2, 0, 0, 8) });

            LinearGradientBrush primaryNavBg = new LinearGradientBrush(ColorHex("#2563EB"), ColorHex("#4F46E5"), new Point(0, 0), new Point(1, 0));
            primaryNavBg.Freeze();
            Button btnOpenSite = MakeNavButton("Buka Website SIPANDA", primaryNavBg, "#1D4ED8", "#FFFFFF", delegate { OpenBrowser(GetBaseUrl(CurrentPort)); });
            btnOpenSite.Margin = new Thickness(0, 0, 0, 7);
            sideBody.Children.Add(btnOpenSite);

            Button btnScan = MakeNavButton("Layar Scan P2U", BrushHex("#14FFFFFF"), "#26FFFFFF", "#E2E8F0", delegate { OpenBrowser(GetBaseUrl(CurrentPort) + "/scan"); });
            btnScan.Margin = new Thickness(0, 0, 0, 7);
            sideBody.Children.Add(btnScan);

            Button btnWaCfg = MakeNavButton("Pengaturan WhatsApp", BrushHex("#14FFFFFF"), "#26FFFFFF", "#E2E8F0", delegate { OpenBrowser(GetBaseUrl(CurrentPort) + "/system/settings"); });
            btnWaCfg.Margin = new Thickness(0, 0, 0, 7);
            sideBody.Children.Add(btnWaCfg);

            Button btnDataDir = MakeNavButton("Buka Folder Data", BrushHex("#14FFFFFF"), "#26FFFFFF", "#E2E8F0", delegate { OpenFolder(Directory.Exists(DataDir) ? DataDir : AppDir); });
            sideBody.Children.Add(btnDataDir);

            sideBody.Children.Add(new Border { Height = 1, Background = BrushHex("#1E3A5F"), Margin = new Thickness(0, 8, 0, 8) });

            UpdateBtn = MakeNavButton("Cek Pembaruan", BrushHex("#14FFFFFF"), "#26FFFFFF", "#E2E8F0", delegate { OnUpdateButtonClick(); });
            UpdateBtn.Margin = new Thickness(0, 0, 0, 7);
            sideBody.Children.Add(UpdateBtn);

            Button btnUninstall = MakeNavButton("Hapus Aplikasi (Uninstall)", BrushHex("#24EF4444"), "#40EF4444", "#FCA5A5", delegate { UninstallAppAction(); });
            btnUninstall.BorderBrush = BrushHex("#44EF4444");
            sideBody.Children.Add(btnUninstall);

            return sidebar;
        }

        private static Border BuildTopBar()
        {
            Border topBar = new Border
            {
                Background = WhiteB, BorderBrush = Slate200, BorderThickness = new Thickness(0, 0, 0, 1),
                CornerRadius = new CornerRadius(0, 13, 0, 0), Padding = new Thickness(18, 12, 14, 12)
            };
            topBar.MouseLeftButtonDown += OnDragMoveMouseDown;

            Grid topGrid = new Grid();
            topGrid.ColumnDefinitions.Add(new ColumnDefinition { Width = new GridLength(1, GridUnitType.Star) });
            topGrid.ColumnDefinitions.Add(new ColumnDefinition { Width = GridLength.Auto });
            topBar.Child = topGrid;

            StackPanel topTitles = new StackPanel { VerticalAlignment = VerticalAlignment.Center };
            Grid.SetColumn(topTitles, 0);
            topGrid.Children.Add(topTitles);
            topTitles.Children.Add(new TextBlock { Text = "Pusat Kontrol Server", FontSize = 15, FontWeight = FontWeights.Bold, Foreground = Slate900 });
            topTitles.Children.Add(new TextBlock { Text = "Kelola web server, WhatsApp, & akses online dari satu layar", FontSize = 11, Foreground = Slate500, Margin = new Thickness(0, 1, 0, 0) });

            StackPanel winControls = new StackPanel { Orientation = Orientation.Horizontal, VerticalAlignment = VerticalAlignment.Center };
            Grid.SetColumn(winControls, 1);
            topGrid.Children.Add(winControls);

            Button btnRefresh = MakeStyledButton("Segarkan", "#F8FAFC", "#EFF6FF", "#E2E8F0", "#475569", "#CBD5E1", 28, 11.5, 10, delegate
            {
                RefreshStatuses();
                SetFeedback(string.Format("Status diperbarui ({0}).", DateTime.Now.ToString("HH:mm:ss")), "#475569", "#64748B");
            });
            btnRefresh.Margin = new Thickness(0, 0, 8, 0);
            winControls.Children.Add(btnRefresh);

            Button btnMin = MakeWindowChromeButton("—", "#F1F5F9", "#E2E8F0", "#475569", "#0F172A", "Sembunyikan ke System Tray", delegate { HideToTray(false); });
            btnMin.Margin = new Thickness(0, 0, 4, 0);
            winControls.Children.Add(btnMin);

            Button btnClose = MakeWindowChromeButton("✕", "#F1F5F9", "#EF4444", "#475569", "#FFFFFF", "Tutup ke System Tray", delegate { HideToTray(true); });
            winControls.Children.Add(btnClose);

            return topBar;
        }

        private static Border BuildFooter()
        {
            Border footer = new Border
            {
                Background = WhiteB, BorderBrush = Slate200, BorderThickness = new Thickness(0, 1, 0, 0),
                CornerRadius = new CornerRadius(0, 0, 13, 0), Padding = new Thickness(18, 9, 18, 9)
            };

            Grid footGrid = new Grid();
            footGrid.ColumnDefinitions.Add(new ColumnDefinition { Width = GridLength.Auto });
            footGrid.ColumnDefinitions.Add(new ColumnDefinition { Width = new GridLength(1, GridUnitType.Star) });
            footGrid.ColumnDefinitions.Add(new ColumnDefinition { Width = GridLength.Auto });
            footer.Child = footGrid;

            FeedbackDot = new Ellipse { Width = 8, Height = 8, Fill = BrushHex("#16A34A"), VerticalAlignment = VerticalAlignment.Center, Margin = new Thickness(0, 0, 8, 0) };
            Grid.SetColumn(FeedbackDot, 0);
            footGrid.Children.Add(FeedbackDot);

            FeedbackText = new TextBlock { Text = "Siap. Klik salah satu tombol untuk mengelola server SIPANDA.", FontSize = 11.5, Foreground = Slate600, TextTrimming = TextTrimming.CharacterEllipsis, VerticalAlignment = VerticalAlignment.Center };
            Grid.SetColumn(FeedbackText, 1);
            footGrid.Children.Add(FeedbackText);

            TextBlock trayHint = new TextBlock { Text = "Klik [✕] sembunyikan ke System Tray", FontSize = 11, Foreground = Slate400, Margin = new Thickness(12, 0, 0, 0), VerticalAlignment = VerticalAlignment.Center };
            Grid.SetColumn(trayHint, 2);
            footGrid.Children.Add(trayHint);

            return footer;
        }

        private static StackPanel BuildDashboardCards()
        {
            StackPanel dashBody = new StackPanel { Margin = new Thickness(16, 14, 16, 14) };

            Grid row1Cards = new Grid { Margin = new Thickness(0, 0, 0, 12) };
            row1Cards.ColumnDefinitions.Add(new ColumnDefinition { Width = new GridLength(1, GridUnitType.Star) });
            row1Cards.ColumnDefinitions.Add(new ColumnDefinition { Width = new GridLength(12, GridUnitType.Pixel) });
            row1Cards.ColumnDefinitions.Add(new ColumnDefinition { Width = new GridLength(1, GridUnitType.Star) });
            dashBody.Children.Add(row1Cards);

            StackPanel webContent;
            Border cardWeb = MakeDashCard("WEB", "#EEF2FF", "#4F46E5", "Web Server", "Apache 2.4 / Laravel", out WebBadge, out WebBadgeText, out webContent);
            Grid.SetColumn(cardWeb, 0);
            row1Cards.Children.Add(cardWeb);

            Grid webBtnRow = MakeStarRow(new double[] { 1, 8, 1, 8, 1 }, new bool[] { true, false, true, false, true });
            webBtnRow.Children.Add(MakeCol(MakeStyledButton("Mulai", "#16A34A", "#15803D", "#166534", "#FFFFFF", "#16A34A", 32, 12, 8, delegate { StartWebAction(); }), 0));
            webBtnRow.Children.Add(MakeCol(MakeStyledButton("Hentikan", "#FEF2F2", "#FEE2E2", "#FECACA", "#DC2626", "#FCA5A5", 32, 12, 8, delegate { StopWebAction(); }), 2));
            webBtnRow.Children.Add(MakeCol(MakeStyledButton("Restart", "#FFFFFF", "#F8FAFC", "#F1F5F9", "#1E293B", "#CBD5E1", 32, 12, 8, delegate { RestartWebAction(); }), 4));
            webContent.Children.Add(webBtnRow);

            StackPanel waContent;
            Border cardWa = MakeDashCard("WA", "#ECFDF5", "#059669", "Notifikasi WA", "Gateway Port 3721", out WaBadge, out WaBadgeText, out waContent);
            Grid.SetColumn(cardWa, 2);
            row1Cards.Children.Add(cardWa);

            Grid waBtnRow = MakeStarRow(new double[] { 1.35, 8, 1 }, new bool[] { true, false, true });
            waBtnRow.Children.Add(MakeCol(MakeStyledButton("Jalankan & Scan QR", "#16A34A", "#15803D", "#166534", "#FFFFFF", "#16A34A", 32, 12, 8, delegate { StartWaAction(); }), 0));
            waBtnRow.Children.Add(MakeCol(MakeStyledButton("Hentikan WA", "#FEF2F2", "#FEE2E2", "#FECACA", "#DC2626", "#FCA5A5", 32, 12, 8, delegate { StopWaAction(); }), 2));
            waContent.Children.Add(waBtnRow);

            StackPanel cfContent;
            Border cardCf = MakeDashCard("NET", "#EFF6FF", "#2563EB", "Link Online Antar-Jaringan (Cloudflare Tunnel)", "Untuk PC Pos Jaga P2U & Kasubsi Keamanan beda jaringan / Wi-Fi", out CfBadge, out CfBadgeText, out cfContent);
            cardCf.Margin = new Thickness(0, 0, 0, 12);
            dashBody.Children.Add(cardCf);

            Border urlBar = new Border { Background = Slate50, BorderBrush = BrushHex("#CBD5E1"), BorderThickness = new Thickness(1), CornerRadius = new CornerRadius(8), Padding = new Thickness(10, 4, 4, 4), Margin = new Thickness(0, 0, 0, 10) };
            cfContent.Children.Add(urlBar);

            Grid urlBarGrid = new Grid();
            urlBarGrid.ColumnDefinitions.Add(new ColumnDefinition { Width = new GridLength(1, GridUnitType.Star) });
            urlBarGrid.ColumnDefinitions.Add(new ColumnDefinition { Width = GridLength.Auto });
            urlBar.Child = urlBarGrid;

            CfUrlBox = new System.Windows.Controls.TextBox { Text = "(Link online belum aktif)", IsReadOnly = true, BorderThickness = new Thickness(0), Background = Brushes.Transparent, Foreground = Slate800, FontFamily = new FontFamily("Consolas"), FontSize = 11.5, VerticalAlignment = VerticalAlignment.Center };
            Grid.SetColumn(CfUrlBox, 0);
            urlBarGrid.Children.Add(CfUrlBox);

            Button btnCopyInline = MakeStyledButton("Salin Link", "#FFFFFF", "#F1F5F9", "#E2E8F0", "#1E293B", "#CBD5E1", 26, 11.5, 10, delegate { CopyTunnelAction(); });
            Grid.SetColumn(btnCopyInline, 1);
            urlBarGrid.Children.Add(btnCopyInline);

            Grid cfBtnRow = MakeStarRow(new double[] { 1.1, 8, 1, 8, 1.3 }, new bool[] { true, false, true, false, true });
            cfBtnRow.Children.Add(MakeCol(MakeStyledButton("Aktifkan Link", "#2563EB", "#1D4ED8", "#1E40AF", "#FFFFFF", "#2563EB", 32, 12, 8, delegate { StartTunnelAction(); }), 0));
            cfBtnRow.Children.Add(MakeCol(MakeStyledButton("Matikan Link", "#FEF2F2", "#FEE2E2", "#FECACA", "#DC2626", "#FCA5A5", 32, 12, 8, delegate { StopTunnelAction(); }), 2));
            cfBtnRow.Children.Add(MakeCol(MakeStyledButton("Bagikan via WA Web", "#4F46E5", "#4338CA", "#3730A3", "#FFFFFF", "#4F46E5", 32, 12, 8, delegate { ShareTunnelWaAction(); }), 4));
            cfContent.Children.Add(cfBtnRow);

            dashBody.Children.Add(new TextBlock { Text = "PEMELIHARAAN & PEMULIHAN SISTEM", FontSize = 10.5, FontWeight = FontWeights.Bold, Foreground = Slate500, Margin = new Thickness(2, 0, 0, 8) });

            Grid row3Tiles = MakeStarRow(new double[] { 1, 10, 1, 10, 1 }, new bool[] { true, false, true, false, true });
            dashBody.Children.Add(row3Tiles);

            row3Tiles.Children.Add(MakeCol(MakeActionTile("Perbaiki Sistem", "Diagnosa & pulihkan", "#EEF2FF", "#4F46E5", "FIX", delegate { RunBatch(System.IO.Path.Combine(ToolsDir, "perbaiki-sipanda.bat"), ToolsDir); }), 0));
            row3Tiles.Children.Add(MakeCol(MakeActionTile("Pulihkan Backup", "Restore database SQLite", "#ECFDF5", "#059669", "DB", delegate { RunBatch(System.IO.Path.Combine(ToolsDir, "pulihkan-backup.bat"), ToolsDir); }), 2));
            row3Tiles.Children.Add(MakeCol(MakeActionTile("Kirim Diagnosa", "Ekspor paket log bantuan", "#FFFBEB", "#D97706", "LOG", delegate { RunBatch(System.IO.Path.Combine(ToolsDir, "kirim-diagnosa.bat"), ToolsDir); }), 4));

            return dashBody;
        }

        private static void OnDragMoveMouseDown(object sender, MouseButtonEventArgs e)
        {
            if (e.ChangedButton != MouseButton.Left) return;
            DependencyObject src = e.OriginalSource as DependencyObject;
            while (src != null)
            {
                if (src is Button || src is System.Windows.Controls.TextBox) return;
                src = VisualTreeHelper.GetParent(src);
            }
            try { MainWin.DragMove(); } catch { }
        }

        private static void HideToTray(bool showBalloon)
        {
            if (MainWin == null) return;
            MainWin.ShowInTaskbar = false;
            MainWin.Hide();
            if (showBalloon && !TrayTipShown && TrayIcon != null)
            {
                TrayTipShown = true;
                TrayIcon.ShowBalloonTip(2500, "SIPANDA Panel Kontrol", "Panel masih aktif di System Tray. Klik kanan ikon untuk menu cepat.", WinForms.ToolTipIcon.Info);
            }
        }

        private static TextBlock MakeLogoFallback()
        {
            TextBlock tb = new TextBlock();
            tb.Text = "S";
            tb.FontSize = 24;
            tb.FontWeight = FontWeights.Bold;
            tb.Foreground = WhiteB;
            tb.HorizontalAlignment = HorizontalAlignment.Center;
            tb.VerticalAlignment = VerticalAlignment.Center;
            return tb;
        }

        private static Grid MakeSideStatusRow(string label, out Ellipse dot, out TextBlock statusTb, double bottomMargin)
        {
            Grid g = new Grid();
            g.Margin = new Thickness(0, 0, 0, bottomMargin);
            g.ColumnDefinitions.Add(new ColumnDefinition { Width = new GridLength(1, GridUnitType.Star) });
            g.ColumnDefinitions.Add(new ColumnDefinition { Width = GridLength.Auto });
            g.ColumnDefinitions.Add(new ColumnDefinition { Width = GridLength.Auto });

            TextBlock lbl = new TextBlock();
            lbl.Text = label;
            lbl.FontSize = 11.5;
            lbl.Foreground = BrushHex("#CBD5E1");
            lbl.VerticalAlignment = VerticalAlignment.Center;
            Grid.SetColumn(lbl, 0);
            g.Children.Add(lbl);

            dot = new Ellipse();
            dot.Width = 7;
            dot.Height = 7;
            dot.Fill = BrushHex("#94A3B8");
            dot.VerticalAlignment = VerticalAlignment.Center;
            dot.Margin = new Thickness(0, 0, 5, 0);
            Grid.SetColumn(dot, 1);
            g.Children.Add(dot);

            statusTb = new TextBlock();
            statusTb.Text = "Memeriksa...";
            statusTb.FontSize = 11;
            statusTb.FontWeight = FontWeights.SemiBold;
            statusTb.Foreground = WhiteB;
            statusTb.VerticalAlignment = VerticalAlignment.Center;
            Grid.SetColumn(statusTb, 2);
            g.Children.Add(statusTb);

            return g;
        }

        private static ControlTemplate BuildButtonTemplate(
            double cornerRadius,
            Thickness padding,
            HorizontalAlignment contentAlign,
            string hoverBgHex,
            string pressedBgHex,
            string hoverBorderHex,
            string hoverFgHex,
            bool useOpacityOnPress)
        {
            ControlTemplate tpl = new ControlTemplate(typeof(Button));
            FrameworkElementFactory bd = new FrameworkElementFactory(typeof(Border));
            bd.Name = "bd";
            bd.SetValue(Border.BackgroundProperty, new TemplateBindingExtension(Button.BackgroundProperty));
            bd.SetValue(Border.BorderBrushProperty, new TemplateBindingExtension(Button.BorderBrushProperty));
            bd.SetValue(Border.BorderThicknessProperty, new TemplateBindingExtension(Button.BorderThicknessProperty));
            bd.SetValue(Border.CornerRadiusProperty, new CornerRadius(cornerRadius));
            bd.SetValue(Border.PaddingProperty, padding);

            FrameworkElementFactory cp = new FrameworkElementFactory(typeof(ContentPresenter));
            cp.SetValue(ContentPresenter.HorizontalAlignmentProperty, contentAlign);
            cp.SetValue(ContentPresenter.VerticalAlignmentProperty, VerticalAlignment.Center);
            bd.AppendChild(cp);
            tpl.VisualTree = bd;

            Trigger hoverTrig = new Trigger { Property = UIElement.IsMouseOverProperty, Value = true };
            hoverTrig.Setters.Add(new Setter(Border.BackgroundProperty, BrushHex(hoverBgHex), "bd"));
            if (!string.IsNullOrEmpty(hoverBorderHex)) hoverTrig.Setters.Add(new Setter(Border.BorderBrushProperty, BrushHex(hoverBorderHex), "bd"));
            if (!string.IsNullOrEmpty(hoverFgHex)) hoverTrig.Setters.Add(new Setter(Control.ForegroundProperty, BrushHex(hoverFgHex)));
            tpl.Triggers.Add(hoverTrig);

            Trigger pressTrig = new Trigger { Property = System.Windows.Controls.Primitives.ButtonBase.IsPressedProperty, Value = true };
            if (useOpacityOnPress)
            {
                pressTrig.Setters.Add(new Setter(UIElement.OpacityProperty, 0.85, "bd"));
            }
            else if (!string.IsNullOrEmpty(pressedBgHex))
            {
                pressTrig.Setters.Add(new Setter(Border.BackgroundProperty, BrushHex(pressedBgHex), "bd"));
            }
            tpl.Triggers.Add(pressTrig);

            return tpl;
        }

        private static Button MakeNavButton(string text, Brush bgBrush, string hoverHex, string fgHex, RoutedEventHandler onClick)
        {
            Button b = new Button
            {
                Content = text, Height = 33, FontSize = 12, FontWeight = FontWeights.SemiBold,
                Background = bgBrush, Foreground = BrushHex(fgHex), BorderBrush = BrushHex("#24FFFFFF"),
                BorderThickness = new Thickness(1), HorizontalContentAlignment = HorizontalAlignment.Left,
                Cursor = Cursors.Hand,
                Template = BuildButtonTemplate(8, new Thickness(12, 0, 12, 0), HorizontalAlignment.Left, hoverHex, null, null, null, true)
            };
            if (onClick != null) b.Click += onClick;
            return b;
        }

        private static Button MakeWindowChromeButton(string glyph, string bgHex, string hoverBgHex, string fgHex, string hoverFgHex, string tooltip, RoutedEventHandler onClick)
        {
            Button b = new Button
            {
                Content = glyph, Width = 28, Height = 28, FontSize = 12, FontWeight = FontWeights.Bold,
                Background = BrushHex(bgHex), Foreground = BrushHex(fgHex), BorderThickness = new Thickness(0),
                ToolTip = tooltip, Cursor = Cursors.Hand,
                Template = BuildButtonTemplate(7, new Thickness(0), HorizontalAlignment.Center, hoverBgHex, null, null, hoverFgHex, false)
            };
            if (onClick != null) b.Click += onClick;
            return b;
        }

        private static Border MakeDashCard(string iconTag, string iconBgHex, string iconFgHex, string title, string subtitle, out Border badge, out TextBlock badgeText, out StackPanel content)
        {
            Border card = new Border();
            card.Background = WhiteB;
            card.BorderBrush = Slate200;
            card.BorderThickness = new Thickness(1);
            card.CornerRadius = new CornerRadius(11);
            card.Padding = new Thickness(14, 13, 14, 14);

            DropShadowEffect shadow = new DropShadowEffect();
            shadow.BlurRadius = 10;
            shadow.ShadowDepth = 2;
            shadow.Direction = 270;
            shadow.Opacity = 0.04;
            shadow.Color = Colors.Black;
            card.Effect = shadow;

            StackPanel stack = new StackPanel();
            card.Child = stack;

            Grid topRow = new Grid();
            topRow.Margin = new Thickness(0, 0, 0, 12);
            topRow.ColumnDefinitions.Add(new ColumnDefinition { Width = GridLength.Auto });
            topRow.ColumnDefinitions.Add(new ColumnDefinition { Width = new GridLength(1, GridUnitType.Star) });
            topRow.ColumnDefinitions.Add(new ColumnDefinition { Width = GridLength.Auto });
            stack.Children.Add(topRow);

            Border iconBox = new Border();
            iconBox.Width = 32;
            iconBox.Height = 32;
            iconBox.CornerRadius = new CornerRadius(8);
            iconBox.Background = BrushHex(iconBgHex);
            iconBox.VerticalAlignment = VerticalAlignment.Center;
            iconBox.Margin = new Thickness(0, 0, 10, 0);
            TextBlock iconTb = new TextBlock();
            iconTb.Text = iconTag;
            iconTb.FontSize = 10;
            iconTb.FontWeight = FontWeights.Bold;
            iconTb.Foreground = BrushHex(iconFgHex);
            iconTb.HorizontalAlignment = HorizontalAlignment.Center;
            iconTb.VerticalAlignment = VerticalAlignment.Center;
            iconBox.Child = iconTb;
            Grid.SetColumn(iconBox, 0);
            topRow.Children.Add(iconBox);

            StackPanel titleStack = new StackPanel();
            titleStack.VerticalAlignment = VerticalAlignment.Center;
            Grid.SetColumn(titleStack, 1);
            topRow.Children.Add(titleStack);

            TextBlock titleTb = new TextBlock();
            titleTb.Text = title;
            titleTb.FontSize = 12.5;
            titleTb.FontWeight = FontWeights.Bold;
            titleTb.Foreground = Slate900;
            titleTb.TextTrimming = TextTrimming.CharacterEllipsis;
            titleStack.Children.Add(titleTb);

            TextBlock subTb = new TextBlock();
            subTb.Text = subtitle;
            subTb.FontSize = 10.5;
            subTb.Foreground = Slate500;
            subTb.TextTrimming = TextTrimming.CharacterEllipsis;
            titleStack.Children.Add(subTb);

            badge = new Border();
            badge.CornerRadius = new CornerRadius(10);
            badge.Padding = new Thickness(9, 3, 9, 3);
            badge.Background = Slate100;
            badge.VerticalAlignment = VerticalAlignment.Center;
            badge.Margin = new Thickness(8, 0, 0, 0);
            Grid.SetColumn(badge, 2);
            topRow.Children.Add(badge);

            badgeText = new TextBlock();
            badgeText.FontSize = 10.5;
            badgeText.FontWeight = FontWeights.Bold;
            badgeText.Foreground = Slate500;
            badge.Child = badgeText;

            content = stack;
            return card;
        }

        private static Button MakeActionTile(string title, string desc, string iconBgHex, string iconFgHex, string iconTag, RoutedEventHandler onClick)
        {
            Button b = new Button();
            b.Background = WhiteB;
            b.BorderBrush = Slate200;
            b.BorderThickness = new Thickness(1);
            b.Cursor = Cursors.Hand;

            Grid tileGrid = new Grid();
            tileGrid.ColumnDefinitions.Add(new ColumnDefinition { Width = GridLength.Auto });
            tileGrid.ColumnDefinitions.Add(new ColumnDefinition { Width = new GridLength(1, GridUnitType.Star) });

            Border tagBox = new Border();
            tagBox.Width = 30;
            tagBox.Height = 30;
            tagBox.CornerRadius = new CornerRadius(7);
            tagBox.Background = BrushHex(iconBgHex);
            tagBox.VerticalAlignment = VerticalAlignment.Center;
            tagBox.Margin = new Thickness(0, 0, 9, 0);
            TextBlock tagTb = new TextBlock();
            tagTb.Text = iconTag;
            tagTb.FontSize = 9.5;
            tagTb.FontWeight = FontWeights.Bold;
            tagTb.Foreground = BrushHex(iconFgHex);
            tagTb.HorizontalAlignment = HorizontalAlignment.Center;
            tagTb.VerticalAlignment = VerticalAlignment.Center;
            tagBox.Child = tagTb;
            Grid.SetColumn(tagBox, 0);
            tileGrid.Children.Add(tagBox);

            StackPanel txt = new StackPanel();
            txt.VerticalAlignment = VerticalAlignment.Center;
            Grid.SetColumn(txt, 1);
            tileGrid.Children.Add(txt);

            TextBlock t1 = new TextBlock();
            t1.Text = title;
            t1.FontSize = 12;
            t1.FontWeight = FontWeights.SemiBold;
            t1.Foreground = Slate900;
            txt.Children.Add(t1);

            TextBlock t2 = new TextBlock();
            t2.Text = desc;
            t2.FontSize = 10;
            t2.Foreground = Slate500;
            t2.TextTrimming = TextTrimming.CharacterEllipsis;
            txt.Children.Add(t2);

            b.Content = tileGrid;
            b.Template = BuildButtonTemplate(10, new Thickness(11, 10, 11, 10), HorizontalAlignment.Stretch, "#F8FAFC", "#F1F5F9", "#94A3B8", null, false);
            if (onClick != null) b.Click += onClick;
            return b;
        }

        private static Grid MakeStarRow(double[] values, bool[] isStar)
        {
            Grid g = new Grid();
            for (int i = 0; i < values.Length; i++)
            {
                g.ColumnDefinitions.Add(new ColumnDefinition
                {
                    Width = new GridLength(values[i], isStar[i] ? GridUnitType.Star : GridUnitType.Pixel)
                });
            }
            return g;
        }

        private static UIElement MakeCol(UIElement el, int col)
        {
            Grid.SetColumn(el, col);
            return el;
        }

        private static Button MakeStyledButton(
            string text,
            string bgHex,
            string hoverBgHex,
            string pressedBgHex,
            string fgHex,
            string borderHex,
            double height,
            double fontSize,
            double horizPad,
            RoutedEventHandler onClick)
        {
            Button b = new Button
            {
                Content = text, Height = height, FontSize = fontSize, FontWeight = FontWeights.SemiBold,
                Background = BrushHex(bgHex), Foreground = BrushHex(fgHex), BorderBrush = BrushHex(borderHex),
                BorderThickness = new Thickness(1), Cursor = Cursors.Hand,
                Template = BuildButtonTemplate(7, new Thickness(horizPad, 0, horizPad, 0), HorizontalAlignment.Center, hoverBgHex, pressedBgHex, null, null, false)
            };
            if (onClick != null) b.Click += onClick;
            return b;
        }

        private static void BuildTray(Drawing.Icon appIcon)
        {
            TrayMenu = new WinForms.ContextMenuStrip();

            WinForms.ToolStripMenuItem miOpen = new WinForms.ToolStripMenuItem("Buka Panel Kontrol");
            miOpen.Font = new Drawing.Font("Segoe UI", 9F, Drawing.FontStyle.Bold);
            miOpen.Click += delegate { RestoreFromTray(); };

            WinForms.ToolStripMenuItem miWeb = new WinForms.ToolStripMenuItem("Buka Website SIPANDA");
            miWeb.Click += delegate { OpenBrowser(GetBaseUrl(CurrentPort)); };

            WinForms.ToolStripMenuItem miScan = new WinForms.ToolStripMenuItem("Buka Layar Scan P2U");
            miScan.Click += delegate { OpenBrowser(GetBaseUrl(CurrentPort) + "/scan"); };

            WinForms.ToolStripMenuItem miCf = new WinForms.ToolStripMenuItem("Aktifkan Link Online (Cloudflare)");
            miCf.Click += delegate { StartTunnelAction(); };

            WinForms.ToolStripMenuItem miWa = new WinForms.ToolStripMenuItem("Jalankan Layanan WhatsApp");
            miWa.Click += delegate { StartWaAction(); };

            WinForms.ToolStripMenuItem miExit = new WinForms.ToolStripMenuItem("Keluar dari Panel Kontrol");
            miExit.Click += delegate { ShutdownPanel(); };

            TrayMenu.Items.AddRange(new WinForms.ToolStripItem[]
            {
                miOpen,
                new WinForms.ToolStripSeparator(),
                miWeb,
                miScan,
                miCf,
                miWa,
                new WinForms.ToolStripSeparator(),
                miExit
            });

            TrayIcon = new WinForms.NotifyIcon();
            TrayIcon.Icon = appIcon;
            TrayIcon.Text = "Panel Kontrol SIPANDA — Lapas Kelas II Banjarmasin";
            TrayIcon.ContextMenuStrip = TrayMenu;
            TrayIcon.Visible = !SmokeTest;

            TrayIcon.MouseClick += delegate(object s, WinForms.MouseEventArgs e)
            {
                if (e.Button == WinForms.MouseButtons.Left) RestoreFromTray();
            };
            TrayIcon.MouseDoubleClick += delegate(object s, WinForms.MouseEventArgs e)
            {
                if (e.Button == WinForms.MouseButtons.Left) RestoreFromTray();
            };
        }

        private static void RestoreFromTray()
        {
            if (MainWin == null) return;
            MainWin.ShowInTaskbar = true;
            MainWin.Show();
            MainWin.WindowState = WindowState.Normal;
            MainWin.Activate();
        }

        private static void CleanupResources()
        {
            try { if (RefreshTimer != null) RefreshTimer.Stop(); } catch { }
            try
            {
                if (TrayIcon != null)
                {
                    TrayIcon.Visible = false;
                    TrayIcon.Dispose();
                    TrayIcon = null;
                }
            }
            catch { }
            try { if (TrayMenu != null) { TrayMenu.Dispose(); TrayMenu = null; } } catch { }
            try { if (MainWin != null) MainWin.Close(); } catch { }
            try
            {
                if (AppMutex != null)
                {
                    AppMutex.ReleaseMutex();
                    AppMutex.Dispose();
                    AppMutex = null;
                }
            }
            catch { }
        }

        private static void ShutdownPanel()
        {
            AllowExit = true;
            CleanupResources();
            if (System.Windows.Application.Current != null)
            {
                System.Windows.Application.Current.Shutdown();
            }
        }

        private static void RenderToPng(Window win, FrameworkElement target, string path, double minW, double minH)
        {
            string dir = System.IO.Path.GetDirectoryName(path);
            if (!string.IsNullOrEmpty(dir) && !Directory.Exists(dir)) Directory.CreateDirectory(dir);

            win.WindowStartupLocation = WindowStartupLocation.Manual;
            win.Left = -3200;
            win.Top = -3200;
            win.Show();
            win.UpdateLayout();

            DispatcherFrame frame = new DispatcherFrame();
            Dispatcher.CurrentDispatcher.BeginInvoke(DispatcherPriority.Render, new Action(delegate { frame.Continue = false; }));
            Dispatcher.PushFrame(frame);

            PresentationSource src = PresentationSource.FromVisual(win);
            double dpiX = 96.0, dpiY = 96.0;
            if (src != null && src.CompositionTarget != null)
            {
                dpiX = 96.0 * src.CompositionTarget.TransformToDevice.M11;
                dpiY = 96.0 * src.CompositionTarget.TransformToDevice.M22;
            }

            int pxW = Math.Max((int)minW, (int)Math.Ceiling(target.ActualWidth * (dpiX / 96.0)));
            int pxH = Math.Max((int)minH, (int)Math.Ceiling(target.ActualHeight * (dpiY / 96.0)));

            RenderTargetBitmap rtb = new RenderTargetBitmap(pxW, pxH, dpiX, dpiY, PixelFormats.Pbgra32);
            rtb.Render(target);
            PngBitmapEncoder enc = new PngBitmapEncoder();
            enc.Frames.Add(BitmapFrame.Create(rtb));
            using (FileStream fs = new FileStream(path, FileMode.Create, FileAccess.Write))
            {
                enc.Save(fs);
            }
        }

        private static void CaptureWindowScreenshot(string path)
        {
            MainWin.ShowInTaskbar = false;
            RenderToPng(MainWin, OuterHost, path, 910, 580);
            MainWin.Hide();
        }

        // ── REFRESH STATUS ────────────────────────────────────────────────────────
        private class StatusSnapshot
        {
            public int Port;
            public string WebBadge = "● TERHENTI";
            public string WebBg = "#FEE2E2";
            public string WebFg = "#B91C1C";
            public string SideWeb = "Terhenti";
            public string SideWebDot = "#F87171";
            public string SideWebFg = "#FECACA";

            public string WaBadge = "● TERHENTI";
            public string WaBg = "#FEE2E2";
            public string WaFg = "#B91C1C";
            public string SideWa = "Terhenti";
            public string SideWaDot = "#F87171";
            public string SideWaFg = "#FECACA";

            public bool CfRunning;
            public string TunnelUrl = "";
        }

        private static StatusSnapshot CollectStatusSnapshot()
        {
            StatusSnapshot snap = new StatusSnapshot();
            snap.Port = DetectPort();

            ServiceControllerStatus? svcStatus = null;
            using (ServiceController svc = GetSipandaService())
            {
                if (svc != null)
                {
                    try { svcStatus = svc.Status; } catch { }
                }
            }

            bool webListening = IsLocalPortOpen(snap.Port, 120);
            if (svcStatus == ServiceControllerStatus.Running)
            {
                snap.WebBadge = string.Format("● AKTIF :{0}", snap.Port);
                snap.WebBg = "#DCFCE7"; snap.WebFg = "#15803D";
                snap.SideWeb = string.Format("Aktif :{0}", snap.Port);
                snap.SideWebDot = "#4ADE80"; snap.SideWebFg = "#DCFCE7";
            }
            else if (webListening)
            {
                snap.WebBadge = string.Format("● AKTIF DEV :{0}", snap.Port);
                snap.WebBg = "#DCFCE7"; snap.WebFg = "#15803D";
                snap.SideWeb = string.Format("Dev :{0}", snap.Port);
                snap.SideWebDot = "#4ADE80"; snap.SideWebFg = "#DCFCE7";
            }

            if (IsLocalPortOpen(3721, 150))
            {
                try
                {
                    Dictionary<string, object> dict = FetchWaJson("http://127.0.0.1:3721/status", ReadWaApiKey(), 1500);
                    string st = (dict != null && dict.ContainsKey("status") && dict["status"] != null) ? dict["status"].ToString() : "";
                    bool hasQr = (dict != null && dict.ContainsKey("has_qr") && dict["has_qr"] is bool) ? (bool)dict["has_qr"] : false;

                    if (st == "connected")
                    {
                        snap.WaBadge = "● TERHUBUNG"; snap.WaBg = "#DCFCE7"; snap.WaFg = "#15803D";
                        snap.SideWa = "Terhubung"; snap.SideWaDot = "#4ADE80"; snap.SideWaFg = "#DCFCE7";
                    }
                    else if (st == "qr_pending" || hasQr)
                    {
                        snap.WaBadge = "● SCAN QR"; snap.WaBg = "#FEF3C7"; snap.WaFg = "#B45309";
                        snap.SideWa = "Scan QR"; snap.SideWaDot = "#FBBF24"; snap.SideWaFg = "#FEF3C7";
                    }
                    else
                    {
                        snap.WaBadge = string.Format("● AKTIF ({0})", st); snap.WaBg = "#FEF3C7"; snap.WaFg = "#B45309";
                        snap.SideWa = "Aktif"; snap.SideWaDot = "#FBBF24"; snap.SideWaFg = "#FEF3C7";
                    }
                }
                catch
                {
                    snap.WaBadge = "● CEK GATEWAY"; snap.WaBg = "#FEF3C7"; snap.WaFg = "#B45309";
                    snap.SideWa = "Aktif"; snap.SideWaDot = "#FBBF24"; snap.SideWaFg = "#FEF3C7";
                }
            }

            snap.CfRunning = IsProcessRunning("cloudflared");
            snap.TunnelUrl = ReadActiveTunnelUrl();
            return snap;
        }

        private static void ApplyStatusSnapshot(StatusSnapshot snap)
        {
            if (snap == null) return;
            CurrentPort = snap.Port;
            SetBadge(WebBadge, WebBadgeText, snap.WebBadge, snap.WebBg, snap.WebFg);
            SetSideStatus(SideWebDot, SideWebStatus, snap.SideWeb, snap.SideWebDot, snap.SideWebFg);

            SetBadge(WaBadge, WaBadgeText, snap.WaBadge, snap.WaBg, snap.WaFg);
            SetSideStatus(SideWaDot, SideWaStatus, snap.SideWa, snap.SideWaDot, snap.SideWaFg);

            if (snap.CfRunning && !string.IsNullOrEmpty(snap.TunnelUrl))
            {
                CurrentTunnelUrl = snap.TunnelUrl;
                SetBadge(CfBadge, CfBadgeText, "● AKTIF", "#DCFCE7", "#15803D");
                SetSideStatus(SideCfDot, SideCfStatus, "Aktif", "#4ADE80", "#DCFCE7");
                if (CfUrlBox.Text != snap.TunnelUrl) CfUrlBox.Text = snap.TunnelUrl;
            }
            else if (snap.CfRunning)
            {
                CurrentTunnelUrl = "";
                SetBadge(CfBadge, CfBadgeText, "● MENGHUBUNGKAN...", "#FEF3C7", "#B45309");
                SetSideStatus(SideCfDot, SideCfStatus, "Menghubungkan", "#FBBF24", "#FEF3C7");
            }
            else
            {
                CurrentTunnelUrl = "";
                SetBadge(CfBadge, CfBadgeText, "● NONAKTIF", "#F1F5F9", "#475569");
                SetSideStatus(SideCfDot, SideCfStatus, "Nonaktif", "#94A3B8", "#CBD5E1");
                CfUrlBox.Text = "(Link online belum aktif)";
            }
        }

        private static void RefreshStatuses()
        {
            if (SmokeTest)
            {
                ApplyStatusSnapshot(CollectStatusSnapshot());
                return;
            }

            if (Interlocked.CompareExchange(ref RefreshBusy, 1, 0) != 0)
            {
                return;
            }

            ThreadPool.QueueUserWorkItem(delegate
            {
                try
                {
                    StatusSnapshot snap = CollectStatusSnapshot();
                    if (MainWin != null)
                    {
                        MainWin.Dispatcher.BeginInvoke(new Action(delegate
                        {
                            ApplyStatusSnapshot(snap);
                        }));
                    }
                }
                catch { }
                finally
                {
                    Interlocked.Exchange(ref RefreshBusy, 0);
                }
            });
        }

        private static void SetBadge(Border b, TextBlock tb, string text, string bgHex, string fgHex)
        {
            b.Background = BrushHex(bgHex);
            tb.Foreground = BrushHex(fgHex);
            tb.Text = text;
        }

        private static void SetSideStatus(Ellipse dot, TextBlock tb, string text, string dotHex, string fgHex)
        {
            dot.Fill = BrushHex(dotHex);
            tb.Foreground = BrushHex(fgHex);
            tb.Text = text;
        }

        private static void SetFeedback(string msg, string fgHex, string dotHex)
        {
            if (FeedbackText == null) return;
            FeedbackText.Text = msg;
            FeedbackText.Foreground = BrushHex(fgHex);
            if (FeedbackDot != null) FeedbackDot.Fill = BrushHex(dotHex);
        }

        private static void DispatchFeedback(string msg, string fgHex, bool refreshAfter)
        {
            MainWin.Dispatcher.BeginInvoke(new Action(delegate
            {
                SetFeedback(msg, fgHex, fgHex);
                if (refreshAfter) RefreshStatuses();
            }));
        }

        // ── AKSI TOMBOL ───────────────────────────────────────────────────────────
        private static void RunWebServiceAction(
            string initialMsg,
            string initialDot,
            Action<ServiceController> op,
            string successMsg,
            string failPrefix,
            string devFallbackBat,
            string devFeedback,
            string missingServiceFeedback)
        {
            SetFeedback(initialMsg, initialDot, initialDot);
            ThreadPool.QueueUserWorkItem(delegate
            {
                using (ServiceController svc = GetSipandaService())
                {
                    if (svc != null)
                    {
                        try
                        {
                            op(svc);
                            DispatchFeedback(successMsg, "#15803D", true);
                        }
                        catch (Exception ex)
                        {
                            DispatchFeedback(failPrefix + ex.Message, "#DC2626", true);
                        }
                        return;
                    }
                }

                if (!string.IsNullOrEmpty(devFallbackBat))
                {
                    string bat = System.IO.Path.Combine(AppDir, devFallbackBat);
                    if (File.Exists(bat))
                    {
                        RunBatch(bat, AppDir);
                        DispatchFeedback(devFeedback, "#2563EB", true);
                        return;
                    }
                }
                DispatchFeedback(missingServiceFeedback, "#DC2626", true);
            });
        }

        private static void StartWebAction()
        {
            RunWebServiceAction(
                "Menjalankan layanan web SIPANDA...", "#2563EB",
                delegate(ServiceController svc)
                {
                    if (svc.Status != ServiceControllerStatus.Running)
                    {
                        svc.Start();
                        svc.WaitForStatus(ServiceControllerStatus.Running, TimeSpan.FromSeconds(15));
                    }
                },
                "Layanan SIPANDA-Web berhasil dijalankan.",
                "Gagal menyalakan SIPANDA-Web: ",
                "mulai-dev.bat",
                "Peluncur development mulai-dev.bat dibuka.",
                "Layanan SIPANDA-Web tidak ditemukan. Klik Perbaiki Sistem."
            );
        }

        private static void StopWebAction()
        {
            RunWebServiceAction(
                "Menghentikan layanan SIPANDA-Web...", "#F59E0B",
                delegate(ServiceController svc)
                {
                    if (svc.Status == ServiceControllerStatus.Running || svc.Status == ServiceControllerStatus.Paused)
                    {
                        svc.Stop();
                        svc.WaitForStatus(ServiceControllerStatus.Stopped, TimeSpan.FromSeconds(15));
                    }
                },
                "Layanan SIPANDA-Web dihentikan.",
                "Gagal menghentikan SIPANDA-Web: ",
                "berhenti-dev.bat",
                "Permintaan berhenti dikirim.",
                "Layanan SIPANDA-Web belum terpasang."
            );
        }

        private static void RestartWebAction()
        {
            RunWebServiceAction(
                "Memulai ulang layanan SIPANDA-Web...", "#2563EB",
                delegate(ServiceController svc)
                {
                    if (svc.Status == ServiceControllerStatus.Running)
                    {
                        svc.Stop();
                        svc.WaitForStatus(ServiceControllerStatus.Stopped, TimeSpan.FromSeconds(15));
                    }
                    svc.Start();
                    svc.WaitForStatus(ServiceControllerStatus.Running, TimeSpan.FromSeconds(15));
                },
                "Layanan SIPANDA-Web berhasil di-restart.",
                "Gagal restart SIPANDA-Web: ",
                null,
                null,
                "Layanan SIPANDA-Web belum terpasang."
            );
        }

        private static void StartWaAction()
        {
            if (!IsLocalPortOpen(3721, 150))
            {
                string waDir = System.IO.Path.Combine(AppDir, "services\\whatsapp");
                string serverJs = System.IO.Path.Combine(waDir, "server.js");
                string nodeMods = System.IO.Path.Combine(waDir, "node_modules");
                string nodeExe = FindNodeExe();

                if (string.IsNullOrEmpty(nodeExe) || !File.Exists(serverJs) || !Directory.Exists(nodeMods))
                {
                    string waBat = System.IO.Path.Combine(waDir, "start-wa.bat");
                    if (File.Exists(waBat))
                    {
                        RunBatch(waBat, waDir);
                        SetFeedback("Node.js/dependensi belum lengkap — membuka penyiap layanan WhatsApp.", "#B45309", "#F59E0B");
                    }
                    else
                    {
                        SetFeedback("Node.js atau layanan WhatsApp tidak ditemukan di folder instalasi.", "#DC2626", "#DC2626");
                    }
                    return;
                }

                try
                {
                    ProcessStartInfo psi = new ProcessStartInfo(nodeExe, "\"" + serverJs + "\"");
                    psi.WorkingDirectory = waDir;
                    psi.UseShellExecute = false;
                    psi.CreateNoWindow = true;
                    psi.WindowStyle = ProcessWindowStyle.Hidden;
                    Process.Start(psi);
                    SetFeedback("Layanan WhatsApp dinyalakan di latar belakang (tanpa terminal).", "#2563EB", "#2563EB");
                }
                catch (Exception ex)
                {
                    SetFeedback("Gagal menyalakan layanan WhatsApp: " + ex.Message, "#DC2626", "#DC2626");
                    return;
                }
            }
            else
            {
                SetFeedback("Membuka status & QR Code WhatsApp...", "#2563EB", "#2563EB");
            }

            ShowWaQrDialog();
        }

        private static string FindNodeExe()
        {
            string[] candidates = new string[]
            {
                System.IO.Path.Combine(AppDir, "services\\whatsapp\\bin\\node.exe"),
                System.IO.Path.Combine(AppDir, "node\\node.exe"),
                "C:\\SIPANDA\\node\\node.exe"
            };
            foreach (string c in candidates)
            {
                if (!string.IsNullOrEmpty(c) && File.Exists(c)) return c;
            }
            string fromPath = FindInPath("node.exe");
            return string.IsNullOrEmpty(fromPath) ? "" : fromPath;
        }

        private static string FindInPath(string exeName)
        {
            try
            {
                string pathEnv = Environment.GetEnvironmentVariable("PATH");
                if (string.IsNullOrEmpty(pathEnv)) return "";
                foreach (string dir in pathEnv.Split(';'))
                {
                    string trimmed = dir.Trim().Trim('"');
                    if (string.IsNullOrEmpty(trimmed)) continue;
                    string candidate = System.IO.Path.Combine(trimmed, exeName);
                    if (File.Exists(candidate)) return candidate;
                }
            }
            catch { }
            return "";
        }

        private class WaQrDialogControls
        {
            public Window Dialog;
            public Grid HostGrid;
            public Border StatusBadge;
            public TextBlock StatusBadgeText;
            public Image QrImage;
            public TextBlock OverlayTitle;
            public TextBlock OverlaySub;
            public StackPanel OverlayPanel;
            public Button RefreshBtn;
        }

        private static WaQrDialogControls CreateWaQrDialogWindow()
        {
            WaQrDialogControls ctl = new WaQrDialogControls();
            Window dlg = new Window();
            dlg.Title = "Tautkan WhatsApp SIPANDA";
            dlg.Width = 400;
            dlg.SizeToContent = SizeToContent.Height;
            dlg.ResizeMode = ResizeMode.NoResize;
            dlg.WindowStyle = WindowStyle.None;
            dlg.AllowsTransparency = true;
            dlg.Background = Brushes.Transparent;
            dlg.ShowInTaskbar = false;
            dlg.FontFamily = new FontFamily("Segoe UI");
            if (MainWin != null && MainWin.IsVisible)
            {
                dlg.Owner = MainWin;
                dlg.WindowStartupLocation = WindowStartupLocation.CenterOwner;
            }
            else
            {
                dlg.WindowStartupLocation = WindowStartupLocation.CenterScreen;
            }

            ctl.HostGrid = new Grid { Background = Brushes.Transparent };
            Border shell = new Border
            {
                Margin = new Thickness(10), CornerRadius = new CornerRadius(14),
                Background = WhiteB, BorderBrush = BrushHex("#CBD5E1"), BorderThickness = new Thickness(1),
                Effect = new DropShadowEffect { BlurRadius = 16, ShadowDepth = 4, Direction = 270, Opacity = 0.22, Color = Colors.Black }
            };
            ctl.HostGrid.Children.Add(shell);

            StackPanel root = new StackPanel();
            shell.Child = root;

            Border hdr = new Border { Background = BrushHex("#0A1628"), CornerRadius = new CornerRadius(13, 13, 0, 0), Padding = new Thickness(16, 12, 12, 12) };
            hdr.MouseLeftButtonDown += delegate(object s, MouseButtonEventArgs e)
            {
                if (e.ChangedButton == MouseButton.Left) { try { dlg.DragMove(); } catch { } }
            };
            root.Children.Add(hdr);

            Grid hdrGrid = new Grid();
            hdrGrid.ColumnDefinitions.Add(new ColumnDefinition { Width = new GridLength(1, GridUnitType.Star) });
            hdrGrid.ColumnDefinitions.Add(new ColumnDefinition { Width = GridLength.Auto });
            hdr.Child = hdrGrid;

            StackPanel hdrTxt = new StackPanel();
            Grid.SetColumn(hdrTxt, 0);
            hdrGrid.Children.Add(hdrTxt);
            hdrTxt.Children.Add(new TextBlock { Text = "Tautkan WhatsApp SIPANDA", FontSize = 14, FontWeight = FontWeights.Bold, Foreground = WhiteB });
            hdrTxt.Children.Add(new TextBlock { Text = "WhatsApp HP → Perangkat Tertaut → Tautkan Perangkat", FontSize = 10.5, Foreground = BrushHex("#94A3B8"), Margin = new Thickness(0, 2, 0, 0) });

            Button closeBtn = MakeWindowChromeButton("✕", "#1E293B", "#EF4444", "#CBD5E1", "#FFFFFF", "Tutup", delegate { dlg.Close(); });
            closeBtn.VerticalAlignment = VerticalAlignment.Center;
            Grid.SetColumn(closeBtn, 1);
            hdrGrid.Children.Add(closeBtn);

            StackPanel body = new StackPanel { Margin = new Thickness(18, 14, 18, 16) };
            root.Children.Add(body);

            ctl.StatusBadge = new Border { CornerRadius = new CornerRadius(10), Padding = new Thickness(12, 4, 12, 4), Background = BrushHex("#EFF6FF"), HorizontalAlignment = HorizontalAlignment.Center, Margin = new Thickness(0, 0, 0, 12) };
            ctl.StatusBadgeText = new TextBlock { Text = "● MENYIAPKAN LAYANAN...", FontSize = 11, FontWeight = FontWeights.Bold, Foreground = BrushHex("#1D4ED8") };
            ctl.StatusBadge.Child = ctl.StatusBadgeText;
            body.Children.Add(ctl.StatusBadge);

            Border qrFrame = new Border { Width = 264, Height = 264, CornerRadius = new CornerRadius(12), Background = WhiteB, BorderBrush = Slate200, BorderThickness = new Thickness(1), HorizontalAlignment = HorizontalAlignment.Center, Margin = new Thickness(0, 0, 0, 14) };
            body.Children.Add(qrFrame);

            Grid qrStack = new Grid();
            qrFrame.Child = qrStack;

            ctl.QrImage = new Image { Width = 240, Height = 240, Visibility = Visibility.Collapsed };
            RenderOptions.SetBitmapScalingMode(ctl.QrImage, BitmapScalingMode.NearestNeighbor);
            qrStack.Children.Add(ctl.QrImage);

            ctl.OverlayPanel = new StackPanel { VerticalAlignment = VerticalAlignment.Center, HorizontalAlignment = HorizontalAlignment.Center, Margin = new Thickness(16) };
            qrStack.Children.Add(ctl.OverlayPanel);

            ctl.OverlayTitle = new TextBlock { Text = "Memuat QR Code...", FontSize = 13, FontWeight = FontWeights.Bold, Foreground = Slate900, TextAlignment = TextAlignment.Center, TextWrapping = TextWrapping.Wrap };
            ctl.OverlayPanel.Children.Add(ctl.OverlayTitle);

            ctl.OverlaySub = new TextBlock { Text = "Menghubungi gateway WhatsApp lokal di port 3721.", FontSize = 11, Foreground = Slate500, TextAlignment = TextAlignment.Center, TextWrapping = TextWrapping.Wrap, Margin = new Thickness(0, 6, 0, 0) };
            ctl.OverlayPanel.Children.Add(ctl.OverlaySub);

            Grid btnRow = MakeStarRow(new double[] { 1, 10, 1 }, new bool[] { true, false, true });
            ctl.RefreshBtn = MakeStyledButton("Segarkan QR", "#F8FAFC", "#EFF6FF", "#E2E8F0", "#1E293B", "#CBD5E1", 32, 12, 10, null);
            btnRow.Children.Add(MakeCol(ctl.RefreshBtn, 0));
            Button doneBtn = MakeStyledButton("Tutup", "#2563EB", "#1D4ED8", "#1E40AF", "#FFFFFF", "#2563EB", 32, 12, 10, delegate { dlg.Close(); });
            btnRow.Children.Add(MakeCol(doneBtn, 2));
            body.Children.Add(btnRow);

            dlg.Content = ctl.HostGrid;
            ctl.Dialog = dlg;
            return ctl;
        }

        private static ImageSource RenderQrMatrixToBitmap(List<string> matrix)
        {
            if (matrix == null || matrix.Count == 0) return null;
            int n = matrix.Count;
            int quiet = 4;
            int totalModules = n + (quiet * 2);
            int modPx = Math.Max(3, 240 / totalModules);
            int sizePx = totalModules * modPx;

            DrawingVisual dv = new DrawingVisual();
            using (DrawingContext dc = dv.RenderOpen())
            {
                dc.DrawRectangle(Brushes.White, null, new Rect(0, 0, sizePx, sizePx));
                for (int r = 0; r < n; r++)
                {
                    string row = matrix[r];
                    if (string.IsNullOrEmpty(row)) continue;
                    int cols = Math.Min(row.Length, n);
                    for (int c = 0; c < cols; c++)
                    {
                        if (row[c] == '1')
                        {
                            dc.DrawRectangle(Brushes.Black, null, new Rect((c + quiet) * modPx, (r + quiet) * modPx, modPx, modPx));
                        }
                    }
                }
            }

            RenderTargetBitmap rtb = new RenderTargetBitmap(sizePx, sizePx, 96.0, 96.0, PixelFormats.Pbgra32);
            rtb.Render(dv);
            rtb.Freeze();
            return rtb;
        }

        private static void ShowWaQrDialog()
        {
            if (WaQrWin != null)
            {
                try
                {
                    WaQrWin.Show();
                    WaQrWin.Activate();
                    return;
                }
                catch { WaQrWin = null; }
            }

            WaQrDialogControls ctl = CreateWaQrDialogWindow();
            Window dlg = ctl.Dialog;
            WaQrWin = dlg;

            string lastQrRendered = "";
            bool pollBusy = false;
            bool dlgClosed = false;

            Action pollOnce = delegate
            {
                if (pollBusy || dlgClosed) return;
                pollBusy = true;
                ThreadPool.QueueUserWorkItem(delegate
                {
                    string state = "";
                    string qrRaw = "";
                    List<string> qrMatrix = null;
                    string errMsg = "";
                    try
                    {
                        string apiKey = ReadWaApiKey();
                        Dictionary<string, object> statusObj = FetchWaJson("http://127.0.0.1:3721/status", apiKey, 1500);
                        if (statusObj != null && statusObj.ContainsKey("status") && statusObj["status"] != null)
                        {
                            state = statusObj["status"].ToString();
                        }

                        if (state != "connected")
                        {
                            Dictionary<string, object> qrObj = FetchWaJson("http://127.0.0.1:3721/qr", apiKey, 2000);
                            if (qrObj != null && qrObj.ContainsKey("success") && (qrObj["success"] is bool) && (bool)qrObj["success"])
                            {
                                qrRaw = (qrObj.ContainsKey("qr") && qrObj["qr"] != null) ? qrObj["qr"].ToString() : "";
                                if (qrObj.ContainsKey("matrix") && qrObj["matrix"] is System.Collections.IEnumerable)
                                {
                                    qrMatrix = new List<string>();
                                    foreach (object item in (System.Collections.IEnumerable)qrObj["matrix"])
                                    {
                                        if (item != null) qrMatrix.Add(item.ToString());
                                    }
                                }
                            }
                            else if (qrObj != null && qrObj.ContainsKey("error") && qrObj["error"] != null)
                            {
                                errMsg = qrObj["error"].ToString();
                            }
                        }
                    }
                    catch
                    {
                        errMsg = "Menghubungkan ke gateway WhatsApp...";
                    }

                    if (!dlgClosed)
                    {
                        dlg.Dispatcher.BeginInvoke(new Action(delegate
                        {
                            pollBusy = false;
                            if (dlgClosed) return;

                            if (state == "connected")
                            {
                                SetBadge(ctl.StatusBadge, ctl.StatusBadgeText, "● WHATSAPP TERHUBUNG", "#DCFCE7", "#15803D");
                                ctl.QrImage.Visibility = Visibility.Collapsed;
                                ctl.OverlayTitle.Text = "✓ WhatsApp Sudah Tertaut!";
                                ctl.OverlaySub.Text = "Notifikasi otomatis aktif di latar belakang tanpa jendela terminal.";
                                ctl.OverlayPanel.Visibility = Visibility.Visible;
                                RefreshStatuses();
                            }
                            else if (qrMatrix != null && qrMatrix.Count > 0)
                            {
                                SetBadge(ctl.StatusBadge, ctl.StatusBadgeText, "● PINDAI QR SEKARANG", "#FEF3C7", "#B45309");
                                if (qrRaw != lastQrRendered)
                                {
                                    lastQrRendered = qrRaw;
                                    ctl.QrImage.Source = RenderQrMatrixToBitmap(qrMatrix);
                                }
                                ctl.QrImage.Visibility = Visibility.Visible;
                                ctl.OverlayPanel.Visibility = Visibility.Collapsed;
                                RefreshStatuses();
                            }
                            else
                            {
                                SetBadge(ctl.StatusBadge, ctl.StatusBadgeText, "● MENYIAPKAN QR...", "#EFF6FF", "#1D4ED8");
                                ctl.QrImage.Visibility = Visibility.Collapsed;
                                ctl.OverlayTitle.Text = "Menyiapkan QR Code...";
                                ctl.OverlaySub.Text = string.IsNullOrEmpty(errMsg) ? "Menunggu WhatsApp Web siap..." : errMsg;
                                ctl.OverlayPanel.Visibility = Visibility.Visible;
                            }
                        }));
                    }
                    else
                    {
                        pollBusy = false;
                    }
                });
            };

            DispatcherTimer qrTimer = new DispatcherTimer();
            qrTimer.Interval = TimeSpan.FromSeconds(2);
            qrTimer.Tick += delegate { pollOnce(); };
            ctl.RefreshBtn.Click += delegate { pollOnce(); };

            dlg.Closed += delegate
            {
                dlgClosed = true;
                try { qrTimer.Stop(); } catch { }
                WaQrWin = null;
            };

            qrTimer.Start();
            dlg.Show();
            pollOnce();
        }

        private static Dictionary<string, object> FetchWaJson(string url, string apiKey, int timeoutMs)
        {
            HttpWebRequest req = (HttpWebRequest)WebRequest.Create(url);
            req.Timeout = timeoutMs;
            req.ReadWriteTimeout = timeoutMs;
            if (!string.IsNullOrEmpty(apiKey)) req.Headers.Add("x-api-key", apiKey);

            using (HttpWebResponse resp = (HttpWebResponse)req.GetResponse())
            using (StreamReader sr = new StreamReader(resp.GetResponseStream(), Encoding.UTF8))
            {
                string json = sr.ReadToEnd();
                JavaScriptSerializer ser = new JavaScriptSerializer();
                return ser.Deserialize<Dictionary<string, object>>(json);
            }
        }

        private static void CaptureQrDialogPreview(string path)
        {
            WaQrDialogControls ctl = CreateWaQrDialogWindow();
            List<string> sample = new List<string>
            {
                "111111101011001111111",
                "100000100110101000001",
                "101110101101001011101",
                "101110100101101011101",
                "101110101010101011101",
                "100000101100101000001",
                "111111101010101111111",
                "000000001101000000000",
                "101101110010110101101",
                "011010011101001100110",
                "110110101011101011001",
                "001001010100110101010",
                "101110111010101110101",
                "000000001011010001010",
                "111111101100101011101",
                "100000100110110100100",
                "101110101011101110111",
                "101110101100010010101",
                "101110100111011101010",
                "100000101001100100101",
                "111111101110101011011"
            };
            SetBadge(ctl.StatusBadge, ctl.StatusBadgeText, "● PINDAI QR SEKARANG", "#FEF3C7", "#B45309");
            ctl.QrImage.Source = RenderQrMatrixToBitmap(sample);
            ctl.QrImage.Visibility = Visibility.Visible;
            ctl.OverlayPanel.Visibility = Visibility.Collapsed;

            RenderToPng(ctl.Dialog, ctl.HostGrid, path, 400, 420);
            ctl.Dialog.Close();
        }

        private static void StopWaAction()
        {
            try
            {
                using (ManagementObjectSearcher searcher = new ManagementObjectSearcher(
                    "SELECT ProcessId, CommandLine FROM Win32_Process WHERE Name = 'node.exe'"
                ))
                using (ManagementObjectCollection results = searcher.Get())
                {
                    foreach (ManagementObject obj in results)
                    {
                        using (obj)
                        {
                            string cmd = obj["CommandLine"] != null ? obj["CommandLine"].ToString() : "";
                            if (Regex.IsMatch(cmd, @"services[/\\]whatsapp", RegexOptions.IgnoreCase))
                            {
                                int pid = Convert.ToInt32(obj["ProcessId"]);
                                try
                                {
                                    using (Process proc = Process.GetProcessById(pid))
                                    {
                                        proc.Kill();
                                    }
                                }
                                catch { }
                            }
                        }
                    }
                }
            }
            catch { }
            SetFeedback("Layanan WhatsApp dihentikan.", "#475569", "#64748B");
            RefreshStatuses();
        }

        private static void StartTunnelAction()
        {
            if (IsProcessRunning("cloudflared"))
            {
                string existingUrl = ReadActiveTunnelUrl();
                if (!string.IsNullOrEmpty(existingUrl))
                {
                    try { System.Windows.Clipboard.SetText(existingUrl); } catch { }
                    SetFeedback("Link online sudah aktif & disalin: " + existingUrl, "#15803D", "#16A34A");
                    RefreshStatuses();
                    return;
                }
            }

            if (TunnelStarting)
            {
                SetFeedback("Sedang menghubungkan Cloudflare Tunnel, harap tunggu...", "#2563EB", "#2563EB");
                return;
            }

            TunnelStarting = true;
            SetFeedback("Menghubungkan Cloudflare Tunnel di latar belakang (tanpa terminal)...", "#2563EB", "#2563EB");

            int targetPort = CurrentPort > 0 ? CurrentPort : DetectPort();
            ThreadPool.QueueUserWorkItem(delegate
            {
                try
                {
                    KillProcessesByName("cloudflared");

                    string cfExe = FindCloudflaredExe();
                    if (string.IsNullOrEmpty(cfExe))
                    {
                        DispatchFeedback("Mengunduh cloudflared.exe resmi dari Cloudflare (sekali saja)...", "#2563EB", false);
                        cfExe = DownloadCloudflaredExe();
                    }

                    if (string.IsNullOrEmpty(cfExe) || !File.Exists(cfExe))
                    {
                        DispatchFeedback("Gagal menyiapkan cloudflared.exe. Periksa koneksi internet komputer pusat.", "#DC2626", true);
                        return;
                    }

                    string logDir = System.IO.Path.Combine(DataDir, "logs");
                    if (!Directory.Exists(logDir)) Directory.CreateDirectory(logDir);
                    string cfLog = System.IO.Path.Combine(logDir, "cloudflared-" + DateTime.UtcNow.Ticks + ".log");
                    try
                    {
                        foreach (string oldLog in Directory.GetFiles(logDir, "cloudflared*.log"))
                        {
                            try { File.Delete(oldLog); } catch { }
                        }
                    }
                    catch { }

                    ProcessStartInfo psi = new ProcessStartInfo(
                        cfExe,
                        string.Format("tunnel --url http://127.0.0.1:{0} --logfile \"{1}\"", targetPort, cfLog)
                    );
                    psi.UseShellExecute = false;
                    psi.CreateNoWindow = true;

                    string capturedUrl = "";
                    Regex urlRx = new Regex(@"https://[a-zA-Z0-9-]+\.trycloudflare\.com", RegexOptions.IgnoreCase);

                    using (Process cfProc = new Process())
                    {
                        cfProc.StartInfo = psi;
                        cfProc.Start();

                        DateTime deadline = DateTime.UtcNow.AddSeconds(25);
                        while (DateTime.UtcNow < deadline && string.IsNullOrEmpty(capturedUrl))
                        {
                            if (cfProc.HasExited) break;
                            try
                            {
                                if (File.Exists(cfLog))
                                {
                                    using (FileStream fs = new FileStream(cfLog, FileMode.Open, FileAccess.Read, FileShare.ReadWrite))
                                    using (StreamReader sr = new StreamReader(fs, Encoding.UTF8))
                                    {
                                        MatchCollection matches = urlRx.Matches(sr.ReadToEnd());
                                        if (matches.Count > 0) capturedUrl = matches[matches.Count - 1].Value;
                                    }
                                }
                            }
                            catch { }
                            if (string.IsNullOrEmpty(capturedUrl)) Thread.Sleep(250);
                        }

                        if (string.IsNullOrEmpty(capturedUrl))
                        {
                            try { if (!cfProc.HasExited) cfProc.Kill(); } catch { }
                            DispatchFeedback("Gagal mendapatkan URL Cloudflare dalam 25 detik. Pastikan internet aktif.", "#DC2626", true);
                            return;
                        }
                    }

                    PersistTunnelMetadata(capturedUrl);

                    MainWin.Dispatcher.BeginInvoke(new Action(delegate
                    {
                        try { System.Windows.Clipboard.SetText(capturedUrl); } catch { }
                        CurrentTunnelUrl = capturedUrl;
                        if (CfUrlBox != null) CfUrlBox.Text = capturedUrl;
                        RefreshStatuses();
                        SetFeedback("Link online aktif & disalin (tanpa terminal): " + capturedUrl, "#15803D", "#16A34A");
                    }));
                }
                catch (Exception ex)
                {
                    DispatchFeedback("Gagal memulai Cloudflare Tunnel: " + ex.Message, "#DC2626", true);
                }
                finally
                {
                    TunnelStarting = false;
                }
            });
        }

        private static string FindCloudflaredExe()
        {
            string[] candidates = new string[]
            {
                System.IO.Path.Combine(AppDir, "bin\\cloudflared.exe"),
                System.IO.Path.Combine(AppDir, "deploy\\windows\\bin\\cloudflared.exe"),
                System.IO.Path.Combine(DataDir, "bin\\cloudflared.exe")
            };
            foreach (string c in candidates)
            {
                if (!string.IsNullOrEmpty(c) && File.Exists(c)) return c;
            }
            string fromPath = FindInPath("cloudflared.exe");
            return string.IsNullOrEmpty(fromPath) ? "" : fromPath;
        }

        private static string DownloadCloudflaredExe()
        {
            try
            {
                string targetDir = System.IO.Path.Combine(DataDir, "bin");
                if (!Directory.Exists(targetDir)) Directory.CreateDirectory(targetDir);
                string targetExe = System.IO.Path.Combine(targetDir, "cloudflared.exe");
                ServicePointManager.SecurityProtocol = (SecurityProtocolType)3072 | SecurityProtocolType.Tls12;
                using (WebClient wc = new WebClient())
                {
                    wc.DownloadFile("https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-windows-amd64.exe", targetExe);
                }
                return File.Exists(targetExe) ? targetExe : "";
            }
            catch
            {
                return "";
            }
        }

        private static void PersistTunnelMetadata(string publicUrl)
        {
            string scanUrl = publicUrl + "/scan";
            string qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=350x350&data=" + Uri.EscapeDataString(publicUrl);
            string nowStr = DateTime.Now.ToString("yyyy-MM-dd HH:mm:ss");

            Dictionary<string, object> data = new Dictionary<string, object>();
            data["active"] = true;
            data["public_url"] = publicUrl;
            data["scan_url"] = scanUrl;
            data["qr_url"] = qrUrl;
            data["created_at"] = nowStr;

            JavaScriptSerializer ser = new JavaScriptSerializer();
            string json = ser.Serialize(data);

            foreach (string f in GetTunnelJsonCandidates())
            {
                try
                {
                    string d = System.IO.Path.GetDirectoryName(f);
                    if (!string.IsNullOrEmpty(d) && !Directory.Exists(d)) Directory.CreateDirectory(d);
                    File.WriteAllText(f, json, Utf8NoBom);
                }
                catch { }
            }
        }

        private static void StopTunnelAction()
        {
            KillProcessesByName("cloudflared");
            string inactiveJson = string.Format("{{\"active\":false,\"closed_at\":\"{0}\"}}", DateTime.Now.ToString("yyyy-MM-dd HH:mm:ss"));
            foreach (string f in GetTunnelJsonCandidates())
            {
                try
                {
                    if (File.Exists(f)) File.WriteAllText(f, inactiveJson, Utf8NoBom);
                }
                catch { }
            }
            SetFeedback("Link Cloudflare Tunnel dimatikan.", "#475569", "#64748B");
            RefreshStatuses();
        }

        private static void CopyTunnelAction()
        {
            if (!string.IsNullOrEmpty(CurrentTunnelUrl))
            {
                try
                {
                    System.Windows.Clipboard.SetText(CurrentTunnelUrl);
                    SetFeedback("Link disalin ke clipboard: " + CurrentTunnelUrl, "#15803D", "#16A34A");
                }
                catch (Exception ex)
                {
                    SetFeedback("Gagal menyalin link ke clipboard: " + ex.Message, "#DC2626", "#DC2626");
                }
            }
            else
            {
                SetFeedback("Aktifkan Link Online terlebih dahulu.", "#B45309", "#F59E0B");
            }
        }

        private static void ShareTunnelWaAction()
        {
            if (!string.IsNullOrEmpty(CurrentTunnelUrl))
            {
                string msg = string.Format(
                    "Link Akses SIPANDA (Lapas Kelas II Banjarmasin):\nPos P2U: {0}/scan\nKasubsi Keamanan & Admin: {0}",
                    CurrentTunnelUrl
                );
                OpenBrowser("https://api.whatsapp.com/send?text=" + Uri.EscapeDataString(msg));
            }
            else
            {
                SetFeedback("Aktifkan Link Online terlebih dahulu.", "#B45309", "#F59E0B");
            }
        }

        private static void UninstallAppAction()
        {
            WinForms.DialogResult ans = WinForms.MessageBox.Show(
                "Apakah Anda yakin ingin mencopot (Uninstall) aplikasi SIPANDA dari komputer ini?\n\nPada langkah berikutnya Anda masih bisa memilih untuk mempertahankan atau menghapus data di " + DataDir + ".",
                "Konfirmasi Hapus SIPANDA",
                WinForms.MessageBoxButtons.YesNo,
                WinForms.MessageBoxIcon.Warning,
                WinForms.MessageBoxDefaultButton.Button2
            );
            if (ans != WinForms.DialogResult.Yes) return;

            string uninstPath = System.IO.Path.Combine(AppDir, "unins000.exe");
            if (!File.Exists(uninstPath))
            {
                try
                {
                    string[] candidates = Directory.GetFiles(AppDir, "unins*.exe");
                    if (candidates != null && candidates.Length > 0)
                    {
                        uninstPath = candidates[0];
                    }
                }
                catch { }
            }

            if (File.Exists(uninstPath))
            {
                try
                {
                    ProcessStartInfo psi = new ProcessStartInfo(uninstPath);
                    psi.WorkingDirectory = AppDir;
                    psi.UseShellExecute = true;
                    Process.Start(psi);
                    ShutdownPanel();
                    return;
                }
                catch (Exception ex)
                {
                    SetFeedback("Gagal membuka uninstaller: " + ex.Message, "#DC2626", "#DC2626");
                    return;
                }
            }

            string hapusBat = System.IO.Path.Combine(AppDir, "hapus.bat");
            if (!File.Exists(hapusBat)) hapusBat = System.IO.Path.Combine(ToolsDir, "hapus.bat");
            if (File.Exists(hapusBat))
            {
                RunBatch(hapusBat, System.IO.Path.GetDirectoryName(hapusBat));
                ShutdownPanel();
                return;
            }

            SetFeedback("Uninstaller tidak ditemukan. Gunakan Pengaturan Windows -> Apps untuk mencopot SIPANDA.", "#DC2626", "#DC2626");
        }

        // ── HELPERS ───────────────────────────────────────────────────────────────
        private static int DetectPort()
        {
            string portTxt = System.IO.Path.Combine(AppDir, "port.txt");
            if (File.Exists(portTxt))
            {
                int p;
                if (int.TryParse(File.ReadAllText(portTxt).Trim(), out p) && p > 0) return p;
            }
            int[] cands = new int[] { 80, 8080, 8000 };
            foreach (int c in cands)
            {
                if (IsLocalPortOpen(c, 80)) return c;
            }
            return 80;
        }

        private static string GetBaseUrl(int port)
        {
            return (port == 80) ? "http://localhost" : string.Format("http://localhost:{0}", port);
        }

        private static bool IsLocalPortOpen(int port, int timeoutMs)
        {
            bool listening;
            if (TryCheckPortListeningTcpTable(port, out listening)) return listening;
            try
            {
                using (TcpClient client = new TcpClient())
                {
                    IAsyncResult iar = client.BeginConnect("127.0.0.1", port, null, null);
                    using (WaitHandle wh = iar.AsyncWaitHandle)
                    {
                        if (wh.WaitOne(timeoutMs, false))
                        {
                            client.EndConnect(iar);
                            return true;
                        }
                    }
                }
            }
            catch { }
            return false;
        }

        private static bool TryCheckPortListeningTcpTable(int port, out bool isListening)
        {
            isListening = false;
            try
            {
                IPGlobalProperties props = IPGlobalProperties.GetIPGlobalProperties();
                foreach (IPEndPoint ep in props.GetActiveTcpListeners())
                {
                    if (ep.Port == port)
                    {
                        isListening = true;
                        return true;
                    }
                }
                return true;
            }
            catch { }
            return false;
        }

        private static bool IsProcessRunning(string name)
        {
            Process[] procs = Process.GetProcessesByName(name);
            bool running = procs.Length > 0;
            foreach (Process p in procs)
            {
                try { p.Dispose(); } catch { }
            }
            return running;
        }

        private static void KillProcessesByName(string name)
        {
            Process[] procs = Process.GetProcessesByName(name);
            foreach (Process p in procs)
            {
                try
                {
                    if (!p.HasExited)
                    {
                        p.Kill();
                        p.WaitForExit(3000);
                    }
                }
                catch { }
                finally
                {
                    try { p.Dispose(); } catch { }
                }
            }
        }

        private static ServiceController GetSipandaService()
        {
            ServiceController sc = null;
            try
            {
                sc = new ServiceController("SIPANDA-Web");
                ServiceControllerStatus _ = sc.Status;
                return sc;
            }
            catch
            {
                if (sc != null)
                {
                    try { sc.Dispose(); } catch { }
                }
                return null;
            }
        }

        private static string ReadWaApiKey()
        {
            string envFile = System.IO.Path.Combine(AppDir, "services\\whatsapp\\.env");
            if (!File.Exists(envFile)) return "";
            try
            {
                foreach (string line in File.ReadAllLines(envFile))
                {
                    Match m = Regex.Match(line, @"^\s*WA_API_KEY\s*=\s*(.+)$");
                    if (m.Success) return m.Groups[1].Value.Trim().Trim('"', '\'');
                }
            }
            catch { }
            return "";
        }

        private static string[] GetTunnelJsonCandidates()
        {
            return new string[]
            {
                System.IO.Path.Combine(DataDir, "storage\\app\\tunnel.json"),
                System.IO.Path.Combine(AppDir, "storage\\app\\tunnel.json")
            };
        }

        private static string ReadActiveTunnelUrl()
        {
            JavaScriptSerializer ser = new JavaScriptSerializer();
            foreach (string f in GetTunnelJsonCandidates())
            {
                if (!File.Exists(f)) continue;
                try
                {
                    Dictionary<string, object> obj = ser.Deserialize<Dictionary<string, object>>(File.ReadAllText(f, Encoding.UTF8));
                    if (obj != null && obj.ContainsKey("active") && (obj["active"] is bool) && (bool)obj["active"] && obj.ContainsKey("public_url") && obj["public_url"] != null)
                    {
                        string u = obj["public_url"].ToString().Trim();
                        if (!string.IsNullOrEmpty(u)) return u;
                    }
                }
                catch { }
            }
            return "";
        }

        private static void OnUpdateButtonClick()
        {
            if (UpdateCheckBusy) return;
            if (UpdateAvailable)
            {
                PromptAndRunUpdate();
                return;
            }
            CheckForUpdatesAsync(true);
        }

        private static void SetUpdateButtonState(string text, string bgHex, string borderHex, string fgHex, bool enabled)
        {
            if (UpdateBtn == null) return;
            UpdateBtn.Content = text;
            UpdateBtn.Background = BrushHex(bgHex);
            UpdateBtn.BorderBrush = BrushHex(borderHex);
            UpdateBtn.Foreground = BrushHex(fgHex);
            UpdateBtn.IsEnabled = enabled;
        }

        private static bool IsNewerVersion(string remoteTag, string currentVer)
        {
            try
            {
                string cleanRemote = (remoteTag ?? "").Trim().TrimStart('v', 'V');
                int dashIdx = cleanRemote.IndexOf('-');
                if (dashIdx > 0) cleanRemote = cleanRemote.Substring(0, dashIdx);
                string cleanCurrent = (currentVer ?? "").Trim().TrimStart('v', 'V');
                Version vr = new Version(cleanRemote);
                Version vc = new Version(cleanCurrent);
                return vr.CompareTo(vc) > 0;
            }
            catch
            {
                return false;
            }
        }

        private static bool CheckUpdateSync(string apiUrl, out string errorKind, out string errorMsg)
        {
            errorKind = "";
            errorMsg = "";
            try
            {
                HttpWebRequest req = (HttpWebRequest)WebRequest.Create(apiUrl);
                req.Method = "GET";
                req.Timeout = 6000;
                req.ReadWriteTimeout = 6000;
                req.UserAgent = "SIPANDA-Panel/" + AppVersion;
                req.Accept = "application/vnd.github+json";

                using (HttpWebResponse resp = (HttpWebResponse)req.GetResponse())
                using (StreamReader reader = new StreamReader(resp.GetResponseStream(), Encoding.UTF8))
                {
                    string json = reader.ReadToEnd();
                    JavaScriptSerializer ser = new JavaScriptSerializer();
                    Dictionary<string, object> obj = ser.Deserialize<Dictionary<string, object>>(json);
                    if (obj == null || !obj.ContainsKey("tag_name") || obj["tag_name"] == null)
                    {
                        errorKind = "parse";
                        errorMsg = "Format informasi rilis tidak valid.";
                        return false;
                    }

                    string tag = obj["tag_name"].ToString().Trim();
                    LatestVersionStr = tag.TrimStart('v', 'V');
                    LatestReleaseNotes = (obj.ContainsKey("body") && obj["body"] != null) ? obj["body"].ToString().Trim() : "";
                    string rawPageUrl = (obj.ContainsKey("html_url") && obj["html_url"] != null) ? obj["html_url"].ToString().Trim() : ReleasesPageUrl;
                    LatestReleasePageUrl = IsTrustedGitHubUrl(rawPageUrl) ? rawPageUrl : ReleasesPageUrl;
                    LatestInstallerUrl = "";
                    LatestInstallerName = "";
                    LatestInstallerSha256 = "";

                    if (obj.ContainsKey("assets") && obj["assets"] is System.Collections.ArrayList)
                    {
                        System.Collections.ArrayList assets = (System.Collections.ArrayList)obj["assets"];
                        foreach (object item in assets)
                        {
                            Dictionary<string, object> a = item as Dictionary<string, object>;
                            if (a == null) continue;
                            string aName = (a.ContainsKey("name") && a["name"] != null) ? System.IO.Path.GetFileName(a["name"].ToString()) : "";
                            string aUrl = (a.ContainsKey("browser_download_url") && a["browser_download_url"] != null) ? a["browser_download_url"].ToString().Trim() : "";
                            string aDigest = (a.ContainsKey("digest") && a["digest"] != null) ? a["digest"].ToString().Trim() : "";
                            if (string.IsNullOrEmpty(aName) || string.IsNullOrEmpty(aUrl)) continue;
                            if (!IsTrustedGitHubUrl(aUrl)) continue;
                            if (aName.EndsWith(".exe", StringComparison.OrdinalIgnoreCase))
                            {
                                if (string.IsNullOrEmpty(LatestInstallerUrl) || aName.IndexOf("SIPANDA-Setup", StringComparison.OrdinalIgnoreCase) >= 0)
                                {
                                    LatestInstallerUrl = aUrl;
                                    LatestInstallerName = aName;
                                    LatestInstallerSha256 = aDigest.StartsWith("sha256:", StringComparison.OrdinalIgnoreCase)
                                        ? aDigest.Substring(7).Trim()
                                        : "";
                                }
                            }
                        }
                    }

                    UpdateAvailable = IsNewerVersion(tag, AppVersion);
                    return true;
                }
            }
            catch (WebException wex)
            {
                using (HttpWebResponse hresp = wex.Response as HttpWebResponse)
                {
                    if (hresp != null && hresp.StatusCode == HttpStatusCode.NotFound)
                    {
                        errorKind = "notfound";
                        errorMsg = "Belum ada rilis pembaruan yang dipublikasikan di server GitHub.";
                    }
                    else
                    {
                        errorKind = "network";
                        errorMsg = "Tidak dapat terhubung ke server pembaruan. Pastikan PC Server terhubung ke internet.";
                    }
                }
                return false;
            }
            catch (Exception ex)
            {
                errorKind = "error";
                errorMsg = ex.Message;
                return false;
            }
        }

        private static void ResetUpdateAvailableButton()
        {
            SetUpdateButtonState(
                string.Format("● Update Tersedia (v{0})", LatestVersionStr),
                "#38F59E0B", "#88F59E0B", "#FDE68A", true
            );
        }

        private static void ApplyUpdateCheckResult(bool success, bool isManual, string errorKind, string errorMsg)
        {
            UpdateCheckBusy = false;
            if (!success)
            {
                UpdateAvailable = false;
                SetUpdateButtonState("Cek Pembaruan", "#14FFFFFF", "#24FFFFFF", "#E2E8F0", true);
                if (isManual)
                {
                    SetFeedback(errorMsg, "#B45309", "#F59E0B");
                    WinForms.MessageBox.Show(
                        errorMsg + "\n\nAnda tetap dapat menjalankan SIPANDA secara normal tanpa internet.",
                        "Cek Pembaruan SIPANDA",
                        WinForms.MessageBoxButtons.OK,
                        WinForms.MessageBoxIcon.Information
                    );
                }
                return;
            }

            if (UpdateAvailable)
            {
                ResetUpdateAvailableButton();
                SetFeedback(
                    string.Format("Pembaruan SIPANDA v{0} tersedia. Klik tombol Update Tersedia di menu kiri.", LatestVersionStr),
                    "#B45309", "#F59E0B"
                );
                if (!SmokeTest && !isManual && MainWin != null && !MainWin.IsVisible && TrayIcon != null)
                {
                    try
                    {
                        TrayIcon.ShowBalloonTip(
                            3500,
                            "Pembaruan SIPANDA Tersedia",
                            string.Format("Versi baru v{0} tersedia. Buka Panel Kontrol untuk memperbarui.", LatestVersionStr),
                            WinForms.ToolTipIcon.Info
                        );
                    }
                    catch { }
                }
                if (isManual)
                {
                    PromptAndRunUpdate();
                }
            }
            else
            {
                SetUpdateButtonState(string.Format("Versi Terbaru (v{0})", AppVersion), "#2210B981", "#6610B981", "#6EE7B7", true);
                SetFeedback(string.Format("SIPANDA sudah menggunakan versi terbaru (v{0}).", AppVersion), "#15803D", "#10B981");
                if (isManual)
                {
                    WinForms.MessageBox.Show(
                        string.Format("SIPANDA sudah menggunakan versi terbaru (v{0}). Tidak ada pembaruan yang perlu dipasang saat ini.", AppVersion),
                        "SIPANDA Sudah Mutakhir",
                        WinForms.MessageBoxButtons.OK,
                        WinForms.MessageBoxIcon.Information
                    );
                }
            }
        }

        private static void CheckForUpdatesAsync(bool isManual)
        {
            if (UpdateCheckBusy) return;
            UpdateCheckBusy = true;

            if (isManual)
            {
                SetUpdateButtonState("Memeriksa Update...", "#14FFFFFF", "#24FFFFFF", "#CBD5E1", false);
                SetFeedback("Memeriksa pembaruan SIPANDA dari GitHub...", "#475569", "#3B82F6");
            }

            Thread t = new Thread(delegate ()
            {
                string errKind, errMsg;
                string apiUrl = !string.IsNullOrEmpty(TestUpdateUrl) ? TestUpdateUrl : UpdateApiUrl;
                bool ok = CheckUpdateSync(apiUrl, out errKind, out errMsg);
                if (MainWin != null)
                {
                    MainWin.Dispatcher.BeginInvoke(new Action(delegate
                    {
                        ApplyUpdateCheckResult(ok, isManual, errKind, errMsg);
                    }));
                }
            });
            t.IsBackground = true;
            t.Start();
        }

        private static void PromptAndRunUpdate()
        {
            string notesSnippet = LatestReleaseNotes;
            if (notesSnippet.Length > 360) notesSnippet = notesSnippet.Substring(0, 360) + "...";
            if (string.IsNullOrEmpty(notesSnippet)) notesSnippet = "(Tidak ada catatan rilis tambahan.)";

            bool hasExe = !string.IsNullOrEmpty(LatestInstallerUrl);
            string promptMsg = string.Format(
                "Tersedia pembaruan SIPANDA!\n\nVersi terpasang : v{0}\nVersi terbaru    : v{1}\n\nCatatan rilis:\n{2}\n\n{3}",
                AppVersion,
                LatestVersionStr,
                notesSnippet,
                hasExe
                    ? "Klik [YA] untuk mengunduh dan menjalankan pemasang pembaruan secara otomatis (data di " + DataDir + " tetap aman dan tidak terhapus)."
                    : "Klik [YA] untuk membuka halaman unduhan rilis di browser."
            );

            WinForms.DialogResult ans = WinForms.MessageBox.Show(
                promptMsg,
                "Pembaruan SIPANDA v" + LatestVersionStr,
                WinForms.MessageBoxButtons.YesNo,
                WinForms.MessageBoxIcon.Information
            );
            if (ans != WinForms.DialogResult.Yes) return;

            if (!hasExe)
            {
                OpenBrowser(LatestReleasePageUrl);
                return;
            }

            string safeInstallerName = System.IO.Path.GetFileName(LatestInstallerName);
            string expectedSha = (LatestInstallerSha256 ?? "").Trim();
            if (!IsTrustedGitHubUrl(LatestInstallerUrl) || string.IsNullOrEmpty(safeInstallerName) || expectedSha.Length != 64)
            {
                SetFeedback("Checksum SHA-256 rilis tidak tersedia. Membuka halaman rilis resmi di browser...", "#B45309", "#F59E0B");
                OpenBrowser(IsTrustedGitHubUrl(LatestReleasePageUrl) ? LatestReleasePageUrl : ReleasesPageUrl);
                return;
            }

            UpdateCheckBusy = true;
            SetUpdateButtonState("Mengunduh pembaruan...", "#383B82F6", "#883B82F6", "#BFDBFE", false);
            SetFeedback(string.Format("Mengunduh & memverifikasi {0}...", safeInstallerName), "#1D4ED8", "#3B82F6");

            string destFile = System.IO.Path.Combine(System.IO.Path.GetTempPath(), safeInstallerName);
            try { if (File.Exists(destFile)) File.Delete(destFile); } catch { }

            ThreadPool.QueueUserWorkItem(delegate
            {
                bool downloadOk = false;
                bool hashOk = false;
                string errMsg = "";
                try
                {
                    using (WebClient wc = new WebClient())
                    {
                        wc.Headers.Add("User-Agent", "SIPANDA-Panel/" + AppVersion);
                        wc.DownloadFile(new Uri(LatestInstallerUrl), destFile);
                    }
                    downloadOk = File.Exists(destFile);
                    if (downloadOk)
                    {
                        hashOk = VerifyFileSha256(destFile, expectedSha);
                    }
                }
                catch (Exception ex)
                {
                    errMsg = ex.Message;
                }

                if (!hashOk)
                {
                    try { if (File.Exists(destFile)) File.Delete(destFile); } catch { }
                }

                if (MainWin != null)
                {
                    MainWin.Dispatcher.BeginInvoke(new Action(delegate
                    {
                        UpdateCheckBusy = false;
                        if (!downloadOk)
                        {
                            ResetUpdateAvailableButton();
                            SetFeedback("Gagal mengunduh pemasang. Membuka halaman rilis di browser...", "#B45309", "#F59E0B");
                            WinForms.MessageBox.Show(
                                "Pengunduhan otomatis gagal (" + (string.IsNullOrEmpty(errMsg) ? "berkas tidak lengkap" : errMsg) + "). Halaman rilis akan dibuka di browser agar Anda dapat mengunduh manual.",
                                "Gagal Mengunduh Pembaruan",
                                WinForms.MessageBoxButtons.OK,
                                WinForms.MessageBoxIcon.Warning
                            );
                            OpenBrowser(LatestReleasePageUrl);
                            return;
                        }

                        if (!hashOk)
                        {
                            ResetUpdateAvailableButton();
                            SetFeedback("Verifikasi SHA-256 berkas unduhan gagal! Unduhan dibatalkan.", "#DC2626", "#DC2626");
                            WinForms.MessageBox.Show(
                                "Checksum SHA-256 berkas pembaruan tidak cocok dengan rilis GitHub. Eksekusi dibatalkan demi keamanan.",
                                "Verifikasi Keamanan Gagal",
                                WinForms.MessageBoxButtons.OK,
                                WinForms.MessageBoxIcon.Error
                            );
                            OpenBrowser(LatestReleasePageUrl);
                            return;
                        }

                        try
                        {
                            ProcessStartInfo psi = new ProcessStartInfo(destFile);
                            psi.UseShellExecute = true;
                            psi.Verb = "runas";
                            Process.Start(psi);
                            ShutdownPanel();
                        }
                        catch (Exception ex)
                        {
                            ResetUpdateAvailableButton();
                            SetFeedback("Gagal menjalankan pemasang pembaruan: " + ex.Message, "#DC2626", "#DC2626");
                        }
                    }));
                }
            });
        }

        private static bool IsTrustedGitHubUrl(string url)
        {
            Uri uri;
            if (string.IsNullOrEmpty(url) || !Uri.TryCreate(url, UriKind.Absolute, out uri))
            {
                return false;
            }
            if (SmokeTest && uri.IsLoopback && uri.Scheme.Equals("http", StringComparison.OrdinalIgnoreCase))
            {
                return true;
            }
            if (!uri.Scheme.Equals("https", StringComparison.OrdinalIgnoreCase))
            {
                return false;
            }
            string host = uri.Host.ToLowerInvariant();
            return host == "github.com"
                || host == "objects.githubusercontent.com"
                || host == "release-assets.githubusercontent.com";
        }

        private static bool VerifyFileSha256(string filePath, string expectedHex)
        {
            if (string.IsNullOrEmpty(expectedHex)) return false;
            string cleanExpected = expectedHex.Trim();
            if (cleanExpected.Length != 64) return false;
            try
            {
                using (FileStream fs = File.OpenRead(filePath))
                using (SHA256 sha = SHA256.Create())
                {
                    byte[] hash = sha.ComputeHash(fs);
                    StringBuilder sb = new StringBuilder(hash.Length * 2);
                    foreach (byte b in hash)
                    {
                        sb.Append(b.ToString("x2"));
                    }
                    return string.Equals(sb.ToString(), cleanExpected, StringComparison.OrdinalIgnoreCase);
                }
            }
            catch
            {
                return false;
            }
        }

        private static void OpenBrowser(string url)
        {
            try { Process.Start(new ProcessStartInfo(url) { UseShellExecute = true }); } catch { }
        }

        private static void OpenFolder(string path)
        {
            try { Process.Start(new ProcessStartInfo("explorer.exe", path) { UseShellExecute = true }); } catch { }
        }

        private static void RunBatch(string filePath, string workDir)
        {
            if (!File.Exists(filePath)) return;
            try
            {
                ProcessStartInfo psi = new ProcessStartInfo(filePath);
                psi.WorkingDirectory = workDir;
                psi.UseShellExecute = true;
                Process.Start(psi);
            }
            catch { }
        }

        private static Color ColorHex(string hex)
        {
            return (Color)ColorConverter.ConvertFromString(hex);
        }

        private static SolidColorBrush BrushHex(string hex)
        {
            SolidColorBrush b = new SolidColorBrush(ColorHex(hex));
            b.Freeze();
            return b;
        }
    }
}
