<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $template->name ?? "Fresh Graduate & Entry Level" }}</title>
    <style>
        @page {
            size: A4;
            margin: 0;
        }
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        html, body {
            margin: 0;
            padding: 0;
            height: 100%;
            min-height: 100%;
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            background-color: #ffffff;
            color: #1e293b;
            font-size: 8pt;
            line-height: 1.35;
        }
        
        .cv-wrapper {
            position: relative;
            width: 100%;
            min-height: 100%;
            min-height: 1123px;
            background-color: #ffffff;
            box-sizing: border-box;
        }
        
        /* Full-Height Sidebar Strip for HTML preview */
        .sidebar-bg-strip {
            position: absolute;
            top: 0;
            bottom: 0;
            left: 0;
            width: 32%;
            height: 100%;
            min-height: 100%;
            background-color: #1e293b;
            z-index: 1;
        }
        
        /* Table Layout - LOCKED FIXED WIDTHS FOR PERFECT CENTERING */
        table.page1-table {
            position: relative;
            z-index: 2;
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            min-height: 100%;
        }

        /* SIDEBAR (32%) */
        .sidebar-td {
            width: 32% !important;
            max-width: 32% !important;
            min-width: 32% !important;
            background-color: #1e293b;
            color: #e2e8f0;
            padding: 22pt 14pt;
            vertical-align: top;
            box-sizing: border-box;
            text-align: left;
        }
        
        /* MAIN CONTENT (68%) */
        .content-td {
            width: 68% !important;
            max-width: 68% !important;
            min-width: 68% !important;
            background-color: #ffffff;
            padding: 22pt 20pt 20pt 18pt;
            vertical-align: top;
            box-sizing: border-box;
        }

        /* SIDEBAR ELEMENTS - PERFECTLY CENTERED AVATAR */
        .photo-container {
            text-align: center !important;
            margin-bottom: 12pt;
            width: 100%;
            display: block;
        }
        .photo {
            width: 72pt;
            height: 72pt;
            border-radius: 50%;
            object-fit: cover;
            border: 2.5pt solid #34d399;
            display: inline-block;
            margin: 0 auto;
        }
        .sidebar-heading {
            font-size: 8pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #a7f3d0;
            border-bottom: 1pt solid #334155;
            padding-bottom: 2pt;
            margin-top: 9pt;
            margin-bottom: 5pt;
        }
        .contact-item {
            margin-bottom: 4.5pt;
            line-height: 1.25;
        }
        .contact-label {
            font-size: 6pt;
            text-transform: uppercase;
            color: #34d399;
            font-weight: bold;
            display: block;
        }
        .contact-val {
            font-size: 7.5pt;
            color: #ffffff;
            word-wrap: break-word;
        }
        
        /* SKILL PROGRESS BARS */
        .skill-container {
            margin-bottom: 6pt;
        }
        .skill-bar-item {
            margin-bottom: 4.5pt;
        }
        .skill-bar-header {
            font-size: 7pt;
            color: #e2e8f0;
            font-weight: 600;
            margin-bottom: 1.5pt;
            display: table;
            width: 100%;
        }
        .skill-name-cell {
            display: table-cell;
            text-align: left;
        }
        .skill-pct-cell {
            display: table-cell;
            text-align: right;
            color: #34d399;
            font-weight: bold;
            font-size: 6.5pt;
        }
        .skill-track {
            width: 100%;
            height: 3.5pt;
            background-color: rgba(255, 255, 255, 0.15);
            border-radius: 2pt;
            overflow: hidden;
        }
        .skill-fill {
            height: 3.5pt;
            background-color: #34d399;
            border-radius: 2pt;
        }
        .skill-bullet-item {
            font-size: 7pt;
            color: #e2e8f0;
            margin-bottom: 2.5pt;
            line-height: 1.2;
        }

        .cert-item {
            margin-bottom: 4.5pt;
            line-height: 1.2;
        }
        .cert-title {
            font-size: 7pt;
            font-weight: bold;
            color: #ffffff;
        }
        .cert-issuer {
            font-size: 6.5pt;
            color: #e2e8f0;
        }
        .cert-year {
            font-size: 6.5pt;
            color: #94a3b8;
        }

        /* MAIN CONTENT ELEMENTS */
        .name {
            font-size: 15pt;
            font-weight: 800;
            color: #0f172a;
            text-transform: uppercase;
            line-height: 1.15;
            margin-bottom: 2pt;
        }
        .job-title {
            font-size: 8pt;
            font-weight: bold;
            color: #059669;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin-bottom: 5pt;
        }
        .header-line {
            border: 0;
            border-top: 1.5pt solid #059669;
            margin: 0 0 7pt 0;
        }
        .summary {
            font-size: 7.5pt;
            color: #334155;
            text-align: justify;
            line-height: 1.35;
            margin-bottom: 8pt;
        }
        .right-heading {
            font-size: 8.5pt;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #0f172a;
            border-bottom: 1pt solid #cbd5e1;
            padding-bottom: 2pt;
            margin-top: 8pt;
            margin-bottom: 5pt;
        }
        .item-block {
            margin-bottom: 6pt;
        }
        .item-header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 1pt;
        }
        .item-title {
            font-size: 8pt;
            font-weight: bold;
            color: #0f172a;
            text-align: left;
            vertical-align: top;
        }
        .item-date {
            font-size: 7pt;
            font-weight: bold;
            color: #059669;
            text-align: right;
            vertical-align: top;
            white-space: nowrap;
        }
        .item-subtitle {
            font-size: 7.5pt;
            font-weight: 600;
            color: #475569;
            margin-bottom: 1.5pt;
        }
        .item-desc {
            font-size: 7pt;
            color: #334155;
            line-height: 1.3;
            text-align: justify;
        }
    </style>
</head>
<body>
    @php
        $getVal = function($obj, ...$keys) {
            foreach ($keys as $k) {
                if (is_object($obj) && isset($obj->$k) && !empty($obj->$k)) return $obj->$k;
                if (is_array($obj) && isset($obj[$k]) && !empty($obj[$k])) return $obj[$k];
            }
            return "";
        };

        $skills = (!empty($skills) && count($skills) > 0) ? $skills : ($data->skills ?? ($userData["skills"] ?? []));
        $educations = (!empty($educations) && count($educations) > 0) ? $educations : ($data->educations ?? ($userData["educations"] ?? []));
        $experiences = (!empty($experiences) && count($experiences) > 0) ? $experiences : ($data->experiences ?? ($userData["experiences"] ?? []));
        $projects = (!empty($projects) && count($projects) > 0) ? $projects : ($data->projects ?? ($userData["projects"] ?? []));
        $internships = (!empty($internships) && count($internships) > 0) ? $internships : ($data->internships ?? ($userData["internships"] ?? []));
        $organizations = (!empty($organizations) && count($organizations) > 0) ? $organizations : ($data->organizations ?? ($userData["organizations"] ?? []));
        $certificates = (!empty($certificates) && count($certificates) > 0) ? $certificates : ($data->certificates ?? ($userData["certificates"] ?? []));
        $languages = (!empty($languages) && count($languages) > 0) ? $languages : ($data->languages ?? ($userData["languages"] ?? []));
        $achievements = (!empty($achievements) && count($achievements) > 0) ? $achievements : ($data->achievements ?? ($userData["achievements"] ?? []));
        $tools = (!empty($tools) && count($tools) > 0) ? $tools : ($data->tools ?? ($userData["tools"] ?? []));
    @endphp

    <div class="cv-wrapper">
        <!-- Absolute Full-Height Sidebar Strip for HTML Live Preview -->
        <div class="sidebar-bg-strip"></div>

        <!-- 2-COLUMN CV TABLE WITH FIXED COLUMN WIDTHS -->
        <table class="page1-table" cellpadding="0" cellspacing="0">
            <colgroup>
                <col style="width: 32%;">
                <col style="width: 68%;">
            </colgroup>
            <tr>
                <!-- SIDEBAR -->
                <td class="sidebar-td">
                    @if(!empty($data->photo))
                    <div class="photo-container">
                        <img src="{{ $data->photo }}" class="photo" alt="Photo">
                    </div>
                    @endif

                    <div class="sidebar-heading" style="margin-top: 0;">Kontak</div>
                    @if(!empty($data->phone))
                    <div class="contact-item">
                        <span class="contact-label">Telepon / WA</span>
                        <span class="contact-val">{{ $data->phone }}</span>
                    </div>
                    @endif
                    @if(!empty($data->email))
                    <div class="contact-item">
                        <span class="contact-label">Email</span>
                        <span class="contact-val">{{ $data->email }}</span>
                    </div>
                    @endif
                    @if($getVal($data, "address", "location") !== "")
                    <div class="contact-item">
                        <span class="contact-label">Domisili</span>
                        <span class="contact-val">{{ $getVal($data, "address", "location") }}</span>
                    </div>
                    @endif
                    @if(!empty($data->linkedin))
                    <div class="contact-item">
                        <span class="contact-label">LinkedIn</span>
                        <span class="contact-val">{{ $data->linkedin }}</span>
                    </div>
                    @endif
                    @if(!empty($data->website))
                    <div class="contact-item">
                        <span class="contact-label">Website / Portofolio</span>
                        <span class="contact-val">{{ $data->website }}</span>
                    </div>
                    @endif

                    <!-- KEAHLIAN / SKILLS WITH LEVEL PERCENTAGE BAR -->
                    @if(!empty($skills) && count($skills) > 0)
                    <div class="sidebar-heading">Keahlian</div>
                    <div class="skill-container">
                        @foreach($skills as $s)
                            @php
                                $sName = is_array($s) ? ($s["name"] ?? "") : ($s->name ?? "");
                                $sLvl  = is_array($s) ? ($s["level"] ?? "") : ($s->level ?? "");
                            @endphp
                            @if(!empty($sName))
                                @if(!empty($sLvl) && is_numeric($sLvl) && $sLvl > 0)
                                <div class="skill-bar-item">
                                    <div class="skill-bar-header">
                                        <span class="skill-name-cell">{{ $sName }}</span>
                                        <span class="skill-pct-cell">{{ $sLvl }}%</span>
                                    </div>
                                    <div class="skill-track">
                                        <div class="skill-fill" style="width: {{ $sLvl }}%;"></div>
                                    </div>
                                </div>
                                @else
                                <div class="skill-bullet-item">• {{ $sName }}</div>
                                @endif
                            @endif
                        @endforeach
                    </div>
                    @endif

                    <!-- TOOLS & SOFTWARE -->
                    @if(!empty($tools) && count($tools) > 0)
                    <div class="sidebar-heading">Tools & Software</div>
                    <div class="skill-container">
                        @foreach($tools as $tool)
                            @php
                                $tName = is_array($tool) ? ($tool["name"] ?? "") : ($tool->name ?? "");
                            @endphp
                            @if(!empty($tName))
                            <div class="skill-bullet-item">• {{ $tName }}</div>
                            @endif
                        @endforeach
                    </div>
                    @endif

                    <!-- SERTIFIKASI -->
                    @if(!empty($certificates) && count($certificates) > 0)
                    <div class="sidebar-heading">Sertifikasi</div>
                    @foreach($certificates as $cert)
                        @php
                            $cName = is_array($cert) ? ($cert["name"] ?? "") : ($cert->name ?? "");
                            $cIssuer = is_array($cert) ? ($cert["issuer"] ?? ($cert["publisher"] ?? "")) : ($cert->issuer ?? ($cert->publisher ?? ""));
                            $cYear = is_array($cert) ? ($cert["year"] ?? "") : ($cert->year ?? "");
                        @endphp
                        @if(!empty($cName))
                        <div class="cert-item">
                            <div class="cert-title">{{ $cName }}</div>
                            @if(!empty($cIssuer))<div class="cert-issuer">{{ $cIssuer }}</div>@endif
                            @if(!empty($cYear))<div class="cert-year">{{ $cYear }}</div>@endif
                        </div>
                        @endif
                    @endforeach
                    @endif

                    <!-- BAHASA / LANGUAGES -->
                    @if(!empty($languages) && count($languages) > 0)
                    <div class="sidebar-heading">Bahasa</div>
                    <div class="skill-container">
                        @foreach($languages as $lang)
                            @php
                                $ln = is_array($lang) ? ($lang["name"] ?? ($lang["language"] ?? "")) : ($lang->name ?? ($lang->language ?? ""));
                                $lp = is_array($lang) ? ($lang["proficiency"] ?? ($lang["level"] ?? "")) : ($lang->proficiency ?? ($lang->level ?? ""));
                            @endphp
                            @if(!empty($ln))
                            <div class="skill-bullet-item">• {{ $ln }}@if(!empty($lp)) ({{ $lp }})@endif</div>
                            @endif
                        @endforeach
                    </div>
                    @endif

                    <!-- PRESTASI / ACHIEVEMENTS -->
                    @if(!empty($achievements) && count($achievements) > 0)
                    <div class="sidebar-heading">Prestasi</div>
                    @foreach($achievements as $ach)
                        @php
                            $aTitle = is_array($ach) ? ($ach["title"] ?? ($ach["name"] ?? "")) : ($ach->title ?? ($ach->name ?? ""));
                            $aYear = is_array($ach) ? ($ach["year"] ?? "") : ($ach->year ?? "");
                            $aDesc = is_array($ach) ? ($ach["description"] ?? "") : ($ach->description ?? "");
                        @endphp
                        @if(!empty($aTitle))
                        <div class="cert-item">
                            <div class="cert-title">{{ $aTitle }}</div>
                            @if(!empty($aDesc))<div class="cert-issuer">{{ $aDesc }}</div>@endif
                            @if(!empty($aYear))<div class="cert-year">{{ $aYear }}</div>@endif
                        </div>
                        @endif
                    @endforeach
                    @endif

                </td>

                <!-- MAIN CONTENT (68%) -->
                <td class="content-td">
                    
                    <!-- NAMA & POSISI -->
                    <div class="name">{{ $getVal($data, "name") ?: "NAMA LENGKAP" }}</div>
                    <div class="job-title">{{ $getVal($data, "job_title") ?: "POSISI / PEKERJAAN" }}</div>
                    <hr class="header-line">

                    <!-- PROFIL RINGKAS -->
                    @if($getVal($data, "profile", "summary") !== "")
                    <div class="summary">
                        {{ $getVal($data, "profile", "summary") }}
                    </div>
                    @endif

                    <!-- PENGALAMAN KERJA -->
                    @if(!empty($experiences) && count($experiences) > 0)
                    <div class="right-heading">Pengalaman Kerja</div>
                    @foreach($experiences as $exp)
                        @php
                            $comp = is_array($exp) ? ($exp["company"] ?? "") : ($exp->company ?? "");
                            $pos  = is_array($exp) ? ($exp["position"] ?? "") : ($exp->position ?? "");
                            $start= is_array($exp) ? ($exp["start_year"] ?? "") : ($exp->start_year ?? "");
                            $end  = is_array($exp) ? ($exp["end_year"] ?? "") : ($exp->end_year ?? "");
                            $isCur= is_array($exp) ? ($exp["is_current"] ?? false) : ($exp->is_current ?? false);
                            $dateStr = $isCur ? trim($start . " - Sekarang", " -") : trim($start . ($end ? " - " . $end : ""), " -");
                            $desc = is_array($exp) ? ($exp["description"] ?? "") : ($exp->description ?? "");
                            $loc = is_array($exp) ? ($exp["location"] ?? "") : ($exp->location ?? "");
                        @endphp
                        @if(!empty($comp) || !empty($pos))
                        <div class="item-block">
                            <table class="item-header-table">
                                <tr>
                                    <td class="item-title">{{ $pos }}</td>
                                    <td class="item-date">{{ $dateStr }}</td>
                                </tr>
                            </table>
                            <div class="item-subtitle">{{ $comp }}@if(!empty($loc)), {{ $loc }}@endif</div>
                            @if(!empty($desc))
                            <div class="item-desc">{!! nl2br(e($desc)) !!}</div>
                            @endif
                        </div>
                        @endif
                    @endforeach
                    @endif

                    <!-- RIWAYAT PENDIDIKAN -->
                    @if(!empty($educations) && count($educations) > 0)
                    <div class="right-heading">Riwayat Pendidikan</div>
                    @foreach($educations as $edu)
                        @php
                            $inst = is_array($edu) ? ($edu["institution"] ?? "") : ($edu->institution ?? "");
                            $deg  = is_array($edu) ? ($edu["degree"] ?? "") : ($edu->degree ?? "");
                            $maj  = is_array($edu) ? ($edu["major"] ?? ($edu["field"] ?? "")) : ($edu->major ?? ($edu["field"] ?? ""));
                            $start= is_array($edu) ? ($edu["start_year"] ?? "") : ($edu->start_year ?? "");
                            $end  = is_array($edu) ? ($edu["end_year"] ?? "") : ($edu->end_year ?? "");
                            $isCur= is_array($edu) ? ($edu["is_current"] ?? false) : ($edu->is_current ?? false);
                            $loc  = is_array($edu) ? ($edu["location"] ?? "") : ($edu->location ?? "");
                            $dateStr = $isCur ? trim($start . " - Sekarang", " -") : trim($start . ($end ? " - " . $end : ""), " -");
                            $sub  = trim($deg . ($deg && $maj ? " - " : "") . $maj);
                            $sub = trim($sub . (!empty($loc) ? ($sub ? ", " : "") . $loc : ""));
                            $desc = is_array($edu) ? ($edu["description"] ?? "") : ($edu->description ?? "");
                        @endphp
                        @if(!empty($inst))
                        <div class="item-block">
                            <table class="item-header-table">
                                <tr>
                                    <td class="item-title">{{ $inst }}</td>
                                    <td class="item-date">{{ $dateStr }}</td>
                                </tr>
                            </table>
                            @if(!empty($sub))<div class="item-subtitle">{{ $sub }}</div>@endif
                            @if(!empty($desc))<div class="item-desc">{!! nl2br(e($desc)) !!}</div>@endif
                        </div>
                        @endif
                    @endforeach
                    @endif

                    <!-- PROYEK & PORTOFOLIO -->
                    @if(!empty($projects) && count($projects) > 0)
                    <div class="right-heading">Proyek & Portofolio</div>
                    @foreach($projects as $proj)
                        @php
                            $pName = is_array($proj) ? ($proj["name"] ?? "") : ($proj->name ?? "");
                            $pRole = is_array($proj) ? ($proj["role"] ?? "") : ($proj->role ?? "");
                            $pYear = is_array($proj) ? ($proj["year"] ?? "") : ($proj->year ?? "");
                            $pTech = is_array($proj) ? ($proj["technologies"] ?? "") : ($proj->technologies ?? "");
                            $pLink = is_array($proj) ? ($proj["link"] ?? "") : ($proj->link ?? "");
                            $pDesc = is_array($proj) ? ($proj["description"] ?? "") : ($proj->description ?? "");
                        @endphp
                        @if(!empty($pName))
                        <div class="item-block">
                            <div class="item-title">{{ $pName }} @if($pYear)<span style="font-weight: normal; font-size: 6.5pt; color: #059669;">({{ $pYear }})</span>@endif @if($pLink)<span style="font-weight: normal; font-size: 6.5pt; color: #059669;">({{ $pLink }})</span>@endif</div>
                            @php $pSub = implode(" | ", array_filter([$pRole, $pTech])); @endphp
                            @if(!empty($pSub))<div class="item-subtitle" style="font-size: 7pt;">{{ $pSub }}</div>@endif
                            @if(!empty($pDesc))<div class="item-desc">{!! nl2br(e($pDesc)) !!}</div>@endif
                        </div>
                        @endif
                    @endforeach
                    @endif

                    <!-- PENGALAMAN MAGANG -->
                    @if(!empty($internships) && count($internships) > 0)
                    <div class="right-heading">Pengalaman Magang</div>
                    @foreach($internships as $intern)
                        @php
                            $comp = is_array($intern) ? ($intern["company"] ?? "") : ($intern->company ?? "");
                            $pos  = is_array($intern) ? ($intern["position"] ?? "") : ($intern->position ?? "");
                            $start= is_array($intern) ? ($intern["start_year"] ?? "") : ($intern->start_year ?? "");
                            $end  = is_array($intern) ? ($intern["end_year"] ?? ($intern["period"] ?? "")) : ($intern->end_year ?? ($intern->period ?? ""));
                            $dateStr = trim($start . ($end ? " - " . $end : ""), " -");
                            $desc = is_array($intern) ? ($intern["description"] ?? "") : ($intern->description ?? "");
                        @endphp
                        @if(!empty($comp) || !empty($pos))
                        <div class="item-block">
                            <table class="item-header-table">
                                <tr>
                                    <td class="item-title">{{ $pos }}</td>
                                    <td class="item-date">{{ $dateStr }}</td>
                                </tr>
                            </table>
                            <div class="item-subtitle">{{ $comp }}</div>
                            @if(!empty($desc))
                            <div class="item-desc">{!! nl2br(e($desc)) !!}</div>
                            @endif
                        </div>
                        @endif
                    @endforeach
                    @endif

                    <!-- ORGANISASI & KEPANITIAAN -->
                    @if(!empty($organizations) && count($organizations) > 0)
                    <div class="right-heading">Organisasi & Kepanitiaan</div>
                    @foreach($organizations as $org)
                        @php
                            $orgName = is_array($org) ? ($org["organization_name"] ?? ($org["name"] ?? "")) : ($org->organization_name ?? ($org->name ?? ""));
                            $role    = is_array($org) ? ($org["role"] ?? ($org["position"] ?? "")) : ($org->role ?? ($org->position ?? ""));
                            $period  = is_array($org) ? ($org["period"] ?? "") : ($org->period ?? "");
                            $desc    = is_array($org) ? ($org["description"] ?? "") : ($org->description ?? "");
                        @endphp
                        @if(!empty($orgName))
                        <div class="item-block">
                            <table class="item-header-table">
                                <tr>
                                    <td class="item-title">{{ $orgName }}</td>
                                    <td class="item-date">{{ $period }}</td>
                                </tr>
                            </table>
                            @if(!empty($role))<div class="item-subtitle">{{ $role }}</div>@endif
                            @if(!empty($desc))<div class="item-desc">{!! nl2br(e($desc)) !!}</div>@endif
                        </div>
                        @endif
                    @endforeach
                    @endif

                </td>
            </tr>
        </table>
    </div>
</body>
</html>