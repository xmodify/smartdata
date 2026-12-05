<?php

namespace App\Http\Controllers\Ai;

use App\Http\Controllers\Controller;
use App\Models\AiKnowledgeDoc;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class KnowledgeController extends Controller
{
    /**
     * View/Preview document in browser (PDF inline viewer).
     */
    public function view(int $id)
    {
        $doc = AiKnowledgeDoc::findOrFail($id);
        $path = $doc->storage_path;

        if (!file_exists($path)) {
            abort(404, 'ไม่พบไฟล์เอกสารบนเซิร์ฟเวอร์');
        }

        $mimeType = match (strtolower($doc->file_type)) {
            'pdf' => 'application/pdf',
            'txt', 'md' => 'text/plain; charset=utf-8',
            default => 'application/octet-stream'
        };

        return response()->file($path, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . rawurlencode($doc->filename) . '"'
        ]);
    }

    /**
     * Download original document directly.
     */
    public function download(int $id): BinaryFileResponse
    {
        $doc = AiKnowledgeDoc::findOrFail($id);
        $path = $doc->storage_path;

        if (!file_exists($path)) {
            abort(404, 'ไม่พบไฟล์เอกสารบนเซิร์ฟเวอร์');
        }

        return response()->download($path, $doc->filename);
    }
}
