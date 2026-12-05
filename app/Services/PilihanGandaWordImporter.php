<?php

namespace App\Services;

use App\Services\Exceptions\PilihanGandaImportLimitException;
use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;
use ZipArchive;

/**
 * Membaca soal Pilihan Ganda dari dokumen Microsoft Word (.docx).
 *
 * Format (longgar, mirip Aiken di Moodle tetapi langsung dari .docx):
 *   1. Pertanyaan                       ← "1." / "1)" atau penomoran otomatis Word
 *   A. Pilihan                          ← "A." / "a)" / "(A)" atau huruf otomatis Word
 *   Kunci: A                            ← juga "Kunci Jawaban:", "Jawaban:", "ANSWER:"
 *   Wajib: Tidak                        ← opsional
 *
 * Keamanan: hanya membaca XML teks di dalam arsip (tanpa eksekusi apa pun), dengan batas ukuran,
 * jumlah entri, dan penolakan DOCTYPE (mencegah XXE / zip bomb / "billion laughs").
 * Hasil memakai struktur baris yang sama dengan import Excel (pratinjau & simpan dipakai bersama).
 */
class PilihanGandaWordImporter
{
    private const NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    private const MAX_ENTRIES = 2000;

    private const MAX_XML_BYTES = 15 * 1024 * 1024;

    public const MAX_QUESTIONS = 500;

    private const PLACEHOLDER_QUESTION = 'Tulis pertanyaan pertama di sini';

    public function __construct(private readonly PilihanGandaImporter $base) {}

    /**
     * @return array{rows: array<int, array<string, mixed>>, skipped_examples: int}
     */
    public function parse(string $path): array
    {
        [$document, $numbering] = $this->readParts($path);

        $paragraphs = $this->paragraphs($document, $this->numberFormats($numbering));
        [$blocks, $skippedExamples] = $this->group($paragraphs);

        if (count($blocks) > self::MAX_QUESTIONS) {
            throw new PilihanGandaImportLimitException(__('Maksimal :max soal per file Word. Pecah dokumen menjadi beberapa file.', ['max' => self::MAX_QUESTIONS]));
        }

        $rows = [];
        foreach ($blocks as $i => $block) {
            $rows[] = $this->toRow($i + 1, $block);
        }

        return ['rows' => $rows, 'skipped_examples' => $skippedExamples];
    }

    /** @return array{0: string, 1: ?string} */
    private function readParts(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('not a docx');
        }

        try {
            if ($zip->numFiles > self::MAX_ENTRIES) {
                throw new RuntimeException('too many entries');
            }

            $read = function (string $name) use ($zip): ?string {
                $stat = $zip->statName($name);
                if ($stat === false) {
                    return null;
                }
                if ($stat['size'] > self::MAX_XML_BYTES) {
                    throw new RuntimeException('xml too large');
                }
                $xml = $zip->getFromName($name, self::MAX_XML_BYTES + 1);
                if ($xml === false || strlen($xml) > self::MAX_XML_BYTES) {
                    throw new RuntimeException('xml unreadable');
                }
                if (stripos($xml, '<!DOCTYPE') !== false || stripos($xml, '<!ENTITY') !== false) {
                    throw new RuntimeException('doctype not allowed');
                }

                return $xml;
            };

            $document = $read('word/document.xml');
            if ($document === null) {
                throw new RuntimeException('missing document.xml');
            }

            return [$document, $read('word/numbering.xml')];
        } finally {
            $zip->close();
        }
    }

    private function xpath(string $xml): DOMXPath
    {
        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $ok = $dom->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (! $ok) {
            throw new RuntimeException('invalid xml');
        }

        $xp = new DOMXPath($dom);
        $xp->registerNamespace('w', self::NS);

        return $xp;
    }

    /**
     * Format penomoran otomatis Word: numId → ilvl → numFmt (decimal, upperLetter, lowerLetter, bullet, ...).
     *
     * @return array<string, array<string, string>>
     */
    private function numberFormats(?string $xml): array
    {
        if ($xml === null) {
            return [];
        }

        $xp = $this->xpath($xml);
        $abstract = [];
        foreach ($xp->query('//w:abstractNum') as $node) {
            /** @var DOMElement $node */
            $levels = [];
            foreach ($xp->query('w:lvl', $node) as $lvl) {
                /** @var DOMElement $lvl */
                $fmt = $xp->query('w:numFmt', $lvl)->item(0);
                $levels[$lvl->getAttributeNS(self::NS, 'ilvl')] = $fmt instanceof DOMElement ? $fmt->getAttributeNS(self::NS, 'val') : 'decimal';
            }
            $abstract[$node->getAttributeNS(self::NS, 'abstractNumId')] = $levels;
        }

        $map = [];
        foreach ($xp->query('//w:num') as $num) {
            /** @var DOMElement $num */
            $ref = $xp->query('w:abstractNumId', $num)->item(0);
            if ($ref instanceof DOMElement) {
                $map[$num->getAttributeNS(self::NS, 'numId')] = $abstract[$ref->getAttributeNS(self::NS, 'val')] ?? [];
            }
        }

        return $map;
    }

    /**
     * Paragraf isi dokumen (di luar tabel/kotak petunjuk) beserta jenis penomoran otomatisnya.
     *
     * @param  array<string, array<string, string>>  $formats
     * @return list<array{text: string, auto: ?string, image: bool}>
     */
    private function paragraphs(string $xml, array $formats): array
    {
        $xp = $this->xpath($xml);
        $out = [];

        foreach ($xp->query('//w:body//w:p[not(ancestor::w:tbl)]') as $p) {
            $text = '';
            foreach ($xp->query('.//w:t|.//w:tab|.//w:br', $p) as $node) {
                $text .= $node->localName === 't' ? $node->textContent : ' ';
            }
            $text = trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $text) ?? '');

            $auto = null;
            $numId = $xp->query('w:pPr/w:numPr/w:numId', $p)->item(0);
            if ($numId instanceof DOMElement) {
                $ilvlNode = $xp->query('w:pPr/w:numPr/w:ilvl', $p)->item(0);
                $ilvl = $ilvlNode instanceof DOMElement ? $ilvlNode->getAttributeNS(self::NS, 'val') : '0';
                $fmt = $formats[$numId->getAttributeNS(self::NS, 'val')][$ilvl] ?? 'decimal';
                $auto = match (true) {
                    str_contains(strtolower($fmt), 'letter') => 'option',
                    $fmt === 'bullet' || $fmt === 'none' => null,
                    default => 'question',
                };
            }

            $out[] = [
                'text' => $text,
                'auto' => $auto,
                'image' => $xp->query('.//w:drawing|.//w:pict', $p)->length > 0,
            ];
        }

        return $out;
    }

    /**
     * Kelompokkan paragraf menjadi blok soal.
     *
     * @param  list<array{text: string, auto: ?string, image: bool}>  $paragraphs
     * @return array{0: list<array<string, mixed>>, 1: int}
     */
    private function group(array $paragraphs): array
    {
        // Template: hanya bagian setelah "SOAL ANDA" yang dibaca.
        foreach ($paragraphs as $i => $p) {
            if (str_starts_with(mb_strtoupper($p['text']), 'SOAL ANDA')) {
                $paragraphs = array_slice($paragraphs, $i + 1);
                break;
            }
        }

        $blocks = [];
        $cur = null;
        $inExample = false;
        $skippedExamples = 0;
        $afterKey = false;

        $flush = function () use (&$cur, &$blocks, &$afterKey): void {
            if ($cur !== null) {
                $blocks[] = $cur;
            }
            $cur = null;
            $afterKey = false;
        };
        $start = function (?string $no, string $text, bool $image) use (&$cur, $flush): void {
            $flush();
            $cur = ['no' => $no, 'question' => $text, 'options' => [], 'answer' => null, 'required' => '', 'errors' => [], 'image' => $image];
        };

        foreach ($paragraphs as $p) {
            $text = $p['text'];
            $upper = mb_strtoupper($text);

            if ($upper === 'CONTOH') {
                $flush();
                $inExample = true;

                continue;
            }
            if ($upper === 'AKHIR CONTOH') {
                $inExample = false;

                continue;
            }
            if ($inExample) {
                if (preg_match('/^\d+\s*[.)]\s+\S/u', $text) || $p['auto'] === 'question') {
                    $skippedExamples++;
                }

                continue;
            }
            if ($text === '') {
                if ($p['image'] && $cur !== null) {
                    $cur['image'] = true;
                }

                continue;
            }

            if (preg_match('/^(?:kunci(?:\s+jawaban)?|jawaban|answer)\s*:\s*(.*)$/iu', $text, $m)) {
                if ($cur !== null) {
                    $cur['answer'] = trim($m[1]);
                    $afterKey = true;
                }

                continue;
            }
            if (preg_match('/^wajib(?:\s+dijawab)?\s*:\s*(.*)$/iu', $text, $m)) {
                if ($cur !== null) {
                    $cur['required'] = trim($m[1]);
                }

                continue;
            }

            if (preg_match('/^(\d{1,4})\s*[.)]\s*(.+)$/u', $text, $m)) {
                $start($m[1], trim($m[2]), $p['image']);

                continue;
            }
            if ($p['auto'] === 'question') {
                $start(null, $text, $p['image']);

                continue;
            }

            $isOption = preg_match('/^\(?([A-Za-z])\s*[.)]\s*(.+)$/u', $text, $m) === 1;
            if ($cur !== null && ! $afterKey && ($isOption || $p['auto'] === 'option')) {
                $letter = $isOption ? strtoupper($m[1]) : chr(65 + count($cur['options']));
                $body = $isOption ? trim($m[2]) : $text;
                if (isset($cur['options'][$letter])) {
                    $cur['errors'][] = __('Pilihan :letter ditulis lebih dari sekali.', ['letter' => $letter]);
                }
                $cur['options'][$letter] = $body;

                continue;
            }

            // Teks biasa: lanjutan pertanyaan (sebelum pilihan pertama) atau awal soal baru (gaya Aiken, tanpa nomor).
            if ($cur !== null && $cur['options'] === [] && ! $afterKey) {
                $cur['question'] .= "\n".$text;
            } else {
                $start(null, $text, $p['image']);
            }
        }
        $flush();

        // Buang placeholder template dan teks yang bukan soal (judul, keterangan): tanpa pilihan & tanpa kunci.
        $blocks = array_values(array_filter($blocks, function (array $b): bool {
            if (str_starts_with($b['question'], self::PLACEHOLDER_QUESTION)) {
                return false;
            }

            return $b['options'] !== [] || $b['answer'] !== null;
        }));

        return [$blocks, $skippedExamples];
    }

    /** @param  array<string, mixed>  $block */
    private function toRow(int $index, array $block): array
    {
        $letters = ['A', 'B', 'C', 'D', 'E'];
        $extraErrors = $block['errors'];

        foreach (array_keys($block['options']) as $letter) {
            if (! in_array($letter, $letters, true)) {
                $extraErrors[] = __('Pilihan :letter tidak didukung. Gunakan maksimal 5 pilihan (A sampai E).', ['letter' => $letter]);
            }
        }

        $answer = (string) ($block['answer'] ?? '');
        if (preg_match('/^\(?([A-Za-z])\)?\.?(?:\s|$)/u', $answer, $m)) {
            $answer = strtoupper($m[1]);
        }

        $values = [
            (string) ($block['no'] ?? $index),
            trim($block['question']),
            ...array_map(fn (string $l) => (string) ($block['options'][$l] ?? ''), $letters),
            $answer,
            (string) $block['required'],
        ];

        $row = $this->base->validateRow($index, $values);
        $row['errors'] = array_values(array_unique([...$extraErrors, ...$row['errors']]));
        $row['label'] = __('Soal :no', ['no' => $block['no'] ?? $index]);
        $row['warnings'] = $block['image']
            ? [__('Gambar di soal ini tidak ikut diimpor (belum didukung). Tambahkan gambar lewat editor soal setelah disimpan.')]
            : [];

        return $row;
    }
}
