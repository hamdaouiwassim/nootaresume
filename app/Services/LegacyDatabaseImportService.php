<?php

namespace App\Services;

use App\Models\BlogPost;
use App\Models\Resume;
use App\Models\Template;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class LegacyDatabaseImportService
{
    /**
     * Recognized adequate tables that belong to the v2 platform.
     * Listed in dependency order for safe insertion.
     */
    protected array $supportedTables = [
        'users',
        'candidates',
        'templates',
        'admins',
        'resumes',
        'basic_infos',
        'experiences',
        'education',
        'skills',
        'projects',
        'certificates',
        'languages',
        'hobbies',
        'blog_posts',
        'reviews',
        'subscribers',
    ];

    /**
     * Tables known to be obsolete/extra from old site that MUST be eliminated.
     */
    protected array $eliminatedTables = [
        'cover_letters',
    ];

    /**
     * Columns that existed in the old schema but are eliminated in the new schema.
     */
    protected array $eliminatedColumns = [
        'users' => [
            'is_recruiter',
            'stripe_customer_id',
            'stripe_subscription_id',
            'paddle_customer_id',
            'paddle_subscription_id',
            'ai_usage_month',
            'ai_enhance_used',
            'ai_tailor_used',
            'ai_ats_used',
            'ai_parse_used',
            'ai_monthly_token_limit',
            'last_activity',
            'avatar',
            'banned_at',
            'banned_until',
            'banned_permanently',
            'ban_reason',
            'banned_by_user_id',
            'deleted_at',
        ],
    ];

    /**
     * Detect any available SQL backup files located in the project root or storage.
     */
    public function getDetectedBackupFiles(): array
    {
        $detected = [];
        $searchDirs = [
            base_path('..'), // Workspace root
            base_path(),     // Laravel root
            storage_path('app'),
            storage_path('app/imports'),
        ];

        foreach ($searchDirs as $dir) {
            if (!File::isDirectory($dir)) {
                continue;
            }

            $files = File::glob($dir . '/*.sql');
            foreach ($files as $filePath) {
                $filename = basename($filePath);
                $sizeBytes = File::size($filePath);
                $modifiedAt = File::lastModified($filePath);

                $detected[$filePath] = [
                    'path' => $filePath,
                    'filename' => $filename,
                    'size' => $this->formatBytes($sizeBytes),
                    'size_bytes' => $sizeBytes,
                    'modified_at' => date('Y-m-d H:i:s', $modifiedAt),
                    'is_recommended' => str_contains($filename, 'hresume_db'),
                ];
            }
        }

        return array_values($detected);
    }

    /**
     * Analyze an SQL dump file and return a comprehensive preview of adequate data vs extra data.
     */
    public function analyze(string $sqlContent): array
    {
        $parsed = $this->parseSqlDump($sqlContent);

        $tablesReport = [];
        $extraTablesReport = [];
        $totalAdequateRows = 0;
        $totalEliminatedRows = 0;

        // Inspect parsed tables
        foreach ($parsed as $tableName => $tableData) {
            $rowCount = count($tableData['rows']);

            if (!in_array($tableName, $this->supportedTables, true) || !Schema::hasTable($tableName)) {
                $extraTablesReport[] = [
                    'table' => $tableName,
                    'rows_count' => $rowCount,
                    'reason' => 'Obsolete or non-existent in current architecture. Will be completely eliminated.',
                ];
                $totalEliminatedRows += $rowCount;
                continue;
            }

            $currentColumns = Schema::getColumnListing($tableName);
            $parsedColumns = $tableData['columns'];

            $matchingCols = array_values(array_intersect($parsedColumns, $currentColumns));
            $extraCols = array_values(array_diff($parsedColumns, $currentColumns));
            $missingCols = array_values(array_diff($currentColumns, $parsedColumns));

            $tablesReport[$tableName] = [
                'table' => $tableName,
                'rows_count' => $rowCount,
                'matching_columns' => $matchingCols,
                'extra_columns_eliminated' => $extraCols,
                'new_columns_filled' => $missingCols,
                'sample' => !empty($tableData['rows']) ? array_slice($tableData['rows'], 0, 2) : [],
            ];

            $totalAdequateRows += $rowCount;
        }

        return [
            'summary' => [
                'total_tables_found' => count($parsed),
                'adequate_tables_count' => count($tablesReport),
                'eliminated_tables_count' => count($extraTablesReport),
                'total_adequate_rows' => $totalAdequateRows,
                'total_eliminated_rows' => $totalEliminatedRows,
            ],
            'adequate_tables' => $tablesReport,
            'eliminated_tables' => $extraTablesReport,
            'supported_tables_order' => $this->supportedTables,
        ];
    }

    /**
     * Execute the import process.
     */
    public function import(string $sqlContent, array $options = []): array
    {
        $mode = $options['mode'] ?? 'upsert'; // 'upsert', 'skip', 'clean'
        $selectedTables = $options['selected_tables'] ?? $this->supportedTables;
        $preserveAdminId = $options['preserve_admin_id'] ?? null;

        $parsed = $this->parseSqlDump($sqlContent);

        $stats = [
            'mode' => $mode,
            'tables' => [],
            'total_inserted' => 0,
            'total_updated' => 0,
            'total_skipped' => 0,
            'eliminated_tables' => [],
            'eliminated_columns_count' => 0,
            'resumes_reconstructed' => 0,
        ];

        // Track user mapping in case IDs need alignment
        $userIdMap = [];
        // Map templates by slug
        $templateSlugToId = Template::pluck('id', 'slug')->toArray();
        // In the old dump: ID 17 = 'classic', ID 18 = 'executive-split'
        $oldTemplateIdMap = [
            17 => $templateSlugToId['classic'] ?? 1,
            18 => $templateSlugToId['executive-split'] ?? 2,
        ];

        // Identify eliminated tables
        foreach ($parsed as $tableName => $tableData) {
            if (!in_array($tableName, $this->supportedTables, true) || !Schema::hasTable($tableName)) {
                $stats['eliminated_tables'][] = [
                    'table' => $tableName,
                    'rows_eliminated' => count($tableData['rows']),
                ];
            }
        }

        // Prepare backup of current admin user if clean slate is chosen
        $preservedAdmin = null;
        if ($preserveAdminId) {
            $preservedAdmin = User::find($preserveAdminId);
        }

        // Disable foreign key constraints during batch import
        Schema::disableForeignKeyConstraints();
        DB::beginTransaction();

        try {
            // 1. If Clean Slate mode, truncate or clear existing tables
            if ($mode === 'clean') {
                $reverseTables = array_reverse($this->supportedTables);
                foreach ($reverseTables as $tbl) {
                    if (in_array($tbl, $selectedTables, true) && Schema::hasTable($tbl)) {
                        DB::table($tbl)->truncate();
                    }
                }
            }

            // 2. Import each table according to the topological sequence
            foreach ($this->supportedTables as $tableName) {
                if (!in_array($tableName, $selectedTables, true)) {
                    continue;
                }

                if (!isset($parsed[$tableName]) || empty($parsed[$tableName]['rows'])) {
                    continue;
                }

                $rows = $parsed[$tableName]['rows'];
                $tableStats = [
                    'table' => $tableName,
                    'found' => count($rows),
                    'inserted' => 0,
                    'updated' => 0,
                    'skipped' => 0,
                ];

                $currentColumns = Schema::getColumnListing($tableName);

                foreach ($rows as $rawRow) {
                    // Filter row: eliminate any extra columns that don't exist in current table
                    $cleanRow = [];
                    foreach ($rawRow as $col => $val) {
                        if (in_array($col, $currentColumns, true)) {
                            $cleanRow[$col] = $val;
                        } else {
                            $stats['eliminated_columns_count']++;
                        }
                    }

                    // Apply table-specific business transformations
                    $cleanRow = $this->transformRow($tableName, $cleanRow, [
                        'userIdMap' => $userIdMap,
                        'oldTemplateIdMap' => $oldTemplateIdMap,
                        'templateSlugToId' => $templateSlugToId,
                    ]);

                    if (empty($cleanRow)) {
                        continue;
                    }

                    // Handle import mode
                    $primaryId = $cleanRow['id'] ?? null;

                    if ($tableName === 'users') {
                        // User deduplication by email or id
                        $email = strtolower(trim($cleanRow['email'] ?? ''));
                        $existingUser = User::where('email', $email)->first();

                        if ($existingUser) {
                            $userIdMap[$primaryId] = $existingUser->id;

                            if ($mode === 'upsert') {
                                unset($cleanRow['id']); // preserve existing DB ID
                                $existingUser->update($cleanRow);
                                $tableStats['updated']++;
                                $stats['total_updated']++;
                            } else {
                                $tableStats['skipped']++;
                                $stats['total_skipped']++;
                            }
                            continue;
                        } else {
                            // If primaryId is occupied by someone else, omit id and get new
                            if ($primaryId && User::where('id', $primaryId)->exists()) {
                                unset($cleanRow['id']);
                                $newId = DB::table('users')->insertGetId($cleanRow);
                                $userIdMap[$primaryId] = $newId;
                                $tableStats['inserted']++;
                                $stats['total_inserted']++;
                                continue;
                            } else {
                                $userIdMap[$primaryId] = $primaryId;
                            }
                        }
                    }

                    if ($mode === 'clean') {
                        DB::table($tableName)->insert($cleanRow);
                        $tableStats['inserted']++;
                        $stats['total_inserted']++;
                    } elseif ($mode === 'skip') {
                        $exists = $primaryId ? DB::table($tableName)->where('id', $primaryId)->exists() : false;
                        if ($exists) {
                            $tableStats['skipped']++;
                            $stats['total_skipped']++;
                        } else {
                            DB::table($tableName)->insert($cleanRow);
                            $tableStats['inserted']++;
                            $stats['total_inserted']++;
                        }
                    } else { // 'upsert'
                        $exists = $primaryId ? DB::table($tableName)->where('id', $primaryId)->exists() : false;
                        if ($exists) {
                            $updateData = $cleanRow;
                            unset($updateData['id']);
                            if (!empty($updateData)) {
                                DB::table($tableName)->where('id', $primaryId)->update($updateData);
                            }
                            $tableStats['updated']++;
                            $stats['total_updated']++;
                        } else {
                            DB::table($tableName)->insert($cleanRow);
                            $tableStats['inserted']++;
                            $stats['total_inserted']++;
                        }
                    }
                }

                $stats['tables'][$tableName] = $tableStats;
            }

            // 3. Post-processing: Reconstruct resumes.data JSON column from relational sections
            if (in_array('resumes', $selectedTables, true)) {
                $reconstructedCount = $this->reconstructAllResumeJsonData();
                $stats['resumes_reconstructed'] = $reconstructedCount;
            }

            // 4. Ensure admin users have is_admin = 1
            if (in_array('admins', $selectedTables, true)) {
                $adminUserIds = DB::table('admins')->pluck('user_id')->filter()->all();
                if (!empty($adminUserIds)) {
                    User::whereIn('id', $adminUserIds)->update(['is_admin' => 1]);
                }
            }

            // 5. Restore preserved admin user if in clean slate mode
            if ($mode === 'clean' && $preservedAdmin) {
                if (!User::where('email', $preservedAdmin->email)->exists()) {
                    $cleanAdmin = $preservedAdmin->toArray();
                    $cleanAdmin['password'] = $preservedAdmin->password; // preserve raw hash
                    User::create($cleanAdmin);
                } else {
                    User::where('email', $preservedAdmin->email)->update(['is_admin' => 1]);
                }
            }

            DB::commit();

            return [
                'success' => true,
                'message' => 'Legacy database imported successfully with obsolete data eliminated.',
                'stats' => $stats,
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Legacy database import failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    /**
     * Reconstruct the `data` JSON column for all resumes using their relational sections.
     * This ensures the resume opens immediately in the builder editor without blank fields!
     */
    public function reconstructAllResumeJsonData(): int
    {
        $resumes = Resume::all();
        $count = 0;

        foreach ($resumes as $resume) {
            $basicInfo = DB::table('basic_infos')->where('resume_id', $resume->id)->first();
            $experiences = DB::table('experiences')->where('resume_id', $resume->id)->orderBy('startDate', 'desc')->get();
            $education = DB::table('education')->where('resume_id', $resume->id)->orderBy('start_date', 'desc')->get();
            $skills = DB::table('skills')->where('resume_id', $resume->id)->get();
            $projects = DB::table('projects')->where('resume_id', $resume->id)->get();
            $certificates = DB::table('certificates')->where('resume_id', $resume->id)->get();
            $languages = DB::table('languages')->where('resume_id', $resume->id)->get();
            $hobbies = DB::table('hobbies')->where('resume_id', $resume->id)->get();

            $socials = [];
            if (!empty($basicInfo?->linkedin)) {
                $socials[] = ['label' => 'LinkedIn', 'url' => $basicInfo->linkedin];
            }
            if (!empty($basicInfo?->github)) {
                $socials[] = ['label' => 'GitHub', 'url' => $basicInfo->github];
            }

            $expList = [];
            foreach ($experiences as $e) {
                $expList[] = [
                    'role' => $e->position ?: 'Role',
                    'company' => $e->company ?: '',
                    'start' => $e->startDate ? substr((string)$e->startDate, 0, 7) : '',
                    'end' => $e->is_present ? 'Present' : ($e->endDate ? substr((string)$e->endDate, 0, 7) : ''),
                    'description' => $e->description ?: '',
                ];
            }

            $eduList = [];
            foreach ($education as $ed) {
                $eduList[] = [
                    'degree' => $ed->degree ?: 'Degree',
                    'school' => $ed->institution ?: '',
                    'start' => $ed->start_date ? substr((string)$ed->start_date, 0, 7) : '',
                    'end' => $ed->is_present ? 'Present' : ($ed->end_date ? substr((string)$ed->end_date, 0, 7) : ''),
                    'description' => '',
                ];
            }

            $skillList = [];
            foreach ($skills as $s) {
                $skillList[] = [
                    'name' => $s->name,
                    'proficiency' => $s->proficiency ?: '80',
                    'level' => $s->proficiency ?: '80',
                ];
            }

            $langList = [];
            foreach ($languages as $l) {
                $langList[] = [
                    'language' => $l->language,
                    'proficiency' => $l->proficiency ?: 'Fluent',
                    'fluency' => $l->proficiency ?: 'Fluent',
                ];
            }

            $hobbyList = [];
            foreach ($hobbies as $h) {
                $hobbyList[] = $h->name;
            }

            $projList = [];
            foreach ($projects as $p) {
                $projList[] = [
                    'name' => $p->name ?: 'Project',
                    'description' => $p->description ?: '',
                    'technologies' => $p->technologies ?: '',
                    'url' => $p->url ?: '',
                    'start' => $p->startDate ? substr((string)$p->startDate, 0, 7) : '',
                    'end' => $p->endDate ? substr((string)$p->endDate, 0, 7) : '',
                ];
            }

            $certList = [];
            foreach ($certificates as $c) {
                $certList[] = [
                    'name' => $c->name ?: 'Certificate',
                    'issuer' => $c->issuer ?: '',
                    'date' => $c->date_obtained ? substr((string)$c->date_obtained, 0, 7) : '',
                ];
            }

            $jsonBundle = [
                'personal' => [
                    'fullName' => $basicInfo->full_name ?? ($resume->name ?: 'Your Name'),
                    'jobTitle' => $basicInfo->job_title ?? '',
                    'email' => $basicInfo->email ?? '',
                    'phone' => $basicInfo->phone ?? '',
                    'location' => $basicInfo->location ?? '',
                    'website' => $basicInfo->website ?? '',
                    'photo' => $basicInfo->avatar ?? ($resume->photo_path ?? ''),
                ],
                'summary' => $basicInfo->professional_summary ?? '',
                'experience' => $expList,
                'education' => $eduList,
                'skills' => $skillList,
                'languages' => $langList,
                'hobbies' => $hobbyList,
                'socials' => $socials,
                'projects' => $projList,
                'certificates' => $certList,
            ];

            // Set photo path if present in basic info
            $photoPath = $basicInfo->avatar ?? $resume->photo_path;

            DB::table('resumes')->where('id', $resume->id)->update([
                'data' => json_encode($jsonBundle, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'photo_path' => $photoPath,
                'updated_at' => now(),
            ]);

            $count++;
        }

        return $count;
    }

    /**
     * Transform an individual table row before inserting/updating.
     */
    protected function transformRow(string $tableName, array $row, array $context): array
    {
        $userIdMap = $context['userIdMap'] ?? [];
        $oldTemplateIdMap = $context['oldTemplateIdMap'] ?? [];
        $templateSlugToId = $context['templateSlugToId'] ?? [];

        // Common foreign key remap for user_id
        if (isset($row['user_id']) && isset($userIdMap[$row['user_id']])) {
            $row['user_id'] = $userIdMap[$row['user_id']];
        }

        switch ($tableName) {
            case 'users':
                $row['email'] = strtolower(trim($row['email'] ?? ''));
                $row['is_admin'] = (int)($row['is_admin'] ?? 0);
                $row['is_pro'] = (int)($row['is_pro'] ?? 0);
                break;

            case 'resumes':
                // In old dump: name was stored, but new schema requires `title` NOT NULL, `template` NOT NULL, `color` NOT NULL
                $title = !empty($row['name']) ? $row['name'] : 'Untitled Resume';
                $row['title'] = $row['title'] ?? $title;
                $row['name'] = $row['name'] ?? $title;

                // Check if the owner user is PRO
                $ownerId = $row['user_id'] ?? null;
                $isUserPro = false;
                if ($ownerId) {
                    $isUserPro = (bool)(DB::table('users')->where('id', $ownerId)->value('is_pro') ?? false);
                }

                // For old CVs imported from the SQL file:
                // The template should be classic by default; other templates available only in pro mode!
                $oldTmplId = $row['template_id'] ?? null;
                $targetSlug = 'classic';
                if ($isUserPro) {
                    if ($oldTmplId == 18 || ($row['template'] ?? '') === 'executive-split') {
                        $targetSlug = 'executive-split';
                    } elseif (!empty($row['template'])) {
                        $targetSlug = $row['template'];
                    }
                }

                $newTmplId = $templateSlugToId[$targetSlug] ?? ($templateSlugToId['classic'] ?? null);
                if ($newTmplId && !DB::table('templates')->where('id', $newTmplId)->exists()) {
                    $newTmplId = null;
                }

                $row['template_id'] = $newTmplId;
                $row['template'] = $targetSlug;
                $row['color'] = $row['color'] ?? '#3b82f6';
                $row['public_profile_enabled'] = (int)($row['public_profile_enabled'] ?? 0);
                break;

            case 'blog_posts':
                // New schema requires `category` NOT NULL and `reading_time` NOT NULL
                if (empty($row['category'])) {
                    $row['category'] = 'Career Advice';
                }
                if (empty($row['reading_time'])) {
                    $contentWords = str_word_count(strip_tags($row['content'] ?? ''));
                    $minutes = max(1, (int)ceil($contentWords / 200));
                    $row['reading_time'] = "{$minutes} min read";
                }
                if (empty($row['status'])) {
                    $row['status'] = 'published';
                }
                break;

            case 'templates':
                // Avoid duplicating existing templates by slug
                $existingTemplate = Template::where('slug', $row['slug'] ?? '')->first();
                if ($existingTemplate) {
                    return []; // Skip existing built-in templates
                }
                break;

            case 'projects':
                // Ensure experience_id is valid or NULL
                if (!empty($row['experience_id'])) {
                    $exists = DB::table('experiences')->where('id', $row['experience_id'])->exists();
                    if (!$exists) {
                        $row['experience_id'] = null;
                    }
                }
                break;
        }

        return $row;
    }

    /**
     * Fast and robust SQL Dump Parser for standard MySQL dumps.
     */
    public function parseSqlDump(string $sql): array
    {
        $result = [];
        $pattern = "/INSERT\s+INTO\s+`?([a-zA-Z0-9_]+)`?\s*(?:\(([^)]+)\))?\s*VALUES\s*(.*?);(?=\r?\n|$)/s";

        $offset = 0;
        while (preg_match($pattern, $sql, $matches, PREG_OFFSET_CAPTURE, $offset)) {
            $table = $matches[1][0];
            $colsStr = $matches[2][0] ?? '';
            $valuesBlock = $matches[3][0];
            $offset = $matches[0][1] + strlen($matches[0][0]);

            $cols = [];
            if ($colsStr) {
                $cols = array_map(function ($c) {
                    return trim(trim($c), "` \t\n\r");
                }, explode(',', $colsStr));
            }

            $rows = $this->parseValuesBlock($valuesBlock);
            if (!isset($result[$table])) {
                $result[$table] = [
                    'columns' => $cols,
                    'rows' => [],
                ];
            }

            foreach ($rows as $r) {
                if (!empty($cols) && count($cols) === count($r)) {
                    $result[$table]['rows'][] = array_combine($cols, $r);
                } else {
                    $result[$table]['rows'][] = $r;
                }
            }
        }

        return $result;
    }

    /**
     * Parse SQL VALUES block containing multiple tuples safely.
     */
    protected function parseValuesBlock(string $valuesStr): array
    {
        $rows = [];
        $len = strlen($valuesStr);
        $inString = false;
        $quoteChar = '';
        $escaped = false;
        $currentVal = '';
        $currentRow = [];
        $inTuple = false;

        for ($i = 0; $i < $len; $i++) {
            $ch = $valuesStr[$i];

            if ($escaped) {
                $currentVal .= $ch;
                $escaped = false;
                continue;
            }

            if ($ch === '\\') {
                $escaped = true;
                $currentVal .= $ch;
                continue;
            }

            if ($inString) {
                $currentVal .= $ch;
                if ($ch === $quoteChar) {
                    if ($i + 1 < $len && $valuesStr[$i + 1] === $quoteChar) {
                        $currentVal .= $valuesStr[++$i];
                    } else {
                        $inString = false;
                    }
                }
            } else {
                if ($ch === "'" || $ch === '"') {
                    $inString = true;
                    $quoteChar = $ch;
                    $currentVal .= $ch;
                } elseif ($ch === '(') {
                    $inTuple = true;
                    $currentRow = [];
                    $currentVal = '';
                } elseif ($ch === ',') {
                    if ($inTuple) {
                        $currentRow[] = $this->cleanSqlValue(trim($currentVal));
                        $currentVal = '';
                    }
                } elseif ($ch === ')') {
                    if ($inTuple) {
                        $currentRow[] = $this->cleanSqlValue(trim($currentVal));
                        $rows[] = $currentRow;
                        $currentRow = [];
                        $currentVal = '';
                        $inTuple = false;
                    }
                } else {
                    if ($inTuple) {
                        $currentVal .= $ch;
                    }
                }
            }
        }

        return $rows;
    }

    /**
     * Clean and type-cast individual parsed SQL values.
     */
    protected function cleanSqlValue(string $val): mixed
    {
        if (strcasecmp($val, 'NULL') === 0 || $val === '') {
            return null;
        }

        if ((str_starts_with($val, "'") && str_ends_with($val, "'")) ||
            (str_starts_with($val, '"') && str_ends_with($val, '"'))) {
            $inner = substr($val, 1, -1);
            $inner = str_replace(
                ['\\r', '\\n', '\\t', '\\\\', "\\'", '\\"'],
                ["\r", "\n", "\t", '\\', "'", '"'],
                $inner
            );
            $inner = str_replace("''", "'", $inner);
            return $inner;
        }

        if (is_numeric($val)) {
            return str_contains($val, '.') ? (float)$val : (int)$val;
        }

        return $val;
    }

    /**
     * Helper to format bytes to human readable string.
     */
    protected function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));

        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}
