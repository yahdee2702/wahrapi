<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class FileController extends Controller
{
    public function index()
    {
        return view('file.index');
    }

    /**
     * Menampilkan file di browser (pratinjau gambar, PDF, dsb).
     */
    public function show(Attachment $attachment): StreamedResponse
    {
        $this->ensureFileExists($attachment);

        return Storage::disk($attachment->disk)->response($attachment->path, $attachment->filename);
    }

    public function download(Attachment $attachment): StreamedResponse
    {
        $this->ensureFileExists($attachment);

        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->filename);
    }

    /**
     * Mengunduh beberapa file sekaligus dalam satu ZIP.
     */
    public function downloadZip(Request $request): BinaryFileResponse|RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'max:100'],
            'ids.*' => ['integer'],
        ]);

        $attachments = Attachment::where('user_id', Auth::id())
            ->whereIn('id', $validated['ids'])
            ->whereNotNull('path')
            ->get()
            ->filter(fn (Attachment $attachment) => Storage::disk($attachment->disk)->exists($attachment->path));

        if ($attachments->isEmpty()) {
            return back()->withErrors(['file' => 'File yang dipilih belum tersedia untuk diunduh.']);
        }

        $zipPath = tempnam(sys_get_temp_dir(), 'wahrapi-zip-');
        $zip = new ZipArchive;
        $zip->open($zipPath, ZipArchive::OVERWRITE);

        $usedNames = [];
        foreach ($attachments as $attachment) {
            $name = $this->uniqueName($attachment->filename, $usedNames);
            $zip->addFile(Storage::disk($attachment->disk)->path($attachment->path), $name);
        }

        $zip->close();

        return response()
            ->download($zipPath, 'wahrapi-file-'.now()->format('Ymd-His').'.zip')
            ->deleteFileAfterSend();
    }

    /**
     * File milik pengguna lain dianggap tidak ada agar keberadaannya tidak bocor.
     */
    private function ensureFileExists(Attachment $attachment): void
    {
        abort_unless($attachment->user_id === Auth::id(), 404);
        abort_unless(
            $attachment->path && Storage::disk($attachment->disk)->exists($attachment->path),
            404,
            'File belum tersedia di penyimpanan.'
        );
    }

    /**
     * @param  array<string, true>  $usedNames
     */
    private function uniqueName(string $filename, array &$usedNames): string
    {
        $name = $filename;
        $counter = 1;

        while (isset($usedNames[$name])) {
            $name = pathinfo($filename, PATHINFO_FILENAME)." ({$counter})"
                .(pathinfo($filename, PATHINFO_EXTENSION) ? '.'.pathinfo($filename, PATHINFO_EXTENSION) : '');
            $counter++;
        }

        $usedNames[$name] = true;

        return $name;
    }
}
