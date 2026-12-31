<?php

namespace App\Services\Ai;

use App\Models\AiSetting;
use App\Models\AiKnowledgeDoc;
use App\Models\AiKnowledgeChunk;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Exception;
use ZipArchive;
use Log;

class VectorRagService
{
    public function __construct(
        protected ?GoAiClient $goClient = null
    ) {
        $this->goClient = $goClient ?? app(GoAiClient::class);
    }

    /**
     * Generate an embedding vector via Go ai-service (/v1/embed -> hospital-embed).
     */
    protected function embedText(string $text): array
    {
        return $this->goClient->embed($text);
    }

    /**
     * Process an uploaded document: extract text, chunk, and embed.
     * แปลงให้ครบก่อนจึงแทนที่ของเดิม — ล้มกลางคัน (เช่น โควตาเต็ม) เอกสารยังค้นด้วยของเดิมได้
     *
     * ท่อนที่แปลงแล้วถูกพักไว้ เรียกซ้ำจะทำต่อจากเดิม — ผลลัพธ์ partial=true คือยังไม่ครบ
     * (หมดเวลาของรอบ หรือชนโควตาต่อนาที โดย wait = จำนวนวินาทีที่ควรรอก่อนเรียกต่อ)
     *
     * @param  int|null  $budgetSeconds  เวลาแปลงสูงสุดต่อ 1 รอบ (null = ทำจนจบ)
     */
    public function indexDocument(AiKnowledgeDoc $doc, ?int $budgetSeconds = null): array
    {
        $hadChunks = AiKnowledgeChunk::where('doc_id', $doc->id)->exists();
        $doc->update(['status' => 'indexing', 'error_message' => null]);
        $done = 0;
        $total = 0;

        try {
            $filePath = $doc->storage_path;
            if (!file_exists($filePath)) {
                throw new Exception("ไม่พบไฟล์เอกสารที่พาธ: {$filePath}");
            }

            // 1. Extract text
            $text = $this->extractText($filePath, $doc->file_type);
            if (empty(trim($text))) {
                throw new Exception("ไม่สามารถดึงข้อความจากเอกสารได้ หรือเอกสารเป็นหน้าว่าง/ภาพสแกน");
            }

            // 2. Chunk text
            $chunks = $this->chunkText($text, 600, 100);
            if (empty($chunks)) {
                throw new Exception("ไม่สามารถแบ่งส่วนข้อความ (Chunking) ได้");
            }

            // 3. Generate all embeddings first (Go ai-service -> hospital-embed by default)
            $total = count($chunks);
            $embeddedModel = $this->goClient->buildLlmConfig()['embed_model'] ?? 'hospital-embed';
            // ที่พักของท่อนที่แปลงแล้ว: ที่เก็บแบบไฟล์ ไม่หายตอน optimize:clear — เนื้อหาหรือโมเดลเปลี่ยนจะได้ key ใหม่
            $staged = Cache::store('quota');
            $prefix = "ai_doc_vec_{$doc->id}_" . md5($embeddedModel . "\0" . implode("\0", $chunks)) . '_';
            $vectors = [];
            foreach (array_keys($chunks) as $idx) {
                if ($vector = $staged->get($prefix . $idx)) {
                    $vectors[$idx] = $vector;
                }
            }

            $startedAt = microtime(true);
            foreach ($chunks as $idx => $chunkContent) {
                if (isset($vectors[$idx])) {
                    continue;
                }
                $done = count($vectors);
                if ($budgetSeconds !== null && microtime(true) - $startedAt >= $budgetSeconds) {
                    return $this->pausedResult($doc, $hadChunks, $done, $total, 0);
                }
                try {
                    $vectors[$idx] = $this->embedText($chunkContent);
                } catch (Exception $e) {
                    $wait = $this->shortRateLimitWait($e->getMessage());
                    if ($wait === null) {
                        throw $e;
                    }

                    return $this->pausedResult($doc, $hadChunks, $done, $total, $wait);
                }
                $staged->put($prefix . $idx, $vectors[$idx], now()->addDays(2));
            }

            // 4. Replace old chunks
            DB::transaction(function () use ($doc, $chunks, $vectors) {
                AiKnowledgeChunk::where('doc_id', $doc->id)->delete();
                foreach ($chunks as $idx => $chunkContent) {
                    AiKnowledgeChunk::create([
                        'doc_id' => $doc->id,
                        'chunk_index' => $idx + 1,
                        'content' => $chunkContent,
                        'embedding' => $vectors[$idx],
                        'embedding_dim' => count($vectors[$idx]),
                        'page_number' => null,
                    ]);
                }
            });
            foreach (array_keys($chunks) as $idx) {
                $staged->forget($prefix . $idx);
            }
            $savedCount = $total;
            $sampleDim = count($vectors[0]);

            $doc->update([
                'status' => 'indexed',
                'chunks_count' => $savedCount,
                'embedded_model' => $embeddedModel,
                'error_message' => null,
            ]);

            return [
                'success' => true,
                'message' => "สร้าง Vector สำเร็จ ({$savedCount} Chunks, {$sampleDim} มิติ)",
                'chunks_count' => $savedCount,
                'dimensions' => $sampleDim
            ];
        } catch (Exception $e) {
            $doc->update([
                'status' => $hadChunks ? 'indexed' : 'failed',
                'error_message' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => "การแปลง Vector ล้มเหลว: " . $e->getMessage(),
                'kept_old' => $hadChunks,
                'done' => $done,
                'total' => $total,
            ];
        }
    }

    /** ยังแปลงไม่ครบ: บันทึกว่าค้างที่ไหน (ปิดหน้าไปแล้วกดแปลงใหม่จะทำต่อ) */
    protected function pausedResult(AiKnowledgeDoc $doc, bool $hadChunks, int $done, int $total, int $wait): array
    {
        $message = "แปลงค้างไว้ที่ {$done}/{$total} ท่อน กดแปลงอีกครั้งเพื่อทำต่อ";
        $doc->update(['status' => $hadChunks ? 'indexed' : 'unindexed', 'error_message' => $message]);

        return [
            'success' => false,
            'partial' => true,
            'done' => $done,
            'total' => $total,
            'wait' => $wait,
            'kept_old' => $hadChunks,
            'message' => $message,
        ];
    }

    /** วินาทีที่ต้องรอเมื่อชนโควตาระยะสั้น (ต่อนาที) — null = ไม่ใช่ หรือเป็นโควตารายวัน */
    protected function shortRateLimitWait(string $error): ?int
    {
        if (!preg_match('/429|quota|rate.?limit/i', $error) || preg_match('/per ?day/i', $error)) {
            return null;
        }
        $seconds = 60.0;
        if (preg_match('/retry in (?:(\d+)h)?(?:(\d+)m(?!s))?(?:([\d.]+)s)?/i', $error, $m) && count($m) > 1) {
            $seconds = (int) $m[1] * 3600 + (int) ($m[2] ?? 0) * 60 + (float) ($m[3] ?? 0);
        }

        return $seconds <= 120 ? (int) ceil($seconds) + 1 : null;
    }

    /**
     * จำกัดการค้นให้อยู่ในเอกสารของโมดูลนี้ (ถ้ามีสิทธิ์) + เอกสารกลางของ รพ. — ไม่ค้นข้ามโมดูล
     */
    protected function applyModuleScope($chunkQuery, ?string $moduleCode, ?array $allowedModuleCodes): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasColumn('ai_knowledge_docs', 'module_code')) {
            return;
        }
        $scopeCodes = ['global'];
        if ($moduleCode && $moduleCode !== 'global'
            && ($allowedModuleCodes === null || in_array($moduleCode, $allowedModuleCodes, true))) {
            $scopeCodes[] = $moduleCode;
        }
        $chunkQuery->whereHas('document', function ($q) use ($scopeCodes) {
            $q->whereIn('module_code', $scopeCodes)->orWhereNull('module_code');
        });
    }

    /**
     * มีท่อนเอกสารที่แปลง Vector แล้วในขอบเขตของโมดูลนี้หรือไม่ (เช็กก่อนเรียก embed เพื่อไม่เสียค่าเรียกโมเดลเปล่า ๆ)
     */
    public function hasSearchableChunks(?string $moduleCode, ?array $allowedModuleCodes = null): bool
    {
        $query = AiKnowledgeChunk::query()->whereNotNull('embedding');
        $this->applyModuleScope($query, $moduleCode, $allowedModuleCodes);

        return $query->exists();
    }

    /**
     * Search knowledge base using Vector Cosine Similarity and generate an answer.
     * Supports module-scoped RAG (global hospital policies + current module docs) and RBAC guardrails.
     */
    public function searchAndAnswer(
        string $question,
        ?int $specificDocId = null,
        ?string $moduleCode = null,
        ?array $allowedModuleCodes = null
    ): array {
        $topK = (int) AiSetting::get('rag_top_k', 4);
        $minScore = (float) AiSetting::get('rag_min_score', 0.55);

        // 1. Generate embedding for user query
        try {
            $queryVector = $this->embedText($question);
        } catch (Exception $e) {
            return [
                'success' => false,
                'answer' => "ไม่สามารถเชื่อมต่อระบบสร้าง Embedding เพื่อสืบค้นเอกสารได้: " . $e->getMessage(),
                'sources' => []
            ];
        }

        // 2. Fetch candidate chunks from DB (scoped by module_code + allowed modules)
        $query = AiKnowledgeChunk::with('document')
            ->whereNotNull('embedding');

        // ขอบเขตโมดูลบังคับเสมอ — แม้ระบุ doc_id มา ก็ค้นได้เฉพาะเอกสารของโมดูลนี้/ส่วนกลาง
        $this->applyModuleScope($query, $moduleCode, $allowedModuleCodes);
        if ($specificDocId) {
            $query->where('doc_id', $specificDocId);
        }

        $allChunks = $query->get();
        if ($allChunks->isEmpty()) {
            return [
                'success' => false,
                'answer' => "ยังไม่มีเอกสารใดในคลังความรู้ที่ถูกแปลงเป็น Vector หรือยังไม่มีเอกสารที่เกี่ยวข้อง",
                'sources' => []
            ];
        }

        // 3. Compute Cosine Similarity for each chunk
        $ranked = [];
        foreach ($allChunks as $chunk) {
            $chunkVector = $chunk->embedding;
            if (!is_array($chunkVector) || empty($chunkVector)) {
                continue;
            }

            // Dimension match check
            if (count($chunkVector) !== count($queryVector)) {
                continue; // Skips chunks indexed with different models
            }

            $score = $this->cosineSimilarity($queryVector, $chunkVector);
            if ($score >= $minScore) {
                $ranked[] = [
                    'chunk' => $chunk,
                    'score' => round($score, 4)
                ];
            }
        }

        // Sort by score DESC
        usort($ranked, function ($a, $b) {
            return $b['score'] <=> $a['score'];
        });

        // Take Top K
        $topMatches = array_slice($ranked, 0, $topK);

        if (empty($topMatches)) {
            return [
                'success' => true,
                'answer' => "ขออภัย จากการสืบค้นคลังความรู้โรงพยาบาล ไม่พบบทความหรือระเบียบปฏิบัติที่เกี่ยวข้องโดยตรงกับคำถามนี้ (คะแนนความสอดคล้องต่ำกว่าเกณฑ์ {$minScore})",
                'sources' => []
            ];
        }

        // 4. Construct context for LLM synthesis
        $contextText = "";
        $sources = [];
        foreach ($topMatches as $i => $match) {
            $chunk = $match['chunk'];
            $doc = $chunk->document;
            $docTitle = $doc ? $doc->title : 'เอกสารทั่วไป';
            $num = $i + 1;

            $contextText .= "\n--- [แหล่งอ้างอิงที่ {$num}: {$docTitle} (ชิ้นส่วน #{$chunk->chunk_index})] ---\n";
            $contextText .= $chunk->content . "\n";

            $sources[] = [
                'doc_id' => $chunk->doc_id,
                'title' => $docTitle,
                'chunk_index' => $chunk->chunk_index,
                'page_number' => $chunk->page_number,
                'score' => $match['score'],
                'snippet' => mb_substr($chunk->content, 0, 150) . '...'
            ];
        }

        $systemPrompt = "คุณคือ ดองกี้ ผู้ช่วยตอบคำถามจากคลังความรู้โรงพยาบาล
หน้าที่ของคุณคือ: ตอบคำถามของผู้ใช้โดยอ้างอิงข้อมูลจากบริบทเอกสารที่จัดเตรียมให้เท่านั้น โดยแทนตัวเองว่า 'ดองกี้' หรือ 'ผม' (ห้ามใส่สร้อยหรือวงเล็บต่อท้ายคำว่าดองกี้)
กฎเกณฑ์การตอบ:
1. ตอบเป็นภาษาไทยที่สุภาพ เข้าใจง่าย ถูกต้องตามหลักการทางการแพทย์และการบริหารงานโรงพยาบาล
2. อ้างอิงชื่อเอกสารที่ใช้ตอบ เช่น [อ้างอิงจาก: ชื่อนิติกรรม/คู่มือ CPG]
3. หากข้อมูลในบริบทเอกสารไม่มีคำตอบสำหรับคำถามนี้ ให้ระบุตรงๆ ว่าไม่พบข้อมูลในเอกสารที่สืบค้นได้ ห้ามแต่งเติมข้อมูลที่ไม่มีอยู่จริง";

        $userPrompt = "บริบทเอกสารอ้างอิงจากคลังความรู้:\n{$contextText}\n\nคำถาม: {$question}";

        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userPrompt]
        ];

        try {
            $answer = $this->goClient->complete($messages, ['temperature' => 0.2]);
            return [
                'success' => true,
                'answer' => $answer,
                'sources' => $sources
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'answer' => "สืบค้นเอกสารพบ แต่เกิดข้อผิดพลาดในการสร้างคำตอบจากโมเดล: " . $e->getMessage(),
                'sources' => $sources
            ];
        }
    }

    /**
     * Compute Cosine Similarity between two float vectors.
     */
    public function cosineSimilarity(array $a, array $b): float
    {
        $dotProduct = 0.0;
        $normA = 0.0;
        $normB = 0.0;
        $len = min(count($a), count($b));
        if ($len === 0) return 0.0;

        for ($i = 0; $i < $len; $i++) {
            $valA = (float) $a[$i];
            $valB = (float) $b[$i];
            $dotProduct += $valA * $valB;
            $normA += $valA * $valA;
            $normB += $valB * $valB;
        }

        if ($normA <= 0.0 || $normB <= 0.0) return 0.0;

        return (float) ($dotProduct / (sqrt($normA) * sqrt($normB)));
    }

    /**
     * Chunk text with sliding window overlap.
     */
    public function chunkText(string $text, int $chunkSize = 600, int $overlap = 100): array
    {
        // Normalize whitespace and newlines
        $text = preg_replace("/\r\n|\r/", "\n", $text);
        $text = preg_replace("/\n{3,}/", "\n\n", $text);
        $text = trim($text);

        $len = mb_strlen($text);
        if ($len <= $chunkSize) {
            return [$text];
        }

        $chunks = [];
        $start = 0;

        while ($start < $len) {
            $end = min($start + $chunkSize, $len);
            
            // Try to break at paragraph or newline or space in the latter half
            if ($end < $len) {
                $slice = mb_substr($text, $start, $chunkSize);
                $breakPos = false;
                foreach (["\n\n", "\n", ". ", " "] as $delimiter) {
                    $pos = mb_strrpos($slice, $delimiter);
                    if ($pos !== false && $pos > ($chunkSize * 0.5)) {
                        $breakPos = $pos + mb_strlen($delimiter);
                        break;
                    }
                }

                if ($breakPos !== false && $breakPos > $overlap) {
                    $end = $start + $breakPos;
                }
            }

            $chunk = trim(mb_substr($text, $start, $end - $start));
            if (!empty($chunk)) {
                $chunks[] = $chunk;
            }

            if ($end >= $len) {
                break;
            }

            // Strictly advance start position
            $nextStart = $end - $overlap;
            if ($nextStart <= $start) {
                $nextStart = $start + max(1, (int)($chunkSize * 0.5));
            }
            $start = $nextStart;
        }

        return $chunks;
    }

    /**
     * Extract raw text from file based on extension.
     */
    public function extractText(string $filePath, string $extension): string
    {
        $ext = strtolower($extension);

        if (in_array($ext, ['txt', 'md', 'csv', 'json'])) {
            return $this->sanitizeUtf8((string) @file_get_contents($filePath));
        }

        if ($ext === 'docx') {
            return $this->sanitizeUtf8($this->extractDocxText($filePath));
        }

        if ($ext === 'pdf') {
            return $this->sanitizeUtf8($this->extractPdfText($filePath));
        }

        return $this->sanitizeUtf8((string) @file_get_contents($filePath));
    }

    /**
     * Clean malformed UTF-8 bytes, control chars, and broken embedded-font glyphs (common in Thai PDFs)
     * so json_encode() and embedding APIs never fail with "Malformed UTF-8 characters".
     */
    public function sanitizeUtf8(string $text): string
    {
        if ($text === '') {
            return '';
        }

        // Remove BOM if present
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text) ?? $text;

        // Strip invalid UTF-8 byte sequences
        if (function_exists('iconv')) {
            $cleaned = @iconv('UTF-8', 'UTF-8//IGNORE', $text);
            if ($cleaned !== false) {
                $text = $cleaned;
            }
        }
        $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');

        // Remove NULL / control characters except tab, LF, CR
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u', ' ', $text) ?? $text;

        // Remove Unicode replacement character () and zero-width artifacts from embedded Thai PDF fonts
        $text = str_replace(["\xEF\xBF\xBD", "\u{200B}", "\u{200C}", "\u{200D}", "\u{FEFF}"], '', $text);

        // Normalize line endings and collapse excessive spaces
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace('/[ \t]+/u', ' ', $text) ?? $text;
        $text = preg_replace("/\n{3,}/u", "\n\n", $text) ?? $text;

        return trim($text);
    }

    /**
     * Extract text from DOCX using ZipArchive XML parsing.
     */
    protected function extractDocxText(string $filePath): string
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath) === true) {
            if (($index = $zip->locateName('word/document.xml')) !== false) {
                $xmlData = $zip->getFromIndex($index);
                $zip->close();

                // Strip XML tags and retain spaces/linebreaks
                $xml = simplexml_load_string($xmlData, "SimpleXMLElement", LIBXML_NOENT | LIBXML_XINCLUDE | LIBXML_NOERROR | LIBXML_NOWARNING);
                if ($xml !== false) {
                    return strip_tags($xml->asXML());
                }
                return strip_tags(str_replace(['</w:p>', '</w:tr>'], ["\n", "\n"], $xmlData));
            }
            $zip->close();
        }
        return '';
    }

    /**
     * Extract text from PDF.
     */
    protected function extractPdfText(string $filePath): string
    {
        // Check if Smalot\PdfParser exists
        if (class_exists('Smalot\PdfParser\Parser')) {
            try {
                $parser = new \Smalot\PdfParser\Parser();
                $pdf = $parser->parseFile($filePath);
                return $pdf->getText();
            } catch (Exception $e) {
                Log::warning("Smalot PdfParser failed: " . $e->getMessage());
            }
        }

        // Native PDF text stream extraction fallback
        $content = @file_get_contents($filePath);
        if (!$content) return '';

        $text = '';
        // Look for stream contents
        if (preg_match_all('/stream[\r\n]+(.*?)[\r\n]+endstream/is', $content, $matches)) {
            foreach ($matches[1] as $stream) {
                // Try decompressing flate stream
                $decompressed = @gzuncompress($stream);
                if ($decompressed === false) {
                    $decompressed = @gzinflate($stream);
                }
                $data = $decompressed ?: $stream;

                // Extract text within BT...ET blocks
                if (preg_match_all('/BT[\r\n]+(.*?)[\r\n]+ET/is', $data, $textBlocks)) {
                    foreach ($textBlocks[1] as $block) {
                        if (preg_match_all('/\((.*?)\)\s*T[jJ]/s', $block, $tjMatches)) {
                            $text .= implode(' ', $tjMatches[1]) . "\n";
                        }
                    }
                }
            }
        }

        return trim($text) ?: strip_tags($content);
    }
}
