<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MediaFile;
use App\Models\MediaFolder;
use App\Models\Series;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class MediaController extends Controller
{
    public function index(Request $request)
    {
        $folderId = $request->query('folder_id');
        $folderId = ($folderId === null || $folderId === '') ? null : (int) $folderId;
        $currentFolder = $folderId ? MediaFolder::find($folderId) : null;
        $search = trim((string) $request->query('search', ''));

        $folderQuery = MediaFolder::query();
        if ($currentFolder) $folderQuery->where('parent_id', $currentFolder->id);
        else $folderQuery->whereNull('parent_id');
        if ($search !== '') $folderQuery->where('name', 'like', "%{$search}%");
        $folders = $folderQuery->orderBy('name')->get()->map(function ($folder) {
            $folder->items_count = $this->folderItemCount($folder);
            return $folder;
        });

        $files = collect();
        if ($currentFolder) {
            $this->syncPhysicalFiles($currentFolder);
            $fileQuery = MediaFile::where('media_folder_id', $currentFolder->id);
            if ($search !== '') $fileQuery->where('name', 'like', "%{$search}%");
            $files = $fileQuery->orderBy('name')->get();
        }
        $allFolders = MediaFolder::orderBy('name')->get();
        $seriesListData = Series::with('categories')->orderBy('title')->get()->map(function ($s) {
            return [
                'id' => $s->id,
                'title' => $s->title,
                'title_ar' => null,
                'slug' => $s->slug,
                'synopsis' => $s->synopsis,
                'synopsis_ar' => null,
                'languages' => $s->languages ?? [],
                'genres' => $s->categories->pluck('name')->values()->all(),
                'genres_ar_map' => [],
                'plot_tags' => $s->plot_tags ?? [],
                'meta_title' => $s->meta_title,
                'meta_title_ar' => null,
                'meta_keywords' => $s->meta_keywords,
                'meta_keywords_ar' => null,
                'meta_description' => $s->meta_description,
                'meta_description_ar' => null,
                'free_episodes' => $s->free_episodes,
                'initial_views' => $s->views,
                'initial_likes' => $s->likes,
                'search_count' => 0,
                'is_featured' => (bool) $s->is_featured,
                'is_premium' => (bool) $s->is_premium,
                'is_dubbed' => (bool) $s->is_dubbed,
                'status' => $s->status,
                'content_rating' => $s->content_rating,
                'poster' => $s->poster,
                'poster_ar' => null,
                'featured_image' => $s->featured_image,
                'featured_image_ar' => null,
                'logo' => $s->logo,
                'logo_ar' => null,
                'deleted_at' => null,
                'created_at' => optional($s->created_at)->toISOString(),
                'updated_at' => optional($s->updated_at)->toISOString(),
            ];
        })->values()->all();
        $allFolderIds = $folders->pluck('id')->values()->all();
        $allFileIds = $files->pluck('id')->values()->all();
        return view('admin.media', compact('folderId', 'currentFolder', 'folders', 'files', 'allFolders', 'seriesListData', 'search', 'allFolderIds', 'allFileIds'));
    }

    public function storeFolder(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'parent_id' => ['nullable', 'integer', 'exists:media_folders,id'],
        ]);
        $folder = MediaFolder::create(['name' => $data['name'], 'parent_id' => $data['parent_id'] ?? null]);
        $dir = media_storage_path('media/' . $folder->id);
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        log_activity('create', 'Created media folder ' . $folder->name . '.', $request->user());
        return back()->with('success', 'Folder created successfully.');
    }

    public function updateFolder(Request $request, MediaFolder $folder)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120']]);
        $folder->update(['name' => $data['name']]);
        log_activity('update', 'Renamed media folder to ' . $folder->name . '.', $request->user());
        return back()->with('success', 'Folder renamed.');
    }

    public function destroyFolder(Request $request, MediaFolder $folder)
    {
        $name = $folder->name;
        foreach ($folder->files as $file) {
            $this->deletePhysicalFile($file->path);
            $file->delete();
        }
        foreach ($folder->children as $child) {
            $this->destroyFolderRecursive($child);
        }
        $dir = media_storage_path('media/' . $folder->id);
        if (is_dir($dir)) File::deleteDirectory($dir);
        $folder->delete();
        log_activity('delete', 'Deleted media folder ' . $name . '.', $request->user());
        return redirect('/media')->with('success', 'Folder deleted.');
    }

    private function destroyFolderRecursive(MediaFolder $folder): void
    {
        foreach ($folder->files as $file) {
            $this->deletePhysicalFile($file->path);
            $file->delete();
        }
        foreach ($folder->children as $child) $this->destroyFolderRecursive($child);
        $dir = media_storage_path('media/' . $folder->id);
        if (is_dir($dir)) File::deleteDirectory($dir);
        $folder->delete();
    }

    public function upload(Request $request)
    {
        $data = $request->validate([
            'media_folder_id' => ['required', 'integer', 'exists:media_folders,id'],
            'file' => ['required', 'file', 'max:524288'],
        ]);
        $folder = MediaFolder::findOrFail($data['media_folder_id']);
        $this->saveUploadedFile($request->file('file'), $folder, $request->file('file')->getClientOriginalName());
        log_activity('create', 'Uploaded media file to ' . $folder->name . '.', $request->user());
        return redirect('/media?folder_id=' . $folder->id)->with('success', 'File uploaded successfully.');
    }

    public function bulkUpload(Request $request)
    {
        $data = $request->validate([
            'media_folder_id' => ['required', 'integer', 'exists:media_folders,id'],
            'files' => ['required', 'array'],
            'files.*' => ['file', 'max:524288'],
            'names' => ['nullable', 'array'],
            'names.*' => ['nullable', 'string', 'max:200'],
        ]);
        $folder = MediaFolder::findOrFail($data['media_folder_id']);
        $count = 0;
        foreach ($request->file('files', []) as $i => $file) {
            $target = $request->input("names.$i");
            $name = $target ?: $file->getClientOriginalName();
            if ($target && pathinfo($name, PATHINFO_EXTENSION) === '') $name .= '.' . $file->getClientOriginalExtension();
            $this->saveUploadedFile($file, $folder, $name);
            $count++;
        }
        log_activity('create', "Bulk uploaded {$count} files to {$folder->name}.", $request->user());
        return redirect('/media?folder_id=' . $folder->id)->with('success', "Uploaded {$count} files.");
    }

    public function bulkDestroy(Request $request)
    {
        $fileIds = array_filter((array) $request->input('file_ids', []));
        $folderIds = array_filter((array) $request->input('folder_ids', []));
        $count = 0;
        foreach (MediaFile::whereIn('id', $fileIds)->get() as $file) {
            $this->deletePhysicalFile($file->path);
            $file->delete();
            $count++;
        }
        foreach (MediaFolder::whereIn('id', $folderIds)->get() as $folder) {
            $this->destroyFolderRecursive($folder);
            $count++;
        }
        log_activity('delete', "Bulk deleted {$count} media item(s).", $request->user());
        return back()->with('success', "Deleted {$count} item(s).");
    }

    public function updateFile(Request $request, MediaFile $file)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:200']]);
        $folderId = $file->media_folder_id;
        $path = $file->path;
        $ext = pathinfo($path, PATHINFO_EXTENSION);
        $newName = preg_replace('/[\/\\\\]+/', '-', trim($data['name']));
        if ($ext && pathinfo($newName, PATHINFO_EXTENSION) === '') $newName .= '.' . $ext;
        $dir = dirname($path);
        $newPath = $dir . '/' . $newName;
        $absOld = public_path($path); $absNew = public_path($newPath);
        if (is_file($absOld) && $absOld !== $absNew) @rename($absOld, $absNew);
        $file->update(['name' => $newName, 'path' => $newPath]);
        log_activity('update', 'Renamed media file to ' . $newName . '.', $request->user());
        return back()->with('success', 'File renamed.');
    }

    public function destroyFile(Request $request, MediaFile $file)
    {
        $name = $file->name;
        $this->deletePhysicalFile($file->path);
        $file->delete();
        log_activity('delete', 'Deleted media file ' . $name . '.', $request->user());
        return back()->with('success', 'File deleted.');
    }

    private function saveUploadedFile($file, MediaFolder $folder, string $name): MediaFile
    {
        $dir = media_storage_path('media/' . $folder->id);
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $name = preg_replace('/[\/\\\\]+/', '-', trim($name)) ?: $file->getClientOriginalName();
        $base = pathinfo($name, PATHINFO_FILENAME);
        $ext = $file->getClientOriginalExtension();
        $candidate = $name; $i = 2;
        while (is_file($dir . '/' . $candidate)) { $candidate = $base . '_' . $i . ($ext ? '.' . $ext : ''); $i++; }
        $file->move($dir, $candidate);
        $path = 'media/' . $folder->id . '/' . $candidate;
        return MediaFile::create([
            'media_folder_id' => $folder->id,
            'name' => $candidate,
            'path' => $path,
            'disk' => 'public',
            'mime_type' => $file->getClientMimeType() ?: (function_exists('mime_content_type') && is_file(public_path($path)) ? mime_content_type(public_path($path)) : null),
            'size' => is_file(public_path($path)) ? filesize(public_path($path)) : 0,
        ]);
    }

    private function syncPhysicalFiles(MediaFolder $folder): void
    {
        $dir = media_storage_path('media/' . $folder->id);
        if (!is_dir($dir)) return;
        foreach (scandir($dir) ?: [] as $entry) {
            if (in_array($entry, ['.', '..'], true) || !is_file($dir . '/' . $entry)) continue;
            $path = 'media/' . $folder->id . '/' . $entry;
            MediaFile::firstOrCreate(
                ['media_folder_id' => $folder->id, 'path' => $path],
                ['name' => $entry, 'disk' => 'public', 'mime_type' => @mime_content_type($dir . '/' . $entry) ?: null, 'size' => filesize($dir . '/' . $entry)]
            );
        }
    }

    private function folderItemCount(MediaFolder $folder): int
    {
        $dbCount = MediaFile::where('media_folder_id', $folder->id)->count();
        $dir = media_storage_path('media/' . $folder->id);
        $fsCount = is_dir($dir) ? count(array_filter(scandir($dir) ?: [], fn ($f) => !in_array($f, ['.', '..'], true) && is_file($dir . '/' . $f))) : 0;
        $childFolders = MediaFolder::where('parent_id', $folder->id)->count();
        return max($dbCount, $fsCount) + $childFolders;
    }

    private function deletePhysicalFile(string $path): void
    {
        if (str_starts_with($path, 'media/')) {
            $abs = public_path($path);
            if (is_file($abs)) @unlink($abs);
        }
    }
}
