<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\BackupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    public function __construct(
        protected BackupService $backupService
    ) {}

    /**
     * Display a listing of database backups with storage metrics.
     */
    public function index(Request $request): View
    {
        if (! $request->user()?->isAdmin()) {
            abort(403);
        }

        $backups = $this->backupService->listManualBackups();
        $stats = $this->backupService->getStats();

        return view('backups.index', compact('backups', 'stats'));
    }

    /**
     * Trigger on-the-spot creation of a new database backup.
     */
    public function createBackup(Request $request): JsonResponse|RedirectResponse
    {
        if (! $request->user()?->isAdmin()) {
            abort(403);
        }

        try {
            $result = $this->backupService->createBackup(isAutomated: false);

            if ($request->wantsJson()) {
                return response()->json([
                    'status' => true,
                    'message' => "Backup {$result['filename']} generated successfully ({$result['size_formatted']}).",
                    'data' => $result,
                ]);
            }

            $uploadsInfo = isset($result['uploads_count']) ? ", {$result['uploads_count']} files" : '';

            return redirect()->route('backups.index')
                ->with('success', "New backup archive created: {$result['filename']} ({$result['size_formatted']}, {$result['tables_count']} tables, {$result['rows_count']} records{$uploadsInfo}).");
        } catch (\Throwable $e) {
            report($e);

            if ($request->wantsJson()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Failed to generate backup: ' . $e->getMessage(),
                ], 500);
            }

            return redirect()->route('backups.index')
                ->with('error', 'Failed to create backup: ' . $e->getMessage());
        }
    }

    /**
     * Download an existing backup file.
     */
    public function download(Request $request, string $filename): BinaryFileResponse|RedirectResponse
    {
        if (! $request->user()?->isAdmin()) {
            abort(403);
        }

        try {
            return $this->backupService->download($filename);
        } catch (\Throwable $e) {
            return redirect()->route('backups.index')
                ->with('error', 'Backup download failed: ' . $e->getMessage());
        }
    }

    /**
     * Delete an existing backup file from storage.
     */
    public function destroy(Request $request, string $filename): JsonResponse|RedirectResponse
    {
        if (! $request->user()?->isAdmin()) {
            abort(403);
        }

        $deleted = $this->backupService->deleteBackup($filename);

        if (! $deleted) {
            if ($request->wantsJson()) {
                return response()->json([
                    'status' => false,
                    'message' => "Backup '{$filename}' could not be deleted or does not exist.",
                ], 404);
            }

            return redirect()->route('backups.index')
                ->with('error', "Backup file '{$filename}' not found or cannot be removed.");
        }

        if ($request->wantsJson()) {
            return response()->json([
                'status' => true,
                'message' => "Backup {$filename} removed successfully.",
            ]);
        }

        return redirect()->route('backups.index')
            ->with('success', "Backup {$filename} was successfully deleted.");
    }

    /**
     * Upload an existing backup file to storage.
     */
    public function upload(Request $request): JsonResponse|RedirectResponse
    {
        if (! $request->user()?->isAdmin()) {
            abort(403);
        }

        $request->validate([
            'backup_file' => ['required', 'file', 'max:102400'], // 100MB max
        ]);

        try {
            $file = $request->file('backup_file');
            if (! $file) {
                throw new \InvalidArgumentException('No backup file provided.');
            }

            $result = $this->backupService->uploadBackup($file);

            if ($request->wantsJson()) {
                return response()->json([
                    'status' => true,
                    'message' => "Backup file '{$result['filename']}' uploaded successfully.",
                    'data' => $result,
                ]);
            }

            return redirect()->route('backups.index')
                ->with('success', "Backup file '{$result['filename']}' ({$result['size_formatted']}) uploaded successfully.");
        } catch (\Throwable $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Upload failed: ' . $e->getMessage(),
                ], 422);
            }

            return redirect()->route('backups.index')
                ->with('error', 'Backup upload failed: ' . $e->getMessage());
        }
    }

    /**
     * Restore database from an existing backup in storage.
     */
    public function restore(Request $request, string $filename): JsonResponse|RedirectResponse
    {
        if (! $request->user()?->isAdmin()) {
            abort(403);
        }

        try {
            $result = $this->backupService->restoreBackup($filename);

            if ($request->wantsJson()) {
                return response()->json([
                    'status' => true,
                    'message' => "Database restored successfully from {$filename} in {$result['duration_seconds']}s.",
                    'data' => $result,
                ]);
            }

            $restoredInfo = ! empty($result['uploads_restored']) ? " and {$result['uploads_restored']} uploaded files" : '';

            return redirect()->route('backups.index')
                ->with('success', "System successfully restored from '{$filename}' (database{$restoredInfo} in {$result['duration_seconds']} seconds).");
        } catch (\Throwable $e) {
            report($e);

            if ($request->wantsJson()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Database restore failed: ' . $e->getMessage(),
                ], 500);
            }

            return redirect()->route('backups.index')
                ->with('error', 'Database restore failed: ' . $e->getMessage());
        }
    }

    /**
     * Upload an external backup file and immediately restore the database.
     */
    public function uploadAndRestore(Request $request): JsonResponse|RedirectResponse
    {
        if (! $request->user()?->isAdmin()) {
            abort(403);
        }

        $request->validate([
            'backup_file' => ['required', 'file', 'max:102400'],
        ]);

        try {
            $file = $request->file('backup_file');
            if (! $file) {
                throw new \InvalidArgumentException('No backup file provided.');
            }

            $result = $this->backupService->uploadAndRestore($file);

            if ($request->wantsJson()) {
                return response()->json([
                    'status' => true,
                    'message' => "Backup uploaded and database restored in {$result['duration_seconds']}s.",
                    'data' => $result,
                ]);
            }

            return redirect()->route('backups.index')
                ->with('success', "Backup file uploaded and system restored successfully in {$result['duration_seconds']}s.");
        } catch (\Throwable $e) {
            report($e);

            if ($request->wantsJson()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Upload & restore failed: ' . $e->getMessage(),
                ], 500);
            }

            return redirect()->route('backups.index')
                ->with('error', 'Upload & restore failed: ' . $e->getMessage());
        }
    }
}
