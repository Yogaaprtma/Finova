<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class TransactionImportService
{
    public const MAX_ROWS = 500;

    public function __construct(
        private TransactionService $transactionService,
    ) {}

    /**
     * Parse an uploaded CSV file and return structured preview rows with duplicate flags.
     *
     * @return array<string, mixed>
     */
    public function parsePreview(UploadedFile $file, User $user): array
    {
        $raw = file_get_contents($file->getRealPath());
        if ($raw === false) {
            return [
                'rows' => [],
                'delimiter' => ',',
                'summary' => $this->emptySummary(),
                'error' => 'Gagal membaca berkas CSV.',
            ];
        }

        // Strip UTF-8 BOM
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $nonEmptyLines = array_values(array_filter($lines, static fn (string $l): bool => trim($l) !== ''));

        if (count($nonEmptyLines) < 2) {
            return [
                'rows' => [],
                'delimiter' => ',',
                'summary' => $this->emptySummary(),
                'error' => 'Berkas CSV kosong atau tidak memiliki baris data di bawah header.',
            ];
        }

        $delimiter = $this->detectDelimiter($nonEmptyLines[0]);
        $headerRow = str_getcsv($nonEmptyLines[0], $delimiter);
        $columnMap = $this->mapColumns($headerRow);

        if ($columnMap['date'] === null || $columnMap['description'] === null || ($columnMap['amount'] === null && $columnMap['debit'] === null && $columnMap['credit'] === null)) {
            return [
                'rows' => [],
                'delimiter' => $delimiter,
                'summary' => $this->emptySummary(),
                'error' => 'Format kolom CSV tidak dikenali. Pastikan minimal ada kolom Tanggal, Deskripsi, dan Nominal (atau Debit/Kredit).',
            ];
        }

        $categories = Category::where('user_id', $user->id)
            ->get(['id', 'name', 'type'])
            ->map(fn (Category $c) => [
                'id' => (string) $c->id,
                'name' => mb_strtolower(trim($c->name)),
                'type' => $c->type instanceof \BackedEnum ? $c->type->value : (string) $c->type,
            ])
            ->all();

        $parsed = [];
        $skippedRows = 0;
        $minDate = null;
        $maxDate = null;

        $dataLines = array_slice($nonEmptyLines, 1, self::MAX_ROWS);

        foreach ($dataLines as $index => $line) {
            $cols = str_getcsv($line, $delimiter);

            $rawDate = trim((string) ($cols[$columnMap['date']] ?? ''));
            $rawDesc = trim((string) ($cols[$columnMap['description']] ?? ''));

            $date = $this->parseDate($rawDate);
            if ($date === null || $rawDesc === '') {
                $skippedRows++;

                continue;
            }

            [$type, $amount] = $this->resolveTypeAndAmount($cols, $columnMap, $rawDesc);
            if ($amount <= 0) {
                $skippedRows++;

                continue;
            }

            $rawCategory = $columnMap['category'] !== null ? trim((string) ($cols[$columnMap['category']] ?? '')) : '';
            $rawNotes = $columnMap['notes'] !== null ? trim((string) ($cols[$columnMap['notes']] ?? '')) : '';

            $matchedCategoryId = $this->matchCategory($rawCategory, $type, $categories);

            if ($minDate === null || $date < $minDate) {
                $minDate = $date;
            }
            if ($maxDate === null || $date > $maxDate) {
                $maxDate = $date;
            }

            $parsed[] = [
                'row_number' => $index + 2,
                'date' => $date,
                'type' => $type,
                'description' => mb_substr($rawDesc, 0, 255),
                'amount' => $amount,
                'category_id' => $matchedCategoryId,
                'category_raw' => $rawCategory,
                'notes' => $rawNotes !== '' ? mb_substr($rawNotes, 0, 500) : null,
                'is_duplicate' => false,
                'selected' => true,
            ];
        }

        // Duplicate detection against existing user transactions in the date span
        $existingFingerprints = [];
        if ($minDate !== null && $maxDate !== null) {
            $existing = Transaction::where('user_id', $user->id)
                ->whereDate('date', '>=', $minDate)
                ->whereDate('date', '<=', $maxDate)
                ->get(['date', 'amount', 'description']);

            foreach ($existing as $tx) {
                $fp = $this->fingerprint(
                    $tx->date?->format('Y-m-d') ?? '',
                    (int) $tx->amount,
                    (string) $tx->description
                );
                $existingFingerprints[$fp] = true;
            }
        }

        $duplicateRows = 0;
        $totalIncome = 0;
        $totalExpense = 0;
        $seenInBatch = [];

        foreach ($parsed as &$row) {
            $fp = $this->fingerprint($row['date'], $row['amount'], $row['description']);
            if (isset($existingFingerprints[$fp]) || isset($seenInBatch[$fp])) {
                $row['is_duplicate'] = true;
                $row['selected'] = false;
                $duplicateRows++;
            } else {
                $seenInBatch[$fp] = true;
                if ($row['type'] === 'income') {
                    $totalIncome += $row['amount'];
                } else {
                    $totalExpense += $row['amount'];
                }
            }
        }
        unset($row);

        return [
            'rows' => $parsed,
            'delimiter' => $delimiter,
            'truncated' => count($nonEmptyLines) - 1 > self::MAX_ROWS,
            'summary' => [
                'total_rows' => count($parsed) + $skippedRows,
                'valid_rows' => count($parsed),
                'ready_rows' => count($parsed) - $duplicateRows,
                'duplicate_rows' => $duplicateRows,
                'skipped_rows' => $skippedRows,
                'total_income' => $totalIncome,
                'total_expense' => $totalExpense,
            ],
            'error' => null,
        ];
    }

    /**
     * Atomically import validated preview rows into double-entry transactions.
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function commitRows(User $user, string $accountId, array $rows): int
    {
        $imported = 0;

        DB::transaction(function () use ($user, $accountId, $rows, &$imported) {
            foreach ($rows as $row) {
                $payload = [
                    'user_id' => $user->id,
                    'account_id' => $accountId,
                    'amount' => (int) $row['amount'],
                    'description' => trim((string) $row['description']),
                    'date' => (string) $row['date'],
                    'category_id' => ! empty($row['category_id']) ? (string) $row['category_id'] : null,
                    'notes' => ! empty($row['notes']) ? trim((string) $row['notes']) : null,
                    'source' => 'import',
                ];

                if (($row['type'] ?? 'expense') === 'income') {
                    $this->transactionService->createIncome($payload);
                } else {
                    $this->transactionService->createExpense($payload);
                }

                $imported++;
            }
        });

        return $imported;
    }

    private function detectDelimiter(string $headerLine): string
    {
        $candidates = [',', ';', "\t"];
        $best = ',';
        $bestCount = -1;

        foreach ($candidates as $delimiter) {
            $count = count(str_getcsv($headerLine, $delimiter));
            if ($count > $bestCount) {
                $bestCount = $count;
                $best = $delimiter;
            }
        }

        return $best;
    }

    /**
     * @param  array<int, string|null>  $headers
     * @return array<string, int|null>
     */
    private function mapColumns(array $headers): array
    {
        $map = [
            'date' => null,
            'description' => null,
            'type' => null,
            'amount' => null,
            'debit' => null,
            'credit' => null,
            'category' => null,
            'notes' => null,
        ];

        $aliases = [
            'date' => ['tanggal', 'tgl', 'date', 'transactiondate', 'postingdate', 'waktu'],
            'description' => ['deskripsi', 'keterangan', 'uraian', 'description', 'merchant', 'berita', 'narasi', 'memo', 'detail', 'transaksi', 'nama'],
            'type' => ['jenis', 'tipe', 'type', 'mutasi', 'dk', 'crdr'],
            'amount' => ['nominal', 'nominalidr', 'jumlah', 'amount', 'total', 'nilai', 'harga'],
            'debit' => ['debit', 'debet', 'db', 'keluar', 'pengeluaran', 'withdrawal', 'out'],
            'credit' => ['kredit', 'credit', 'cr', 'masuk', 'pemasukan', 'deposit', 'in'],
            'category' => ['kategori', 'category'],
            'notes' => ['catatan', 'notes', 'note', 'keterangan2', 'referensi'],
        ];

        foreach ($headers as $idx => $header) {
            $norm = preg_replace('/[^a-z0-9]/', '', mb_strtolower(trim((string) $header))) ?? '';
            if ($norm === '') {
                continue;
            }

            foreach ($aliases as $key => $keywords) {
                if ($map[$key] !== null) {
                    continue;
                }
                if (in_array($norm, $keywords, true)) {
                    $map[$key] = $idx;
                    break;
                }
            }
        }

        return $map;
    }

    private function parseDate(string $raw): ?string
    {
        if ($raw === '') {
            return null;
        }

        // Handle Indonesian month abbreviations/names if present
        $normalized = str_ireplace(
            ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember', 'Agt', 'Okt', 'Des'],
            ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December', 'Aug', 'Oct', 'Dec'],
            $raw
        );

        $formats = [
            'Y-m-d',
            'd/m/Y',
            'd-m-Y',
            'd/m/y',
            'd-m-y',
            'Y/m/d',
            'd M Y',
            'd F Y',
            'Y-m-d H:i:s',
            'd/m/Y H:i:s',
        ];

        foreach ($formats as $format) {
            try {
                $parsed = Carbon::createFromFormat($format, $normalized);
                if ($parsed !== false) {
                    return $parsed->format('Y-m-d');
                }
            } catch (\Throwable) {
                // try next format
            }
        }

        try {
            return Carbon::parse($normalized)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  array<int, string|null>  $cols
     * @param  array<string, int|null>  $columnMap
     * @return array{0: string, 1: int}
     */
    private function resolveTypeAndAmount(array $cols, array $columnMap, string $description): array
    {
        // Case 1: Dedicated Debit / Credit columns (common in Indonesian bank CSV exports like BCA/Mandiri)
        if ($columnMap['debit'] !== null || $columnMap['credit'] !== null) {
            $debit = $columnMap['debit'] !== null ? abs($this->parseSignedAmount((string) ($cols[$columnMap['debit']] ?? ''))) : 0;
            $credit = $columnMap['credit'] !== null ? abs($this->parseSignedAmount((string) ($cols[$columnMap['credit']] ?? ''))) : 0;

            if ($credit > 0 && $debit === 0) {
                return ['income', $credit];
            }
            if ($debit > 0) {
                return ['expense', $debit];
            }
        }

        // Case 2: Single Amount column (+ optional Type column)
        $rawAmount = $columnMap['amount'] !== null ? trim((string) ($cols[$columnMap['amount']] ?? '')) : '';
        $signed = $this->parseSignedAmount($rawAmount);
        $absAmount = abs($signed);

        $rawType = $columnMap['type'] !== null ? mb_strtolower(trim((string) ($cols[$columnMap['type']] ?? ''))) : '';
        $type = null;

        if ($rawType !== '') {
            if (preg_match('/(masuk|pemasukan|income|kredit|credit|\bcr\b)/i', $rawType)) {
                $type = 'income';
            } elseif (preg_match('/(keluar|pengeluaran|expense|debit|debet|\bdb\b)/i', $rawType)) {
                $type = 'expense';
            }
        }

        if ($type === null) {
            if (preg_match('/\bcr\b/i', $rawAmount)) {
                $type = 'income';
            } elseif (preg_match('/\bdb\b/i', $rawAmount) || $signed < 0) {
                $type = 'expense';
            } elseif (preg_match('/(gaji|salary|bonus|transfer masuk|cashback|dividen|bunga tabungan|refund)/i', $description)) {
                $type = 'income';
            } else {
                $type = 'expense';
            }
        }

        return [$type, $absAmount];
    }

    private function parseSignedAmount(string $raw): int
    {
        $trimmed = trim($raw);
        if ($trimmed === '' || $trimmed === '-') {
            return 0;
        }

        $isNegative = str_starts_with($trimmed, '-')
            || (str_starts_with($trimmed, '(') && str_ends_with($trimmed, ')'))
            || (bool) preg_match('/\bdb\b/i', $trimmed);

        // Keep only digits, dots, and commas
        $clean = preg_replace('/[^0-9.,]/', '', $trimmed) ?? '';
        if ($clean === '') {
            return 0;
        }

        $hasDot = str_contains($clean, '.');
        $hasComma = str_contains($clean, ',');

        if ($hasDot && $hasComma) {
            $lastDot = strrpos($clean, '.');
            $lastComma = strrpos($clean, ',');
            if ($lastComma > $lastDot) {
                // Indonesian format: 1.250.000,50
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
            } else {
                // US format: 1,250,000.50
                $clean = str_replace(',', '', $clean);
            }
            $value = (int) round((float) $clean);
        } elseif ($hasDot) {
            if (preg_match('/^\d{1,3}(\.\d{3})+$/', $clean)) {
                $value = (int) str_replace('.', '', $clean);
            } else {
                $value = (int) round((float) $clean);
            }
        } elseif ($hasComma) {
            if (preg_match('/^\d{1,3}(,\d{3})+$/', $clean)) {
                $value = (int) str_replace(',', '', $clean);
            } else {
                $value = (int) round((float) str_replace(',', '.', $clean));
            }
        } else {
            $value = (int) $clean;
        }

        return $isNegative ? -$value : $value;
    }

    /**
     * @param  array<int, array{id: string, name: string, type: string}>  $categories
     */
    private function matchCategory(string $rawCategory, string $type, array $categories): ?string
    {
        if ($rawCategory === '') {
            return null;
        }

        $needle = mb_strtolower($rawCategory);

        // Exact match with same type first
        foreach ($categories as $cat) {
            if ($cat['type'] === $type && $cat['name'] === $needle) {
                return $cat['id'];
            }
        }

        // Partial match with same type
        foreach ($categories as $cat) {
            if ($cat['type'] === $type && (str_contains($cat['name'], $needle) || str_contains($needle, $cat['name']))) {
                return $cat['id'];
            }
        }

        return null;
    }

    private function fingerprint(string $date, int $amount, string $description): string
    {
        $normDesc = preg_replace('/\s+/', ' ', mb_strtolower(trim($description))) ?? '';

        return "{$date}|{$amount}|{$normDesc}";
    }

    /**
     * @return array<string, int>
     */
    private function emptySummary(): array
    {
        return [
            'total_rows' => 0,
            'valid_rows' => 0,
            'ready_rows' => 0,
            'duplicate_rows' => 0,
            'skipped_rows' => 0,
            'total_income' => 0,
            'total_expense' => 0,
        ];
    }
}
