<?php

namespace App\Services\Ai;

use App\Models\LicenseAiChunk;
use App\Models\LicenseAiDoc;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * บริการจัดการและค้นหา Vector คู่มือ/เอกสารกลางสำหรับโปรแกรมลูกค้า (แยกตาม program_id)
 * - ใช้โมเดล Embedding ของ SmartData 10989 เอง (ไม่เปิด /v1/embeddings ออกภายนอก)
 * - ไม่ปนกับ ai_knowledge_docs / ai_knowledge_chunks ของ SmartData 10989
 */
class LicenseAiKnowledgeService
{
    public function __construct(
        protected ?VectorRagService $rag = null,
        protected ?GoAiClient $go = null
    ) {
        $this->rag = $rag ?? app(VectorRagService::class);
        $this->go = $go ?? app(GoAiClient::class);
    }

    /**
     * PDPA gate: ปฏิเสธคำถามที่มีข้อมูลส่วนบุคคลก่อนส่งเข้า Embedding หรือค้นหา
     */
    public function isSafeQuery(string $query): bool
    {
        $q = trim($query);
        if ($q === '') {
            return false;
        }
        $patterns = [
            '/\b\d{13}\b/', // เลขบัตรประชาชน 13 หลัก
            '/\b0\d{1,2}-?\d{3}-?\d{4}\b/', // เบอร์โทร
            '/[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}/i', // อีเมล
            '/\b(hn|an|vn)\s*[:#-]?\s*\d{4,}/i', // รหัสผู้ป่วย
        ];
        foreach ($patterns as $re) {
            if (preg_match($re, $q)) {
                return false;
            }
        }
        return true;
    }

    /**
     * แกะข้อความ -> แบ่งท่อน -> แปลง Vector ด้วย Go AI ของ 10989 -> บันทึกลง license_ai_chunks
     */
    public function indexDocument(LicenseAiDoc $doc): array
    {
        $doc->update(['status' => 'indexing', 'error_message' => null]);

        try {
            $absPath = Storage::disk('local')->path($doc->file_path);
            if (!is_file($absPath)) {
                throw new \RuntimeException('ไม่พบไฟล์ต้นฉบับบน private storage');
            }

            $rawText = $this->rag->extractText($absPath, strtolower($doc->file_type));
            $text = trim($this->rag->sanitizeUtf8($rawText));
            if ($text === '') {
                throw new \RuntimeException('ไม่สามารถดึงข้อความจากไฟล์นี้ได้ (อาจเป็นภาพสแกนหรือไฟล์ว่าง)');
            }

            $chunks = $this->rag->chunkText($text, 700, 120);
            if (empty($chunks)) {
                throw new \RuntimeException('ไม่สามารถแบ่งข้อความเป็นท่อน (chunk) ได้');
            }

            $llmCfg = $this->go->buildLlmConfig();
            $embedModel = trim((string) ($llmCfg['embed_model'] ?? ''));
            $vectors = [];
            $embedError = null;

            if ($embedModel !== '') {
                try {
                    foreach (array_chunk($chunks, 16) as $batch) {
                        $batchVecs = $this->go->embed(array_values($batch));
                        foreach ($batchVecs as $v) {
                            $vectors[] = is_array($v) ? $v : [];
                        }
                    }
                    if (count($vectors) !== count($chunks)) {
                        $vectors = [];
                        $embedError = 'จำนวน Vector ที่ได้ไม่ตรงกับจำนวนท่อนข้อความ';
                    }
                } catch (\Throwable $e) {
                    $vectors = [];
                    $embedError = $e->getMessage();
                }
            }

            $now = now();
            $rows = [];
            foreach ($chunks as $idx => $content) {
                $vec = $vectors[$idx] ?? null;
                $hasVec = is_array($vec) && !empty($vec);
                $rows[] = [
                    'doc_id' => $doc->id,
                    'program_id' => $doc->program_id,
                    'chunk_index' => $idx,
                    'page_number' => null,
                    'content' => $content,
                    'embedding' => $hasVec ? json_encode($vec, JSON_UNESCAPED_UNICODE) : null,
                    'embedding_dim' => $hasVec ? count($vec) : null,
                    'embed_model' => $hasVec ? $embedModel : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            DB::transaction(function () use ($doc, $rows, $vectors, $embedModel, $embedError) {
                LicenseAiChunk::where('doc_id', $doc->id)->delete();
                foreach (array_chunk($rows, 100) as $batch) {
                    LicenseAiChunk::insert($batch);
                }
                $hasAllVecs = !empty($vectors) && count($vectors) === count($rows);
                $doc->update([
                    'status' => $hasAllVecs ? 'ready' : 'keyword_only',
                    'chunk_count' => count($rows),
                    'embed_model' => $hasAllVecs ? $embedModel : null,
                    'error_message' => $embedError,
                ]);
            });

            $doc->refresh();
            return [
                'success' => true,
                'status' => $doc->status,
                'chunk_count' => $doc->chunk_count,
                'embed_model' => $doc->embed_model,
                'warning' => $embedError,
                'message' => $doc->status === 'ready'
                    ? "อัปโหลดและสร้าง Vector สำเร็จ ({$doc->chunk_count} ท่อน · {$doc->embed_model})"
                    : "บันทึกข้อความสำเร็จ ({$doc->chunk_count} ท่อน · โหมดค้นด้วยคำสำคัญ เนื่องจากยังสร้าง Vector ไม่ได้)",
            ];
        } catch (\Throwable $e) {
            $doc->update([
                'status' => 'error',
                'error_message' => mb_substr($e->getMessage(), 0, 500),
            ]);

            return [
                'success' => false,
                'message' => 'ประมวลผลเอกสารไม่สำเร็จ: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * ค้นหาท่อนเอกสารเฉพาะ program_id ด้วย Hybrid Vector (Cosine + Keyword) และ fallback เป็น Keyword อัตโนมัติ
     */
    public function search(int $programId, string $query, int $topK = 5, float $minScore = 0.35): array
    {
        $topK = max(1, min($topK, 10));
        $chunks = LicenseAiChunk::with('document:id,title,filename')
            ->where('program_id', $programId)
            ->get(['id', 'doc_id', 'chunk_index', 'page_number', 'content', 'embedding', 'embedding_dim', 'embed_model']);

        if ($chunks->isEmpty()) {
            return [];
        }

        $qVec = [];
        $activeEmbed = '';
        try {
            $llmCfg = $this->go->buildLlmConfig();
            $activeEmbed = trim((string) ($llmCfg['embed_model'] ?? ''));
            $hasEmbedded = $activeEmbed !== '' && $chunks->contains(fn ($c) => $c->embed_model === $activeEmbed && !empty($c->embedding));
            if ($hasEmbedded) {
                $qVec = $this->go->embed($query);
            }
        } catch (\Throwable) {
            $qVec = [];
        }

        $terms = $this->extractTerms($query);
        $ranked = [];

        foreach ($chunks as $chunk) {
            $hay = mb_strtolower(($chunk->document?->title ?? '') . ' ' . $chunk->content, 'UTF-8');
            $kw = $this->keywordScore($terms, $hay);
            $cos = 0.0;
            $usedVector = false;

            if (!empty($qVec) && !empty($chunk->embedding) && $chunk->embed_model === $activeEmbed && count($chunk->embedding) === count($qVec)) {
                $cos = $this->rag->cosineSimilarity($qVec, $chunk->embedding);
                $usedVector = true;
            }

            if ($usedVector) {
                $score = !empty($terms) && $kw > 0 ? (0.78 * $cos + 0.22 * $kw) : $cos;
                if ($cos < $minScore && !($kw >= 0.5 && $score >= $minScore * 0.8)) {
                    continue;
                }
            } else {
                if ($kw <= 0) {
                    continue;
                }
                $score = $kw;
            }

            $ranked[] = [
                'doc_id' => $chunk->doc_id,
                'title' => (string) ($chunk->document?->title ?? 'เอกสารกลาง'),
                'chunk_index' => (int) $chunk->chunk_index,
                'page_number' => $chunk->page_number,
                'score' => round($score, 4),
                'snippet' => mb_substr($chunk->content, 0, 180) . (mb_strlen($chunk->content) > 180 ? '...' : ''),
                'content' => $chunk->content,
                'mode' => $usedVector ? 'hybrid_vector' : 'keyword',
            ];
        }

        usort($ranked, fn ($a, $b) => $b['score'] <=> $a['score']);

        return array_slice($ranked, 0, $topK);
    }

    /**
     * ค้นหา Schema HOSxP กลางจากตาราง ai_knowledge_vectors (เฉพาะ module_code = 'hosxp' เท่านั้น!)
     * แยกขาดจากโมดูลภายในของ SmartData (hr_payroll, incident, mra ฯลฯ) เพื่อความปลอดภัย
     */
    public function searchHosxpSchema(string $query, int $topK = 4, float $minScore = 0.32): array
    {
        $topK = max(1, min($topK, 10));
        if (!\Illuminate\Support\Facades\Schema::hasTable('ai_knowledge_vectors')) {
            return [];
        }

        $blockedKeys = ['table_hosxp_opduser', 'table_hosxp_nhso_token', 'table_hosxp_db_credential_client_status', 'table_hosxp_computer_hardware'];
        $rows = DB::table('ai_knowledge_vectors')
            ->where('module_code', 'hosxp')
            ->whereNotIn('source_key', $blockedKeys)
            ->get(['id', 'source_key', 'title', 'content', 'embedding', 'embed_model']);

        if ($rows->isEmpty()) {
            return [];
        }

        $qVec = [];
        $activeEmbed = '';
        try {
            $llmCfg = $this->go->buildLlmConfig();
            $activeEmbed = trim((string) ($llmCfg['embed_model'] ?? ''));
            $hasEmbedded = $activeEmbed !== '' && $rows->contains(fn ($r) => $r->embed_model === $activeEmbed && !empty($r->embedding));
            if ($hasEmbedded) {
                $qVec = $this->go->embed($query);
            }
        } catch (\Throwable) {
            $qVec = [];
        }

        $terms = $this->extractTerms($query);
        $ranked = [];
        foreach ($rows as $row) {
            $hay = mb_strtolower($row->source_key . ' ' . $row->title . ' ' . $row->content, 'UTF-8');
            $kw = $this->keywordScore($terms, $hay);
            $cos = 0.0;
            $usedVector = false;

            if (!empty($qVec) && !empty($row->embedding) && $row->embed_model === $activeEmbed) {
                $vec = is_string($row->embedding) ? json_decode($row->embedding, true) : $row->embedding;
                if (is_array($vec) && count($vec) === count($qVec)) {
                    $cos = $this->rag->cosineSimilarity($qVec, $vec);
                    $usedVector = true;
                }
            }

            if ($usedVector) {
                $score = !empty($terms) && $kw > 0 ? (0.78 * $cos + 0.22 * $kw) : $cos;
                if ($cos < $minScore && !($kw >= 0.4 && $score >= $minScore * 0.75)) {
                    continue;
                }
            } else {
                if ($kw <= 0) {
                    continue;
                }
                $score = $kw;
            }

            $ranked[] = [
                'doc_id' => (int) $row->id,
                'source_key' => (string) $row->source_key,
                'title' => (string) $row->title,
                'chunk_index' => 0,
                'page_number' => null,
                'score' => round($score, 4),
                'snippet' => mb_substr((string) $row->content, 0, 180) . (mb_strlen((string) $row->content) > 180 ? '...' : ''),
                'content' => (string) $row->content,
                'mode' => $usedVector ? 'hybrid_vector' : 'keyword',
            ];
        }

        usort($ranked, fn ($a, $b) => $b['score'] <=> $a['score']);

        return array_slice($ranked, 0, $topK);
    }

    protected function extractTerms(string $q): array
    {
        $q = mb_strtolower(trim($q), 'UTF-8');
        $parts = preg_split('/[\s,?!()\/"\'\.\-:;]+/u', $q) ?: [];
        $seen = [];
        $out = [];
        foreach ($parts as $p) {
            if (mb_strlen($p) < 2) {
                continue;
            }
            if (!isset($seen[$p])) {
                $seen[$p] = true;
                $out[] = $p;
            }
            // สำหรับข้อความไทยยาว ๆ ที่ไม่มีเว้นวรรค ให้แตก 4-gram เพิ่ม
            if (mb_strlen($p) > 6 && preg_match('/[\x{0E00}-\x{0E7F}]/u', $p)) {
                $len = mb_strlen($p);
                for ($i = 0; $i + 4 <= $len && count($out) < 40; $i++) {
                    $gram = mb_substr($p, $i, 4);
                    if (!isset($seen[$gram])) {
                        $seen[$gram] = true;
                        $out[] = $gram;
                    }
                }
            }
        }
        return $out;
    }

    protected function keywordScore(array $terms, string $hay): float
    {
        if (empty($terms)) {
            return 0.0;
        }
        $hits = 0;
        foreach ($terms as $t) {
            if (mb_strpos($hay, $t) !== false) {
                $hits++;
            }
        }
        return $hits / count($terms);
    }
}
