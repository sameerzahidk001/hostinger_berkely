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
         .table-responsive {
            overflow-x: auto;
         }
      }
      table.dataTable.dtr-inline.collapsed > tbody > tr > td.dtr-control,
      table.dataTable.dtr-inline.collapsed > thead > tr > th.dtr-control {
         display: none !important;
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

   <style>
      /* During an in-progress exam: disable all left menus except My Tests */
      body.lms-exam-lock #side-menu > li:not(.lms-nav-my-tests) {
         pointer-events: none;
         opacity: 0.45;
      }
      body.lms-exam-lock #side-menu > li.lms-nav-my-tests {
         pointer-events: auto;
         opacity: 1;
      }
      body.lms-exam-lock #side-menu > li.lms-nav-my-tests > a {
         pointer-events: none;
      }
      body.lms-exam-lock #side-menu > li.lms-nav-my-tests > .nav-second-level {
         display: block !important;
         height: auto !important;
      }
      body.lms-exam-lock #side-menu > li.lms-nav-my-tests .nav-second-level li:not(.lms-nav-my-tests-link) {
         pointer-events: none;
         opacity: 0.45;
      }
      /* Dashboard children stay closed until the user clicks Dashboard */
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
      #side-menu > :not(li) {
         display: none !important;
      }
      .navbar-static-side .pace {
         display: none !important;
      }
      /* Never hide the idle/session popup if a copy is nested under the sidebar */
      .navbar-static-side #lms-idle-overlay.is-open {
         display: flex !important;
      }
   </style>

</head>

<body class="{{ request()->routeIs('user.assessments.take') ? 'lms-take-mode lms-exam-lock' : '' }}" data-viewer-tz="{{ function_exists('viewer_timezone') ? viewer_timezone() : config('app.timezone') }}">
   <style>
      /* Compact student/instructor sidebar (shared tighter rules also in lms-shell.css) */
      .navbar-static-side .nav-header {
         padding: 10px 12px 8px;
      }
      .navbar-static-side .nav-header .profile-element {
         margin: 0;
      }
      .navbar-static-side #side-menu > li > a {
         padding: 6px 14px 6px 16px;
         line-height: 1.2;
      }
      .navbar-static-side #side-menu .nav-second-level > li > a {
         padding: 4px 12px 4px 38px;
         line-height: 1.2;
      }
      .navbar-static-side #side-menu > li > a .fa {
         margin-right: 6px;
      }
      /* Mobile off-canvas sidebar for user panel */
      @media (max-width: 768px) {
         /* Inspinia hides sidebar on mobile; override it */
         #wrapper .navbar-static-side {
            display: block !important;
            position: fixed !important;
            top: 0;
            left: 0;
            height: 100vh;
            overflow-y: auto;
            width: 220px !important;
            background: #2f4050;
         }

         #wrapper .navbar-static-side {
            width: 220px;
            transform: translateX(-100%);
            transition: transform 200ms ease;
            z-index: 2001;
         }

         body.mobile-sidebar-open #wrapper .navbar-static-side {
            transform: translateX(0);
         }

         .mobile-sidebar-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.45);
            z-index: 2000;
            display: none;
         }

         body.mobile-sidebar-open .mobile-sidebar-overlay {
            display: block;
         }

         /* Give page content full width on mobile */
         #page-wrapper {
            margin: 0 !important;
         }

         /* Keep top actions in one line on mobile */
         .navbar.navbar-static-top {
            display: flex;
            align-items: center;
         }
         .navbar.navbar-static-top .navbar-header {
            flex: 0 0 auto;
         }
         .navbar-top-links.navbar-right {
            display: flex;
            flex-wrap: nowrap;
            align-items: center;
            justify-content: flex-end;
            width: 100%;
            margin: 0;
            flex: 1 1 auto;
         }
         .navbar-top-links.navbar-right > li {
            float: none !important;
            flex: 0 0 auto;
         }
         .navbar-top-links.navbar-right > li > a {
            padding: 15px 8px;
            white-space: nowrap;
         }
         /* Inspinia adds right margin on last item */
         .navbar-top-links li:last-child {
            margin-right: 0 !important;
         }
         .navbar-top-links.navbar-right .welcome-message {
            display: none;
         }
      }
   </style>
   <div id="wrapper">
      <div class="mobile-sidebar-overlay" id="mobileSidebarOverlay"
         onclick="document.body.classList.remove('mobile-sidebar-open')"></div>
      <nav class="navbar-default navbar-static-side" role="navigation" style="position: fixed;">
         <div class="sidebar-collapse">
            <ul class="nav metismenu" id="side-menu">

               <li class="sidebar-brand-logo">
                  <a href="{{ route('welcome') }}" class="sidebar-brand-link">
                     <img src="{{ asset('frontend/images/pngs/header-logo-white.png') }}" alt="Berkeley School of Business, Arts &amp; Sciences" class="sidebar-brand-img">
                  </a>
               </li>
               <li style="padding: 8px 12px 12px;">
                  <div style="display:flex;flex-direction:column;align-items:center;gap:6px;text-align:center;">
                     <img src="{{ user_avatar_url(auth()->user()) }}" alt="{{ auth()->user()->name ?? 'User' }}"
                        style="width:96px;height:96px;border-radius:999px;object-fit:cover;border:2px solid rgba(255,255,255,0.25);" />
                     <div style="color:#fff;line-height:1.3;">
                        <div style="font-weight:600;font-size:14px;">{{ auth()->user()->name ?? 'User' }}</div>
                        <div style="font-size:12px;opacity:0.85;">
                           {{ auth()->user()->roles()->where('name', 'instructor')->exists() ? 'Instructor Portal' : 'Student Portal' }}
                        </div>
                     </div>
                  </div>
               </li>
               @if(auth()->user()->hasPermission('dashboard-read') || auth()->user()->roles()->where('name', 'instructor')->exists())
                  @if(is_musa_shaikh_user())
                  <li class="lms-nav-dashboards">
                     <a href="javascript:void(0)">
                        <i class="fa fa-th-large"></i>
                        <span class="nav-label">Dashboard</span>
                        <span class="fa arrow"></span>
                     </a>
                     <ul class="nav nav-second-level collapse" style="display:none;">
                        <li class="{{ request()->routeIs('user.home') ? 'active' : '' }}">
                           <a href="{{ route('user.home') }}">My Dashboard</a>
                        </li>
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
                  @else
                  <li class="{{ request()->routeIs('user.home') ? 'active' : '' }}">
                     <a href="{{ route('user.home') }}"><i class="fa fa-th-large"></i> <span
                           class="nav-label">Dashboard</span></a>
                  </li>
                  @endif
               @endif
               {{-- @if(auth()->user()->hasPermission('installment-list'))
               <li class="{{ request()->routeIs('user.installments.index') ? 'active' : '' }}">
                  <a href="{{ route('user.installments.index') }}"><i class="fa fa-th-large"></i> <span
                        class="nav-label">Installments</span></a>
               </li>
               @endif --}}
               <li class="{{ request()->routeIs('user.profile') ? 'active' : '' }}">
                  <a href="{{ route('user.profile') }}"><i class="fa fa-user"></i> <span
                        class="nav-label">Profile</span></a>
               </li>
               @if((auth()->user()->hasPermission('installment-list') || auth()->user()->roles()->where('name', 'student')->exists())
                    && ! auth()->user()->roles()->where('name', 'instructor')->exists())
               <li class="{{ request()->routeIs('user.payments') ? 'active' : '' }}">
                  <a href="{{ route('user.payments') }}"><i class="fa fa-credit-card"></i> <span
                        class="nav-label">Payments</span></a>
               </li>
               @endif
               @if(auth()->user()->roles()->where('name', 'instructor')->exists())
               @php $lmsMenu = app(\App\Services\StudyMaterialService::class); @endphp
               <li class="{{ request()->routeIs('user.study-materials.*') || request()->is('admin/study-materials*') ? 'active' : '' }}">
                  <a href="javascript:void(0)">
                     <i class="fa fa-book"></i>
                     <span class="nav-label">Study Materials</span>
                     <span class="fa arrow"></span>
                  </a>
                  <ul class="nav nav-second-level">
                     <li class="{{ (request()->routeIs('user.study-materials.*') || request()->is('admin/study-materials/folders*')) && ! request()->routeIs('admin.study-materials.access.*') ? 'active' : '' }}">
                        <a href="{{ route('admin.study-materials.folders.index') }}">Folders</a>
                     </li>
                     @if($lmsMenu->canGrantStudentAccess())
                     <li class="{{ request()->routeIs('admin.study-materials.access.*') ? 'active' : '' }}">
                        <a href="{{ route('admin.study-materials.access.students') }}">Assign Access</a>
                     </li>
                     @endif
                  </ul>
               </li>
               @else
               <li class="{{ request()->routeIs('user.study-materials.*') ? 'active' : '' }}">
                  <a href="{{ route('user.study-materials.index') }}">
                     <i class="fa fa-book"></i>
                     <span class="nav-label">Study Materials</span>
                  </a>
               </li>
               @endif
               @if(auth()->user()->roles()->where('name', 'instructor')->exists())
               <li class="{{ request()->routeIs('user.class-schedules.*') || request()->is('admin/class-schedules*') || request()->is('admin/class-batches*') ? 'active' : '' }}">
                  <a href="javascript:void(0)">
                     <i class="fa fa-calendar"></i>
                     <span class="nav-label">Class Schedule</span>
                     <span class="fa arrow"></span>
                  </a>
                  <ul class="nav nav-second-level">
                     <li class="{{ request()->is('admin/class-batches*') ? 'active' : '' }}">
                        <a href="{{ route('admin.class-batches.index') }}">Batches</a>
                     </li>
                     <li class="{{ request()->routeIs('user.class-schedules.*') || request()->is('admin/class-schedules*') ? 'active' : '' }}">
                        <a href="{{ route('user.class-schedules.index') }}">Schedules</a>
                     </li>
                  </ul>
               </li>
               @else
               <li class="{{ request()->routeIs('user.class-schedules.*') ? 'active' : '' }}">
                  <a href="{{ route('user.class-schedules.index') }}">
                     <i class="fa fa-calendar"></i>
                     <span class="nav-label">Class Schedule</span>
                  </a>
               </li>
               @endif
               @if(auth()->user()->roles()->where('name', 'instructor')->exists())
               @php
                   $u = auth()->user();
                   $canQbank = method_exists($u, 'hasLmsPermission') && $u->hasLmsPermission('manage_question_bank');
                   $canCreateTests = method_exists($u, 'hasLmsPermission') && $u->hasLmsPermission('create_student_assessments');
                   $canAssignTests = method_exists($u, 'hasLmsPermission') && $u->hasLmsPermission('assign_student_assessments');
                   $isAssignedMarker = false;
                   try {
                       $isAssignedMarker = class_exists(\App\Models\LmsAssessmentAssignment::class)
                           && \Illuminate\Support\Facades\Schema::hasColumn('lms_assessment_assignments', 'marker_user_id')
                           && \App\Models\LmsAssessmentAssignment::query()->where('marker_user_id', (int) $u->id)->exists();
                   } catch (\Throwable $e) {
                       $isAssignedMarker = false;
                   }
                   $canMarkResults = $canCreateTests || $canAssignTests || $isAssignedMarker;
                   $hasMyTests = false;
                   try {
                       if (class_exists(\App\Models\LmsAssessmentAssignment::class)
                           && \Illuminate\Support\Facades\Schema::hasTable('lms_assessment_assignments')) {
                           $uid = (int) $u->id;
                           $batchIds = method_exists($u, 'classBatches')
                               ? $u->classBatches()->pluck('class_batches.id')->map(fn ($id) => (int) $id)->all()
                               : [];
                           $hasMyTests = \App\Models\LmsAssessmentAssignment::query()
                               ->where(function ($q) use ($uid, $batchIds) {
                                   $q->where('student_id', $uid);
                                   if ($batchIds !== []) {
                                       $q->orWhereIn('class_batch_id', $batchIds);
                                   }
                               })
                               ->exists();
                       }
                   } catch (\Throwable $e) {
                       $hasMyTests = false;
                   }
                   $showAssessmentsNav = $canQbank || $canCreateTests || $canAssignTests || $isAssignedMarker || $hasMyTests;
               @endphp
               @if($showAssessmentsNav)
               <li class="lms-nav-my-tests {{ request()->routeIs('user.assessments.*') || request()->is('admin/assessments*') ? 'active' : '' }}">
                  <a href="javascript:void(0)">
                     <i class="fa fa-pencil-square-o"></i>
                     <span class="nav-label">Assessments</span>
                     <span class="fa arrow"></span>
                  </a>
                  <ul class="nav nav-second-level collapse {{ request()->routeIs('user.assessments.*') || request()->is('admin/assessments*') ? 'in' : '' }}" @if(request()->routeIs('user.assessments.*') || request()->is('admin/assessments*')) style="height:auto;" @endif>
                     @if($canQbank)
                     <li class="{{ request()->is('admin/assessments/questions*') ? 'active' : '' }}">
                        <a href="{{ route('admin.assessments.questions.index') }}">Question Bank</a>
                     </li>
                     @endif
                     @if($canCreateTests)
                     <li class="{{ request()->routeIs('admin.assessments.tests.*') && ! request()->routeIs('admin.assessments.tests.assigned-users') ? 'active' : '' }}">
                        <a href="{{ route('admin.assessments.tests.index') }}">All Tests</a>
                     </li>
                     @endif
                     @if($canAssignTests || $canMarkResults)
                     <li class="{{ request()->routeIs('admin.assessments.tests.assigned-users') || request()->routeIs('admin.assessments.reports.*') ? 'active' : '' }}">
                        <a href="{{ route('admin.assessments.tests.assigned-users') }}">Assigned Tests</a>
                     </li>
                     @endif
                     @if($hasMyTests)
                     <li class="lms-nav-my-tests-link {{ request()->routeIs('user.assessments.*') ? 'active' : '' }}">
                        <a href="{{ route('user.assessments.index') }}">My Tests</a>
                     </li>
                     @endif
                  </ul>
               </li>
               @endif
               <li class="{{ request()->routeIs('user.rate-review.my-score') || request()->is('admin/rate-review*') ? 'active' : '' }}">
                  <a href="{{ route('user.rate-review.my-score') }}">
                     <i class="fa fa-star"></i>
                     <span class="nav-label">My Rating</span>
                  </a>
               </li>
               <li class="{{ request()->routeIs('user.instructor-payments.*') ? 'active' : '' }}">
                  <a href="{{ route('user.instructor-payments.index') }}">
                     <i class="fa fa-money"></i>
                     <span class="nav-label">My Payments</span>
                  </a>
               </li>
               @elseif(auth()->user()->roles()->where('name', 'student')->exists())
               <li class="lms-nav-my-tests {{ request()->routeIs('user.assessments.*') ? 'active' : '' }}">
                  <a href="{{ route('user.assessments.index') }}">
                     <i class="fa fa-pencil-square-o"></i>
                     <span class="nav-label">My Tests</span>
                  </a>
               </li>
               <li class="{{ request()->routeIs('user.certificates.*') ? 'active' : '' }}">
                  <a href="{{ route('user.certificates.index') }}">
                     <i class="fa fa-certificate"></i>
                     <span class="nav-label">My Certificates</span>
                  </a>
               </li>
               <li class="{{ request()->routeIs('user.rate-review.*') ? 'active' : '' }}">
                  <a href="{{ route('user.rate-review.index') }}">
                     <i class="fa fa-star"></i>
                     <span class="nav-label">Rate and Review</span>
                  </a>
               </li>
               @endif
               @if(instructor_can_view_site_analytics())
               <li class="{{ request()->routeIs('user.analytics') || request()->is('admin/analytics*') ? 'active' : '' }}">
                  <a href="{{ route('user.analytics') }}"><i class="fa fa-line-chart"></i> <span
                        class="nav-label">Analytics</span></a>
               </li>
               @endif
               @if(auth()->user()->hasPermission('testimonial-list'))
                  <li class="{{ request()->routeIs('user.testimonial.index') ? 'active' : '' }}">
                     <a href="{{ route('user.testimonial.index') }}"><i class="fa fa-th-large"></i> <span
                           class="nav-label">Testimonials</span></a>
                  </li>
               @endif
               @if(auth()->user()->hasPermission('cart-list') || auth()->user()->roles()->whereIn('name', ['student'])->exists())
                  <li class="{{ request()->routeIs('cart.index', 'user.cart.index') ? 'active' : '' }}">
                     <a href="{{ route('cart.index') }}"><i class="fa fa-shopping-cart"></i> <span
                           class="nav-label">Cart @if(cart_item_count() > 0)({{ cart_item_count() }})@endif</span></a>
                  </li>
               @endif
               <li class="{{ request()->routeIs('user.history') ? 'active' : '' }}">
                  <a href="{{ route('user.history') }}"><i class="fa fa-history"></i> <span
                        class="nav-label">History</span></a>
               </li>
               @include('layouts.partials.portal-dashboard-links', ['portalLinkStyle' => 'sidebar', 'portalShow' => ['events', 'journal', 'consulting'], 'portalNewTab' => true, 'portalSwitchLabel' => true, 'portalSwitchHeading' => 'SWITCH TO:', 'portalHeadingColor' => '#d4af37', 'portalItemLabels' => ['events' => 'Events', 'journal' => 'Journals', 'consulting' => 'Consulting']])
               <li class="portal-logout-gap" style="height:18px;pointer-events:none;" aria-hidden="true"></li>
               <li>
                  <a href="{{ route('user.logout') }}"><i class="fa fa-sign-out"></i> <span
                        class="nav-label">Log out</span></a>
               </li>
            </ul>
         </div>
      </nav>
      <div id="page-wrapper" class="gray-bg dashbard-1">
         <div class="row border-bottom">
            <nav class="navbar navbar-static-top" role="navigation" style="margin-bottom: 0">
               <div class="navbar-header" style="display:flex;align-items:center;">
                  <button type="button" class="btn btn-primary visible-xs" id="mobileSidebarToggle"
                     style="margin: 10px 0 10px 10px;"
                     onclick="document.body.classList.toggle('mobile-sidebar-open'); return false;">
                     <i class="fa fa-bars"></i>
                  </button>
               </div>

               <ul class="nav navbar-top-links navbar-right">
                  <li>
                     <span class="m-r-sm text-muted welcome-message">
                        {{ auth()->user()->name }}
                     </span>
                  </li>
                  <li>
                     <a href="{{ route('cart.index') }}" title="Cart">
                        <i class="fa fa-shopping-cart"></i>
                        @if(cart_item_count() > 0)
                           <span class="label label-warning">{{ cart_item_count() }}</span>
                        @endif
                     </a>
                  </li>
                  <li>
                     <a href="{{ url('/courses') }}" target="_blank" rel="noopener">Explore more courses</a>
                  </li>
                  <li>
                     <a href="{{ route('user.logout') }}">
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
   <script src="{{ asset('admin/js/jquery-3.1.1.min.js') }}"></script>
   <script src="{{ asset('admin/js/bootstrap.min.js') }}"></script>
   <script src="{{ asset('admin/js/plugins/metisMenu/jquery.metisMenu.js') }}"></script>
   <script src="{{ asset('admin/js/plugins/slimscroll/jquery.slimscroll.min.js') }}"></script>
   <!-- Flot -->
   <script src="{{ asset('admin/js/plugins/flot/jquery.flot.js') }}"></script>
   <script src="{{ asset('admin/js/plugins/flot/jquery.flot.tooltip.min.js') }}"></script>
   <script src="{{ asset('admin/js/plugins/flot/jquery.flot.spline.js') }}"></script>
   <script src="{{ asset('admin/js/plugins/flot/jquery.flot.resize.js') }}"></script>
   <script src="{{ asset('admin/js/plugins/flot/jquery.flot.pie.js') }}"></script>
   <!-- Peity -->
   <script src="{{ asset('admin/js/plugins/peity/jquery.peity.min.js') }}"></script>
   <script src="{{ asset('admin/js/demo/peity-demo.js') }}"></script>
   <!-- Custom and plugin javascript -->
   <script src="{{ asset('admin/js/inspinia.js') }}"></script>
   <script src="{{ asset('admin/js/plugins/pace/pace.min.js') }}"></script>
   <!-- jQuery UI -->
   <script src="{{ asset('admin/js/plugins/jquery-ui/jquery-ui.min.js') }}"></script>
   <!-- GITTER -->
   <script src="{{ asset('admin/js/plugins/gritter/jquery.gritter.min.js') }}"></script>
   <!-- Sparkline -->
   <script src="{{ asset('admin/js/plugins/sparkline/jquery.sparkline.min.js') }}"></script>
   <!-- Sparkline demo data  -->
   <script src="{{ asset('admin/js/demo/sparkline-demo.js') }}"></script>
   <!-- ChartJS-->
   <script src="{{ asset('admin/js/plugins/chartJs/Chart.min.js') }}"></script>
   <!-- Toastr -->
   <script src="{{ asset('admin/js/plugins/toastr/toastr.min.js') }}"></script>
   <!-- Sweet Alert -->
   <script src="{{ asset('admin/js/plugins/sweetalert/sweetalert.min.js') }}"></script>
   <!-- CK Editor -->
   <script src="https://cdn.ckeditor.com/ckeditor5/23.0.0/classic/ckeditor.js"></script>

   <script>
      (function () {
         // Close after clicking a sidebar link on mobile
         var sideMenu = document.getElementById('side-menu');
         if (!sideMenu) return;
         sideMenu.addEventListener('click', function (e) {
            var t = e.target;
            if (!t) return;
            var link = t.closest ? t.closest('a') : null;
            if (link && window.innerWidth <= 768) {
               document.body.classList.remove('mobile-sidebar-open');
            }
         });
      })();
      (function () {
         function closeLmsDashboards() {
            var items = document.querySelectorAll('#side-menu > li.lms-nav-dashboards');
            for (var i = 0; i < items.length; i++) {
               var li = items[i];
               if (li.classList.contains('dashboards-open')) continue;
               li.classList.remove('active');
               var ul = li.querySelector(':scope > ul');
               if (ul) {
                  ul.classList.remove('in');
                  ul.classList.add('collapse');
                  ul.setAttribute('style', 'display:none;');
               }
            }
         }
         closeLmsDashboards();
         (function stripSidebarJunk() {
            var menu = document.getElementById('side-menu');
            if (!menu) return;
            Array.prototype.slice.call(menu.childNodes).forEach(function (n) {
               if (n.nodeType === 3) {
                  n.textContent = '';
               } else if (n.nodeType === 1 && n.tagName !== 'LI') {
                  n.parentNode.removeChild(n);
               }
            });
            var side = menu.closest('.navbar-static-side');
            if (!side) return;
            Array.prototype.slice.call(side.querySelectorAll('*')).forEach(function (el) {
               if (el.id === 'side-menu' || menu.contains(el) || el.closest('.nav-header')) return;
               var t = (el.textContent || '').replace(/\s+/g, ' ').trim().toLowerCase();
               if (t.indexOf('idle-logout') !== -1 || t.indexOf('lms idle') !== -1) {
                  el.style.display = 'none';
               }
            });
         })();
         document.addEventListener('DOMContentLoaded', closeLmsDashboards);
         window.addEventListener('load', closeLmsDashboards);
         setTimeout(closeLmsDashboards, 0);
         setTimeout(closeLmsDashboards, 200);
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
      })();
   </script>

   @include('admin.layout.partials.flash_messages')
   @include('partials.idle_session_timeout', ['logoutUrl' => route('user.logout')])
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