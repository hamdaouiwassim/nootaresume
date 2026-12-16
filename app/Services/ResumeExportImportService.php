<?php

namespace App\Services;

use App\Models\Resume;
use Illuminate\Support\Str;

class ResumeExportImportService
{
    /**
     * Generate structured JSON export for a Resume.
     */
    public function exportJson(Resume $resume): array
    {
        return [
            'version' => '2.0',
            'generator' => 'NootaResume',
            'exported_at' => now()->toIso8601String(),
            'title' => $resume->title,
            'template' => $resume->template ?? 'classic',
            'color' => $resume->color ?? '#3b82f6',
            'pageBreaks' => $resume->pageBreaks ?? [],
            'data' => $resume->data ?? [],
        ];
    }

    /**
     * Generate an ATS-friendly Plain Text version of the resume.
     */
    public function exportTxt(Resume $resume): string
    {
        $data = $resume->data ?? [];
        $personal = $data['personal'] ?? [];
        $lines = [];

        // Header / Contact Info
        $fullName = !empty($personal['fullName']) ? trim($personal['fullName']) : ($resume->user?->name ?? 'RESUME');
        $lines[] = mb_strtoupper($fullName);
        if (!empty($personal['jobTitle'])) {
            $lines[] = trim($personal['jobTitle']);
        }

        $contactParts = array_filter([
            $personal['email'] ?? null,
            $personal['phone'] ?? null,
            $personal['location'] ?? null,
            $personal['website'] ?? null,
        ]);
        if (!empty($contactParts)) {
            $lines[] = implode(' | ', $contactParts);
        }

        // Social Links
        if (!empty($data['socials']) && is_array($data['socials'])) {
            $socialParts = [];
            foreach ($data['socials'] as $soc) {
                if (!empty($soc['url'])) {
                    $label = !empty($soc['label']) ? $soc['label'] . ': ' : '';
                    $socialParts[] = $label . $soc['url'];
                }
            }
            if (!empty($socialParts)) {
                $lines[] = implode(' | ', $socialParts);
            }
        }

        $lines[] = str_repeat('=', 50);
        $lines[] = '';

        // Professional Summary
        $summary = $data['summary'] ?? ($personal['summary'] ?? '');
        if (!empty(trim($summary))) {
            $lines[] = 'PROFESSIONAL SUMMARY';
            $lines[] = str_repeat('-', 25);
            $lines[] = trim($summary);
            $lines[] = '';
        }

        // Work Experience
        if (!empty($data['experience']) && is_array($data['experience'])) {
            $lines[] = 'WORK EXPERIENCE';
            $lines[] = str_repeat('-', 25);
            foreach ($data['experience'] as $exp) {
                $role = $exp['role'] ?? ($exp['position'] ?? 'Position');
                $company = $exp['company'] ?? '';
                $dates = trim(($exp['start'] ?? '') . ' - ' . ($exp['end'] ?? 'Present'), ' -');
                $loc = $exp['location'] ?? '';

                $header = $role . ($company ? " | {$company}" : '');
                $meta = array_filter([$dates, $loc]);
                if (!empty($meta)) {
                    $header .= ' (' . implode(', ', $meta) . ')';
                }
                $lines[] = $header;

                if (!empty($exp['description'])) {
                    $descLines = preg_split('/\r\n|\r|\n/', trim($exp['description']));
                    foreach ($descLines as $dLine) {
                        $dLine = trim($dLine);
                        if ($dLine !== '') {
                            $bullet = str_starts_with($dLine, '•') || str_starts_with($dLine, '-') ? $dLine : '• ' . $dLine;
                            $lines[] = '  ' . $bullet;
                        }
                    }
                }
                $lines[] = '';
            }
        }

        // Education
        if (!empty($data['education']) && is_array($data['education'])) {
            $lines[] = 'EDUCATION';
            $lines[] = str_repeat('-', 25);
            foreach ($data['education'] as $edu) {
                $degree = $edu['degree'] ?? 'Degree';
                $school = $edu['school'] ?? ($edu['institution'] ?? '');
                $dates = trim(($edu['start'] ?? '') . ' - ' . ($edu['end'] ?? ''), ' -');
                $loc = $edu['location'] ?? '';

                $header = $degree . ($school ? " | {$school}" : '');
                $meta = array_filter([$dates, $loc]);
                if (!empty($meta)) {
                    $header .= ' (' . implode(', ', $meta) . ')';
                }
                $lines[] = $header;

                if (!empty($edu['description'])) {
                    $descLines = preg_split('/\r\n|\r|\n/', trim($edu['description']));
                    foreach ($descLines as $dLine) {
                        $dLine = trim($dLine);
                        if ($dLine !== '') {
                            $lines[] = '  • ' . ltrim($dLine, '•- ');
                        }
                    }
                }
                $lines[] = '';
            }
        }

        // Skills
        if (!empty($data['skills']) && is_array($data['skills'])) {
            $lines[] = 'SKILLS';
            $lines[] = str_repeat('-', 25);
            $cleanedSkills = [];
            foreach ($data['skills'] as $skill) {
                if (is_string($skill)) {
                    // strip level if format is "Skill:80"
                    $parts = explode(':', $skill);
                    $cleanedSkills[] = trim($parts[0]);
                } elseif (is_array($skill) && !empty($skill['name'])) {
                    $cleanedSkills[] = trim($skill['name']);
                }
            }
            $lines[] = implode(', ', array_filter($cleanedSkills));
            $lines[] = '';
        }

        // Projects
        if (!empty($data['projects']) && is_array($data['projects'])) {
            $lines[] = 'PROJECTS';
            $lines[] = str_repeat('-', 25);
            foreach ($data['projects'] as $proj) {
                $pName = $proj['name'] ?? ($proj['title'] ?? 'Project');
                $pRole = $proj['role'] ?? '';
                $pLink = $proj['link'] ?? '';
                $pDates = trim(($proj['start'] ?? '') . ' - ' . ($proj['end'] ?? ''), ' -');

                $meta = array_filter([$pRole, $pDates, $pLink]);
                $header = $pName . (!empty($meta) ? ' (' . implode(', ', $meta) . ')' : '');
                $lines[] = $header;

                if (!empty($proj['description'])) {
                    $descLines = preg_split('/\r\n|\r|\n/', trim($proj['description']));
                    foreach ($descLines as $dLine) {
                        $dLine = trim($dLine);
                        if ($dLine !== '') {
                            $lines[] = '  • ' . ltrim($dLine, '•- ');
                        }
                    }
                }
                $lines[] = '';
            }
        }

        // Certifications
        if (!empty($data['certificates']) && is_array($data['certificates'])) {
            $lines[] = 'CERTIFICATIONS';
            $lines[] = str_repeat('-', 25);
            foreach ($data['certificates'] as $cert) {
                $cName = $cert['name'] ?? ($cert['title'] ?? 'Certificate');
                $cIssuer = $cert['issuer'] ?? '';
                $cDate = $cert['date'] ?? '';
                $cLink = $cert['link'] ?? '';

                $meta = array_filter([$cIssuer, $cDate, $cLink]);
                $lines[] = $cName . (!empty($meta) ? ' — ' . implode(', ', $meta) : '');
            }
            $lines[] = '';
        }

        // Languages
        if (!empty($data['languages']) && is_array($data['languages'])) {
            $lines[] = 'LANGUAGES';
            $lines[] = str_repeat('-', 25);
            $cleanLangs = [];
            foreach ($data['languages'] as $lang) {
                if (is_string($lang)) {
                    $cleanLangs[] = trim(str_replace(':', ' (', $lang) . (str_contains($lang, ':') ? ')' : ''));
                } elseif (is_array($lang) && !empty($lang['language'])) {
                    $fluency = !empty($lang['fluency']) ? " ({$lang['fluency']})" : '';
                    $cleanLangs[] = $lang['language'] . $fluency;
                }
            }
            $lines[] = implode(', ', array_filter($cleanLangs));
            $lines[] = '';
        }

        // Hobbies
        if (!empty($data['hobbies']) && is_array($data['hobbies'])) {
            $lines[] = 'INTERESTS & HOBBIES';
            $lines[] = str_repeat('-', 25);
            $cleanHobbies = [];
            foreach ($data['hobbies'] as $h) {
                if (is_string($h)) $cleanHobbies[] = trim($h);
                elseif (is_array($h) && !empty($h['name'])) $cleanHobbies[] = trim($h['name']);
            }
            $lines[] = implode(', ', array_filter($cleanHobbies));
            $lines[] = '';
        }

        return rtrim(implode("\n", $lines)) . "\n";
    }

    /**
     * Normalize incoming JSON data whether it is from NootaResume or standard jsonresume.org.
     */
    public function normalizeImportData(array $raw): array
    {
        $title = $raw['title'] ?? 'Imported Resume';
        $template = $raw['template'] ?? 'classic';
        $color = $raw['color'] ?? '#3b82f6';
        $pageBreaks = $raw['pageBreaks'] ?? [];

        // Check if raw is already an NootaResume bundle
        if (isset($raw['data']) && is_array($raw['data']) && (isset($raw['data']['personal']) || isset($raw['data']['experience']))) {
            return [
                'title' => $title,
                'template' => $template,
                'color' => $color,
                'pageBreaks' => $pageBreaks,
                'data' => $this->sanitizeNootaResumeData($raw['data']),
            ];
        }

        // Check if root has NootaResume structure directly
        if (isset($raw['personal']) || isset($raw['experience'])) {
            return [
                'title' => $title,
                'template' => $template,
                'color' => $color,
                'pageBreaks' => $pageBreaks,
                'data' => $this->sanitizeNootaResumeData($raw),
            ];
        }

        // Standard JSONResume schema (schema.json from jsonresume.org)
        if (isset($raw['basics']) || isset($raw['work'])) {
            return $this->convertFromStandardJsonResume($raw);
        }

        // Fallback default
        return [
            'title' => $title,
            'template' => $template,
            'color' => $color,
            'pageBreaks' => $pageBreaks,
            'data' => $this->sanitizeNootaResumeData($raw['data'] ?? []),
        ];
    }

    /**
     * Convert from standard jsonresume.org schema.
     */
    protected function convertFromStandardJsonResume(array $jr): array
    {
        $basics = $jr['basics'] ?? [];
        $title = !empty($basics['name']) ? "{$basics['name']}'s Resume" : 'Imported Resume';

        $locParts = [];
        if (!empty($basics['location'])) {
            $loc = $basics['location'];
            $locParts = array_filter([
                $loc['address'] ?? null,
                $loc['city'] ?? null,
                $loc['region'] ?? null,
                $loc['countryCode'] ?? null,
            ]);
        }

        $socials = [];
        if (!empty($basics['profiles']) && is_array($basics['profiles'])) {
            foreach ($basics['profiles'] as $profile) {
                $socials[] = [
                    'label' => $profile['network'] ?? 'Profile',
                    'url' => $profile['url'] ?? '',
                ];
            }
        }

        $experience = [];
        if (!empty($jr['work']) && is_array($jr['work'])) {
            foreach ($jr['work'] as $w) {
                $descParts = [];
                if (!empty($w['summary'])) $descParts[] = $w['summary'];
                if (!empty($w['highlights']) && is_array($w['highlights'])) {
                    foreach ($w['highlights'] as $hl) {
                        $descParts[] = '• ' . $hl;
                    }
                }
                $experience[] = [
                    'role' => $w['position'] ?? '',
                    'company' => $w['name'] ?? '',
                    'location' => $w['location'] ?? '',
                    'start' => $w['startDate'] ?? '',
                    'end' => $w['endDate'] ?? 'Present',
                    'description' => implode("\n", $descParts),
                ];
            }
        }

        $education = [];
        if (!empty($jr['education']) && is_array($jr['education'])) {
            foreach ($jr['education'] as $e) {
                $degree = implode(', ', array_filter([$e['studyType'] ?? null, $e['area'] ?? null]));
                $education[] = [
                    'degree' => $degree ?: 'Degree',
                    'school' => $e['institution'] ?? '',
                    'location' => $e['location'] ?? '',
                    'start' => $e['startDate'] ?? '',
                    'end' => $e['endDate'] ?? '',
                    'description' => implode("\n", array_filter([
                        !empty($e['score']) ? "GPA/Score: {$e['score']}" : null,
                        !empty($e['courses']) && is_array($e['courses']) ? 'Courses: ' . implode(', ', $e['courses']) : null,
                    ])),
                ];
            }
        }

        $skills = [];
        if (!empty($jr['skills']) && is_array($jr['skills'])) {
            foreach ($jr['skills'] as $s) {
                if (!empty($s['name'])) {
                    $skills[] = $s['name'];
                }
                if (!empty($s['keywords']) && is_array($s['keywords'])) {
                    foreach ($s['keywords'] as $kw) {
                        if (!in_array($kw, $skills)) $skills[] = $kw;
                    }
                }
            }
        }

        $languages = [];
        if (!empty($jr['languages']) && is_array($jr['languages'])) {
            foreach ($jr['languages'] as $l) {
                if (!empty($l['language'])) {
                    $languages[] = $l['language'] . (!empty($l['fluency']) ? ":{$l['fluency']}" : '');
                }
            }
        }

        $projects = [];
        if (!empty($jr['projects']) && is_array($jr['projects'])) {
            foreach ($jr['projects'] as $p) {
                $projects[] = [
                    'name' => $p['name'] ?? '',
                    'role' => implode(', ', (array) ($p['roles'] ?? [])),
                    'link' => $p['url'] ?? '',
                    'start' => $p['startDate'] ?? '',
                    'end' => $p['endDate'] ?? '',
                    'description' => implode("\n", array_filter([
                        $p['description'] ?? null,
                        !empty($p['highlights']) && is_array($p['highlights']) ? implode("\n", array_map(fn($h) => "• {$h}", $p['highlights'])) : null,
                    ])),
                ];
            }
        }

        $certificates = [];
        if (!empty($jr['certificates']) && is_array($jr['certificates'])) {
            foreach ($jr['certificates'] as $c) {
                $certificates[] = [
                    'name' => $c['name'] ?? '',
                    'issuer' => $c['issuer'] ?? '',
                    'date' => $c['date'] ?? '',
                    'link' => $c['url'] ?? '',
                ];
            }
        }

        $hobbies = [];
        if (!empty($jr['interests']) && is_array($jr['interests'])) {
            foreach ($jr['interests'] as $i) {
                if (!empty($i['name'])) $hobbies[] = $i['name'];
            }
        }

        return [
            'title' => $title,
            'template' => 'classic',
            'color' => '#3b82f6',
            'pageBreaks' => [],
            'data' => [
                'personal' => [
                    'fullName' => $basics['name'] ?? '',
                    'jobTitle' => $basics['label'] ?? '',
                    'email' => $basics['email'] ?? '',
                    'phone' => $basics['phone'] ?? '',
                    'location' => implode(', ', $locParts),
                    'website' => $basics['url'] ?? '',
                    'photo' => $basics['image'] ?? '',
                ],
                'summary' => $basics['summary'] ?? '',
                'experience' => $experience,
                'education' => $education,
                'skills' => $skills,
                'languages' => $languages,
                'hobbies' => $hobbies,
                'socials' => $socials,
                'projects' => $projects,
                'certificates' => $certificates,
            ],
        ];
    }

    /**
     * Ensure standard schema structure and array fields for NootaResume.
     */
    protected function sanitizeNootaResumeData(array $data): array
    {
        return [
            'personal' => array_merge([
                'fullName' => '',
                'jobTitle' => '',
                'email' => '',
                'phone' => '',
                'location' => '',
                'website' => '',
                'photo' => '',
            ], (array) ($data['personal'] ?? [])),
            'summary' => $data['summary'] ?? '',
            'experience' => (array) ($data['experience'] ?? []),
            'education' => (array) ($data['education'] ?? []),
            'skills' => (array) ($data['skills'] ?? []),
            'languages' => (array) ($data['languages'] ?? []),
            'hobbies' => (array) ($data['hobbies'] ?? []),
            'socials' => (array) ($data['socials'] ?? []),
            'projects' => (array) ($data['projects'] ?? []),
            'certificates' => (array) ($data['certificates'] ?? []),
            'labels' => (array) ($data['labels'] ?? []),
        ];
    }
}
