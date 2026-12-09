<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use App\Support\NimNormalizer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Import legacy users with NIM normalization and duplicate detection (FR-U5, BR-08..BR-10).
 *
 * Non-destructive: duplicate accounts are not deleted; their data and transaction
 * references are merged into the kept account. Ambiguous cases (same NIM, different
 * email) are reported for admin review, not merged silently.
 */
class LegacyImporter
{
    /** References re-pointed when merging accounts. @var list<array{table:string,column:string}> */
    private const REFERENCES = [
        ['table' => 'letter_requests', 'column' => 'user_id'],
        ['table' => 'letter_requests', 'column' => 'approved_by'],
        ['table' => 'bookings', 'column' => 'user_id'],
        ['table' => 'bookings', 'column' => 'cancelled_by'],
        ['table' => 'complaints', 'column' => 'user_id'],
        ['table' => 'complaints', 'column' => 'handled_by'],
        ['table' => 'notifications', 'column' => 'user_id'],
        ['table' => 'activity_logs', 'column' => 'user_id'],
        ['table' => 'announcements', 'column' => 'created_by'],
    ];

    /**
     * @param  list<array<string, string>>  $rows
     * @return array{normalized:int, merged:int, imported:int, review:list<array<string,mixed>>, details:list<string>}
     */
    public function import(array $rows): array
    {
        $normalizedCount = 0;
        $mergedCount = 0;
        $importedCount = 0;
        $review = [];
        $details = [];

        // Group rows by normalized email.
        $byEmail = [];
        foreach ($rows as $row) {
            $email = mb_strtolower(trim($row['email'] ?? ''));
            if ($email === '') {
                $review[] = ['reason' => 'email kosong', 'row' => $row];

                continue;
            }
            $byEmail[$email][] = $row;
        }

        // Index existing NIMs (normalized) to detect collisions on differing email (ambiguous).
        $nimOwners = [];
        foreach (User::whereNotNull('nim_nip')->get(['id', 'nim_nip', 'email']) as $u) {
            $nimOwners[$u->nim_nip] = mb_strtolower($u->email);
        }

        $studentRoleId = Role::where('code', 'student')->first()?->id;

        return DB::transaction(function () use (
            $byEmail, &$nimOwners, $studentRoleId,
            &$normalizedCount, &$mergedCount, &$importedCount, &$review, &$details
        ) {
            foreach ($byEmail as $email => $group) {
                // Keep the most complete record with the most recent login.
                usort($group, fn ($a, $b) => $this->score($b) <=> $this->score($a));
                $keep = $group[0];
                $duplicates = array_slice($group, 1);

                $rawNim = trim($keep['nim_nip'] ?? $keep['nim_legacy'] ?? '');
                $normalizedNim = NimNormalizer::normalize($rawNim);
                if ($normalizedNim !== null && $rawNim !== '' && $normalizedNim !== $rawNim) {
                    $normalizedCount++;
                }
                $nimLegacy = $keep['nim_legacy'] ?? ($rawNim !== '' && $rawNim !== $normalizedNim ? $rawNim : null);

                // Collect candidate NIMs from all rows in the group (kept + duplicates).
                $candidateNims = [];
                foreach ($group as $row) {
                    $n = NimNormalizer::normalize($row['nim_nip'] ?? $row['nim_legacy'] ?? '');
                    if ($n !== null) {
                        $candidateNims[] = $n;
                        if (trim($row['nim_nip'] ?? $row['nim_legacy'] ?? '') !== $n) {
                            $normalizedCount++;
                        }
                    }
                }
                $candidateNims = array_values(array_unique($candidateNims));
                $nimLegacyOriginals = [];
                foreach ($group as $row) {
                    $orig = trim($row['nim_nip'] ?? '');
                    if ($orig !== '') {
                        $nimLegacyOriginals[] = $orig;
                    }
                }

                $nimToAssign = $normalizedNim ?? ($candidateNims[0] ?? null);

                // Ambiguous: same normalized NIM, different email -> report, don't merge.
                if ($nimToAssign !== null
                    && isset($nimOwners[$nimToAssign])
                    && $nimOwners[$nimToAssign] !== $email) {
                    $review[] = [
                        'reason' => 'NIM sama, email berbeda',
                        'nim' => $nimToAssign,
                        'email' => $email,
                        'existing_email' => $nimOwners[$nimToAssign],
                    ];
                    $nimToAssign = null; // don't violate uniqueness; admin resolves
                }

                // Also ambiguous inside batch: another email group uses same NIM.
                if ($nimToAssign !== null
                    && isset($nimOwners[$nimToAssign])
                    && $nimOwners[$nimToAssign] !== $email) {
                    $nimToAssign = null;
                }

                $existing = User::whereRaw('LOWER(email) = ?', [$email])->first();

                if ($existing) {
                    $kept = $existing;
                    $this->applyBestData($kept, $keep);
                } else {
                    $roleId = $studentRoleId;
                    if (! empty($keep['role'])) {
                        $roleId = Role::where('code', $keep['role'])->first()?->id ?? $studentRoleId;
                    }

                    $kept = new User;
                    $kept->role_id = $roleId;
                    $kept->name = $keep['name'] ?? $email;
                    $kept->email = $email;
                    $kept->password = Hash::make($keep['password'] ?? Str::random(16));
                    $kept->is_active = true;
                    $kept->academic_status = $keep['academic_status'] ?: null;
                    $kept->last_login_at = $this->parseDate($keep['last_login_at'] ?? null);
                    $importedCount++;
                }

                // Assign normalized NIM if free; preserve original (BR-09).
                if ($nimToAssign !== null) {
                    $kept->nim_nip = $nimToAssign;
                    $nimOwners[$nimToAssign] = $email;
                }
                $origNim = $nimLegacyOriginals[0] ?? ($rawNim !== '' ? $rawNim : null);
                if ($origNim !== null && $origNim !== $nimToAssign) {
                    $kept->nim_legacy = $origNim;
                } elseif ($nimLegacy !== null) {
                    $kept->nim_legacy = $nimLegacy;
                }

                $kept->save();

                // Merge duplicate rows in the same email group (BR-10): keep best data, count merged.
                foreach ($duplicates as $dup) {
                    $mergedCount++;
                    $details[] = "Digabung duplikat email {$email}";

                    // Carry over data the kept row lacked.
                    if (empty($keep['name']) && ! empty($dup['name'])) {
                        $kept->name = $dup['name'];
                    }
                    if ($kept->nim_legacy === null) {
                        $dupOrig = trim($dup['nim_nip'] ?? '');
                        if ($dupOrig !== '') {
                            $kept->nim_legacy = $dupOrig;
                        }
                    }
                    $dupLogin = $this->parseDate($dup['last_login_at'] ?? null);
                    if ($dupLogin && (! $kept->last_login_at || $dupLogin->gt($kept->last_login_at))) {
                        $kept->last_login_at = $dupLogin;
                    }
                }

                $kept->save();
            }

            return [
                'normalized' => $normalizedCount,
                'merged' => $mergedCount,
                'imported' => $importedCount,
                'review' => $review,
                'details' => $details,
            ];
        });
    }

    /** Re-point transaction references when merging one account into another (BR-10). */
    public function repointReferences(int $fromUserId, int $toUserId): void
    {
        foreach (self::REFERENCES as $ref) {
            DB::table($ref['table'])->where($ref['column'], $fromUserId)->update([$ref['column'] => $toUserId]);
        }
    }

    /** Read a CSV file into row arrays. @return list<array<string,string>> */
    public function readCsv(string $path): array
    {
        $rows = [];
        if (($handle = fopen($path, 'r')) === false) {
            return [];
        }

        $header = null;
        while (($data = fgetcsv($handle)) !== false) {
            if ($header === null) {
                $header = array_map(fn ($h) => trim((string) $h), $data);

                continue;
            }

            if (count(array_filter($data, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $row = [];
            foreach ($header as $i => $key) {
                $row[$key] = isset($data[$i]) ? trim((string) $data[$i]) : '';
            }
            $rows[] = $row;
        }

        fclose($handle);

        return $rows;
    }

    /** Completeness score + recency for choosing the kept account. @return array{0:int,1:int} */
    private function score(array $row): array
    {
        $fields = ['name', 'email', 'nim_nip', 'faculty', 'study_program', 'academic_status'];
        $complete = 0;
        foreach ($fields as $f) {
            if (! empty($row[$f])) {
                $complete++;
            }
        }

        $login = $this->parseDate($row['last_login_at'] ?? null);

        return [$complete, $login ? $login->timestamp : 0];
    }

    private function applyBestData(User $user, array $row): void
    {
        if (! empty($row['name'])) {
            $user->name = $row['name'];
        }
        if (! empty($row['academic_status'])) {
            $user->academic_status = $row['academic_status'];
        }
        $login = $this->parseDate($row['last_login_at'] ?? null);
        if ($login && (! $user->last_login_at || $login->gt($user->last_login_at))) {
            $user->last_login_at = $login;
        }
    }

    private function parseDate(?string $value): ?Carbon
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }
}
