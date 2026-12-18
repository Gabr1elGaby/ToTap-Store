<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class CvController extends Controller
{
    public function index()
    {
        $templates = DB::table('cv_templates')->where('status', 'active')->get();
        return view('cv.index', compact('templates'));
    }

    public function create(Request $request)
    {
        $templateSlug = $request->query('template', 'ats');
        $template = DB::table('cv_templates')->where('slug', $templateSlug)->first();
        if (!$template) abort(404, 'Template not found');

        return view('cv.create', compact('template'));
    }

    public function store(Request $request)
    {
        // Accept the incoming JSON payload and save to tables.
        // Isi tiap array ikut divalidasi supaya kiriman yang bentuknya
        // salah menghasilkan pesan yang jelas, bukan error 500 diam.
        $data = $request->validate([
            'template_id' => 'required|exists:cv_templates,id',
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
            'linkedin' => 'nullable|string|max:255',
            'website' => 'nullable|string|max:255',
            'job_title' => 'nullable|string|max:255',
            'profile' => 'nullable|string',
            'photo' => 'nullable|string',
            'social_media' => 'nullable|string|max:255',

            'educations' => 'nullable|array',
            'educations.*.institution' => 'nullable|string|max:255',
            'educations.*.major' => 'nullable|string|max:255',
            'educations.*.degree' => 'nullable|string|max:255',
            'educations.*.start_year' => 'nullable|string|max:50',
            'educations.*.end_year' => 'nullable|string|max:50',
            'educations.*.description' => 'nullable|string',
            'educations.*.location' => 'nullable|string|max:255',
            'educations.*.is_current' => 'nullable|boolean',
            'experiences' => 'nullable|array',
            'experiences.*.company' => 'nullable|string|max:255',
            'experiences.*.position' => 'nullable|string|max:255',
            'experiences.*.location' => 'nullable|string|max:255',
            'experiences.*.start_year' => 'nullable|string|max:50',
            'experiences.*.end_year' => 'nullable|string|max:50',
            'experiences.*.is_current' => 'nullable|boolean',
            'experiences.*.description' => 'nullable|string',
            'organizations' => 'nullable|array',
            'organizations.*.organization_name' => 'nullable|string|max:255',
            'organizations.*.name' => 'nullable|string|max:255',
            'organizations.*.role' => 'nullable|string|max:255',
            'organizations.*.period' => 'nullable|string|max:100',
            'organizations.*.year' => 'nullable|string|max:50',
            'organizations.*.description' => 'nullable|string',
            'internships' => 'nullable|array',
            'internships.*.company' => 'nullable|string|max:255',
            'internships.*.position' => 'nullable|string|max:255',
            'internships.*.start_year' => 'nullable|string|max:50',
            'internships.*.end_year' => 'nullable|string|max:50',
            'internships.*.description' => 'nullable|string',
            'skills' => 'nullable|array',
            'skills.*.name' => 'nullable|string|max:255',
            'skills.*.level' => 'nullable|numeric|min:0|max:100',
            'tools' => 'nullable|array',
            'tools.*.name' => 'nullable|string|max:255',
            'certificates' => 'nullable|array',
            'certificates.*.name' => 'nullable|string|max:255',
            'certificates.*.issuer' => 'nullable|string|max:255',
            'certificates.*.year' => 'nullable|string|max:50',
            'projects' => 'nullable|array',
            'projects.*.name' => 'nullable|string|max:255',
            'projects.*.role' => 'nullable|string|max:255',
            'projects.*.year' => 'nullable|string|max:50',
            'projects.*.description' => 'nullable|string',
            'projects.*.technologies' => 'nullable|string|max:255',
            'projects.*.link' => 'nullable|string|max:255',
            'languages' => 'nullable|array',
            'languages.*.name' => 'nullable|string|max:100',
            'languages.*.language' => 'nullable|string|max:100',
            'languages.*.proficiency' => 'nullable|string|max:100',
            'achievements' => 'nullable|array',
            'achievements.*.title' => 'nullable|string|max:255',
            'achievements.*.year' => 'nullable|string|max:50',
            'achievements.*.description' => 'nullable|string',
            'volunteers' => 'nullable|array',
            'volunteers.*.name' => 'nullable|string|max:255',
            'volunteers.*.role' => 'nullable|string|max:255',
            'volunteers.*.year' => 'nullable|string|max:50',
            'volunteers.*.description' => 'nullable|string',
        ], [
            'name.required' => 'Nama Lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format Email tidak valid, contoh: nama@email.com.',
            'phone.max' => 'Nomor HP terlalu panjang, maksimal 20 karakter.',
            'template_id.required' => 'Template CV belum dipilih.',
            'template_id.exists' => 'Template CV yang dipilih tidak ditemukan.',
            '*.string' => 'Ada isian yang bentuknya tidak sesuai, periksa kembali form Anda.',
            '*.max' => 'Ada isian yang terlalu panjang, periksa kembali form Anda.',
        ]);

        $this->ensureCvSchema();

        DB::beginTransaction();
        try {
            $photoPath = null;
            if (!empty($data['photo'])) {
                if (preg_match('/^data:image\/(\w+);base64,/', $data['photo'], $type)) {
                    $photoData = substr($data['photo'], strpos($data['photo'], ',') + 1);
                    $type = strtolower($type[1]); // jpg, png, gif
                    
                    if (in_array($type, ['jpg', 'jpeg', 'gif', 'png'])) {
                        $photoData = base64_decode($photoData);
                        if ($photoData !== false) {
                            $filename = uniqid('cv_photo_') . '.' . $type;
                            if (!is_dir(public_path('images'))) {
                                mkdir(public_path('images'), 0755, true);
                            }
                            file_put_contents(public_path('images/' . $filename), $photoData);
                            // Di hosting docroot adalah root repo, jadi
                            // folder images yang tersaji adalah
                            // base_path('images'), bukan public/images.
                            // Salin ke sana mengikuti pola
                            // PromoSettingController agar foto benar-benar
                            // bisa dibuka lewat URL dan terbaca PDF.
                            $rootImages = base_path('images');
                            if (is_dir($rootImages) && realpath($rootImages) !== realpath(public_path('images'))) {
                                copy(public_path('images/' . $filename), $rootImages . '/' . $filename);
                            }
                            $photoPath = 'images/' . $filename;
                        }
                    }
                }
            }

            $accessToken = 'cv_' . \Illuminate\Support\Str::random(24);
            $invoiceNumber = \App\Helpers\InvoiceHelper::generateCvInvoice();

            $cvId = DB::table('cvs')->insertGetId([
                'access_token' => $accessToken,
                'invoice_number' => $invoiceNumber,
                'user_id' => auth()->id(),
                'template_id' => $data['template_id'],
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'linkedin' => $data['linkedin'] ?? null,
                // Template hanya menampilkan kolom website, jadi social
                // media digabung di sana dengan pemisah yang jelas.
                'website' => implode(' | ', array_filter([trim($data['website'] ?? ''), trim($data['social_media'] ?? '')])) ?: null,
                'photo' => $photoPath,
                'job_title' => $data['job_title'] ?? null,
                'profile' => $data['profile'] ?? null,
                'status' => 'PENDING',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if (!empty($data['educations'])) {
                foreach ($data['educations'] as $edu) {
                    if ($this->isBlankItem($edu)) continue;
                    $eduRow = [
                        'cv_id' => $cvId,
                        'institution' => $edu['institution'] ?? '',
                        'major' => $edu['major'] ?? null,
                        'degree' => $edu['degree'] ?? null,
                        'start_year' => $edu['start_year'] ?? null,
                        'end_year' => !empty($edu['is_current']) ? null : ($edu['end_year'] ?? null),
                        'description' => $edu['description'] ?? null,
                        'created_at' => now(), 'updated_at' => now()
                    ];
                    if (\Illuminate\Support\Facades\Schema::hasColumn('cv_educations', 'location')) {
                        $eduRow['location'] = $edu['location'] ?? null;
                    }
                    if (\Illuminate\Support\Facades\Schema::hasColumn('cv_educations', 'is_current')) {
                        $eduRow['is_current'] = !empty($edu['is_current']);
                    }
                    DB::table('cv_educations')->insert($eduRow);
                }
            }

            if (!empty($data['experiences'])) {
                foreach ($data['experiences'] as $exp) {
                    if ($this->isBlankItem($exp)) continue;
                    DB::table('cv_experiences')->insert([
                        'cv_id' => $cvId,
                        'company' => $exp['company'] ?? '',
                        'position' => $exp['position'] ?? '',
                        'location' => $exp['location'] ?? null,
                        'start_year' => $exp['start_year'] ?? null,
                        'end_year' => $exp['end_year'] ?? null,
                        'is_current' => $exp['is_current'] ?? false,
                        'description' => $exp['description'] ?? null,
                        'created_at' => now(), 'updated_at' => now()
                    ]);
                }
            }

            $orgs = array_merge($request->input('organizations', []), $request->input('volunteers', []));
            if (!empty($orgs)) {
                foreach ($orgs as $org) {
                    if ($this->isBlankItem($org)) continue;
                    DB::table('cv_organizations')->insert([
                        'cv_id' => $cvId,
                        'organization_name' => $org['organization_name'] ?? $org['name'] ?? '',
                        'role' => $org['role'] ?? '',
                        'period' => trim($org['period'] ?? '') !== '' ? $org['period'] : ($org['year'] ?? null),
                        'description' => $org['description'] ?? null,
                        'created_at' => now(), 'updated_at' => now()
                    ]);
                }
            }

            if (!empty($data['internships'])) {
                foreach ($data['internships'] as $int) {
                    if ($this->isBlankItem($int)) continue;
                    DB::table('cv_internships')->insert([
                        'cv_id' => $cvId,
                        'company' => $int['company'] ?? '',
                        'position' => $int['position'] ?? '',
                        'period' => implode(' - ', array_filter([trim($int['start_year'] ?? ''), trim($int['end_year'] ?? '')])) ?: null,
                        'description' => $int['description'] ?? null,
                        'created_at' => now(), 'updated_at' => now()
                    ]);
                }
            }

            // Skills dan tools disimpan di tabel yang sama tetapi
            // dibedakan penanda is_tool, karena template PDF
            // menampilkannya di bagian yang berbeda seperti pratinjau.
            $hasIsTool = \Illuminate\Support\Facades\Schema::hasColumn('cv_skills', 'is_tool');
            foreach (['skills' => false, 'tools' => true] as $group => $isTool) {
                foreach ($data[$group] ?? [] as $skill) {
                    if (trim($skill['name'] ?? '') === '') continue;
                    $row = [
                        'cv_id' => $cvId,
                        'name' => $skill['name'],
                        'level' => $isTool ? null : ($skill['level'] ?? null),
                        'created_at' => now(), 'updated_at' => now()
                    ];
                    if ($hasIsTool) {
                        $row['is_tool'] = $isTool;
                    }
                    DB::table('cv_skills')->insert($row);
                }
            }

            if (!empty($data['certificates'])) {
                foreach ($data['certificates'] as $cert) {
                    if ($this->isBlankItem($cert)) continue;
                    DB::table('cv_certificates')->insert([
                        'cv_id' => $cvId,
                        'name' => $cert['name'] ?? '',
                        'publisher' => $cert['issuer'] ?? null,
                        'year' => $cert['year'] ?? null,
                        'link' => null,
                        'created_at' => now(), 'updated_at' => now()
                    ]);
                }
            }

            if (!empty($data['projects'])) {
                foreach ($data['projects'] as $proj) {
                    if ($this->isBlankItem($proj)) continue;
                    // Peran dan tahun proyek disimpan ke kolomnya
                    // sendiri (ditambahkan malas oleh ensureCvSchema),
                    // bukan lagi dititipkan ke technologies/link.
                    $row = [
                        'cv_id' => $cvId,
                        'name' => $proj['name'] ?? '',
                        'description' => $proj['description'] ?? null,
                        'technologies' => $proj['technologies'] ?? null,
                        'link' => $proj['link'] ?? null,
                        'created_at' => now(), 'updated_at' => now()
                    ];
                    if (\Illuminate\Support\Facades\Schema::hasColumn('cv_projects', 'role')) {
                        $row['role'] = $proj['role'] ?? null;
                    }
                    if (\Illuminate\Support\Facades\Schema::hasColumn('cv_projects', 'year')) {
                        $row['year'] = $proj['year'] ?? null;
                    }
                    DB::table('cv_projects')->insert($row);
                }
            }



            // Bahasa: tabel cv_languages sudah ada sejak migration
            // awal CV, dibuat malas bila belum ada di hosting.
            if (!empty($data['languages']) && \Illuminate\Support\Facades\Schema::hasTable('cv_languages')) {
                foreach ($data['languages'] as $lang) {
                    $langName = trim($lang['name'] ?? ($lang['language'] ?? ''));
                    if ($langName === '') continue;
                    DB::table('cv_languages')->insert([
                        'cv_id' => $cvId,
                        'language' => $langName,
                        'proficiency' => $lang['proficiency'] ?? null,
                        'created_at' => now(), 'updated_at' => now()
                    ]);
                }
            }

            // Prestasi disimpan terpisah dari sertifikat agar judul
            // langkah Sertifikat & Prestasi benar-benar terpenuhi.
            if (!empty($data['achievements']) && \Illuminate\Support\Facades\Schema::hasTable('cv_achievements')) {
                foreach ($data['achievements'] as $ach) {
                    if ($this->isBlankItem($ach)) continue;
                    DB::table('cv_achievements')->insert([
                        'cv_id' => $cvId,
                        'title' => $ach['title'] ?? '',
                        'year' => $ach['year'] ?? null,
                        'description' => $ach['description'] ?? null,
                        'created_at' => now(), 'updated_at' => now()
                    ]);
                }
            }

            DB::commit();

            return response()->json(['redirect' => route('cv.checkout.show', $accessToken)]);
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Gagal menyimpan CV: ' . $e->getMessage());
            return response()->json(['message' => 'CV gagal disimpan. Silakan coba lagi beberapa saat, data isian Anda tetap tersimpan di browser ini.'], 500);
        }
    }

    public function download($token)
    {
        $cv = DB::table('cvs')->where('access_token', $token)->orWhere('id', $token)->first();
        if (!$cv) abort(404, 'CV not found');

        $isAdmin = auth()->check() && (in_array(strtolower(auth()->user()->role ?? ''), ['admin', 'superadmin', 'owner']) || !empty(auth()->user()->is_admin));
        if ($cv->user_id && auth()->check() && auth()->id() !== $cv->user_id && !$isAdmin && $token == $cv->id) {
            abort(403, 'Akses tidak diizinkan untuk CV ini.');
        }

        $cvId = $cv->id;
        $template = DB::table('cv_templates')->where('id', $cv->template_id)->first();
        
        $educations = DB::table('cv_educations')->where('cv_id', $cvId)->get();
        $experiences = DB::table('cv_experiences')->where('cv_id', $cvId)->get();
        $organizations = DB::table('cv_organizations')->where('cv_id', $cvId)->get();
        $internships = DB::table('cv_internships')->where('cv_id', $cvId)->get();
        $allSkills = DB::table('cv_skills')->where('cv_id', $cvId)->get();
        // Baris lama belum punya penanda is_tool: semuanya tampil
        // sebagai skills seperti sebelumnya.
        $skills = $allSkills->filter(fn ($row) => empty($row->is_tool))->values();
        $tools = $allSkills->filter(fn ($row) => !empty($row->is_tool))->values();
        $certificates = DB::table('cv_certificates')->where('cv_id', $cvId)->get();
        $languages = \Illuminate\Support\Facades\Schema::hasTable('cv_languages')
            ? DB::table('cv_languages')->where('cv_id', $cvId)->get()
            : collect();
        $achievements = \Illuminate\Support\Facades\Schema::hasTable('cv_achievements')
            ? DB::table('cv_achievements')->where('cv_id', $cvId)->get()
            : collect();
        $projects = $this->normalizeProjects(DB::table('cv_projects')->where('cv_id', $cvId)->get());

        if (!empty($cv->photo)) {
            // Foto tersaji dari base_path('images') di hosting; jalur
            // public_path adalah cadangan untuk data lama.
            $cv->photo = file_exists(base_path($cv->photo))
                ? base_path($cv->photo)
                : public_path($cv->photo);
        }

        $userData = [
            'cv' => $cv,
            'educations' => $educations,
            'experiences' => $experiences,
            'organizations' => $organizations,
            'internships' => $internships,
            'skills' => $skills,
            'tools' => $tools,
            'certificates' => $certificates,
            'projects' => $projects,
            'languages' => $languages,
            'achievements' => $achievements,
        ];

        if ($cv->status !== 'PAID') {
            return view('cv.pending', compact('cv', 'userData', 'template'));
        }

        $pdfView = view()->exists('cv.pdf.' . $template->slug) 
            ? 'cv.pdf.' . $template->slug 
            : 'cv.templates.' . $template->slug;

        $pdf = Pdf::loadView($pdfView, array_merge($userData, [
            'userData' => $userData,
            'template' => $template,
            'data' => $cv,
        ]));
        $pdf->setPaper('a4', 'portrait');
        
        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="CV-' . str_replace(' ', '_', $cv->name) . '.pdf"',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    /**
     * Kolom tambahan yang ditambahkan malas mengikuti pola codebase,
     * tanpa migration baru: peran dan tahun proyek, serta penanda
     * tools pada cv_skills.
     */
    private function ensureCvSchema(): void
    {
        try {
            if (!\Illuminate\Support\Facades\Schema::hasColumn('cv_projects', 'role')) {
                \Illuminate\Support\Facades\Schema::table('cv_projects', function ($table) {
                    $table->string('role')->nullable();
                });
            }
            if (!\Illuminate\Support\Facades\Schema::hasColumn('cv_projects', 'year')) {
                \Illuminate\Support\Facades\Schema::table('cv_projects', function ($table) {
                    $table->string('year')->nullable();
                });
            }
            if (!\Illuminate\Support\Facades\Schema::hasColumn('cv_skills', 'is_tool')) {
                \Illuminate\Support\Facades\Schema::table('cv_skills', function ($table) {
                    $table->boolean('is_tool')->default(false);
                });
            }
            if (\Illuminate\Support\Facades\Schema::hasTable('cv_educations')
                && !\Illuminate\Support\Facades\Schema::hasColumn('cv_educations', 'location')) {
                \Illuminate\Support\Facades\Schema::table('cv_educations', function ($table) {
                    $table->string('location')->nullable();
                });
            }
            if (\Illuminate\Support\Facades\Schema::hasTable('cv_educations')
                && !\Illuminate\Support\Facades\Schema::hasColumn('cv_educations', 'is_current')) {
                \Illuminate\Support\Facades\Schema::table('cv_educations', function ($table) {
                    $table->boolean('is_current')->default(false);
                });
            }
            if (!\Illuminate\Support\Facades\Schema::hasTable('cv_languages')) {
                \Illuminate\Support\Facades\Schema::create('cv_languages', function ($table) {
                    $table->id();
                    $table->unsignedBigInteger('cv_id');
                    $table->string('language');
                    $table->string('proficiency')->nullable();
                    $table->timestamps();
                });
            }
            if (!\Illuminate\Support\Facades\Schema::hasTable('cv_achievements')) {
                \Illuminate\Support\Facades\Schema::create('cv_achievements', function ($table) {
                    $table->id();
                    $table->unsignedBigInteger('cv_id');
                    $table->string('title');
                    $table->string('year')->nullable();
                    $table->text('description')->nullable();
                    $table->timestamps();
                });
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('ensureCvSchema gagal: ' . $e->getMessage());
        }
    }

    /**
     * Baris array yang seluruh isiannya kosong tidak perlu disimpan
     * dan tidak perlu tampil sebagai blok kosong di PDF.
     */
    private function isBlankItem($item): bool
    {
        if (!is_array($item)) {
            return true;
        }
        foreach ($item as $value) {
            if (is_string($value) && trim($value) !== '') {
                return false;
            }
            if (!empty($value) && !is_string($value)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Samakan tampilan proyek di pratinjau dan PDF untuk semua
     * template: peran, tahun, teknologi, dan tautan adalah field
     * terpisah dan semuanya ditampilkan template. Data lama yang
     * perannya tertitip di technologies dan tahunnya tertitip di
     * link tetap tampil apa adanya. Isi yang persis sama antara
     * peran dan teknologi, atau tahun dan tautan, ditampilkan
     * sekali saja agar tidak dobel.
     */
    private function normalizeProjects($projects): array
    {
        $normalized = [];
        foreach ($projects as $proj) {
            $row = is_array($proj) ? $proj : (array) $proj;
            if ($this->isBlankItem($row)) {
                continue;
            }
            $role = trim((string) ($row['role'] ?? ''));
            $year = trim((string) ($row['year'] ?? ''));
            if ($role !== '' && trim((string) ($row['technologies'] ?? '')) === $role) {
                $row['technologies'] = null;
            }
            if ($year !== '' && trim((string) ($row['link'] ?? '')) === $year) {
                $row['link'] = null;
            }
            $normalized[] = (object) $row;
        }
        return $normalized;
    }

    public function previewExample($slug)
    {
        $template = DB::table('cv_templates')->where('slug', $slug)->first(); 
        if (!$template) abort(404);

        $isEnglish = ($template->language ?? '') === 'en' || str_starts_with($template->slug, 'en-');

        if ($isEnglish) {
            $userData = [
                'cv' => [
                    'name' => 'ALEXANDER WRIGHT',
                    'job_title' => 'Senior Full Stack Software Engineer',
                    'email' => 'alex.wright@example.com',
                    'phone' => '+62 812-3456-7890',
                    'address' => 'Jakarta, Indonesia (Open to Remote)',
                    'location' => 'Jakarta, Indonesia',
                    'linkedin' => 'linkedin.com/in/alexander-wright',
                    'website' => 'alexwright.dev',
                    'profile' => 'Results-driven Senior Software Engineer with 5+ years of experience architecting high-concurrency web systems and distributed microservices. Proven track record of scaling platforms to 2M+ active users and reducing API latency by 35%. Passionate about clean code, automated CI/CD pipelines, and cloud-native solutions.',
                    'summary' => 'Results-driven Senior Software Engineer with 5+ years of experience architecting high-concurrency web systems and distributed microservices. Proven track record of scaling platforms to 2M+ active users and reducing API latency by 35%. Passionate about clean code, automated CI/CD pipelines, and cloud-native solutions.',
                    'photo' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=400&auto=format&fit=crop&q=80',
                ],
                'educations' => [
                    [
                        'institution' => 'University of Indonesia',
                        'degree' => 'Bachelor of Science',
                        'major' => 'Computer Science',
                        'field' => 'Computer Science',
                        'location' => 'Jakarta, Indonesia',
                        'start_year' => '2016',
                        'end_year' => '2020',
                        'is_current' => false,
                        'description' => 'Graduated with Honors (GPA: 3.88/4.00) • Head of Competitive Programming Club'
                    ]
                ],
                'experiences' => [
                    [
                        'company' => 'Fintech Global Nexus Inc.',
                        'position' => 'Senior Backend Engineer',
                        'location' => 'Singapore / Remote',
                        'start_year' => '2022',
                        'end_year' => '',
                        'is_current' => true,
                        'description' => "• Architected and deployed payment orchestration microservices processing \$15M+ monthly volume with 99.99% uptime.\n• Spearheaded database partitioning and Redis distributed caching, slashing p99 latency from 450ms to 95ms.\n• Mentored 6 junior/mid-level engineers and established strict unit test coverage benchmarks exceeding 85%."
                    ],
                    [
                        'company' => 'Nexora Cloud Technologies',
                        'position' => 'Full Stack Software Engineer',
                        'location' => 'Jakarta, Indonesia',
                        'start_year' => '2020',
                        'end_year' => '2022',
                        'is_current' => false,
                        'description' => "• Engineered scalable RESTful and GraphQL APIs using Laravel, Node.js, and PostgreSQL.\n• Built responsive frontend customer dashboards using Vue.js and Tailwind CSS, increasing user retention by 24%.\n• Automated multi-environment Docker CI/CD deployments on AWS ECS and GitHub Actions."
                    ]
                ],
                'internships' => [],
                'organizations' => [],
                'projects' => [
                    [
                        'name' => 'CloudSentinel API Security Gateway',
                        'technologies' => 'Go, Laravel, Redis, Docker, AWS',
                        'link' => 'github.com/alexwright/cloudsentinel',
                        'description' => 'Open-source rate-limiting and JWT security proxy utilized by 1,400+ production services globally.'
                    ],
                    [
                        'name' => 'Real-Time Stock Portfolio Tracker',
                        'technologies' => 'TypeScript, React, WebSocket, PostgreSQL',
                        'link' => 'demo.alexwright.dev/tracker',
                        'description' => 'Sub-second real-time market data analytics platform with automated financial alert triggers.'
                    ]
                ],
                'certificates' => [
                    [
                        'name' => 'AWS Certified Solutions Architect – Associate',
                        'issuer' => 'Amazon Web Services (AWS)',
                        'year' => '2023'
                    ],
                    [
                        'name' => 'CKA: Certified Kubernetes Administrator',
                        'issuer' => 'The Linux Foundation & CNCF',
                        'year' => '2022'
                    ]
                ],
                'skills' => [
                    ['name' => 'PHP / Laravel Framework', 'level' => 90],
                    ['name' => 'TypeScript / Node.js', 'level' => 85],
                    ['name' => 'PostgreSQL & MySQL Database', 'level' => 80],
                    ['name' => 'RESTful & GraphQL APIs', 'level' => 85],
                    ['name' => 'Docker & Cloud Deployment', 'level' => 80],
                    ['name' => 'AWS Cloud Architecture', 'level' => 85],
                    ['name' => 'CI/CD & DevOps Automation', 'level' => 80],
                ],
                'languages' => [
                    ['name' => 'English', 'proficiency' => 'Professional Working'],
                    ['name' => 'Bahasa Indonesia', 'proficiency' => 'Native'],
                ],
                'achievements' => [
                    ['title' => 'Best Engineering Innovation Award', 'year' => '2023', 'description' => 'Awarded for payment platform reliability improvements.'],
                ],
                'tools' => [
                    ['name' => 'Docker & Kubernetes'],
                    ['name' => 'Git & GitHub Actions'],
                    ['name' => 'AWS & Cloudflare'],
                    ['name' => 'Postman & Jira'],
                ]
            ];
        } else {
            // INDONESIAN SAMPLE DATA (Standar Nasional & BUMN)
            $userData = [
                'cv' => [
                    'name' => 'RADITYA PRATAMA, S.Kom.',
                    'job_title' => 'Software Engineer / Full Stack Developer',
                    'email' => 'raditya.pratama@email.com',
                    'phone' => '0812-3456-7890',
                    'address' => 'Jakarta Selatan, DKI Jakarta',
                    'location' => 'Jakarta Selatan, DKI Jakarta',
                    'linkedin' => 'linkedin.com/in/radityapratama',
                    'website' => 'radityapratama.id',
                    'profile' => 'Profesional Software Engineer dengan pengalaman lebih dari 4 tahun dalam merancang dan mengembangkan aplikasi web skala besar. Berpengalaman dalam pengembangan RESTful API, arsitektur database, dan integrasi sistem pembayaran. Memiliki rekam jejak yang terbukti dalam membangun sistem yang efisien dan siap berkontribusi optimal bagi kemajuan perusahaan.',
                    'summary' => 'Profesional Software Engineer dengan pengalaman lebih dari 4 tahun dalam merancang dan mengembangkan aplikasi web skala besar. Berpengalaman dalam pengembangan RESTful API, arsitektur database, dan integrasi sistem pembayaran. Memiliki rekam jejak yang terbukti dalam membangun sistem yang efisien dan siap berkontribusi optimal bagi kemajuan perusahaan.',
                    'photo' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=400&auto=format&fit=crop&q=80',
                ],
                'educations' => [
                    [
                        'institution' => 'Universitas Indonesia',
                        'degree' => 'Sarjana Komputer (S.Kom.)',
                        'major' => 'Teknik Informatika / Ilmu Komputer',
                        'field' => 'Ilmu Komputer',
                        'location' => 'Depok, Jawa Barat',
                        'start_year' => '2016',
                        'end_year' => '2020',
                        'is_current' => false,
                        'description' => 'Lulus dengan predikat Sangat Memuaskan (IPK 3.84 / 4.00) • Penerima Beasiswa Prestasi Akademik'
                    ]
                ],
                'experiences' => [
                    [
                        'company' => 'PT Teknologi Nusantara Jaya',
                        'position' => 'Senior Backend Developer',
                        'location' => 'Jakarta Selatan',
                        'start_year' => '2022',
                        'end_year' => '',
                        'is_current' => true,
                        'description' => "• Mengembangkan dan mengelola arsitektur backend transaksi yang memproses puluhan ribu transaksi harian.\n• Mengoptimalkan performa kueri database MySQL dan Redis cache sehingga meningkatkan kecepatan respon server sebesar 35%.\n• Berkolaborasi aktif dengan tim frontend, mobile, dan QA dalam penerapan standar Clean Architecture."
                    ],
                    [
                        'company' => 'PT Solusi Digital Kreatif',
                        'position' => 'Web Developer',
                        'location' => 'Jakarta Barat',
                        'start_year' => '2020',
                        'end_year' => '2022',
                        'is_current' => false,
                        'description' => "• Membangun sistem informasi manajemen internal berbasis web menggunakan framework Laravel dan MySQL.\n• Mengintegrasikan payment gateway otomatis (QRIS, Virtual Account) dan webhook notifikasi transaksi."
                    ]
                ],
                'internships' => [],
                'organizations' => [],
                'projects' => [
                    [
                        'name' => 'Sistem Informasi Manajemen Kasir & Inventaris',
                        'technologies' => 'Laravel, MySQL, Tailwind CSS, Alpine.js',
                        'link' => 'github.com/raditya/pos-enterprise',
                        'description' => 'Aplikasi POS multi-cabang dengan fitur laporan keuangan real-time dan manajemen stok otomatis.'
                    ]
                ],
                'certificates' => [
                    [
                        'name' => 'Sertifikasi BNSP - Rekayasa Perangkat Lunak (Software Developer)',
                        'issuer' => 'Badan Nasional Sertifikasi Profesi (BNSP)',
                        'year' => '2023'
                    ],
                    [
                        'name' => 'AWS Certified Cloud Practitioner',
                        'issuer' => 'Amazon Web Services',
                        'year' => '2022'
                    ]
                ],
                'volunteers' => [
                    [
                        'name' => 'Relawan Pengajar Literasi Digital Nusantara',
                        'role' => 'Instruktur Pemrograman Dasar',
                        'year' => '2021',
                        'description' => 'Memberikan pelatihan dasar coding dan literasi internet sehat kepada generasi muda.'
                    ]
                ],
                'skills' => in_array($slug, ['creative', 'student', 'en-creative-designer']) ? [
                    ['name' => 'HTML5, CSS3 & Tailwind CSS', 'level' => 90],
                    ['name' => 'JavaScript & Vue.js', 'level' => 85],
                    ['name' => 'PHP & Laravel Framework', 'level' => 80],
                    ['name' => 'UI/UX & Figma Design', 'level' => 90],
                    ['name' => 'Visual Branding & Typography', 'level' => 85],
                    ['name' => 'Creative Problem Solving', 'level' => 80],
                ] : [
                    ['name' => 'PHP & Laravel Framework', 'level' => 90],
                    ['name' => 'JavaScript, Vue.js & Tailwind CSS', 'level' => 85],
                    ['name' => 'MySQL & Database Optimization', 'level' => 80],
                    ['name' => 'RESTful API & Payment Gateway', 'level' => 85],
                    ['name' => 'Git & GitHub Version Control', 'level' => 80],
                    ['name' => 'Problem Solving & Critical Thinking', 'level' => 85],
                ],
                'languages' => [
                    ['name' => 'Bahasa Indonesia', 'proficiency' => 'Penutur Asli'],
                    ['name' => 'English', 'proficiency' => 'Profesional (TOEFL 550)'],
                ],
                'achievements' => [
                    ['title' => 'Juara 1 Hackathon Nasional', 'year' => '2022', 'description' => 'Kategori aplikasi layanan publik.'],
                ],
                'tools' => [
                    ['name' => 'Figma'],
                    ['name' => 'Adobe Illustrator'],
                    ['name' => 'Photoshop'],
                    ['name' => 'VS Code'],
                ]
            ];
        }

        $userData['cv']['educations'] = $userData['educations'];
        $userData['cv']['experiences'] = $userData['experiences'];
        $userData['cv']['internships'] = $userData['internships'];
        $userData['cv']['organizations'] = $userData['organizations'];
        $userData['cv']['projects'] = $userData['projects'];
        $userData['cv']['certificates'] = $userData['certificates'];
        $userData['cv']['skills'] = $userData['skills'];
        $userData['cv']['tools'] = $userData['tools'] ?? [];
        $userData['cv']['volunteers'] = $userData['volunteers'] ?? [];
        $userData['cv']['languages'] = $userData['languages'] ?? [];
        $userData['cv']['achievements'] = $userData['achievements'] ?? [];

        $data = (object)$userData['cv'];
        $skills = $userData['skills'];
        $tools = $userData['tools'] ?? [];
        $certificates = $userData['certificates'];
        $educations = $userData['educations'];
        $experiences = $userData['experiences'];
        $projects = $userData['projects'];
        $internships = $userData['internships'];
        $organizations = $userData['organizations'];
        $languages = $userData['languages'] ?? [];
        $achievements = $userData['achievements'] ?? [];

        return view('cv.templates.' . $template->slug, compact(
            'userData', 'template', 'data',
            'skills', 'tools', 'certificates', 'educations', 'experiences', 'projects', 'internships', 'organizations', 'languages', 'achievements'
        ));
    }

    public function preview(Request $request, $slug)
    {
        $userData = $request->all();
        $data = (object)($userData['cv'] ?? $userData);
        $skills = $userData['skills'] ?? [];
        $tools = $userData['tools'] ?? [];
        $certificates = $userData['certificates'] ?? [];
        $educations = $userData['educations'] ?? [];
        $experiences = $userData['experiences'] ?? [];
        $projects = $this->normalizeProjects($userData['projects'] ?? []);

        // Magang di form memakai start_year/end_year, sedangkan
        // template membaca period seperti data tersimpan.
        $internships = array_map(function ($intern) {
            if (is_array($intern) && empty($intern['period'])) {
                $intern['period'] = implode(' - ', array_filter([
                    trim($intern['start_year'] ?? ''),
                    trim($intern['end_year'] ?? ''),
                ]));
            }
            return $intern;
        }, $userData['internships'] ?? []);

        // Volunteer disimpan menyatu ke organizations, jadi pratinjau
        // menggabungkannya dengan cara yang sama.
        $organizations = $userData['organizations'] ?? [];
        foreach ($userData['volunteers'] ?? [] as $vol) {
            if ($this->isBlankItem($vol)) continue;
            $organizations[] = [
                'organization_name' => $vol['name'] ?? '',
                'role' => $vol['role'] ?? '',
                'period' => $vol['year'] ?? '',
                'description' => $vol['description'] ?? null,
            ];
        }

        $languages = array_values(array_filter($userData['languages'] ?? [], fn ($lang) => !$this->isBlankItem(is_array($lang) ? $lang : (array) $lang)));
        $achievements = array_values(array_filter($userData['achievements'] ?? [], fn ($ach) => !$this->isBlankItem(is_array($ach) ? $ach : (array) $ach)));

        return view('cv.templates.' . $slug, compact(
            'userData', 'data',
            'skills', 'tools', 'certificates', 'educations', 'experiences', 'projects', 'internships', 'organizations', 'languages', 'achievements'
        ))->render();
    }
}
