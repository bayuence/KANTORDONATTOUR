<?php

namespace App\Http\Controllers\Admin\KantorTataKelola\FileDokumen;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFolderRequest;
use App\Http\Requests\Admin\UploadOfficeFileRequest;
use App\Models\OfficeFile;
use App\Models\OfficeFileLog;
use App\Models\OfficeFolder;
use App\Services\FileManagerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DocumentController extends Controller
{
    public function __construct(private readonly FileManagerService $fileService)
    {
    }

    public function index(Request $request): View
    {
        if (OfficeFolder::count() === 0) {
            OfficeFolder::ensureDefaultLaporanHierarchy($request->user()?->id);
        }

        $folderId = $request->integer('folder');
        $search = trim($request->string('q')->toString());
        $division = trim($request->string('division')->toString());

        $currentFolder = $folderId ? OfficeFolder::with('parent')->find($folderId) : null;
        $breadcrumbs = $currentFolder ? $currentFolder->ancestors() : [];

        $foldersQuery = OfficeFolder::withCount(['files', 'children'])
            ->where('parent_id', $currentFolder?->id)
            ->orderBy('sort_order')
            ->orderBy('name');

        if ($division !== '') {
            $foldersQuery->where('division', $division);
        }

        $filesQuery = OfficeFile::with(['folder', 'uploader'])->latest();

        if ($search !== '') {
            $filesQuery->where('original_name', 'like', "%{$search}%");
        } elseif ($currentFolder) {
            $filesQuery->where('folder_id', $currentFolder->id);
        }

        return view('admin.kantor-tata-kelola.file-dokumen.index', [
            'currentFolder' => $currentFolder,
            'breadcrumbs' => $breadcrumbs,
            'folders' => $foldersQuery->get(),
            'treeFolders' => OfficeFolder::flatTree($division !== '' ? $division : null, true),
            'allTreeFolders' => OfficeFolder::flatTree(),
            'files' => ($search !== '' || $currentFolder) ? $filesQuery->get() : $filesQuery->limit(15)->get(),
            'logs' => OfficeFileLog::latest('created_at')->limit(15)->get(),
            'divisions' => config('kantordonattour.file_manager.divisions'),
            'search' => $search,
            'selectedDivision' => $division,
        ]);
    }

    public function storeFolder(StoreFolderRequest $request): RedirectResponse
    {
        $folder = $this->fileService->createFolder($request->validated(), $request->user(), $request);

        return redirect()
            ->route('admin.documents.index', ['folder' => $folder->parent_id ?: $folder->id])
            ->with('success', "Folder \"{$folder->name}\" berhasil dibuat.");
    }

    public function updateFolder(Request $request, OfficeFolder $folder): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'division' => ['required', 'string', 'max:64'],
        ]);

        $this->fileService->renameFolder($folder, $validated['name'], $validated['division'], $request->user(), $request);

        return back()->with('success', 'Folder berhasil diperbarui.');
    }

    public function destroyFolder(Request $request, OfficeFolder $folder): RedirectResponse
    {
        $parentId = $folder->parent_id;
        $this->fileService->deleteFolder($folder, $request->user(), $request);

        return redirect()
            ->route('admin.documents.index', $parentId ? ['folder' => $parentId] : [])
            ->with('success', 'Folder dan isinya berhasil dihapus.');
    }

    public function upload(UploadOfficeFileRequest $request): RedirectResponse
    {
        $folder = OfficeFolder::findOrFail($request->validated('folder_id'));
        $this->fileService->uploadFile($folder, $request->file('file'), $request->user(), $request);

        return redirect()
            ->route('admin.documents.index', ['folder' => $folder->id])
            ->with('success', 'File berhasil diunggah.');
    }

    public function moveFolder(Request $request, OfficeFolder $folder): \Illuminate\Http\JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'parent_id' => ['nullable', 'integer', 'exists:office_folders,id'],
            'position' => ['nullable', 'in:inside,before,after'],
            'reference_id' => ['nullable', 'integer', 'exists:office_folders,id'],
        ]);

        $targetParent = !empty($validated['parent_id'])
            ? OfficeFolder::findOrFail($validated['parent_id'])
            : null;

        $referenceFolder = !empty($validated['reference_id'])
            ? OfficeFolder::findOrFail($validated['reference_id'])
            : null;

        $position = $validated['position'] ?? 'inside';

        try {
            $this->fileService->moveFolder($folder, $targetParent, $request->user(), $request, $position, $referenceFolder);
        } catch (\InvalidArgumentException $e) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
            }

            return back()->with('warning', $e->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('success', "Folder \"{$folder->name}\" berhasil dipindahkan.");
    }

    public function moveFile(Request $request, OfficeFile $file): \Illuminate\Http\JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'target_folder_id' => ['required', 'integer', 'exists:office_folders,id'],
        ]);

        $targetFolder = OfficeFolder::findOrFail($validated['target_folder_id']);
        $this->fileService->moveFile($file, $targetFolder, $request->user(), $request);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()
            ->route('admin.documents.index', ['folder' => $targetFolder->id])
            ->with('success', "File berhasil dipindahkan ke folder \"{$targetFolder->name}\".");
    }

    public function download(OfficeFile $file, Request $request): BinaryFileResponse
    {
        return $this->fileService->downloadFile($file, $request->user(), $request);
    }

    public function preview(OfficeFile $file, Request $request): BinaryFileResponse
    {
        return $this->fileService->previewFile($file, $request->user(), $request);
    }

    public function destroy(OfficeFile $file, Request $request): RedirectResponse
    {
        $this->fileService->deleteFile($file, $request->user(), $request);

        return back()->with('success', 'File berhasil dihapus dari penyimpanan kantor.');
    }
}
