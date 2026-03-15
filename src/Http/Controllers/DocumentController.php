<?php

namespace Trae\ESign\Http\Controllers;

use Trae\ESign\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;

class DocumentController extends Controller
{
    public function sign(Document $document)
    {
        return view('esign::documents.sign', compact('document'));
    }

    public function download(Document $document)
    {
        if ($document->user_id !== Auth::id()) {
            abort(403);
        }

        if (Storage::disk('local')->exists($document->path)) {
            $path = Storage::disk('local')->path($document->path);
            
            // Check if file is a PDF (starts with %PDF-)
            $handle = fopen($path, 'rb');
            $header = fread($handle, 5);
            fclose($handle);

            if ($header === '%PDF-') {
                return response()->download($path, $document->name, [
                    'Content-Type' => 'application/pdf',
                ]);
            }

            // Legacy encrypted file handling
            $encryptedContent = Storage::disk('local')->get($document->path);
            try {
                $content = \Illuminate\Support\Facades\Crypt::decryptString($encryptedContent);
            } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
                abort(500, 'Could not decrypt file.');
            }
            
            return response()->streamDownload(function () use ($content) {
                echo $content;
            }, $document->name, ['Content-Type' => 'application/pdf']);
        }

        $path = Storage::disk('public')->path($document->path);

        if (!file_exists($path)) {
            abort(404);
        }

        return response()->download($path, $document->name, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function view(Document $document)
    {
        if ($document->user_id !== Auth::id()) {
            abort(403);
        }

        if (Storage::disk('local')->exists($document->path)) {
            $path = Storage::disk('local')->path($document->path);

            // Check if file is a PDF (starts with %PDF-)
            $handle = fopen($path, 'rb');
            $header = fread($handle, 5);
            fclose($handle);

            if ($header === '%PDF-') {
                return response()->file($path, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="' . $document->name . '"',
                    'Cache-Control' => 'no-cache, no-store, must-revalidate',
                ]);
            }

            // Legacy encrypted file handling
             $encryptedContent = Storage::disk('local')->get($document->path);
            try {
                $content = \Illuminate\Support\Facades\Crypt::decryptString($encryptedContent);
            } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
                abort(500, 'Could not decrypt file.');
            }

            return response($content, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $document->name . '"',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
            ]);
        }

        $path = Storage::disk('public')->path($document->path);

        if (!file_exists($path)) {
            abort(404);
        }

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    public function destroy(Document $document)
    {
        if ($document->user_id !== Auth::id()) {
            abort(403);
        }

        // Delete file from storage
        if (Storage::disk('local')->exists($document->path)) {
            Storage::disk('local')->delete($document->path);
        } elseif (Storage::disk('public')->exists($document->path)) {
            Storage::disk('public')->delete($document->path);
        }

        $document->delete();

        return redirect()->route('dashboard')->with('status', 'Document deleted successfully.');
    }
}


