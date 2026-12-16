<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\BackupService;
use App\Services\QrCodeService;
use App\Services\SettingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    /**
     * Display the application and company customization settings page.
     */
    public function index(Request $request): View
    {
        $settings = SettingService::all();
        $isDesktopMode = SettingService::isDesktopMode();

        $localIp = gethostbyname(gethostname());
        if (empty($localIp) || $localIp === '127.0.0.1' || ! filter_var($localIp, FILTER_VALIDATE_IP)) {
            $localIp = (string) ($request->server('SERVER_ADDR') ?? '192.168.0.100');
        }
        $port = (string) ($request->server('SERVER_PORT') ?: $request->getPort() ?: '8000');
        if ($port === '80' || $port === '443' || empty($port)) {
            $port = '8000';
        }
        $localNetworkUrl = "http://{$localIp}:{$port}";
        $networkUrl = $localNetworkUrl;
        $qrSvg = $isDesktopMode ? QrCodeService::generateSvg($localNetworkUrl, 220) : '';

        return view('settings.index', compact('settings', 'localIp', 'localNetworkUrl', 'networkUrl', 'qrSvg', 'isDesktopMode'));
    }

    /**
     * Update the company and operational settings.
     */
    public function update(Request $request): RedirectResponse
    {
        if (! $request->user()?->isAdmin()) {
            abort(403, 'Unauthorized action. Admin privilege required.');
        }

        $isDesktopMode = SettingService::isDesktopMode();

        $rules = [
            'brand_name' => ['required', 'string', 'max:100'],
            'ceo_name' => ['nullable', 'string', 'max:100'],
            'co_owner_name' => ['nullable', 'string', 'max:100'],
            'sender_city' => ['nullable', 'string', 'max:50'],
            'receiver_city' => ['required', 'string', 'max:50'],
            'office_address' => ['required', 'string', 'max:255'],
            'lahore_address' => ['nullable', 'string', 'max:255'],
            'local_phone' => ['required', 'string', 'max:100'],
            'lahore_phone' => ['nullable', 'string', 'max:100'],
            'phone_1' => ['nullable', 'string', 'max:50'],
            'phone_2' => ['nullable', 'string', 'max:50'],
            'phone_3' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:100'],
            'default_accent' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'default_labour_cost' => ['required', 'numeric', 'min:0'],
            'default_local_delivery_cost' => ['nullable', 'numeric', 'min:0'],
            'receipt_footer_notes' => ['nullable', 'string', 'max:500'],
            'company_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
        ];

        if ($isDesktopMode) {
            $rules['backup_directory_path'] = ['nullable', 'string', 'max:500'];
            $rules['backup_retention_copies'] = ['nullable', 'integer', 'min:1', 'max:50'];
        }

        $validated = $request->validate($rules);

        if ($isDesktopMode) {
            if (! empty($validated['backup_directory_path'])) {
                $targetDir = trim($validated['backup_directory_path']);
                try {
                    File::ensureDirectoryExists($targetDir);
                    if (! BackupService::isDirectoryWritable($targetDir)) {
                        return back()->withInput()->withErrors([
                            'backup_directory_path' => 'The specified backup directory path cannot be accessed or is not writable by the system.',
                        ]);
                    }
                } catch (\Throwable $e) {
                    return back()->withInput()->withErrors([
                        'backup_directory_path' => 'Invalid backup directory path: ' . $e->getMessage(),
                    ]);
                }
            } else {
                $validated['backup_directory_path'] = storage_path('app/backups');
            }

            if (! isset($validated['backup_retention_copies']) || $validated['backup_retention_copies'] === null) {
                $validated['backup_retention_copies'] = (int) SettingService::get('backup_retention_copies', 10);
            }
        }

        if ($request->hasFile('company_logo')) {
            $currentLogo = SettingService::get('company_logo');
            if ($currentLogo && Storage::disk('public')->exists($currentLogo)) {
                Storage::disk('public')->delete($currentLogo);
            }
            $logoPath = $request->file('company_logo')->store('logos', 'public');
            $validated['company_logo'] = $logoPath;
        } elseif ($request->boolean('remove_company_logo')) {
            $currentLogo = SettingService::get('company_logo');
            if ($currentLogo && Storage::disk('public')->exists($currentLogo)) {
                Storage::disk('public')->delete($currentLogo);
            }
            $validated['company_logo'] = null;
        } else {
            unset($validated['company_logo']);
        }

        SettingService::setMany($validated);

        // Keep install_config.json and install_backup_dir.txt in sync across known locations
        if (isset($validated['backup_directory_path'])) {
            $candidateTxtFiles = array_filter([
                storage_path('install_backup_dir.txt'),
                base_path('install_backup_dir.txt'),
                getenv('LOCALAPPDATA') ? getenv('LOCALAPPDATA') . '/Demo Delivery Logistics/_up_/storage/install_backup_dir.txt' : null,
                getenv('LOCALAPPDATA') ? getenv('LOCALAPPDATA') . '/Demo Delivery Logistics/install_backup_dir.txt' : null,
                getenv('LOCALAPPDATA') ? getenv('LOCALAPPDATA') . '/DemoDeliveryData/install_backup_dir.txt' : null,
                getenv('APPDATA') ? getenv('APPDATA') . '/com.demodelivery.app/install_backup_dir.txt' : null,
            ]);

            foreach ($candidateTxtFiles as $txtFile) {
                try {
                    File::ensureDirectoryExists(dirname($txtFile));
                    @file_put_contents($txtFile, (string) $validated['backup_directory_path']);
                } catch (\Throwable) {}
            }

            $candidateJsonFiles = array_filter([
                storage_path('install_config.json'),
                base_path('install_config.json'),
                getenv('LOCALAPPDATA') ? getenv('LOCALAPPDATA') . '/Demo Delivery Logistics/_up_/storage/install_config.json' : null,
                getenv('LOCALAPPDATA') ? getenv('LOCALAPPDATA') . '/Demo Delivery Logistics/install_config.json' : null,
                getenv('LOCALAPPDATA') ? getenv('LOCALAPPDATA') . '/DemoDeliveryData/install_config.json' : null,
                getenv('APPDATA') ? getenv('APPDATA') . '/com.demodelivery.app/install_config.json' : null,
            ]);

            foreach ($candidateJsonFiles as $configFile) {
                try {
                    File::ensureDirectoryExists(dirname($configFile));
                    $raw = file_exists($configFile) ? @file_get_contents($configFile) : '';
                    $cfg = [];
                    if ($raw && trim($raw) !== '') {
                        $cfg = json_decode($raw, true) ?: [];
                    }
                    $cfg['backup_directory_path'] = $validated['backup_directory_path'];
                    $cfg['backup_primary'] = $validated['backup_directory_path'];
                    if (isset($validated['backup_retention_copies'])) {
                        $cfg['backup_retention_copies'] = (string) $validated['backup_retention_copies'];
                    }
                    @file_put_contents($configFile, json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
                } catch (\Throwable) {}
            }
        }

        // In Desktop Mode, immediately generate a working backup zip file in the chosen backup directory and prune retention
        $backupNotice = '';
        if ($isDesktopMode) {
            try {
                $backupService = app(BackupService::class);
                $backupResult = $backupService->createBackup(isAutomated: true);
                $retentionLimit = (int) SettingService::get('backup_retention_copies', 10);
                $prunedCount = $backupService->pruneBackups($retentionLimit);
                $pruneMsg = $prunedCount > 0 ? " ({$prunedCount} older archives pruned to retain {$retentionLimit} copies)" : '';
                $backupNotice = " Working backup created: {$backupResult['filename']} ({$backupResult['size_formatted']}) in {$backupResult['storage_dir']}.{$pruneMsg}";
            } catch (\Throwable $e) {
                $backupNotice = ' (Automatic backup creation note: ' . $e->getMessage() . ')';
            }
        }

        return redirect()->route('settings.index')->with('success', 'Settings updated successfully.' . $backupNotice);
    }

    /**
     * Open native Windows Folder Browser Dialog to choose backup path.
     */
    public function selectFolder(): \Illuminate\Http\JsonResponse
    {
        if (PHP_OS_FAMILY === 'Windows') {
            $psScript = <<<'POWERSHELL'
$ProgressPreference = 'SilentlyContinue'
[void][System.Reflection.Assembly]::LoadWithPartialName('System.Windows.Forms')
$f = New-Object System.Windows.Forms.FolderBrowserDialog
$f.Description = 'Select Asad Goods Backup Directory'
$f.ShowNewFolderButton = $true
$top = New-Object System.Windows.Forms.Form
$top.TopMost = $true
$top.TopLevel = $true
$top.Opacity = 0
$top.Show()
$top.BringToFront()
if ($f.ShowDialog($top) -eq [System.Windows.Forms.DialogResult]::OK) {
    [Console]::OutputEncoding = [System.Text.Encoding]::UTF8
    Write-Output $f.SelectedPath
}
$top.Dispose()
POWERSHELL;

            $encoded = base64_encode(mb_convert_encoding($psScript, 'UTF-16LE', 'UTF-8'));
            $cmd = 'powershell.exe -NoProfile -STA -EncodedCommand ' . $encoded;
            $rawOutput = (string) shell_exec($cmd);

            $lines = array_filter(array_map('trim', explode("\n", $rawOutput)));
            $selectedPath = '';
            foreach ($lines as $line) {
                if (! str_starts_with($line, '#<') && ! str_starts_with($line, '<') && is_dir($line)) {
                    $selectedPath = $line;
                }
            }

            if (! empty($selectedPath) && is_dir($selectedPath)) {
                return response()->json([
                    'success' => true,
                    'path' => $selectedPath,
                ]);
            }
        }

        return response()->json([
            'success' => false,
            'message' => 'No folder was selected.',
        ]);
    }

    /**
     * Display the WhatsApp notification templates settings page.
     */
    public function whatsappTemplates(): View
    {
        $settings = SettingService::all();

        // Sensible default templates if not yet configured (all default to disabled 0)
        $defaultTemplates = [
            'whatsapp_tpl_arrival_enabled' => '0',
            'whatsapp_tpl_arrival_body' => "*Demo Delivery Logistics*\nمحترم گاہک {customer_name}، آپ کا مال پہنچ چکا ہے۔\n\n*بلٹی نمبر:* #{bilty_no}\n*تعداد:* {packages} نَگ ({item})\n*کل کرایہ:* Rs. {freight}\n*کل واجب الادا:* Rs. {balance_due}\n\n*اڈا:* {hub_address}\n*رابطہ:* {phone}",
            'whatsapp_tpl_out_for_delivery_enabled' => '0',
            'whatsapp_tpl_out_for_delivery_body' => "*Demo Delivery Logistics*\nمحترم گاہک {customer_name}، آپ کا مال ڈیلیوری کے لیے روانہ ہو چکا ہے۔\n\n*بلٹی نمبر:* #{bilty_no}\n*ڈیلیوری رائیڈر:* {delivery_boy}\n*کل واجب الادا:* Rs. {balance_due}\n\nبراہ کرم ڈیلیوری وصول کر کے رقم ادا فرمائیں۔\n*رابطہ:* {phone}",
            'whatsapp_tpl_delivered_enabled' => '0',
            'whatsapp_tpl_delivered_body' => "*Demo Delivery Logistics*\nمحترم گاہک {customer_name}، آپ کا مال بلٹی #{bilty_no} کامیابی سے ڈیلیور ہو گیا ہے اور رقم وصول پا چکی ہے۔\n\nپاک وطن گڈز ٹرانسپورٹ پر اعتماد کا شکریہ!\n*رابطہ:* {phone}",
        ];

        foreach ($defaultTemplates as $key => $defaultVal) {
            if (! isset($settings[$key]) || $settings[$key] === null || $settings[$key] === '') {
                $settings[$key] = $defaultVal;
            }
        }

        return view('settings.whatsapp-templates', compact('settings'));
    }

    /**
     * Update the WhatsApp notification templates.
     */
    public function updateWhatsappTemplates(Request $request): RedirectResponse
    {
        if (! $request->user()?->isAdmin()) {
            abort(403, 'Unauthorized action. Admin privilege required.');
        }

        $validated = $request->validate([
            'whatsapp_tpl_arrival_enabled' => ['nullable', 'boolean'],
            'whatsapp_tpl_arrival_body' => ['required', 'string', 'max:2000'],
            'whatsapp_tpl_out_for_delivery_enabled' => ['nullable', 'boolean'],
            'whatsapp_tpl_out_for_delivery_body' => ['required', 'string', 'max:2000'],
            'whatsapp_tpl_delivered_enabled' => ['nullable', 'boolean'],
            'whatsapp_tpl_delivered_body' => ['required', 'string', 'max:2000'],
        ]);

        $data = [
            'whatsapp_tpl_arrival_enabled' => $request->boolean('whatsapp_tpl_arrival_enabled') ? '1' : '0',
            'whatsapp_tpl_arrival_body' => $validated['whatsapp_tpl_arrival_body'],
            'whatsapp_tpl_out_for_delivery_enabled' => $request->boolean('whatsapp_tpl_out_for_delivery_enabled') ? '1' : '0',
            'whatsapp_tpl_out_for_delivery_body' => $validated['whatsapp_tpl_out_for_delivery_body'],
            'whatsapp_tpl_delivered_enabled' => $request->boolean('whatsapp_tpl_delivered_enabled') ? '1' : '0',
            'whatsapp_tpl_delivered_body' => $validated['whatsapp_tpl_delivered_body'],
        ];

        SettingService::setMany($data);

        return redirect()->route('settings.whatsapp-templates')->with('success', 'WhatsApp notification templates updated successfully.');
    }
}

