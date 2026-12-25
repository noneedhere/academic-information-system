<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserImportService
{
    /**
     * Expected CSV header columns in template order.
     *
     * @var array<int, string>
     */
    public const TEMPLATE_HEADERS = [
        'name',
        'username',
        'email',
        'role',
        'classroom',
        'phone',
        'address',
        'password',
    ];

    /**
     * Stream a downloadable Excel-compatible CSV template for user imports.
     */
    public function downloadTemplate(): StreamedResponse
    {
        $filename = 'siakad-users-import-template.csv';

        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM for proper Excel encoding
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, self::TEMPLATE_HEADERS);
            fputcsv($handle, [
                'Budi Prakoso',
                'budi_prakoso',
                'budi.prakoso@siakad.test',
                'student',
                'X IPA 1',
                '0813-4000-0001',
                'Jl. Anggrek No. 10, Jakarta',
                '',
            ]);
            fputcsv($handle, [
                'Dewi Anggraini, S.Pd',
                'dewi_anggraini',
                'dewi.anggraini@siakad.test',
                'teacher',
                '',
                '0812-4000-0002',
                'Jl. Sudirman No. 20, Bandung',
                'custompass123',
            ]);

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Parse, validate, and import users from an uploaded CSV file.
     *
     * @return array{
     *     imported: int,
     *     skipped: int,
     *     failed: int,
     *     errors: array<int, array{row: int, identifier: string, messages: array<int, string>}>
     * }
     */
    public function importFromCsv(UploadedFile $file, string $defaultPassword, bool $skipDuplicates = true): array
    {
        $path = $file->getRealPath();
        $handle = fopen($path, 'r');

        if ($handle === false) {
            return [
                'imported' => 0,
                'skipped' => 0,
                'failed' => 1,
                'errors' => [
                    ['row' => 1, 'identifier' => 'File', 'messages' => ['Unable to read the uploaded CSV file.']],
                ],
            ];
        }

        // Detect delimiter from first line (supports both comma and semicolon from Excel)
        $firstLine = fgets($handle);
        rewind($handle);

        if ($firstLine === false) {
            fclose($handle);

            return [
                'imported' => 0,
                'skipped' => 0,
                'failed' => 1,
                'errors' => [
                    ['row' => 1, 'identifier' => 'File', 'messages' => ['The uploaded CSV file is empty.']],
                ],
            ];
        }

        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        $rawHeaders = fgetcsv($handle, 0, $delimiter);

        if (! is_array($rawHeaders) || empty($rawHeaders)) {
            fclose($handle);

            return [
                'imported' => 0,
                'skipped' => 0,
                'failed' => 1,
                'errors' => [
                    ['row' => 1, 'identifier' => 'Header', 'messages' => ['Could not parse CSV header row.']],
                ],
            ];
        }

        // Normalize headers (strip UTF-8 BOM, trim, lowercase)
        $headers = array_map(function ($header): string {
            $clean = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header);

            return strtolower(trim((string) $clean));
        }, $rawHeaders);

        $missingHeaders = array_diff(['name', 'username', 'email'], $headers);
        if (! empty($missingHeaders)) {
            fclose($handle);

            return [
                'imported' => 0,
                'skipped' => 0,
                'failed' => 1,
                'errors' => [
                    [
                        'row' => 1,
                        'identifier' => 'Header',
                        'messages' => ['Missing required columns: '.implode(', ', $missingHeaders).'.'],
                    ],
                ],
            ];
        }

        // Preload lookup maps for fast validation
        $roles = Role::all();
        $roleBySlug = $roles->keyBy(fn (Role $r) => strtolower($r->slug));
        $roleByName = $roles->keyBy(fn (Role $r) => strtolower($r->name));

        $activeYearId = AcademicYear::current()?->id;
        $classrooms = Classroom::all();
        $classroomByName = [];
        foreach ($classrooms as $classroom) {
            $key = strtolower(trim($classroom->name));
            // Prefer classroom in the active academic year if names overlap
            if (! isset($classroomByName[$key]) || $classroom->academic_year_id === $activeYearId) {
                $classroomByName[$key] = $classroom;
            }
        }

        $existingEmails = User::withTrashed()
            ->pluck('email')
            ->map(fn ($e) => strtolower((string) $e))
            ->flip()
            ->all();

        $existingUsernames = User::withTrashed()
            ->pluck('username')
            ->map(fn ($u) => strtolower((string) $u))
            ->flip()
            ->all();

        $seenEmails = [];
        $seenUsernames = [];
        $validRows = [];
        $errors = [];
        $skipped = 0;
        $rowNumber = 1;
        $hashedDefaultPassword = Hash::make($defaultPassword);

        while (($rawRow = fgetcsv($handle, 0, $delimiter)) !== false) {
            $rowNumber++;

            // Skip completely empty rows
            if ($rawRow === [null] || empty(array_filter($rawRow, fn ($v) => trim((string) $v) !== ''))) {
                continue;
            }

            // Map columns by header name
            $row = [];
            foreach ($headers as $idx => $column) {
                $row[$column] = isset($rawRow[$idx]) ? trim((string) $rawRow[$idx]) : '';
            }

            $name = $row['name'] ?? '';
            $username = $row['username'] ?? '';
            $email = strtolower($row['email'] ?? '');
            $roleInput = strtolower($row['role'] ?? 'student');
            $classroomInput = $row['classroom'] ?? '';
            $phone = ($row['phone'] ?? '') !== '' ? $row['phone'] : null;
            $address = ($row['address'] ?? '') !== '' ? $row['address'] : null;
            $rowPassword = $row['password'] ?? '';

            $identifier = $email !== '' ? $email : ($username !== '' ? $username : ($name !== '' ? $name : "Row {$rowNumber}"));

            // Duplicate check against existing DB records
            $emailExists = $email !== '' && isset($existingEmails[$email]);
            $usernameExists = $username !== '' && isset($existingUsernames[strtolower($username)]);

            if ($skipDuplicates && ($emailExists || $usernameExists)) {
                $skipped++;

                continue;
            }

            $rowErrors = [];

            // Basic field validation
            $validator = Validator::make([
                'name' => $name,
                'username' => $username,
                'email' => $email,
                'phone' => $phone,
                'address' => $address,
                'password' => $rowPassword !== '' ? $rowPassword : null,
            ], [
                'name' => ['required', 'string', 'max:255'],
                'username' => ['required', 'string', 'max:100', 'alpha_dash'],
                'email' => ['required', 'string', 'email', 'max:255'],
                'phone' => ['nullable', 'string', 'max:20'],
                'address' => ['nullable', 'string', 'max:500'],
                'password' => ['nullable', 'string', 'min:8'],
            ]);

            if ($validator->fails()) {
                $rowErrors = array_merge($rowErrors, $validator->errors()->all());
            }

            if ($emailExists) {
                $rowErrors[] = "Email '{$email}' already exists.";
            } elseif ($email !== '' && isset($seenEmails[$email])) {
                $rowErrors[] = "Duplicate email '{$email}' within CSV file.";
            }

            $lowerUsername = strtolower($username);
            if ($usernameExists) {
                $rowErrors[] = "Username '{$username}' already exists.";
            } elseif ($lowerUsername !== '' && isset($seenUsernames[$lowerUsername])) {
                $rowErrors[] = "Duplicate username '{$username}' within CSV file.";
            }

            // Resolve role (default to student when blank)
            if ($roleInput === '') {
                $roleInput = Role::STUDENT;
            }
            $role = $roleBySlug->get($roleInput) ?? $roleByName->get($roleInput);
            if (! $role) {
                $rowErrors[] = "Invalid role '{$row['role']}'. Allowed: student, teacher, head_admin.";
            }

            // Resolve classroom (only applied to student role)
            $classroomId = null;
            if ($role && $role->slug === Role::STUDENT && $classroomInput !== '') {
                $matchedClassroom = $classroomByName[strtolower($classroomInput)] ?? null;
                if (! $matchedClassroom) {
                    $rowErrors[] = "Classroom '{$classroomInput}' was not found.";
                } else {
                    $classroomId = $matchedClassroom->id;
                }
            }

            if (! empty($rowErrors)) {
                $errors[] = [
                    'row' => $rowNumber,
                    'identifier' => $identifier,
                    'messages' => $rowErrors,
                ];

                continue;
            }

            $seenEmails[$email] = true;
            $seenUsernames[$lowerUsername] = true;

            $validRows[] = [
                'role_id' => $role->id,
                'classroom_id' => $classroomId,
                'name' => $name,
                'username' => $username,
                'email' => $email,
                'phone' => $phone,
                'address' => $address,
                'password' => $rowPassword !== '' ? Hash::make($rowPassword) : $hashedDefaultPassword,
            ];
        }

        fclose($handle);

        if (! empty($validRows)) {
            $now = now();
            $insertPayload = array_map(fn (array $item): array => array_merge($item, [
                'created_at' => $now,
                'updated_at' => $now,
            ]), $validRows);

            DB::transaction(function () use ($insertPayload): void {
                foreach (array_chunk($insertPayload, 200) as $chunk) {
                    User::insert($chunk);
                }
            });
        }

        return [
            'imported' => count($validRows),
            'skipped' => $skipped,
            'failed' => count($errors),
            'errors' => $errors,
        ];
    }
}
