<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\OfficeFile;
use App\Models\OfficeFileLog;
use App\Models\OfficeFolder;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FileManagerService
{
    public function createFolder(array $data, Admin $admin, Request $request): OfficeFolder
    {
        $folder = OfficeFolder::create([
            'parent_id' => $data['parent_id'] ?: null,
            'name' => $data['name'],
            'slug' => Str::slug($data['name']) . '-' . Str::lower(Str::random(4)),
            'division' => $data['division'],
            'description' => $data['description'] ?? null,
            'created_by' => $admin->id,
        ]);

        $this->logAction(null, $folder->name, $admin, 'create_folder', $request);

        return $folder;
    }

    public function renameFolder(OfficeFolder $folder, string $name, string $division, Admin $admin, Request $request): OfficeFolder
    {
        $folder->update([
            'name' => $name,
            'division' => $division,
        ]);

        $this->logAction(null, $folder->name, $admin, 'rename_folder', $request);

        return $folder;
    }

    public function moveFolder(
        OfficeFolder $folder,
        ?OfficeFolder $targetParent,
        Admin $admin,
        Request $request,
        string $position = 'inside',
        ?OfficeFolder $referenceFolder = null
    ): void {
        OfficeFolder::ensureSortOrderColumn();

        // If dropped directly onto its own current parent ("inside"), pop out 1 level right below that parent
        if ($position === 'inside' && $targetParent && (int) $folder->parent_id === (int) $targetParent->id) {
            $referenceFolder = $targetParent;
            $targetParent = $targetParent->parent_id ? OfficeFolder::find($targetParent->parent_id) : null;
            $position = 'after';
        }

        if ($targetParent) {
            if ($targetParent->id === $folder->id) {
                throw new \InvalidArgumentException('Folder tidak dapat dipindahkan ke dirinya sendiri.');
            }
            foreach ($targetParent->ancestors() as $ancestor) {
                if ($ancestor->id === $folder->id) {
                    throw new \InvalidArgumentException('Folder tidak dapat dipindahkan ke dalam subfoldernya sendiri.');
                }
            }
        }

        $newParentId = $targetParent?->id;
        $folder->update(['parent_id' => $newParentId]);

        // Recompute clean sort_order among siblings in the target parent
        $siblings = OfficeFolder::where('parent_id', $newParentId)
            ->where('id', '!=', $folder->id)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->values();

        $ordered = [];
        $inserted = false;

        foreach ($siblings as $sib) {
            if ($referenceFolder && $sib->id === $referenceFolder->id && $position === 'before') {
                $ordered[] = $folder;
                $inserted = true;
            }
            $ordered[] = $sib;
            if ($referenceFolder && $sib->id === $referenceFolder->id && $position === 'after') {
                $ordered[] = $folder;
                $inserted = true;
            }
        }

        if (!$inserted) {
            $ordered[] = $folder;
        }

        foreach ($ordered as $idx => $item) {
            $item->update(['sort_order' => ($idx + 1) * 10]);
        }

        $destName = $targetParent ? $targetParent->name : 'Root Kantor';
        $this->logAction(null, "{$folder->name} → {$destName}", $admin, 'move_folder', $request);
    }

    public function deleteFolder(OfficeFolder $folder, Admin $admin, Request $request): void
    {
        foreach ($folder->files as $file) {
            $this->deleteFile($file, $admin, $request);
        }
        foreach ($folder->children as $child) {
            $this->deleteFolder($child, $admin, $request);
        }

        $name = $folder->name;
        $folder->delete();
        $this->logAction(null, $name, $admin, 'delete_folder', $request);
    }

    public function saveGeneratedReport(OfficeFolder $folder, string $originalName, string $htmlContent, Admin $admin, Request $request): OfficeFile
    {
        $baseFolder = config('kantordonattour.file_manager.storage_folder', 'kantor_files');
        $divisionSlug = Str::slug($folder->division);
        $storedName = Str::uuid()->toString() . '.html';
        $directory = "{$baseFolder}/{$divisionSlug}/folder-{$folder->id}";
        $path = "{$directory}/{$storedName}";

        Storage::disk('local')->put($path, $htmlContent);

        $file = OfficeFile::create([
            'folder_id' => $folder->id,
            'original_name' => $originalName,
            'stored_name' => $storedName,
            'storage_path' => $path,
            'mime_type' => 'text/html',
            'extension' => 'html',
            'size_bytes' => strlen($htmlContent),
            'uploaded_by' => $admin->id,
        ]);

        $this->logAction($file, $file->original_name, $admin, 'archive_report', $request);

        return $file;
    }

    public function moveFile(OfficeFile $file, OfficeFolder $targetFolder, Admin $admin, Request $request): void
    {
        $file->update(['folder_id' => $targetFolder->id]);
        $this->logAction($file, "{$file->original_name} → {$targetFolder->name}", $admin, 'move', $request);
    }

    public function uploadFile(OfficeFolder $folder, UploadedFile $uploaded, Admin $admin, Request $request): OfficeFile
    {
        $baseFolder = config('kantordonattour.file_manager.storage_folder', 'kantor_files');
        $divisionSlug = Str::slug($folder->division);
        $ext = strtolower($uploaded->getClientOriginalExtension() ?: 'bin');
        $storedName = Str::uuid()->toString() . '.' . $ext;
        $directory = "{$baseFolder}/{$divisionSlug}/folder-{$folder->id}";

        $path = $uploaded->storeAs($directory, $storedName, 'local');

        $file = OfficeFile::create([
            'folder_id' => $folder->id,
            'original_name' => $uploaded->getClientOriginalName(),
            'stored_name' => $storedName,
            'storage_path' => $path,
            'mime_type' => $uploaded->getClientMimeType(),
            'extension' => $ext,
            'size_bytes' => $uploaded->getSize(),
            'uploaded_by' => $admin->id,
        ]);

        $this->logAction($file, $file->original_name, $admin, 'upload', $request);

        return $file;
    }

    public function downloadFile(OfficeFile $file, Admin $admin, Request $request): BinaryFileResponse
    {
        $fullPath = Storage::disk('local')->path($file->storage_path);
        abort_unless(file_exists($fullPath), 404, 'File tidak ditemukan di penyimpanan.');

        $file->increment('download_count');
        $this->logAction($file, $file->original_name, $admin, 'download', $request);

        return response()->download($fullPath, $file->original_name);
    }

    public function previewFile(OfficeFile $file, Admin $admin, Request $request): BinaryFileResponse
    {
        $fullPath = Storage::disk('local')->path($file->storage_path);
        abort_unless(file_exists($fullPath), 404, 'File tidak ditemukan di penyimpanan.');

        $this->logAction($file, $file->original_name, $admin, 'preview', $request);

        return response()->file($fullPath, [
            'Content-Type' => $file->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="' . addslashes($file->original_name) . '"',
        ]);
    }

    public function deleteFile(OfficeFile $file, Admin $admin, Request $request): void
    {
        $fileName = $file->original_name;
        if (Storage::disk('local')->exists($file->storage_path)) {
            Storage::disk('local')->delete($file->storage_path);
        }

        $this->logAction($file, $fileName, $admin, 'delete', $request);
        $file->delete();
    }

    private function logAction(?OfficeFile $file, string $fileName, Admin $admin, string $action, Request $request): void
    {
        OfficeFileLog::create([
            'file_id' => $file?->id,
            'file_name' => $fileName,
            'admin_id' => $admin->id,
            'admin_name' => $admin->name,
            'action' => $action,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250),
            'created_at' => now(),
        ]);
    }
}
