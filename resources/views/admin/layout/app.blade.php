<!DOCTYPE html>
<html>
   <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <meta http-equiv="X-UA-Compatible" content="IE=edge">
      <meta name="csrf-token" content="{{ csrf_token() }}">
      <title>{{ config('app.name') }} - Dashboard</title>
      <link href="{{ asset('/admin/css/bootstrap.min.css') }}" rel="stylesheet">
      <link href="{{ asset('/admin/font-awesome/css/font-awesome.css') }}" rel="stylesheet">
      <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
      <!-- Toastr style -->
      <link href="{{ asset('/admin/css/plugins/toastr/toastr.min.css') }}" rel="stylesheet">
      <!-- Gritter -->
      <link href="{{ asset('/admin/js/plugins/gritter/jquery.gritter.css') }}" rel="stylesheet">
      <link href="{{ asset('/admin/css/animate.css') }}" rel="stylesheet">
      <link href="{{ asset('/admin/css/style.css') }}" rel="stylesheet">
      <link href="{{ asset('/admin/css/plugins/sweetalert/sweetalert.css') }}" rel="stylesheet">
      <style>
         @media (max-width: 768px) {
            .table-responsive,
            .ibox-content,
            .wrapper-content {
               overflow-x: hidden;
            }
         }
         .student-living-cell {
            display: block !important;
            min-width: 180px;
            white-space: normal !important;
            line-height: 1.45;
         }
         .student-living-cell strong {
            display: block;
         }
         .student-living-cell div {
            display: block !important;
            font-size: 12px;
            margin-top: 2px;
            color: #1a1a1a;
            white-space: normal !important;
         }
         table th.col-student,
         table td.col-student {
            min-width: 0 !important;
            white-space: normal !important;
            vertical-align: top;
         }
         .table-action-stack,
         .lms-cell-stack,
         .lms-row-actions,
         .table-action-stack-col {
            display: flex;
            flex-direction: row;
            flex-wrap: wrap;
            align-items: center;
            gap: 4px;
         }
         .table-action-stack .btn,
         .table-action-stack-col .btn,
         .lms-cell-stack .btn,
         .lms-row-actions .btn {
            margin: 0;
            white-space: nowrap;
         }
         .table-action-stack form,
         .table-action-stack-col form {
            display: inline-block;
            margin: 0;
         }
         table.dataTable.dtr-inline.collapsed > tbody > tr > td.dtr-control,
         table.dataTable.dtr-inline.collapsed > thead > tr > th.dtr-control,
         table.dataTable.dtr-column > tbody > tr > td.control,
         table.dataTable.dtr-column > thead > tr > th.control {
            display: none !important;
         }
         /* Prevent invisible overlays from blocking admin clicks */
         body:not(.modal-open) .modal-backdrop,
         body:not(.modal-open) .sweet-overlay {
            display: none !important;
            pointer-events: none !important;
         }
         #side-menu > li.lms-nav-dashboards:not(.dashboards-open) > ul,
         #side-menu > li.lms-nav-dashboards:not(.dashboards-open) > ul.collapse,
         #side-menu > li.lms-nav-dashboards:not(.dashboards-open) > ul.collapse.in,
         #side-menu > li.lms-nav-dashboards:not(.dashboards-open) > ul.nav-second-level.collapse[style] {
            display: none !important;
            height: 0 !important;
            max-height: 0 !important;
            overflow: hidden !important;
            visibility: hidden !important;
            padding: 0 !important;
            margin: 0 !important;
         }
         #side-menu > li.nav-section-label {
            pointer-events: none;
            margin: 8px 0 2px;
            padding: 4px 14px 2px;
            list-style: none;
         }
         #side-menu > li.nav-section-label span {
            display: block;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: rgba(255,255,255,.55);
            border-bottom: 1px solid rgba(255,255,255,.12);
            padding-bottom: 4px;
         }
         #side-menu > li.lms-nav-dashboards.dashboards-open > ul,
         #side-menu > li.lms-nav-dashboards.dashboards-open > ul.collapse,
         #side-menu > li.lms-nav-dashboards.dashboards-open > ul.collapse.in,
         #side-menu > li.lms-nav-dashboards.dashboards-open > ul.nav-second-level.collapse[style] {
            display: block !important;
            height: auto !important;
            max-height: none !important;
            overflow: visible !important;
            visibility: visible !important;
         }
      </style>
      @stack('style')
      <link href="{{ asset('/admin/css/lms-shell.css') }}?v={{ @filemtime(public_path('admin/css/lms-shell.css')) ?: time() }}" rel="stylesheet">
      <style>
         #wrapper > nav.navbar-default.navbar-static-side {
            background-color: #000435 !important;
            z-index: 3000 !important;
            position: fixed !important;
         }
         @media (min-width: 769px) {
            #page-wrapper {
               margin-left: 220px !important;
               padding-left: 15px !important;
            }
         }
      </style>
   </head>
   <body class="no-skin-config" data-viewer-tz="{{ function_exists('viewer_timezone') ? viewer_timezone() : config('app.timezone') }}">
      <div id="wrapper">
         <nav class="navbar-default navbar-static-side" role="navigation" style="position: fixed;">
            <div class="sidebar-collapse">
               <ul class="nav metismenu" id="side-menu">
                  {{--<li class="nav-header">
                     <div class="dropdown profile-element">
                        <span>
                           <a href="{{route('welcome')}}"><img alt="image" class="img-circle" src="{{ asset('admin/images/logo.png') }}" /></a>
                        </span>
                        
                        <a data-toggle="dropdown" class="dropdown-toggle" href="#" class="text-left">
                        <span class="clear"> <span class="block m-t-xs"> <strong class="font-bold">{{ auth('admin')->user()->username }}</strong>
                        </span> <span class="text-muted text-xs block">Admin <b class="caret"></b></span> </span> </a>
                        <ul class="dropdown-menu animated fadeInRight m-t-xs">
                           <li><a href="{{ route('admin.profile') }}">Profile</a></li>
                           
                           <li class="divider"></li>
                           <li><a href="{{ route('admin.logout') }}">Log out</a></li>
                        </ul>
                     </div>
                     <div class="logo-element">
                        BM+
                     </div>
                  </li>--}}
                  <li class="sidebar-brand-logo">
                    <a href="{{ route('welcome') }}" class="sidebar-brand-link">
                        <img src="{{ asset('frontend/images/pngs/header-logo-white.png') }}" alt="Berkeley School of Business, Arts &amp; Sciences" class="sidebar-brand-img">
                    </a>
                  </li>
                  @if(panel_profile_user())
                  <li style="padding: 8px 12px 12px;">
                     <a href="{{ route('admin.profile') }}" style="display:flex;flex-direction:column;align-items:center;gap:6px;padding:0;color:#fff;text-align:center;">
                        <img src="{{ user_avatar_url() }}" alt="{{ panel_profile_name() }}"
                           style="width:96px;height:96px;border-radius:999px;object-fit:cover;border:2px solid rgba(255,255,255,0.25);" />
                        <span style="line-height:1.3;">
                           <span style="display:block;font-weight:600;font-size:14px;">{{ panel_profile_name() }}</span>
                           <span style="display:block;font-size:12px;opacity:0.85;">Profile</span>
                        </span>
                     </a>
                  </li>
                  @endif
                  @if(admin_menu_allowed('dashboard'))
                  @php
                     $dashRole = normalize_panel_role(panel_role_name());
                     $seesAllDashboards = panel_sees_all_dashboards() || is_musa_shaikh_user();
                  @endphp
                  @if($seesAllDashboards)
                  <li class="lms-nav-dashboards">
                     <a href="javascript:void(0)"><i class="fa fa-th-large"></i> <span class="nav-label">Dashboard</span> <span class="fa arrow"></span></a>
                     <ul class="nav nav-second-level collapse" style="display:none;">
                        <li class="{{ request()->routeIs('admin.dashboard.content-writers') || request()->is('admin/home') ? 'active' : '' }}">
                           <a href="{{ route('admin.dashboard.content-writers') }}">Staff Dashboard</a>
                        </li>
                        <li class="{{ request()->routeIs('admin.dashboard.instructors') ? 'active' : '' }}">
                           <a href="{{ route('admin.dashboard.instructors') }}">Instructors Dashboard</a>
                        </li>
                        <li class="{{ request()->routeIs('admin.dashboard.students') ? 'active' : '' }}">
                           <a href="{{ route('admin.dashboard.students') }}">Students Dashboard</a>
                        </li>
                        <li class="{{ request()->routeIs('admin.dashboard.accountant') ? 'active' : '' }}">
                           <a href="{{ route('admin.dashboard.accountant') }}">Accountant Dashboard</a>
                        </li>
                     </ul>
                  </li>
                  @elseif($dashRole === 'content_writer')
                  <li class="{{ request()->routeIs('admin.dashboard.content-writers') || request()->is('admin/home') ? 'active' : '' }}">
                     <a href="{{ route('admin.dashboard.content-writers') }}"><i class="fa fa-th-large"></i> <span class="nav-label">Dashboard</span></a>
                  </li>
                  @elseif($dashRole === 'accountant')
                  <li class="{{ request()->routeIs('admin.dashboard.accountant') || request()->is('admin/home') ? 'active' : '' }}">
                     <a href="{{ route('admin.dashboard.accountant') }}"><i class="fa fa-th-large"></i> <span class="nav-label">Dashboard</span></a>
                  </li>
                  @else
                  <li class="{{ request()->is('admin/home') ? 'active' : '' }}">
                     <a href="{{ route('admin.home') }}"><i class="fa fa-th-large"></i> <span class="nav-label">Dashboard</span></a>
                  </li>
                  @endif
                  @endif
                  <li class="nav-section-label"><span>School</span></li>
                  @if(admin_menu_allowed('school'))
                  <li class="{{ request()->is('school/*') ? 'active' : '' }}">
                     <a href="{{ route('school.index') }}"><i class="fa fa-cogs"></i> <span class="nav-label">Schools</span></a>
                  </li>
                  @endif
                  @if(admin_menu_allowed('categories'))
                  <li class="{{ request()->is('admin/category*') ? 'active' : '' }}">
                     <a href="{{ route('category.index') }}"><i class="fa fa-cogs"></i> <span class="nav-label">Categories</span></a>
                  </li>
                  @endif
                  @if(admin_menu_allowed('courses'))
                  @php
                     $coursesMenuActive = (request()->is('admin/course') || request()->is('admin/course/*'))
                        && ! request()->is('admin/courses-*');
                  @endphp
                  <li class="{{ $coursesMenuActive ? 'active' : '' }}">
                     <a href="javascript:void(0)"><i class="fa fa-files-o"></i> <span class="nav-label">Courses</span> <span class="fa arrow"></span></a>
                     <ul class="nav nav-second-level">
                        <li><a href="{{ route('admin.courses') }}">All Courses List</a></li>
                        <li><a href="{{ route('admin.course.disabled') }}">Disabled Courses</a></li>
                        <li><a href="{{ route('course.create') }}">Add Course</a></li>
                     </ul>
                  </li>
                  @endif
                  @if(admin_menu_allowed('pages'))
                  @php
                     $schoolPagesActive = (request()->is('admin/pages*') || request()->is('admin/faq*') || request()->is('admin/media*'))
                        && ! in_array((string) request('section'), ['journal', 'events', 'consulting'], true);
                  @endphp
                  <li class="{{ $schoolPagesActive ? 'active' : '' }}">
                     <a href="javascript:void(0)"><i class="fa fa-sitemap"></i> <span class="nav-label">Pages</span> <span class="fa arrow"></span></a>
                     <ul class="nav nav-second-level">
                        <li><a href="{{ route('pages.index') }}">School Pages</a></li>
                        <li><a href="{{ route('menu.index', ['section' => 'school']) }}">School Menu</a></li>
                        <li class="{{ request()->is('admin/media*') ? 'active' : '' }}"><a href="{{ route('admin.media.index') }}">Media</a></li>
                        <li><a href="{{ route('admin.pages.disabled') }}">Disabled Pages</a></li>
                        <li class="{{ request()->is('admin/pages/fees*') || request()->is('admin/pages/*/fees*') ? 'active' : '' }}">
                           <a href="{{ route('admin.pages.fees.index') }}">Fee Update in Page</a>
                        </li>
                        @if(admin_menu_allowed('faq'))
                        <li><a href="{{ route('faq.index') }}">FAQs</a></li>
                        @endif
                     </ul>
                  </li>
                  @endif
                  @if(admin_menu_allowed('seo'))
                  <li class="{{ request()->is('admin/courses-pages-seo*') ? 'active' : '' }}">
                     <a href="{{ route('courses-pages-seo.index') }}"><i class="fa fa-laptop"></i> <span class="nav-label">SEO</span></a>
                  </li>
                  @endif
                  @if(admin_menu_allowed('training-calendar'))
                  <li class="{{ request()->is('admin/training-calendar*') || request()->is('admin/course-agendas*') ? 'active' : '' }}">
                     <a href="{{ route('admin.course-agendas.index') }}"><i class="fa fa-th-large"></i> <span class="nav-label">Training Calendar</span></a>
                  </li>
                  @endif
                  @if(admin_menu_allowed('stories'))
                  <li class="{{ request()->is('admin/testimonial*') ? 'active' : '' }}">
                     <a href="{{ route('testimonial.index') }}"><i class="fa fa-star"></i> <span class="nav-label">Testimonials</span></a>
                  </li>
                  @endif
                  @if(admin_menu_allowed('clients'))
                  <li class="{{ request()->is('admin/clients*') ? 'active' : '' }}">
                     <a href="{{ route('admin.clients.index') }}"><i class="fa fa-cog"></i> <span class="nav-label">Clients</span></a>
                  </li>
                  @endif
                  @if(admin_menu_allowed('study-materials'))
                  @php $lmsMenu = app(\App\Services\StudyMaterialService::class); @endphp
                  <li class="{{ request()->is('admin/study-materials*') ? 'active' : '' }}">
                     <a href="javascript:void(0)"><i class="fa fa-folder-open"></i> <span class="nav-label">Study Materials</span> <span class="fa arrow"></span></a>
                     <ul class="nav nav-second-level">
                        <li class="{{ request()->routeIs('admin.study-materials.folders.*') ? 'active' : '' }}">
                           <a href="{{ route('admin.study-materials.folders.index') }}">Folders</a>
                        </li>
                        @if(Auth::guard('admin')->check() || $lmsMenu->canGrantStudentAccess())
                        <li class="{{ request()->routeIs('admin.study-materials.access.students', 'admin.study-materials.access.assign-student') ? 'active' : '' }}">
                           <a href="{{ route('admin.study-materials.access.students') }}">Student Access</a>
                        </li>
                        @endif
                        @if(Auth::guard('admin')->check())
                        <li class="{{ request()->routeIs('admin.study-materials.access.instructors', 'admin.study-materials.access.assign-instructor') ? 'active' : '' }}">
                           <a href="{{ route('admin.study-materials.access.instructors') }}">Instructor Access</a>
                        </li>
                        @endif
                     </ul>
                  </li>
                  @endif
                  @php
                      $canQbankMenu = admin_menu_allowed('assessments') && (
                          !auth()->check()
                          || !auth()->user()->roles()->where('name', 'instructor')->exists()
                          || (method_exists(auth()->user(), 'hasLmsPermission') && auth()->user()->hasLmsPermission('manage_question_bank'))
                          || panel_sees_all_dashboards()
                      );
                      $canCreateTestsMenu = admin_menu_allowed('assessments') && (
                          !auth()->check()
                          || !auth()->user()->roles()->where('name', 'instructor')->exists()
                          || (method_exists(auth()->user(), 'hasLmsPermission') && auth()->user()->hasLmsPermission('create_student_assessments'))
                          || panel_sees_all_dashboards()
                      );
                      $canAssignTestsMenu = admin_menu_allowed('assessments') && (
                          !auth()->check()
                          || !auth()->user()->roles()->where('name', 'instructor')->exists()
                          || (method_exists(auth()->user(), 'hasLmsPermission') && auth()->user()->hasLmsPermission('assign_student_assessments'))
                          || panel_sees_all_dashboards()
                      );
                      $canTestsMenu = $canCreateTestsMenu || $canAssignTestsMenu;
                      $isStaffPanelRole = auth()->check() && in_array(normalize_panel_role(auth()->user()->roles()->value('name')), ['content_writer', 'accountant'], true);
                      $showAssessmentsMenu = $canQbankMenu || $canTestsMenu || admin_menu_allowed('assessments') || $isStaffPanelRole;
                  @endphp
                  @if($showAssessmentsMenu)
                  <li class="{{ request()->is('admin/assessments*') || request()->routeIs('user.assessments.*') ? 'active' : '' }}">
                     <a href="javascript:void(0)"><i class="fa fa-pencil-square-o"></i> <span class="nav-label">Assessments</span> <span class="fa arrow"></span></a>
                     <ul class="nav nav-second-level collapse {{ request()->is('admin/assessments*') || request()->routeIs('user.assessments.*') ? 'in' : '' }}" @if(request()->is('admin/assessments*') || request()->routeIs('user.assessments.*')) style="height:auto;" @endif>
                        @if($canQbankMenu)
                        <li class="{{ request()->routeIs('admin.assessments.questions.*') ? 'active' : '' }}">
                           <a href="{{ route('admin.assessments.questions.index') }}">Question Bank</a>
                        </li>
                        @endif
                        @if($canCreateTestsMenu)
                        <li class="{{ request()->routeIs('admin.assessments.tests.*') && ! request()->routeIs('admin.assessments.tests.assigned-users') ? 'active' : '' }}">
                           <a href="{{ route('admin.assessments.tests.index') }}">All Tests</a>
                        </li>
                        @endif
                        @if($canAssignTestsMenu || $canTestsMenu)
                        <li class="{{ request()->routeIs('admin.assessments.tests.assigned-users') || request()->routeIs('admin.assessments.reports.*') ? 'active' : '' }}">
                           <a href="{{ route('admin.assessments.tests.assigned-users') }}">Assigned Tests</a>
                        </li>
                        @endif
                        @if($isStaffPanelRole)
                        <li class="{{ request()->routeIs('user.assessments.*') ? 'active' : '' }}">
                           <a href="{{ route('user.assessments.index') }}">My Tests</a>
                        </li>
                        @endif
                     </ul>
                  </li>
                  @endif
                  @if(admin_menu_allowed('class-schedules') || admin_menu_allowed('study-materials'))
                  <li class="{{ request()->is('admin/rate-review*') ? 'active' : '' }}">
                     <a href="{{ route('admin.rate-review.index') }}"><i class="fa fa-star"></i> <span class="nav-label">Rate and Review</span></a>
                  </li>
                  @endif
                  @if(admin_menu_allowed('assessments') || admin_menu_allowed('class-schedules') || admin_menu_allowed('study-materials'))
                  <li class="{{ request()->is('admin/certificates*') ? 'active' : '' }}">
                     <a href="javascript:void(0)"><i class="fa fa-certificate"></i> <span class="nav-label">Certificates</span> <span class="fa arrow"></span></a>
                     <ul class="nav nav-second-level">
                        <li class="{{ request()->is('admin/certificates/completions/create') ? 'active' : '' }}">
                           <a href="{{ route('admin.certificates.completions.create') }}">Issue Certificate</a>
                        </li>
                        <li class="{{ request()->is('admin/certificates') && !request()->is('admin/certificates/*') ? 'active' : '' }}">
                           <a href="{{ route('admin.certificates.index') }}">Certificates</a>
                        </li>
                        <li class="{{ request()->is('admin/certificates/templates*') ? 'active' : '' }}">
                           <a href="{{ route('admin.certificates.templates.index') }}">Templates</a>
                        </li>
                        <li class="{{ request()->is('admin/certificates/verify-logs*') ? 'active' : '' }}">
                           <a href="{{ route('admin.certificates.verify-logs') }}">Verify log</a>
                        </li>
                     </ul>
                  </li>
                  @endif
                  @if(admin_menu_allowed('class-schedules'))
                  <li class="{{ request()->is('admin/class-schedules*') || request()->is('admin/class-batches*') || request()->is('admin/meeting-accounts*') || request()->is('admin/zoho-settings*') ? 'active' : '' }}">
                     <a href="javascript:void(0)"><i class="fa fa-calendar"></i> <span class="nav-label">Class Schedule</span> <span class="fa arrow"></span></a>
                     <ul class="nav nav-second-level">
                        <li class="{{ request()->is('admin/class-batches*') ? 'active' : '' }}">
                           <a href="{{ route('admin.class-batches.index') }}">Batches</a>
                        </li>
                        <li class="{{ request()->is('admin/class-schedules*') ? 'active' : '' }}">
                           <a href="{{ route('admin.class-schedules.index') }}">Schedules</a>
                        </li>
                        @if(Auth::guard('admin')->check())
                        <li class="{{ request()->is('admin/meeting-accounts*') || request()->is('admin/zoho-settings*') ? 'active' : '' }}">
                           <a href="{{ route('admin.meeting-accounts.index') }}">Meeting Accounts</a>
                        </li>
                        @endif
                     </ul>
                  </li>
                  @endif
                  @if(admin_menu_allowed('analytics'))
                  <li class="{{ request()->is('admin/analytics*') ? 'active' : '' }}">
                     <a href="{{ route('admin.analytics') }}"><i class="fa fa-star"></i> <span class="nav-label">Analytics</span></a>
                  </li>
                  @endif
                  @if(admin_menu_allowed('users'))
                  <li class="{{ request()->is('admin/user*') && ! str_starts_with((string) request('type'), 'journal_') && ! str_starts_with((string) request('type'), 'event_') && request('type') !== 'consulting_client' && request('section') !== 'journal' && request('section') !== 'events' && request('section') !== 'consulting' ? 'active show' : '' }}">
                     <a href="javascript:void(0)"><i class="fa fa-address-card"></i> <span class="nav-label">School Users</span> <span class="fa arrow"></span></a>
                     <ul class="nav nav-second-level">
                        <li><a href="{{ route('users', ['type' => 'student']) }}">Student List</a></li>
                        <li><a href="{{ route('users', ['type' => 'instructor']) }}">Instructors</a></li>
                        <li><a href="{{ route('users', ['type' => 'accountant']) }}">Accountants</a></li>
                        <li><a href="{{ route('users', ['type' => 'content-writer']) }}">Content Writers</a></li>
                        <li><a href="{{ route('users.create', ['section' => 'school']) }}">Add School User</a></li>
                     </ul>
                  </li>
                  @endif
                  @if(admin_menu_allowed('journal'))
                  <li class="nav-section-label"><span>Journal</span></li>
                  <li class="{{ request()->is('admin/journal*') || request('section') === 'journal' ? 'active show' : '' }}">
                     <a href="javascript:void(0)"><i class="fa fa-book"></i> <span class="nav-label">Academic Journal</span> <span class="fa arrow"></span></a>
                     <ul class="nav nav-second-level">
                        <li><a href="{{ route('admin.journal.overview') }}">Overview</a></li>
                        @if(admin_menu_allowed('pages'))
                        <li><a href="{{ route('pages.index', ['section' => 'journal']) }}">Journal Pages</a></li>
                        <li><a href="{{ route('menu.index', ['group' => 'journal']) }}">Journal Menu</a></li>
                        <li><a href="{{ route('admin.pages.disabled', ['section' => 'journal']) }}">Disabled Pages</a></li>
                        @endif
                        <li><a href="{{ route('admin.journal.disciplines.index') }}">Main Category</a></li>
                        <li><a href="{{ route('admin.journal.subjects.index') }}">Subjects</a></li>
                        <li><a href="{{ route('admin.journal.sub-subjects.index') }}">Sub-Subjects</a></li>
                        <li><a href="{{ route('admin.journal.manuscript-types.index') }}">Manuscript Types</a></li>
                        <li><a href="{{ route('admin.journal.methodology-groups.index') }}">Research Methodology Groups</a></li>
                        <li><a href="{{ route('admin.journal.methodologies.index') }}">Research Methodologies</a></li>
                        <li><a href="{{ route('admin.journal.subscriptions.index') }}">Subscriptions</a></li>
                        <li><a href="{{ route('admin.journal.publishing-packages.index') }}">Publishing Packages</a></li>
                        <li><a href="{{ route('admin.journal.policies.index') }}">Policies</a></li>
                        <li><a href="{{ route('admin.journal.news.index') }}">News &amp; events</a></li>
                        <li><a href="{{ route('admin.journal.issues.index') }}">Issues</a></li>
                        <li><a href="{{ route('admin.journal.board.index') }}">Editorial Board</a></li>
                        <li><a href="{{ route('admin.journal.manuscripts.index') }}">Manuscripts</a></li>
                        <li class="{{ request()->routeIs('admin.journal.history') ? 'active' : '' }}"><a href="{{ route('admin.journal.history') }}">History</a></li>
                        <li><a href="{{ url('/journal') }}" target="_blank">Public site</a></li>
                     </ul>
                  </li>
                  @endif
                  @if(admin_menu_allowed('users'))
                  <li class="{{ request()->is('admin/user*') && (str_starts_with((string) request('type'), 'journal_') || request('section') === 'journal') && ! str_starts_with((string) request('type'), 'event_') ? 'active show' : '' }}">
                     <a href="javascript:void(0)"><i class="fa fa-users"></i> <span class="nav-label">Journal Users</span> <span class="fa arrow"></span></a>
                     <ul class="nav nav-second-level">
                        <li><a href="{{ route('users', ['type' => 'journal_author']) }}">Authors</a></li>
                        <li><a href="{{ route('users', ['type' => 'journal_reviewer']) }}">Reviewers</a></li>
                        <li><a href="{{ route('users', ['type' => 'journal_editor']) }}">Editors</a></li>
                        <li><a href="{{ route('users', ['type' => 'journal_editorial']) }}">Editorial Team</a></li>
                        <li><a href="{{ route('users', ['type' => 'journal_management']) }}">Management</a></li>
                        <li><a href="{{ route('users', ['type' => 'journal_administration']) }}">Administration</a></li>
                        <li><a href="{{ route('users', ['type' => 'journal_finance']) }}">Finance</a></li>
                        <li><a href="{{ route('users', ['type' => 'journal_it']) }}">IT</a></li>
                        <li><a href="{{ route('users', ['type' => 'journal_quality']) }}">Quality</a></li>
                        <li><a href="{{ route('users.create', ['section' => 'journal']) }}">Add Journal User</a></li>
                     </ul>
                  </li>
                  @endif
                  @if(admin_menu_allowed('events'))
                  <li class="nav-section-label"><span>Events</span></li>
                  <li class="{{ request()->is('admin/events-hub*') || request()->is('admin/events') || request()->is('admin/events/*') || request('section') === 'events' ? 'active show' : '' }}">
                     <a href="javascript:void(0)"><i class="fa fa-calendar"></i> <span class="nav-label">Events Hub</span> <span class="fa arrow"></span></a>
                     <ul class="nav nav-second-level">
                        <li class="{{ request()->routeIs('admin.events.hub') ? 'active' : '' }}"><a href="{{ route('admin.events.hub') }}">Overview</a></li>
                        @if(admin_menu_allowed('pages'))
                        <li><a href="{{ route('pages.index', ['section' => 'events']) }}">Event Pages</a></li>
                        <li><a href="{{ route('menu.index', ['group' => 'events']) }}">Events Menu</a></li>
                        <li><a href="{{ route('admin.pages.disabled', ['section' => 'events']) }}">Disabled Pages</a></li>
                        @endif
                        <li class="{{ request()->routeIs('admin.events.index') ? 'active' : '' }}"><a href="{{ route('admin.events.index') }}">All events</a></li>
                        <li class="{{ request()->routeIs('admin.events.create') ? 'active' : '' }}"><a href="{{ route('admin.events.create') }}">Create event</a></li>
                        <li class="{{ request()->routeIs('admin.events.types.*') ? 'active' : '' }}"><a href="{{ route('admin.events.types.index') }}">Event types</a></li>
                        <li class="{{ request()->routeIs('admin.events.topics.*') ? 'active' : '' }}"><a href="{{ route('admin.events.topics.index') }}">Topics / subjects</a></li>
                        <li class="{{ request()->routeIs('admin.events.registrations') ? 'active' : '' }}"><a href="{{ route('admin.events.registrations') }}">Registrations</a></li>
                        <li class="{{ request()->routeIs('admin.events.membership-types.*') ? 'active' : '' }}"><a href="{{ route('admin.events.membership-types.index') }}">Membership types</a></li>
                        <li class="{{ request()->routeIs('admin.events.ticket-types.*') ? 'active' : '' }}"><a href="{{ route('admin.events.ticket-types.index') }}">Ticket Types</a></li>
                        <li class="{{ request()->routeIs('admin.events.profiles.*') ? 'active' : '' }}"><a href="{{ route('admin.events.profiles.index') }}">Public profiles</a></li>
                        <li class="{{ request()->routeIs('admin.events.speaker-library.*') ? 'active' : '' }}"><a href="{{ route('admin.events.speaker-library.index') }}">Speakers</a></li>
                        <li class="{{ request()->routeIs('admin.events.companies.*') ? 'active' : '' }}"><a href="{{ route('admin.events.companies.index') }}">Companies</a></li>
                        <li class="{{ request()->routeIs('admin.events.packages.*') ? 'active' : '' }}"><a href="{{ route('admin.events.packages.index') }}">Package templates</a></li>
                        <li class="{{ request()->routeIs('admin.events.reviews.*') ? 'active' : '' }}"><a href="{{ route('admin.events.reviews.index', ['published' => 0]) }}">Reviews</a></li>
                        <li class="{{ request()->routeIs('admin.events.testimonials.*') ? 'active' : '' }}"><a href="{{ route('admin.events.testimonials.index') }}">Testimonials</a></li>
                        <li class="{{ request()->routeIs('admin.events.certificates.create') ? 'active' : '' }}"><a href="{{ route('admin.events.certificates.create') }}">Issue Certificate</a></li>
                        <li class="{{ request()->routeIs('admin.events.certificates.index') ? 'active' : '' }}"><a href="{{ route('admin.events.certificates.index') }}">Certificates</a></li>
                        <li class="{{ request()->routeIs('admin.events.certificates.templates') || request()->routeIs('admin.events.certificates.create-template') || request()->routeIs('admin.events.certificates.edit-template') || request()->routeIs('admin.events.certificates.update-template') || request()->routeIs('admin.events.certificates.store-template') ? 'active' : '' }}"><a href="{{ route('admin.events.certificates.templates') }}">Templates</a></li>
                        <li class="{{ request()->routeIs('admin.events.certificates.verify-logs') ? 'active' : '' }}"><a href="{{ route('admin.events.certificates.verify-logs') }}">Verify log</a></li>
                        <li class="{{ request()->routeIs('admin.events.history') ? 'active' : '' }}"><a href="{{ route('admin.events.history') }}">History</a></li>
                        <li><a href="{{ route('events.index') }}" target="_blank">Public /events</a></li>
                     </ul>
                  </li>
                  @endif
                  @if(admin_menu_allowed('users'))
                  <li class="{{ request()->is('admin/user*') && (str_starts_with((string) request('type'), 'event_') || request('section') === 'events') ? 'active show' : '' }}">
                     <a href="javascript:void(0)"><i class="fa fa-id-badge"></i> <span class="nav-label">Event Users</span> <span class="fa arrow"></span></a>
                     <ul class="nav nav-second-level">
                        <li><a href="{{ route('users', ['type' => 'event_member']) }}">Members</a></li>
                        <li><a href="{{ route('users', ['type' => 'event_attendee']) }}">Attendees</a></li>
                        <li><a href="{{ route('users', ['type' => 'event_speaker']) }}">Speakers</a></li>
                        <li><a href="{{ route('users', ['type' => 'event_sponsor']) }}">Sponsors</a></li>
                        <li><a href="{{ route('users', ['type' => 'event_exhibitor']) }}">Exhibitors</a></li>
                        <li><a href="{{ route('users', ['type' => 'event_award_nominee']) }}">Award nominees</a></li>
                        <li><a href="{{ route('users.create', ['section' => 'events']) }}">Add Event User</a></li>
                     </ul>
                  </li>
                  @endif
                  @if(admin_menu_allowed('consulting'))
                  <li class="nav-section-label"><span>Consulting</span></li>
                  <li class="{{ request()->is('admin/consulting-hub') || request('section') === 'consulting' ? 'active show' : '' }}">
                     <a href="javascript:void(0)"><i class="fa fa-briefcase"></i> <span class="nav-label">Consulting</span> <span class="fa arrow"></span></a>
                     <ul class="nav nav-second-level">
                        <li><a href="{{ route('admin.consulting.hub') }}">Overview</a></li>
                        @if(admin_menu_allowed('pages'))
                        <li><a href="{{ route('pages.index', ['section' => 'consulting']) }}">Consulting Pages</a></li>
                        <li><a href="{{ route('menu.index', ['group' => 'consulting']) }}">Consulting Menu</a></li>
                        <li><a href="{{ route('admin.pages.disabled', ['section' => 'consulting']) }}">Disabled Pages</a></li>
                        @endif
                        <li class="{{ request()->routeIs('admin.consulting.history') ? 'active' : '' }}"><a href="{{ route('admin.consulting.history') }}">History</a></li>
                        <li><a href="{{ url('/consulting') }}" target="_blank">Public site</a></li>
                     </ul>
                  </li>
                  @endif
                  @if(admin_menu_allowed('users'))
                  <li class="{{ request()->is('admin/user*') && (request('type') === 'consulting_client' || request('section') === 'consulting') ? 'active show' : '' }}">
                     <a href="javascript:void(0)"><i class="fa fa-user"></i> <span class="nav-label">Consulting Users</span> <span class="fa arrow"></span></a>
                     <ul class="nav nav-second-level">
                        <li><a href="{{ route('users', ['type' => 'consulting_client']) }}">Clients</a></li>
                        <li><a href="{{ route('users.create', ['section' => 'consulting']) }}">Add Consulting User</a></li>
                     </ul>
                  </li>
                  @endif
                  @if(admin_menu_allowed('payments') || admin_menu_allowed('profile') || admin_menu_allowed('history') || admin_menu_allowed('settings') || admin_menu_allowed('logout'))
                  <li class="nav-section-label"><span>Admin</span></li>
                  @endif
                  @if(admin_menu_allowed('payments'))
                  <li class="{{ request()->is('admin/payments*') || request()->is('admin/instructor-payments*') || request()->is('admin/invoice-terms-templates*') || request()->is('admin/currency-rate-setup') || request()->is('admin/payment-gateways*') ? 'active show' : '' }}">
                     <a href="javascript:void(0)"><i class="fa fa-address-card"></i> <span class="nav-label">Payments</span> <span class="fa arrow"></span></a>
                     <ul class="nav nav-second-level">
                        <li class="{{ request()->routeIs('admin.payments.index') && request('status') === null ? 'active' : '' }}"><a href="{{ route('admin.payments.index') }}">Invoice List</a></li>
                        <li class="{{ request()->routeIs('admin.payments.index') && request('status') === 'pending' ? 'active' : '' }}"><a href="{{ route('admin.payments.index', ['status' => 'pending']) }}">Pending Invoices</a></li>
                        <li class="{{ request()->routeIs('admin.payments.index') && request('status') === 'partial' ? 'active' : '' }}"><a href="{{ route('admin.payments.index', ['status' => 'partial']) }}">Partial Paid Invoices</a></li>
                        <li><a href="{{ route('admin.payments.create') }}">Create Invoice</a></li>
                        <li><a href="{{ route('admin.payments.receipts') }}">Receipts</a></li>
                        <li class="{{ request()->is('admin/invoice-terms-templates*') ? 'active' : '' }}"><a href="{{ route('admin.invoice-terms-templates.index') }}">Invoice T&amp;C Templates</a></li>
                        <li class="{{ request()->is('admin/instructor-payments*') ? 'active' : '' }}"><a href="{{ route('admin.instructor-payments.index') }}">Instructor Payments</a></li>
                        @if(admin_menu_allowed('currency-rate-setup'))
                        <li class="{{ request()->is('admin/currency-rate-setup') ? 'active' : '' }}"><a href="{{ route('currency-rates.index') }}">Currency Rate Setup</a></li>
                        @endif
                        @if(admin_menu_allowed('payment-gateway'))
                        <li class="{{ request()->is('admin/payment-gateways*') ? 'active' : '' }}"><a href="{{ url('admin/payment-gateways') }}">Payment Gateway</a></li>
                        @endif
                     </ul>
                  </li>
                  @endif
                  @if(admin_menu_allowed('profile'))
                  <li class="{{ request()->routeIs('admin.profile') ? 'active' : '' }}">
                     <a href="{{ route('admin.profile') }}"><i class="fa fa-cog"></i> <span class="nav-label">Profile</span></a>
                  </li>
                  @endif
                  @if(admin_menu_allowed('history'))
                  <li class="{{ request()->routeIs('user.history') ? 'active' : '' }}">
                     <a href="{{ route('user.history') }}"><i class="fa fa-history"></i> <span class="nav-label">History</span></a>
                  </li>
                  @endif
                  @if(admin_menu_allowed('settings'))
                  <li class="{{ request()->is('admin/homepage/edit') || request()->is('admin/menu*') || request()->is('admin/site-settings*') || request()->is('admin/widget*') || request()->is('admin/header-setting*') || request()->is('admin/footer-setting*') || request()->is('admin/smtp-settings*') || request()->is('admin/content-editor-settings*') || request()->is('admin/email-templates*') || request()->is('admin/zoho-crm-settings*') ? 'active show' : '' }}">
                     <a href="#"><i class="fa fa-address-card"></i> <span class="nav-label">Settings</span> <span class="fa arrow"></span></a>
                     <ul class="nav nav-second-level">
                        <li><a href="{{ route('menu.index') }}"><i class="fa fa-cog"></i> <span class="nav-label">Menu</span></a></li>
                        <li><a href="{{ route('site-settings.index') }}"><i class="fa fa-cog"></i> <span class="nav-label">Site Settings</span></a></li>
                        <li><a href="{{ route('admin.path-branding.index') }}"><i class="fa fa-cog"></i> <span class="nav-label">Path Branding</span></a></li>
                        @if(\Illuminate\Support\Facades\Route::has('admin.content-editor.edit'))
                        <li class="{{ request()->is('admin/content-editor-settings*') ? 'active' : '' }}"><a href="{{ route('admin.content-editor.edit') }}"><i class="fa fa-pencil"></i> <span class="nav-label">Content Editor</span></a></li>
                        @endif
                        <li><a href="{{ route('widget.index') }}"><i class="fa fa-cog"></i> <span class="nav-label">Widgets</span></a></li>
                        <li><a href="{{ route('header.setting.index') }}"><i class="fa fa-cog"></i> <span class="nav-label">Header Settings</span></a></li>
                        <li><a href="{{ route('footer.setting.index') }}"><i class="fa fa-cog"></i> <span class="nav-label">Footer Settings</span></a></li>
                        <li><a href="{{ route('admin.smtpSettings.index') }}"><i class="fa fa-cog"></i> <span class="nav-label">Email SMTP Setting</span></a></li>
                        @if(admin_menu_allowed('emails'))
                        <li class="{{ request()->is('admin/email-templates*') ? 'active' : '' }}"><a href="{{ route('admin.emails.index') }}"><i class="fa fa-envelope"></i> <span class="nav-label">Email Templates</span></a></li>
                        @endif
                        @if(Auth::guard('admin')->check())
                        <li class="{{ request()->is('admin/zoho-crm-settings*') ? 'active' : '' }}">
                           <a href="{{ route('admin.zoho-crm.settings') }}"><i class="fa fa-cloud"></i> <span class="nav-label">Zoho CRM (Invoices)</span></a>
                        </li>
                        @endif
                     </ul>
                  </li>
                  @endif
                  @if(admin_menu_allowed('logout'))
                  <li>
                     <a href="{{ route('admin.logout') }}"><i class="fa fa-sign-out"></i> <span class="nav-label">Log out</span></a>
                  </li>
                  @endif
                 
               </ul>
            </div>
         </nav>
         <div id="page-wrapper" class="gray-bg dashbard-1">
            <div class="row border-bottom">
               <nav class="navbar navbar-static-top" role="navigation" style="margin-bottom: 0">
                  <div class="navbar-header">
                     <a class="navbar-minimalize minimalize-styl-2 btn btn-primary " href="#"><i class="fa fa-bars"></i> </a>
                     <!-- <form role="search" class="navbar-form-custom" action="search_results.html">
                        <div class="form-group">
                           <input type="text" placeholder="Search for something..." class="form-control" name="top-search" id="top-search">
                        </div>
                     </form> -->
                  </div>
                  <ul class="nav navbar-top-links navbar-right">
                     <li>
                        <span class="m-r-sm text-muted welcome-message">Welcome, {{ panel_profile_name() ?: 'User' }}.</span>
                     </li>
                     <li>
                        <a href="{{ route('admin.logout') }}">
                        <i class="fa fa-sign-out"></i> Log out
                        </a>
                     </li>
                    
                  </ul>
               </nav>
            </div>
            
            @yield('content')
            
         </div>
         
      </div>
      
      <!-- Mainly scripts -->
      <script src="{{ asset('/admin/js/jquery-3.1.1.min.js') }}"></script>
      <script src="{{ asset('/admin/js/bootstrap.min.js') }}"></script>
      <script src="{{ asset('/admin/js/plugins/metisMenu/jquery.metisMenu.js') }}"></script>
      <script src="{{ asset('/admin/js/plugins/slimscroll/jquery.slimscroll.min.js') }}"></script>
      <!-- Flot -->
      <script src="{{ asset('/admin/js/plugins/flot/jquery.flot.js') }}"></script>
      <script src="{{ asset('/admin/js/plugins/flot/jquery.flot.tooltip.min.js') }}"></script>
      <script src="{{ asset('/admin/js/plugins/flot/jquery.flot.spline.js') }}"></script>
      <script src="{{ asset('/admin/js/plugins/flot/jquery.flot.resize.js') }}"></script>
      <script src="{{ asset('/admin/js/plugins/flot/jquery.flot.pie.js') }}"></script>
      <!-- Peity -->
      <script src="{{ asset('/admin/js/plugins/peity/jquery.peity.min.js') }}"></script>
      <script src="{{ asset('/admin/js/demo/peity-demo.js') }}"></script>
      <!-- Custom and plugin javascript -->
      <script src="{{ asset('/admin/js/inspinia.js') }}"></script>
      <script src="{{ asset('/admin/js/plugins/pace/pace.min.js') }}"></script>
      <!-- jQuery UI -->
      <script src="{{ asset('/admin/js/plugins/jquery-ui/jquery-ui.min.js') }}"></script>
      <!-- GITTER -->
      <script src="{{ asset('/admin/js/plugins/gritter/jquery.gritter.min.js') }}"></script>
      <!-- Sparkline -->
      <script src="{{ asset('/admin/js/plugins/sparkline/jquery.sparkline.min.js') }}"></script>
      <!-- Sparkline demo data  -->
      <script src="{{ asset('/admin/js/demo/sparkline-demo.js') }}"></script>
      <!-- ChartJS-->
      <script src="{{ asset('/admin/js/plugins/chartJs/Chart.min.js') }}"></script>
      <!-- Toastr -->
      <script src="{{ asset('/admin/js/plugins/toastr/toastr.min.js') }}"></script>

      <script src="{{ asset('/admin/js/plugins/sweetalert/sweetalert.min.js') }}"></script>
      @include('admin.layout.partials.flash_messages')
      <script>
         function confirmDelete(id) {
            swal({
                title: "Are you sure?",
                text: "You won't be able to revert this!",
                type: "warning",
                showCancelButton: true,
                confirmButtonColor: "#d33",
                cancelButtonColor: "#3085d6",
                confirmButtonText: "Yes, delete it!",
                closeOnConfirm: true
            }, function (isConfirm) {
                if (isConfirm) {
                    document.getElementById('delete-form-' + id).submit();
                }
            });
         }

         function confirmDeleteLink(event, url, label) {
            if (event) {
                event.preventDefault();
            }

            swal({
                title: "Are you sure?",
                text: "You won't be able to revert " + (label || "this item") + "!",
                type: "warning",
                showCancelButton: true,
                confirmButtonColor: "#d33",
                cancelButtonColor: "#3085d6",
                confirmButtonText: "Yes, delete it!",
                closeOnConfirm: true
            }, function (isConfirm) {
                if (isConfirm) {
                    window.location.href = url;
                }
            });

            return false;
         }

         function clearAdminUiBlockers() {
            $('.modal-backdrop, .sweet-overlay').remove();
            $('body').removeClass('modal-open stop-scrolling pace-running mobile-sidebar-open');
            $('body').addClass('pace-done');
            $('.modal').removeClass('in').attr('aria-hidden', 'true').hide();
         }

         $(document).ready(function () {
            clearAdminUiBlockers();

            // MetisMenu can leave multiple sections open when several match "active" — keep only one expanded.
            var $sideMenu = $('#side-menu');
            var $openParents = $sideMenu.children('li.active').has('> ul');
            if ($openParents.length > 1) {
               $openParents.slice(0, -1).each(function () {
                  $(this).removeClass('active')
                     .children('ul')
                     .removeClass('in')
                     .addClass('collapse')
                     .css('height', '');
               });
            }
            closeLmsDashboards();
            setTimeout(closeLmsDashboards, 0);
            setTimeout(closeLmsDashboards, 200);
         });

         $(window).on('load', function () {
            clearAdminUiBlockers();
            closeLmsDashboards();
         });
         function closeLmsDashboards() {
            $('#side-menu > li.lms-nav-dashboards').each(function () {
               var $li = $(this);
               if ($li.hasClass('dashboards-open')) return;
               $li.removeClass('active');
               $li.children('ul').removeClass('in').addClass('collapse').attr('style', 'display:none;');
            });
         }
         document.addEventListener('click', function (e) {
            var link = e.target && e.target.closest ? e.target.closest('#side-menu > li.lms-nav-dashboards > a') : null;
            if (!link) return;
            e.preventDefault();
            e.stopImmediatePropagation();
            var li = link.parentElement;
            var open = li.classList.toggle('dashboards-open');
            var ul = li.querySelector(':scope > ul');
            if (ul) {
               if (open) {
                  ul.classList.add('in');
                  ul.setAttribute('style', 'display:block;height:auto;');
               } else {
                  li.classList.remove('active');
                  ul.classList.remove('in');
                  ul.setAttribute('style', 'display:none;');
               }
            }
         }, true);

         $(document).ready(function() {
            @if(session('success'))
               toastr.success("{{ session('success') }}", "Success");
            @endif
            @if(session('fail'))
               toastr.error("{{ session('fail') }}", "Error");
            @endif
            @if(session('warning'))
               toastr.warning("{{ session('warning') }}", "Warning");
            @endif
            //  setTimeout(function() {
            //      toastr.options = {
            //          closeButton: true,
            //          progressBar: true,
            //          showMethod: 'slideDown',
            //          timeOut: 4000
            //      };
            //      toastr.success('Responsive Admin Theme', 'Welcome to INSPINIA');
         
            //  }, 1300);
         });
      </script>
      <script src="https://cdn.ckeditor.com/ckeditor5/23.0.0/classic/ckeditor.js"></script>
      <script>
         document.addEventListener('DOMContentLoaded', (event) => {
            // Skip LMS assessment editors (data-rich) — those use Summernote with table + char limits.
            document.querySelectorAll('.text-editor:not([data-rich="1"])').forEach((editorElement) => {
                  ClassicEditor.create(editorElement, {
                     link: {
                        addTargetToExternalLinks: true,
                        decorators: {
                              openInNewTab: {
                                 mode: 'manual',
                                 label: 'Open in a new tab',
                                 attributes: {
                                    target: '_blank',
                                    rel: 'noopener noreferrer'
                                 }
                              }
                        }
                     },
                     // Add the upload adapter configuration
                     simpleUpload: {
                        // The URL that the images are uploaded to.
                        uploadUrl: 'ckeditor-image-upload', // Replace with your upload URL

                        // Headers sent along with the XMLHttpRequest to the upload URL.
                        headers: {
                              'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        }
                     }
                  })
                  .catch(error => {
                     console.error(error);
                  });
            });
         });
      </script>
      
      @include('admin.layout.partials.char-count')
      @include('admin.layout.partials.restrict-delete')
      @include('partials.idle_session_timeout', ['logoutUrl' => route('admin.logout')])
      @include('partials.session_expired_refresh')
      @include('partials.viewer-tz-sync')
      @include('partials.table-sort')
      @include('partials.profile-image-size-check')
      @stack('script')
      <script>
         $(function () {
            if (!window.jQuery || !$.fn.dataTable) {
               return;
            }
            $('table.dataTable, table.dataTables-example').each(function () {
               if (!$.fn.dataTable.isDataTable(this)) {
                  return;
               }
               try {
                  var api = $(this).DataTable();
                  if (api.responsive && typeof api.responsive.disable === 'function') {
                     api.responsive.disable();
                  }
               } catch (e) {}
            });
         });
      </script>
   </body>
</html>