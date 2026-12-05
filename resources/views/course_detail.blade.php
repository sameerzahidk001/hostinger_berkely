@extends('layouts.app')
@push('style')
    <style>
        .section-heading::first-letter {
            text-transform: uppercase;
        }

        .section-subheading::first-letter {
            text-transform: uppercase;
        }

        .hideme {
            display: none
        }

        html {
            scroll-behavior: smooth;
        }

        .editor ul {
            list-style-type: disc;
            margin-left: 1.25rem;
            padding-left: 0.25rem;
        }

        /* Keep course page within the viewport on mobile */
        #one, #three, #four, #five, #six, #eight, #nine, #ten, #eleven, #apply,
        .card-hidden {
            max-width: 100%;
            overflow-x: clip;
        }

        .editor {
            width: 100%;
            max-width: 100%;
            min-width: 0;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .editor.text-center,
        .editor.text-center p,
        .editor.text-center div,
        .editor.text-center li {
            text-align: center;
        }

        .editor img,
        .editor iframe,
        .editor video {
            max-width: 100% !important;
            height: auto;
        }

        .editor table {
            width: 100% !important;
            max-width: 100%;
            min-width: 0 !important;
            border-collapse: collapse;
            table-layout: auto;
        }

        .table-scroll {
            display: block;
            width: 100%;
            max-width: 100%;
            overflow-x: auto;
            overflow-y: hidden;
            -webkit-overflow-scrolling: touch;
            margin-top: 0.5rem;
            border: 1px solid #e5e7eb;
            border-radius: 0.5rem;
            background: #fff;
        }

        .course-detail-table {
            width: max-content;
            min-width: 640px;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .editor table th,
        .editor table td,
        .course-detail-table th,
        .course-detail-table td {
            border: 1px solid #d1d5db;
            padding: 12px 14px;
            vertical-align: top;
            word-break: normal;
            overflow-wrap: break-word;
            white-space: normal;
            hyphens: none;
        }

        .course-detail-table th:nth-child(1),
        .course-detail-table td:nth-child(1) {
            width: 28%;
            min-width: 160px;
        }

        .course-detail-table th:nth-child(2),
        .course-detail-table td:nth-child(2) {
            width: 52%;
            min-width: 280px;
        }

        .course-detail-table th:nth-child(3),
        .course-detail-table td:nth-child(3) {
            width: 20%;
            min-width: 110px;
            white-space: nowrap;
        }

        .course-detail-table .editor {
            overflow: visible;
            max-width: none;
        }

        .editor table thead th,
        .course-detail-table thead th {
            background: #f9fafb;
        }

        .exam-format-cards {
            display: none;
            flex-direction: column;
            gap: 12px;
            margin-top: 0.5rem;
            width: 100%;
        }

        .exam-format-card {
            background: #fff;
            border: 1px solid #d1d5db;
            border-radius: 0.5rem;
            padding: 14px 16px;
        }

        .exam-format-card__label {
            font-size: 12px;
            font-weight: 600;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.02em;
            margin-bottom: 4px;
        }

        .exam-format-card__title {
            font-size: 16px;
            font-weight: 600;
            color: #111827;
            margin-bottom: 12px;
            line-height: 1.4;
        }

        .exam-format-card__block + .exam-format-card__block {
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid #e5e7eb;
        }

        @media (max-width: 767px) {
            .table-scroll-desktop {
                display: none !important;
            }

            .exam-format-cards {
                display: flex;
            }

            .editor table,
            .editor table th,
            .editor table td {
                display: block;
                width: 100% !important;
            }

            .editor table thead {
                display: none;
            }

            .editor table tr {
                display: block;
                margin-bottom: 12px;
                border: 1px solid #d1d5db;
                border-radius: 0.5rem;
                overflow: hidden;
                background: #fff;
            }

            .editor table td {
                border: none;
                border-bottom: 1px solid #e5e7eb;
                padding: 10px 14px;
            }

            .editor table td:last-child {
                border-bottom: none;
            }
        }
        .course-banner-copy,
        .course-banner-copy p,
        .course-banner-copy span,
        .course-banner-copy li,
        .course-banner-copy strong,
        .course-banner-copy a {
            color: #ffffff !important;
        }
        @media (min-width: 1200px) {
    .min-\[1200px\]\:px-\[72px\] {
        padding-left: 72px;
        padding-right: 72px;
        margin-bottom: 90px;
    }
}
    </style>
@endpush

@section('content')
    {{-- Clear fixed site header (matches #navbar min-height 80/84 after logo padding fix) --}}
    <div id="course-header-spacer" aria-hidden="true" style="height:80px"></div>
    <style>
        @media (min-width: 768px) {
            #course-header-spacer { height: 84px; }
        }
        #course-sticky-nav {
            top: 80px;
        }
        @media (min-width: 768px) {
            #course-sticky-nav { top: 84px; }
        }
    </style>
    @if ($course->banner_section === 1)
        <!-- Add Slider Here start -->
        @php
            $bannerCopyText = trim(implode(' ', [
                (string) ($course->dynamicLabel->banner_title ?? ''),
                (string) ($course->dynamicLabel->banner_sub_title ?? ''),
                strip_tags((string) ($course->short_description ?? '')),
            ]));
            $bannerIsArabic = (bool) preg_match('/\p{Arabic}/u', $bannerCopyText);
        @endphp
        @php $bannerUrl = displayable_media_url($course->dynamicLabel->banner_image ?? null); @endphp
        {{-- No max-height: long titles + CTAs were clipped by md:max-h-[500px] overflow-hidden --}}
        <section class="flex flex-col-reverse justify-between relative {{ $bannerUrl ? 'min-h-0 md:min-h-[500px]' : 'min-h-0' }} bg-[#000435] overflow-hidden">
            <div class="relative z-20 flex text-white min-[1200px]:pl-[72px] md:pr-12 pt-8 pb-8 md:pt-10 md:pb-8 px-6 {{ $bannerUrl ? 'md:w-[50%]' : 'md:w-full max-w-5xl' }} m-0 flex-1 flex-col{{ $bannerIsArabic ? ' arabic-copy' : '' }}">
                @if (($course->dynamicLabel->banner_breadcrumb ?? 0) == 1)
                    @php
                        $crumbCurrent = trim((string) ($course->dynamicLabel->banner_title ?? ''));
                        if ($crumbCurrent === '') {
                            $crumbCurrent = trim((string) ($course->title ?? ''));
                        }
                        // Keep breadcrumb compact — full legal title belongs in meta/H1 area, not the trail.
                        if (mb_strlen($crumbCurrent) > 48) {
                            $crumbCurrent = rtrim(mb_substr($crumbCurrent, 0, 45)) . '…';
                        }
                    @endphp
                    <nav aria-label="Breadcrumb" class="course-banner-breadcrumb items-center gap-1 flex flex-wrap text-[11px] md:text-[12px] text-white/70 font-normal leading-tight tracking-wide mb-3 md:mb-4">
                        <a href="{{ url('/') }}" class="hover:text-white hover:underline">Home</a>
                        <span aria-hidden="true" class="text-primary_orange opacity-90 px-0.5">›</span>
                        <a href="{{ seo_courses_hub_url() }}" class="hover:text-white hover:underline">Courses</a>
                        <span aria-hidden="true" class="text-primary_orange opacity-90 px-0.5">›</span>
                        <span class="text-white/90">{{ $crumbCurrent }}</span>
                    </nav>
                @endif

                <div class="flex flex-col gap-4 mt-1 mb-4">
                    @if ($course->dynamicLabel->banner_sub_title_placement === 1)
                        <h2 class="text-[20px] leading-8 text-primary_orange">{{ $course->dynamicLabel->banner_sub_title }}
                        </h2>
                    @endif
                    <h1 class="text-[32px] md:text-[36px] leading-tight md:leading-[48px] font-canela text-white break-words">
                        {{ $course->dynamicLabel->banner_title }}</h1>
                    @if ($course->dynamicLabel->banner_sub_title_placement !== 1)
                        <h2 class="text-[20px] leading-8 text-primary_orange">{{ $course->dynamicLabel->banner_sub_title }}
                        </h2>
                    @endif
                </div>
                <div class="text-[18px] text-white editor course-banner-copy">
                    {!! demote_page_headings($course->short_description) !!}
                </div>
                <div class="flex gap-4 sm:gap-6 mt-6 md:mt-auto pt-2 pb-1">
                    @if ($course->dynamicLabel->banner_button_1_text && $course->dynamicLabel->banner_button_1_url)
                        <a href="{{ $course->dynamicLabel->banner_button_1_url }}"
                            class="text-center border py-3 md:py-4 px-3 w-full border-primary_orange bg-primary_orange hover:text-dark text-[18px] md:text-[20px] leading-[20px] font-semibold transition-all delay-300 duration-300">
                            {{ $course->dynamicLabel->banner_button_1_text }}
                        </a>
                    @endif
                    @if ($course->dynamicLabel->banner_button_2_text && $course->dynamicLabel->banner_button_2_url)
                        <a href="{{ $course->dynamicLabel->banner_button_2_url }}"
                            class="text-center border py-3 md:py-4 px-3 w-full border-primary_orange hover:bg-primary_orange hover:text-dark text-[18px] md:text-[20px] leading-[20px] font-semibold transition-all delay-300 duration-300">
                            {{ $course->dynamicLabel->banner_button_2_text }}
                        </a>
                    @endif
                </div>

            </div>
            @if($bannerUrl)
            <div class="flex xl:px-0 md:top-0 md:absolute md:right-0 z-10 md:w-[50%] m-0 flex-1 flex-col gap-4 md:h-full pointer-events-none">
                {!! optimized_image_tag($bannerUrl, course_image_alt($course, 'banner_image', $course->dynamicLabel?->banner_title ?? $course->title), [
                    'width' => 1200,
                    'height' => 800,
                    'loading' => 'eager',
                    'class' => 'object-cover h-full md:max-h-full md:w-full md:h-full',
                    'sizes' => '(max-width: 768px) 100vw, 50vw',
                ]) !!}
            </div>
            @endif
        </section>
    @endif

    @if ($course->contact_us_section == 1)
        <section
            id="course-sticky-nav"
            class="flex sticky z-[99] items-center px-4 md:px-8 lg:px-[120px] gap-3 md:gap-[120px] my-0 {{ $course->contact_us_section == 1 ? 'py-0' : 'py-[12px]' }} mt-4 bg-[#000435] hidden lg:block">
            <div class="flex justify-center flex-1 font-ghothic text-[15px] gap-2 md:gap-6 items-center text-white">
                @if (!empty($course->description) && $course->overview_section == 1)
                    <a href="#one" class="underline decoration-crimson hidden sm:block">Overview</a>
                @endif
                <!-- <a href="#two">Who Can Do</a> -->
                @if (!empty($course->eligibility) && $course->eligibility_section === 1)
                    <a href="#three">Eligibility</a>
                @endif
                @if (!$course->courseStructuresFirst->isEmpty())
                    <a href="#four">Course Structure</a>
                @endif
                @if (!$course->courseStructures->isEmpty() && $course->lecture_plan_section == 1)
                    <a href="#lecture-plan">{{ $course->dynamicLabel->lecture_plan ?? 'Lecture Plan' }}</a>
                @endif
                @if ($course->exam_section == 1)
                    <a href="#six">Examination</a>
                @endif
                <!-- <a href="#seven">Faculty</a> -->
                @if (!empty($upcomingAgendas) && $upcomingAgendas->isNotEmpty())
                    <a href="#training-calendar">Training Calendar</a>
                @endif
                @if (!$course->courseFeePackages->isEmpty() && $course->fee_visibility == 1)
                    <a href="#eight">Fee</a>
                @endif
                @if ($course->success_stories == 1)
                    <a href="#nine">Stories
                    </a>
                @endif
                @if ($course->benefits_section == 1)
                    <a href="#ten">Certificate</a>
                @endif
                @if (!$course->courseFaq->isEmpty() && $course->faq_section == 1)
                    <a href="#eleven">FAQs</a>
                @endif
                @if ($course->contact_us_section == 1)
                    <a href="#apply"
                        class="shrink-0 px-6 py-2 inline-flex gap-1 items-center font-ghothic text-[13px]  bg-crimson  text-white hover:bg-primary ">
                        Apply Now
                        <img src="{{ asset('frontend/images/svgs/caret-right.svg') }}" class="w-8 h-8" alt="Next section">
                    </a>
                @endif

            </div>

        </section>
    @endif

    @if ($course->overview_section == 1)
        <section id="one" class="card-hidden bg-[#f4f4f4] px-6 my-0 py-10  md:px-16 lg:px-[120px] overflow-x-hidden">
            <div class="flex flex-col pb-4 w-full max-w-full min-w-0">
                <div class="flex gap-3 items-center justify-center mb-6 ">
                    <div class="bg-yellow w-[50px] h-[2px]"></div>
                    <h2
                        class="text-[20px] sm:text-[24px] text-dark md:text-[32px] font-canela  text-center section-heading">{{ $course->dynamicLabel->overview ?? 'overview' }}</h2>
                    <div class="bg-yellow w-[50px] h-[2px]"></div>
                </div>

                <div class="flex flex-col lg:flex-row-reverse items-stretch lg:items-start gap-x-10 xl:gap-x-16 gap-y-10 w-full max-w-full min-w-0">

                    <div class="flex-1 w-full min-w-0 max-w-full overflow-hidden">
                        @if ($course->overview_video_url)
                            @php

                                $youtubeUrl = $course->overview_video_url;

                                if (
                                    preg_match(
                                        '/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/))([^\?&]+)/',
                                        $youtubeUrl,
                                        $matches,
                                    )
                                ) {
                                    $videoId = $matches[1]; // Extract the video ID from different YouTube URL formats
                                    // Convert to embed URL with autoplay, mute, and controls
                                    $embedUrl =
                                        'https://www.youtube.com/embed/' . $videoId . '?autoplay=1&mute=1&controls=1';
                                } else {
                                    $embedUrl = '';
                                }

                            @endphp

                            @if ($embedUrl)
                                <iframe class="w-full max-w-full min-h-[300px] xl:min-h-[500px] object-cover"
                                    src="{{ $embedUrl }}" frameborder="0"
                                    allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture"
                                    allowfullscreen></iframe>
                            @else
                                <p>Invalid YouTube URL</p>
                            @endif
                        @elseif($course->overview_img && displayable_media_url($course->overview_img))
                            {!! optimized_image_tag(displayable_media_url($course->overview_img), course_image_alt($course, 'overview_img'), [
                                'loading' => 'lazy',
                                'width' => 1200,
                                'height' => 800,
                                'class' => 'w-full max-w-full min-h-[300px] xl:min-h-[500px] object-cover',
                                'sizes' => '(max-width: 1024px) 100vw, 50vw',
                            ]) !!}
                        @else
                            {!! optimized_image_tag(media_url('images/courses/course.png') ?: media_url('admin/courses/course.png'), course_image_alt($course, 'overview_img', $course->title . ' overview'), [
                                'loading' => 'lazy',
                                'width' => 1200,
                                'height' => 800,
                                'class' => 'w-full max-w-full min-h-[300px] xl:min-h-[500px] object-cover',
                                'sizes' => '(max-width: 1024px) 100vw, 50vw',
                            ]) !!}
                        @endif
                        <!-- <img src="{{ asset($course->overview_img ? $course->overview_img : 'admin/courses/course.png') }}" alt=""
                            class="w-full max-w-full min-h-[300px] xl:min-h-[500px] object-cover"> -->
                    </div>

                    <div class="flex-1 w-full min-w-0 max-w-full overflow-hidden">
                        <div class="editor">
                            {!! $course->description !!}
                        </div>


                        @if (!empty($course->offered_by['institute']))
                            <div class="flex flex-col pb-4 items-center text-center">
                                <div class="flex gap-3 items-center justify-center mb-3 mt-3">
                                    <div class="bg-yellow w-[50px] h-[2px]"></div>
                                    <h3
                                        class="font-semibold section-subheading">{{ $course->dynamicLabel->offered_by ?? 'Offered by' }}</h3>
                                    <div class="bg-yellow w-[50px] h-[2px]"></div>
                                </div>
                                <div class="flex flex-col w-full min-w-0 items-center text-center">
                                    <div class="editor text-center">
                                        {!! optional($course->offered_by)['institute'] !!}
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if (!empty($course->offered_by['head_office']))
                            <div class="flex flex-col pb-4 items-center text-center">
                                <div class="flex gap-3 items-center justify-center mb-3 ">
                                    <div class="bg-yellow w-[50px] h-[2px]"></div>
                                    <h3
                                        class="font-semibold section-subheading">{{ $course->dynamicLabel->head_office ?? 'Head office' }}</h3>
                                    <div class="bg-yellow w-[50px] h-[2px]"></div>
                                </div>
                                <div class="flex flex-col w-full min-w-0 items-center text-center">
                                    <div class="editor text-center">
                                        {!! optional($course->offered_by)['head_office'] !!}
                                    </div>
                                </div>
                            </div>
                        @endif
                        @if (!empty($course->offered_by['members']))
                            <div class="flex flex-col pb-4 items-center text-center">
                                <div class="flex gap-3 items-center justify-center mb-3 ">
                                    <div class="bg-yellow w-[50px] h-[2px]"></div>
                                    <h3
                                        class="font-semibold section-subheading">{{ $course->dynamicLabel->members ?? 'Members' }}</h3>
                                    <div class="bg-yellow w-[50px] h-[2px]"></div>
                                </div>
                                <div class="flex flex-col w-full min-w-0 items-center text-center">
                                    <div class="editor text-center">
                                        {!! optional($course->offered_by)['members'] !!}
                                    </div>
                                </div>
                            </div>
                        @endif
                        @if (!empty($course->offered_by['founded_in']))
                            <div class="flex flex-col pb-4 items-center text-center">
                            <div class="flex gap-3 items-center justify-center mb-3 ">
                                <div class="bg-yellow w-[50px] h-[2px]"></div>
                                <h3
                                    class="font-semibold section-subheading">{{ $course->dynamicLabel->founded_in ?? 'Founded in' }}</h3>
                                <div class="bg-yellow w-[50px] h-[2px]"></div>
                            </div>
                            <div class="flex flex-col w-full min-w-0 items-center text-center">
                                <div class="editor text-center">
                                    {!! optional($course->offered_by)['founded_in'] !!}
                                </div>
                            </div>
                            </div>
                        @endif



                    </div>

                </div>

                @if (!empty($course->vision_and_mission))
                    <div class="flex flex-col items-center text-center mt-6">
                    <div class="flex gap-3 items-center justify-center mb-3 ">
                        <div class="bg-yellow w-[50px] h-[2px]"></div>
                        <h3
                            class="font-semibold section-subheading">{{ $course->dynamicLabel->vission_mission ?? 'Vision & mission' }}</h3>
                        <div class="bg-yellow w-[50px] h-[2px]"></div>
                    </div>
                    <div class="flex flex-col w-full min-w-0 items-center text-center">
                        <div class="editor text-center">
                            {!! $course->vision_and_mission !!}
                        </div>
                    </div>
                    </div>
                @endif

            </div>
        </section>
    @endif

    @if (!empty($course->eligibility) && $course->eligibility_section === 1)
        <section id="three" class="card-hidden bg-white px-6 my-0 py-10  md:px-16 lg:px-[120px]">
            <div class="flex gap-3 items-center justify-center mb-4 ">
                <div class="bg-yellow w-[50px] h-[2px]"></div>
                <h2
                    class="text-[20px] sm:text-[24px] text-dark md:text-[32px] font-canela section-heading text-center">{{ $course->dynamicLabel->eligibility ?? 'Eligibility' }}</h2>
                <div class="bg-yellow w-[50px] h-[2px]"></div>
            </div>

            <div class="text-left">
                <div class="editor">
                    {!! $course->eligibility !!}
                </div>
            </div>
        </section>
    @endif

    @if (
        !empty($course->who_can_do['interested_to_learn']) &&
            !empty($course->who_can_do['designation']) &&
            $course->who_can_do_section === 1)
        <section class="card-hidden bg-[#000435] px-6 pb-0 py-8 mb-12 md:px-16 lg:px-[72px]">
            <div class="flex gap-3 items-center justify-center mb-3 ">
                <div class="bg-yellow w-[50px] h-[2px]"></div>
                <h2
                    class="text-[20px] sm:text-[24px] md:text-[32px] font-canela text-white section-heading text-center">{{ $course->dynamicLabel->who_can_do ?? 'Who can do?' }}</h2>
                <div class="bg-yellow w-[50px] h-[2px]"></div>
            </div>

            <div class="card flex flex-col lg:flex-row items-stretch lg:items-start py-6 gap-x-16 gap-y-10 w-full max-w-full">
                <div class="flex-1 w-full min-w-0 max-w-full">
                    <img src="{{ isset($course->dynamicLabel) && $course->dynamicLabel->who_can_do_img ? media_url($course->dynamicLabel->who_can_do_img) : (media_url('images/courses/cma2.jpeg') ?: media_url('admin/courses/cma2.jpeg')) }}"
                        alt="{{ course_image_alt($course, 'who_can_do_img', $course->dynamicLabel?->who_can_do ?? $course->title) }}" class="w-full object-cover min-h-[300px] xl:min-h-[400px]">
                </div>
                <div class="flex-1 w-full min-w-0 max-w-full text-white">

                    <!-- <p class="text-[16px] font-semibold mb-0">{{ $course->dynamicLabel->who_can_do_subh01 ?? 'Anyone who is interested to learn about following concepts can pursue ' . $course->title . ':' }}</p> -->
                    <div class="flex gap-3 items-center justify-center mb-0 ">
                        <div class="bg-yellow w-[50px] h-[2px]"></div>
                        <span
                            class="text-[18px] sm:text-[18px] font-canela text-white  text-center section-subheading">{{ $course->dynamicLabel->who_can_do_subh01 ?? 'anyone who is interested to learn about following concepts can pursue ' . $course->title . ':' }}</span>
                        <div class="bg-yellow w-[50px] h-[2px]"></div>
                    </div>
                    @if (!empty($course->who_can_do['interested_to_learn']))
                        @foreach ($course->who_can_do['interested_to_learn'] ?? [] as $index => $fields)
                            <span class="text-[16px] inline">
                                {{ $fields }}{{ $loop->last ? '.' : ',' }}
                            </span>
                        @endforeach
                    @endif
                    <!-- <p class="text-[16px] font-semibold mt-5 mb-0">{{ $course->dynamicLabel->who_can_do_subh02 ?? 'Individuals with the following occupations or designations:' }}</p> -->
                    <div class="flex gap-3 items-center justify-center mt-8 mb-0">
                        <div class="bg-yellow w-[50px] h-[2px]"></div>
                        <span
                            class="text-[18px] sm:text-[18px] font-canela text-white  text-center section-subheading">{{ $course->dynamicLabel->who_can_do_subh02 ?? 'individuals with the following designations:' }}</span>
                        <div class="bg-yellow w-[50px] h-[2px]"></div>
                    </div>
                    @if (!empty($course->who_can_do['designation']))
                        @foreach ($course->who_can_do['designation'] ?? [] as $index => $data)
                            <span class="text-[16px] inline">
                                {{ $data }}{{ $loop->last ? '.' : ',' }}
                            </span>
                        @endforeach
                    @endif

                </div>
            </div>
        </section>
    @endif


    <section id="four"
        class="card-hidden flex items-stretch justify-center flex-col py-10 px-4 bg-white min-[1200px]:px-[72px] md:px-12 w-full max-w-full overflow-x-hidden">
        <div class="flex items-stretch flex-col gap-2 w-full max-w-full min-w-0">
            @if (!$course->courseStructuresFirst->isEmpty() && $course->course_structure_section == 1)
                <div class="flex gap-3 items-center justify-center w-full mb-2">
                    <div class="bg-yellow w-[50px] h-[2px]"></div>
                    <h3
                        class="text-[20px] sm:text-[24px] text-dark md:text-[32px] font-canela section-heading text-center">
                        {{ $course->dynamicLabel->course_structure ?? 'Course structure' }}</h3>
                    <div class="bg-yellow w-[50px] h-[2px]"></div>
                </div>
                @if (!empty($course->course_structure_overview_first))
                    <div class="text-[16px] editor text-center w-full max-w-3xl mx-auto mb-2">
                        {!! $course->course_structure_overview_first !!}
                    </div>
                @endif
                <div
                    class="grid 
                grid-cols-1 
                @if (count($course->courseStructuresFirst) == 2) md:grid-cols-2 
                @elseif(count($course->courseStructuresFirst) == 3) md:grid-cols-3 
                @elseif(count($course->courseStructuresFirst) >= 4) md:grid-cols-4 @endif
                gap-4 gap-x-4 mt-4 w-full">
                    @foreach ($course->courseStructuresFirst ?? [] as $index => $courseStructure)
                        <div class="flex flex-col gap-0 w-full max-w-[600px] mx-auto">
                            <h2 class="text-[16px] font-semibold text-crimson leading-normal">
                                {{ $courseStructure->title . ' ' . $courseStructure->heading }}
                            </h2>
                            <div class="pb-0 editor">{!! demote_page_headings($courseStructure->overview) !!}</div>

                            <div class="flex  flex-col flex-1 gap-0 justify-start">


                                @foreach ($courseStructure->subHeadingsFirst as $index => $subHeadings)
                                    <div class="flex items-center gap-2 ">
                                        <img src="{{ asset('frontend/images/svgs/tick.svg') }}" class="max-w-8 h-8"
                                            alt="Included">
                                        <p class="text-[16px]">{{ $subHeadings->sub_heading }}</p>
                                    </div>
                                @endforeach

                            </div>

                        </div>
                    @endforeach
                </div>
            @endif
            @if (!$course->courseStructures->isEmpty() && $course->lecture_plan_section == 1)
                <div id="lecture-plan" class="w-full">
                    <div class="flex gap-3 items-center justify-center mb-3 mt-6">
                        <div class="bg-yellow w-[50px] h-[2px]"></div>
                        <h3
                            class="text-[20px] sm:text-[24px] text-dark md:text-[32px] font-canela section-heading text-center">
                            {{ $course->dynamicLabel->lecture_plan ?? 'Lecture plan' }}</h3>
                        <div class="bg-yellow w-[50px] h-[2px]"></div>
                    </div>
                    @if (!empty($course->course_structure_overview))
                        <div class="text-[16px] editor">
                            {!! $course->course_structure_overview !!}
                        </div>
                    @endif
                    <div
                        class="grid grid-cols-1 
                    @if (count($course->courseStructures) == 2) md:grid-cols-2 
                    @elseif(count($course->courseStructures) == 3) md:grid-cols-3
                    @elseif(count($course->courseStructures) >= 4) md:grid-cols-4 @endif gap-4 gap-x-2 mt-4 w-full">
                        @foreach ($course->courseStructures ?? [] as $index => $LecturePlan)
                            <div class="flex flex-col gap-0 bg-[#f5f5f5] py-4 px-4 md:px-4 w-full max-w-[600px] mx-auto">
                                <h2 class="text-[16px] font-semibold text-crimson leading-normal">
                                    {{ $LecturePlan->title . ' ' . $LecturePlan->heading }}
                                </h2>
                                <div class="pb-4">{!! demote_page_headings($LecturePlan->overview) !!}</div>

                                <div class="accordion flex flex-col gap-2 mt-0">
                                    @foreach ($LecturePlan->subHeadings as $index => $subHeadings)
                                        @if ($subHeadings->subHeadingsUnits()->exists())
                                            <div class="accordion-item px-3 py-2 bg-[#ffffff]">
                                                <button
                                                    class="accordion-button hover:underline text-dark flex items-center justify-between"
                                                    aria-expanded="false">
                                                    <p class="mb-0 text-[16px]">{{ $subHeadings->sub_heading }}
                                                        ({{ $subHeadings->subHeadingsUnits->count() }})</p>
                                                </button>
                                                <div class="accordion-content flex flex-col text-dark mt-1"
                                                    aria-hidden="true">
                                                    @foreach ($subHeadings->subHeadingsUnits ?? [] as $index => $subHeadingsUnit)
                                                        <div class="flex items-center gap-2">
                                                            <img src="{{ asset('frontend/images/svgs/tick.svg') }}"
                                                                class="w-8 h-8 hidden md:block" alt="">
                                                            @if ($subHeadingsUnit->thumbnail)
                                                                <a href="{{ $subHeadingsUnit->unit_video }}" target="_blank">
                                                                    <img src="{{ media_url($subHeadingsUnit->thumbnail) }}"
                                                                        class="min-w-8 max-w-8 min-h-8 max-h-8"
                                                                        alt="{{ image_alt(null, ($subHeadingsUnit->name ?? 'Unit') . ' thumbnail') }}">
                                                                </a>
                                                            @endif
                                                            <a href="{{ $subHeadingsUnit->unit_video }}" target="_blank"
                                                                class="text-[14px] md:text-[16px] leading-[18px] md:leading-normal @if ($subHeadingsUnit->unit_video) underline @endif">{{ $subHeadingsUnit->unit_title }}</a>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @else
                                            <p class="px-3 py-2 bg-[#ffffff] text-[16px]">{{ $subHeadings->sub_heading }}</p>
                                        @endif
                                    @endforeach
                                </div>

                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if (should_show_course_image_text_2col_card($course))
                @php
                    $imageTextCard = course_image_text_2col_card($course);
                @endphp
                <x-media-section
                    :id="'course-image-text-2col'"
                    :backgroundColor="$imageTextCard['background_color'] ?? 'transparent'"
                    :contentBackground="$imageTextCard['content_background'] ?? 'transparent'"
                    :color="$imageTextCard['color'] ?? '#000000'"
                    :layout="$imageTextCard['layout'] ?? 'layout-1'"
                    :direction="$imageTextCard['image_placement'] ?? 'left'"
                    :image="media_url($imageTextCard['image'] ?? null)"
                    :title="$imageTextCard['title'] ?? ''"
                    :description="demote_page_headings($imageTextCard['description'] ?? '')"
                    :altText="course_image_alt($course, 'image_text_2col', $imageTextCard['title'] ?? 'Course card')"
                    :link="!empty($imageTextCard['url']) ? $imageTextCard['url'] : null"
                    :buttonText="$imageTextCard['url_text'] ?? 'Learn More'"
                    :urlTarget="$imageTextCard['url_target'] ?? '0'"
                />
            @endif

            @if ($course->custom_videos_section == 1)
                <div class="flex gap-3 items-center justify-center mb-3 mt-6">
                    <div class="bg-yellow w-[50px] h-[2px]"></div>
                    <h3
                        class="text-[20px] sm:text-[24px] text-dark md:text-[32px] font-canela section-heading text-center">
                        {{ $course->dynamicLabel?->custom_videos_heading ?? 'Videos' }}</h3>
                    <div class="bg-yellow w-[50px] h-[2px]"></div>
                </div>
                @if (!empty($course->custom_videos_desc))
                    <div class="text-[16px] editor">
                        {!! $course->custom_videos_desc !!}
                    </div>
                @endif


                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mt-4 w-full items-stretch">

                    @if (!empty($course->custom_videos))
                        @foreach (json_decode($course->custom_videos, true) as $index => $video)
                            <div class="video-item flex flex-col h-full mb-2">

                                <div class="flex gap-2 items-center justify-center mb-2 mt-2 shrink-0"
                                    style="min-height: 4.75rem; height: 4.75rem;">
                                    <div class="bg-yellow w-[16px] sm:w-[24px] h-[2px] shrink-0"></div>
                                    <span class="font-semibold section-subheading text-center text-[13px] sm:text-sm leading-snug"
                                        style="display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;">{{ $video['title'] }}</span>
                                    <div class="bg-yellow w-[16px] sm:w-[24px] h-[2px] shrink-0"></div>
                                </div>
                                @php

                                    $youtubeUrl = $video['path'];

                                    if (
                                        preg_match(
                                            '/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/))([^\?&]+)/',
                                            $youtubeUrl,
                                            $matches,
                                        )
                                    ) {
                                        $videoId = $matches[1]; // Extract the video ID from different YouTube URL formats
                                        // Embed without autoplay so visitors start playback themselves
                                        $embedUrl =
                                            'https://www.youtube.com/embed/' .
                                            $videoId .
                                            '?autoplay=0&mute=0&controls=1&rel=0';
                                    } else {
                                        $embedUrl = ''; // Set empty if URL is invalid
                                    }
                                @endphp

                                @if ($embedUrl)
                                    <div class="relative w-full overflow-hidden bg-black" style="aspect-ratio: 16 / 9;">
                                        <iframe class="absolute top-0 left-0 w-full h-full"
                                            src="{{ $embedUrl }}" frameborder="0" loading="lazy"
                                            allow="accelerometer; encrypted-media; gyroscope; picture-in-picture"
                                            allowfullscreen></iframe>
                                    </div>
                                @else
                                    <p class="text-red-500">Invalid YouTube URL</p>
                                @endif
                            </div>
                        @endforeach
                    @endif

                </div>




            @endif

        </div>
    </section>
    @if ($assignIntructors && count($assignIntructors) > 0)
        <section class="card-hidden px-6 min-[1200px]:px-[72px] mt-10 lg:pt-0 md:px-12 flex flex-col gap-16 w-full my-16">
            <div class="flex gap-3 items-center justify-center pb-4">
                <div class="bg-yellow w-[50px] h-[2px]"></div>
                <h3 class="text-[20px] sm:text-[24px] text-dark md:text-[32px] font-canela section-heading text-center">
                    Instructors</h3>
                <div class="bg-yellow w-[50px] h-[2px]"></div>
            </div>

            @php $instructorCount = count($assignIntructors); @endphp
            <div class="instructor-cards-grid" style="display:grid;gap:2rem;{{ $instructorCount === 1 ? 'grid-template-columns:1fr;' : 'grid-template-columns:repeat(2,minmax(0,1fr));' }}">
                @foreach ($assignIntructors as $instructor)
                    <div class="instructor-card bg-white rounded-2xl overflow-hidden shadow-lg border border-gray-100 w-full"
                         style="display:flex;flex-direction:row;align-items:stretch;">
                        {{-- 1 instructor: 50% image / 50% content.
                             2 instructors: each card half row → ~25% image + ~25% content. --}}
                        <div class="bg-gray-100 overflow-hidden" style="width:50%;flex:0 0 50%;min-width:0;">
                            <img src="{{ displayable_media_url($instructor->image) ?? media_url('/images/profiles/user.png') ?? asset('/images/profiles/user.png') }}"
                                alt="{{ $instructor->name }}"
                                style="width:100%;height:100%;min-height:280px;object-fit:cover;object-position:top;">
                        </div>
                        <div class="flex flex-col gap-3 text-left justify-center" style="width:50%;flex:0 0 50%;min-width:0;padding:1.25rem 1.5rem;">
                            <h3 class="text-xl font-bold text-[#000435]">{{ $instructor->name }}</h3>

                            @if ($instructor->short_description)
                                <div class="text-gray-600 text-sm leading-relaxed">
                                    {!! $instructor->short_description !!}
                                </div>
                            @endif

                            <a href="{{ url('/instructor/' . $instructor->id) }}"
                                target="_blank" rel="noopener"
                                class="mt-2 inline-block text-center py-2 px-4 bg-[#000435] text-white rounded-lg text-sm font-semibold hover:opacity-90 transition"
                                style="align-self:flex-start;">
                                View detailed profile
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
            <style>
                @media (max-width: 767px) {
                    .instructor-cards-grid {
                        grid-template-columns: 1fr !important;
                    }
                    .instructor-card {
                        flex-direction: column !important;
                    }
                    .instructor-card > div {
                        width: 100% !important;
                        flex: 1 1 auto !important;
                    }
                }
            </style>
        </section>
    @endif

    <section id="five" class="card-hidden px-4 min-[1200px]:px-[72px] md:px-12 w-full">

        <div class="flex gap-3 items-center justify-center pb-4">
            <div class="bg-yellow w-[50px] h-[2px]"></div>
            <h3 class="text-[20px] sm:text-[24px] text-dark md:text-[32px] font-canela section-heading text-center">
                {{ $course->dynamicLabel->learning_methodology ?? 'Learning methodology' }}</h3>
            <div class="bg-yellow w-[50px] h-[2px]"></div>
        </div>
        <div class="text-left pb-6 editor">
            {!! $course->dynamicLabel->learning_methodology_overview ?? '' !!}
        </div>
        <div class="grid grid-cols-1 place-content-center md:grid-cols-3 gap-4 gap-x-2 xl:grid-cols-3">

            <div class="relative overflow-hidden group h-[600px] bg-primary">
                <!-- <img src="{{ isset($course->dynamicLabel) && $course->dynamicLabel->practice_session_img ? $course->dynamicLabel->practice_session_img : asset('frontend/images/jpg/practice-session.jpg') }}"
                    class="h-full transition-all delay-300 duration-400 ease-in w-full absolute group-hover:scale-105 object-cover"> -->
                @if (isset($course->dynamicLabel) &&
                        $course->dynamicLabel->lectures_img &&
                        (in_array($course->dynamicLabel->lectures_img_file_type, ['jpg', 'jpeg', 'png', 'gif']) ||
                            ($course->dynamicLabel->lectures_img_file_type === null &&
                                in_array(pathinfo($course->dynamicLabel->lectures_img, PATHINFO_EXTENSION), [
                                    'jpg',
                                    'jpeg',
                                    'png',
                                    'gif',
                                ]))))
                    <img src="{{ media_url($course->dynamicLabel->lectures_img) }}"
                        class="h-full transition-all delay-300 duration-400 ease-in w-full absolute group-hover:scale-105 object-cover"
                        alt="{{ course_image_alt($course, 'lectures_img', $course->dynamicLabel?->lectures ?? 'Lectures') }}">
                    <div class="absolute p-8 z-50 gap-4 flex flex-col justify-end bg-opacity-45 h-full w-full bottom-0">
                        <span
                            class="text-[20px] sm:text-[24px] text-white md:text-[32px] font-canela">{{ $course->dynamicLabel->lectures }}</span>
                        <div class="group-hover:block text-white text-[16px]">
                            {!! $course->dynamicLabel->lectures_des !!}</div>

                    </div>
                    <div
                        class="absolute transition-all duration-400 ease-in bg-gradient-to-b from-transparent to-black min-h-[650px] text-white bottom-0 group-hover:bottom-0 group-hover:min-h-[900px] w-full z-30">
                    </div>
                @elseif(isset($course->dynamicLabel) &&
                        $course->dynamicLabel->lectures_img &&
                        in_array($course->dynamicLabel->lectures_img_file_type, ['mp4', 'webm', 'ogg']))
                    <video
                        class="h-full transition-all delay-300 duration-400 ease-in w-full absolute group-hover:scale-105 object-cover"
                        autoplay="autoplay" muted>
                        <source src="{{ media_url($course->dynamicLabel->lectures_img) }}"
                            type="video/{{ $course->dynamicLabel->lectures_img_file_type }}">
                        Your browser does not support the video tag.
                    </video>
                @else
                    <img src="{{ asset('frontend/images/jpg/practice-session.jpg') }}"
                        class="h-full transition-all delay-300 duration-400 ease-in w-full absolute group-hover:scale-105 object-cover">
                    <div class="absolute p-8 z-50 gap-4 flex flex-col justify-end bg-opacity-45 h-full w-full bottom-0">
                        <span class="text-[20px] sm:text-[24px] text-white md:text-[32px] font-canela">Lectures</span>
                        <p class="group-hover:block text-white text-[16px]">
                            Our lecture plan integrates structured learning with interactive teaching methods, promoting
                            engagement and collaboration. This approach ensures a comprehensive understanding of concepts,
                            fostering critical thinking and practical application in real-world scenarios</p>

                    </div>
                    <div
                        class="absolute transition-all duration-400 ease-in bg-gradient-to-b from-transparent to-black min-h-[650px] text-white bottom-0 group-hover:bottom-0 group-hover:min-h-[900px] w-full z-30">
                    </div>
                @endif


                <!-- <div
                    class="absolute transition-all duration-400 ease-in bg-gradient-to-b from-transparent to-black min-h-[650px] text-white bottom-0 group-hover:bottom-0 group-hover:min-h-[900px] w-full z-30">
                </div> -->

            </div>

            <div class="relative overflow-hidden group h-[600px] bg-primary">

                @if (isset($course->dynamicLabel) &&
                        $course->dynamicLabel->practice_session_img &&
                        (in_array($course->dynamicLabel->practice_session_img_file_type, ['jpg', 'jpeg', 'png', 'gif']) ||
                            ($course->dynamicLabel->practice_session_img_file_type === null &&
                                in_array(pathinfo($course->dynamicLabel->practice_session_img, PATHINFO_EXTENSION), [
                                    'jpg',
                                    'jpeg',
                                    'png',
                                    'gif',
                                ]))))
                    <img src="{{ media_url($course->dynamicLabel->practice_session_img) }}"
                        class="h-full transition-all delay-300 duration-400 ease-in w-full absolute group-hover:scale-105 object-cover"
                        alt="{{ course_image_alt($course, 'practice_session_img', $course->dynamicLabel?->practice_session ?? 'Practice session') }}">
                    <div class="absolute p-8 z-50 gap-4 flex flex-col justify-end bg-opacity-45 h-full w-full bottom-0">
                        <span
                            class="text-[20px] sm:text-[24px] text-white md:text-[32px] font-canela">{{ $course->dynamicLabel->practice_session }}</span>
                        <div class="group-hover:block text-white text-[16px]">
                            {!! $course->dynamicLabel->practice_session_des !!}</div>

                    </div>
                    <div
                        class="absolute transition-all duration-400 ease-in bg-gradient-to-b from-transparent to-black min-h-[650px] text-white bottom-0 group-hover:bottom-0 group-hover:min-h-[900px] w-full z-30">
                    </div>
                @elseif(isset($course->dynamicLabel) &&
                        $course->dynamicLabel->practice_session_img &&
                        in_array($course->dynamicLabel->practice_session_img_file_type, ['mp4', 'webm', 'ogg']))
                    <video
                        class="h-full transition-all delay-300 duration-400 ease-in w-full absolute group-hover:scale-105 object-cover"
                        autoplay="autoplay" muted>
                        <source src="{{ media_url($course->dynamicLabel->practice_session_img) }}"
                            type="video/{{ $course->dynamicLabel->practice_session_img_file_type }}">
                        Your browser does not support the video tag.
                    </video>
                @else
                    <img src="{{ asset('frontend/images/jpg/practice-session.jpg') }}"
                        class="h-full transition-all delay-300 duration-400 ease-in w-full absolute group-hover:scale-105 object-cover">
                    <div class="absolute p-8 z-50 gap-4 flex flex-col justify-end   bg-opacity-45 h-full w-full bottom-0">
                        <span class=" text-[20px] sm:text-[24px] text-white md:text-[32px] font-canela">Practice
                            session</span>
                        <p
                            class="group-hover:block text-white delay-300  text-[16px] transition-all duration-400 ease-in-out">
                            Practice sessions offer hands-on experience through guided exercises, enhancing skills and
                            reinforcing knowledge. This practical approach ensures mastery of concepts, promoting confidence
                            and
                            competence in real-world applications
                        </p>
                    </div>
                    <div
                        class="absolute transition-all duration-400 ease-in bg-gradient-to-b from-transparent to-black min-h-[650px] text-white bottom-0 group-hover:bottom-0 group-hover:min-h-[900px] w-full z-30">
                    </div>
                @endif

            </div>

            <div class="relative overflow-hidden group h-[600px] bg-primary">

                @if (isset($course->dynamicLabel) &&
                        $course->dynamicLabel->mock_examination_img &&
                        (in_array($course->dynamicLabel->mock_examination_img_file_type, ['jpg', 'jpeg', 'png', 'gif']) ||
                            ($course->dynamicLabel->mock_examination_img_file_type === null &&
                                in_array(pathinfo($course->dynamicLabel->mock_examination_img, PATHINFO_EXTENSION), [
                                    'jpg',
                                    'jpeg',
                                    'png',
                                    'gif',
                                ]))))
                    <img src="{{ media_url($course->dynamicLabel->mock_examination_img) }}"
                        class="h-full transition-all delay-300 duration-400 ease-in w-full absolute group-hover:scale-105 object-cover"
                        alt="{{ course_image_alt($course, 'mock_examination_img', $course->dynamicLabel?->mock_examination ?? 'Mock examination') }}">
                    <div class="absolute p-8 z-50 gap-4 flex flex-col justify-end bg-opacity-45 h-full w-full bottom-0">
                        <span
                            class="text-[20px] sm:text-[24px] text-white md:text-[32px] font-canela">{{ $course->dynamicLabel->mock_examination }}</span>
                        <div class=" group-hover:block text-white text-[16px]">
                            {!! $course->dynamicLabel->mock_examination_description !!}</div>

                    </div>
                    <div
                        class="absolute transition-all duration-400 ease-in bg-gradient-to-b from-transparent to-black min-h-[650px] text-white bottom-0 group-hover:bottom-0 group-hover:min-h-[900px] w-full z-30">
                    </div>
                @elseif(isset($course->dynamicLabel) &&
                        $course->dynamicLabel->mock_examination_img &&
                        in_array($course->dynamicLabel->mock_examination_img_file_type, ['mp4', 'webm', 'ogg']))
                    <video
                        class="h-full transition-all delay-300 duration-400 ease-in w-full absolute group-hover:scale-105 object-cover"
                        autoplay="autoplay" muted>
                        <source src="{{ media_url($course->dynamicLabel->mock_examination_img) }}"
                            type="video/{{ $course->dynamicLabel->mock_examination_img_file_type }}">
                        Your browser does not support the video tag.
                    </video>
                @else
                    <img src="{{ asset('frontend/images/jpg/MockExamination.jpg') }}"
                        class="h-full transition-all delay-300 duration-400 ease-in w-full absolute group-hover:scale-105 object-cover">
                    <div class="absolute p-8 z-50 gap-4 flex flex-col justify-end   bg-opacity-45 h-full w-full bottom-0">
                        <span class=" text-[20px] sm:text-[24px] text-white md:text-[32px] font-canela">Mock
                            examination</span>
                        <p class="group-hover:block text-white text-[16px]">Mock examinations simulate real test
                            conditions, providing valuable practice and assessment. This helps identify strengths and
                            weaknesses, ensuring thorough preparation and boosting confidence for actual exams
                        </p>
                    </div>
                    <div
                        class="absolute transition-all duration-400 ease-in bg-gradient-to-b from-transparent to-black min-h-[650px] text-white bottom-0 group-hover:bottom-0 group-hover:min-h-[900px] w-full z-30">
                    </div>
                @endif


                <!-- <div
                    class="absolute transition-all duration-400 ease-in bg-gradient-to-b from-transparent to-black min-h-[650px] text-white bottom-0 group-hover:bottom-0 group-hover:min-h-[900px] w-full z-30">
                </div> -->
            </div>

        </div>

    </section>

    @if ($course->performance_standard_section === 1)
        <section class="card-hidden px-6 lg:px-[72px] bg-crimson mb-8 mt-8 py-8">
            <div class="flex gap-3 items-center justify-center pb-4">
                <div class="bg-yellow w-[50px] h-[2px]"></div>
                <h3 class="text-[20px] sm:text-[24px] text-white md:text-[32px] font-canela section-heading text-center">
                    {{ $course->performance_standard_heading ?? "berkeley's performance standards" }}</h3>
                <div class="bg-yellow w-[50px] h-[2px]"></div>
            </div>
            @if ($course->performance_standard_description)
                <div class="text-left pb-6 text-white editor">
                    {!! $course->performance_standard_description !!}
                </div>
            @else
                <div class="text-left pb-6 text-white editor">
                    <p>Evaluates and ensure the quality of the training program and all its deliverables. &nbsp;This is
                        measured through the following indicators:<br>‣ Instructors' experience and style in presenting and
                        explaining topics.<br>‣ Variety and balance of teaching methods (such as discussions, case studies,
                        mock exams and videos) used in the course to ensure retention and to match the learning
                        objectives.<br>‣ Level of interactivity.<br>‣ Feedback from program participants<br>‣ Full
                        compliance with Institute standards and guidelines for preparation and study requirements and
                        methodology.<br>‣ Progress reports from the training program provider.</p>
                </div>
            @endif
        </section>
    @endif

    <!-- hide but useful start -->
    {{-- <section class="card-hidden px-6 lg:px-[72px] bg-[#0E0E0E] mb-0 mt-8">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 gap-y-12 w-full py-24">
        <!-- Card 1 -->
        <div class="flex flex-col items-start gap-4 text-center">
            <img src="{{ asset('frontend/images/svgs/inperson.svg') }}" alt="In-person classes" class="mx-auto">
            <h3 class="mx-auto font-bold text-[24px] lg:text-[32px] text-white whitespace-nowrap">In-person Classes</h3>
            <p class="font-semibold text-[16px] md:text-[18px] text-white flex-1">Hosted in modern, comfortable facilities, providing a collaborative and engaging learning environment.</p>
        </div>
        <!-- Card 2 -->
        <div class="flex flex-col items-start gap-4 text-center">
            <img src="{{ asset('frontend/images/svgs/onlineclass.svg') }}" alt="Live online classes" class="mx-auto">
            <h3 class="mx-auto font-bold text-[24px] lg:text-[32px] text-white whitespace-nowrap">Live Online Classes</h3>
            <p class="font-semibold text-[16px] md:text-[18px] text-white flex-1">Provides an engaging experience, enabling you to attend classes from anywhere in the world.</p>
        </div>
        <!-- Card 3 -->
        <div class="flex flex-col items-start gap-4 text-center">
            <img src="{{ asset('frontend/images/svgs/packages.svg') }}" alt="Self-paced packages" class="mx-auto">
            <h3 class="mx-auto font-bold text-[24px] lg:text-[32px] text-white whitespace-nowrap">Self-paced Packages</h3>
            <p class="font-semibold text-[16px] md:text-[18px] text-white flex-1">Offers flexible, self-paced packages, allowing you to learn at your own convenience from anywhere in the world.</p>
        </div>
    </div>
</section> --}}
    <!-- hide but useful start -->

    @if ($course->exam_section == 1)
        <section id="six"
            class="card-hidden flex items-stretch justify-center flex-col mt-12 bg-[#f5f5f5] px-6 pb-12 min-[1200px]:px-[72px] md:px-12 w-full max-w-full overflow-x-hidden">
            <div class="flex items-stretch flex-col gap-2 w-full max-w-full">
                <div class="flex gap-3 items-center justify-center my-8">
                    <div class="bg-yellow w-[50px] h-[2px]"></div>
                    <h3
                        class="text-[20px] sm:text-[24px] text-dark md:text-[32px] font-canela section-heading text-center">
                        {{ $course->dynamicLabel->exam_information ?? 'what are the exam information?' }}</h3>
                    <div class="bg-yellow w-[50px] h-[2px]"></div>
                </div>

                <div class="flex flex-col lg:flex-row-reverse items-start gap-x-12 gap-y-10 w-full max-w-full">

                    <div class="flex-1 w-full min-w-0 max-w-full">
                        @if (isset($course->dynamicLabel) && $course->dynamicLabel->exam_information_section_video_url)
                            @php

                                $youtubeUrl = $course->dynamicLabel->exam_information_section_video_url;

                                if (
                                    preg_match(
                                        '/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/))([^\?&]+)/',
                                        $youtubeUrl,
                                        $matches,
                                    )
                                ) {
                                    $videoId = $matches[1]; // Extract the video ID from different YouTube URL formats
                                    // Convert to embed URL with autoplay, mute, and controls
                                    $embedUrl =
                                        'https://www.youtube.com/embed/' . $videoId . '?autoplay=1&mute=1&controls=1';
                                } else {
                                    $embedUrl = '';
                                }
                            @endphp

                            @if ($embedUrl)
                                <iframe class="w-full max-w-full min-h-[300px] xl:min-h-[500px] object-cover"
                                    src="{{ $embedUrl }}" frameborder="0"
                                    allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture"
                                    allowfullscreen></iframe>
                            @else
                                <p>Invalid YouTube URL</p>
                            @endif
                        @elseif(isset($course->dynamicLabel) && $course->dynamicLabel->exam_information_section_img)
                            <img src="{{ media_url($course->dynamicLabel->exam_information_section_img) }}" alt="{{ course_image_alt($course, 'exam_information_section_img', $course->dynamicLabel?->exam_information_section ?? $course->title) }}"
                                class="w-full max-w-full min-h-[300px] xl:min-h-[500px] object-cover">
                        @else
                            <img src="{{ media_url('images/courses/cma1.jpeg') ?: media_url('admin/courses/cma1.jpeg') }}" alt="{{ course_image_alt($course, 'exam_information_section_img', $course->title . ' exam information') }}"
                                class="w-full max-w-full min-h-[300px] xl:min-h-[500px] object-cover">
                        @endif
                        <!-- <img src="{{ isset($course->dynamicLabel) && $course->dynamicLabel->exam_information_section_img ? media_url($course->dynamicLabel->exam_information_section_img) : asset('admin/courses/cma1.jpeg') }}" alt=""
                            class="w-full max-w-full min-h-[300px] xl:min-h-[500px] object-cover"> -->
                    </div>
                    <div class="flex-1 w-full min-w-0 max-w-full">
                        <div class="editor pb-4">
                            {!! $course->exam_info_custom_01 !!}
                        </div>
                        @php

                            $allEmpty = true;
                            foreach ($course->courseStructuresFirst as $courseStructure) {
                                if (!empty($courseStructure->exam_format) || !empty($courseStructure->exam_duration)) {
                                    $allEmpty = false;
                                    break;
                                }
                            }

                        @endphp
                        @if (
                            !$allEmpty ||
                                (!empty($course->course_exam_format_duration_overview) &&
                                    $course->course_exam_format_duration_overview !== null))
                            <div class="flex gap-3 items-center justify-start">
                                <div class="bg-yellow w-[50px] h-[2px]"></div>
                                <span
                                    class="font-semibold section-subheading text-left">{{ $course->dynamicLabel->exam_format_duration ?? 'Exam format & duration' }}</span>
                                <div class="bg-yellow w-[50px] h-[2px]"></div>
                            </div>
                            <div class="text-[16px] mt-4 editor">
                                {!! $course->course_exam_format_duration_overview !!}
                            </div>


                            @if (!$allEmpty)
                                <div class="table-scroll table-scroll-desktop">
                                <table class="course-detail-table bg-white border border-gray-200 mt-2 w-full">
                                    <thead>
                                        <tr class="bg-gray-50">
                                            <th class="p-2 border-b">
                                                {{ $course->dynamicLabel->exam_format_duration_01 ?? 'Part/Module' }}</th>
                                            <th class="p-2 border-b">
                                                {{ $course->dynamicLabel->exam_format_duration_02 ?? 'Exam format' }}</th>
                                            <th class="p-2 border-b">
                                                {{ $course->dynamicLabel->exam_format_duration_03 ?? 'Exam duration' }}
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($course->courseStructuresFirst ?? [] as $index => $courseStructure)
                                            @if (empty($courseStructure->exam_format) && empty($courseStructure->exam_duration))
                                                @continue
                                            @endif
                                            <tr class="bg-gray-50 text-[16px]">
                                                <td class="py-2 px-4 border-b ">
                                                    <div class="text-[16px]">
                                                        {{ $courseStructure->title . ' ' . $courseStructure->heading }}</div>
                                                </td>
                                                <td class="py-2 px-4 border-b">
                                                    <div class="text-[16px] editor">{!! $courseStructure->exam_format !!}</div>
                                                </td>
                                                <td class="py-2 px-4 border-b">
                                                    <div class="text-[16px] editor">{!! $courseStructure->exam_duration !!}</div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                </div>

                                <div class="exam-format-cards">
                                    @foreach ($course->courseStructuresFirst ?? [] as $index => $courseStructure)
                                        @if (empty($courseStructure->exam_format) && empty($courseStructure->exam_duration))
                                            @continue
                                        @endif
                                        <div class="exam-format-card">
                                            <div class="exam-format-card__label">{{ $course->dynamicLabel->exam_format_duration_01 ?? 'Part/Module' }}</div>
                                            <div class="exam-format-card__title">{{ $courseStructure->title . ' ' . $courseStructure->heading }}</div>
                                            @if (!empty($courseStructure->exam_format))
                                                <div class="exam-format-card__block">
                                                    <div class="exam-format-card__label">{{ $course->dynamicLabel->exam_format_duration_02 ?? 'Exam format' }}</div>
                                                    <div class="text-[15px] leading-relaxed editor">{!! $courseStructure->exam_format !!}</div>
                                                </div>
                                            @endif
                                            @if (!empty($courseStructure->exam_duration))
                                                <div class="exam-format-card__block">
                                                    <div class="exam-format-card__label">{{ $course->dynamicLabel->exam_format_duration_03 ?? 'Exam duration' }}</div>
                                                    <div class="text-[15px] leading-relaxed editor">{!! $courseStructure->exam_duration !!}</div>
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        @endif
                        @if (!empty($course->exam_dates))
                            <div class="flex gap-3 items-center justify-start mt-10">
                                <div class="bg-yellow w-[50px] h-[2px]"></div>
                                <span
                                    class="font-semibold section-subheading text-left">{{ $course->dynamicLabel->exam_dates ?? 'exam dates' }}</span>
                                <div class="bg-yellow w-[50px] h-[2px]"></div>
                            </div>
                            <div class="text-[16px] pt-4 editor">{!! $course->exam_dates !!}</div>
                        @endif

                        @if (!empty($course->exam_reg_deadline))
                            <div class="flex gap-3 items-center justify-start mt-10">
                                <div class="bg-yellow w-[50px] h-[2px]"></div>
                                <span
                                    class="font-semibold section-subheading text-left">{{ $course->dynamicLabel->exam_dates_registration ?? 'Exam registration deadline' }}</span>
                                <div class="bg-yellow w-[50px] h-[2px]"></div>
                            </div>
                            <div class="text-[16px] pt-4 editor">{!! $course->exam_reg_deadline !!}</div>
                        @endif

                    </div>

                </div>


                @if (!empty($course->exam_passing_criteria))
                    <div class="flex gap-3 items-center justify-start mt-8">
                        <div class="bg-yellow w-[50px] h-[2px]"></div>
                        <span
                            class="font-semibold section-subheading text-left">{{ $course->dynamicLabel->passing_criteria ?? 'Passing criteria' }}</span>
                        <div class="bg-yellow w-[50px] h-[2px]"></div>
                    </div>
                    <span class="text-[16px] mt-0 mb-4 editor">{!! $course->exam_passing_criteria !!}</span>
                @endif

                @if (!empty($course->exam_location_paragraph) || !empty($course->exam_location))
                    <div class="flex gap-3 items-center justify-start pt-[16px]">
                        <div class="bg-yellow w-[50px] h-[2px]"></div>
                        <span
                            class="font-semibold section-subheading text-left">{{ $course->dynamicLabel->exam_location ?? 'Exam locations' }}</span>
                        <div class="bg-yellow w-[50px] h-[2px]"></div>
                    </div>

                    <div class="text-[16px] mb-2 editor">
                        {!! $course->exam_location_paragraph !!}
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 xl:grid-cols-6 gap-y-4 w-full">
                        @foreach ($course->exam_location ?? [] as $index => $data)
                            <div class="flex items-center gap-2">
                                <img src="{{ asset('frontend/images/svgs/tick.svg') }}" class="w-8 h-8" alt="">
                                <span class="text-[16px] max-w-[420px]">{{ $data }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

            </div>


        </section>
    @endif

    @if (!empty($upcomingAgendas) && $upcomingAgendas->isNotEmpty())
        <section id="training-calendar" class="flex flex-col items-center py-12 px-6 sm:px-12 lg:px-16 bg-white">
            <div class="flex flex-col items-center gap-2 mb-8 w-full max-w-[1100px] mx-auto">
                <div class="flex gap-3 items-center">
                    <div class="bg-yellow w-12 h-[2px]"></div>
                    <span class="text-[22px] sm:text-[28px] md:text-[34px] text-[#000435] font-canela tracking-wide">
                        Training Calendar
                    </span>
                    <div class="bg-yellow w-12 h-[2px]"></div>
                </div>
            </div>

            <div class="w-full max-w-[1100px] mx-auto grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach ($upcomingAgendas as $agenda)
                    <div class="border border-gray-200 rounded-lg bg-white px-4 py-3 flex flex-col gap-1.5 shadow-sm">
                        <div>
                            <h3 class="font-semibold text-[#000435] text-sm leading-snug">
                                {{ $agenda->subject ?: $course->title }}
                            </h3>
                            @if ($agenda->description)
                                <div class="text-gray-600 text-xs mt-0.5 leading-snug">{!! $agenda->description !!}</div>
                            @endif
                        </div>

                        <p class="text-xs text-gray-700 leading-snug m-0">
                            <strong>Delivery:</strong> {{ $agenda->delivery_type_label }}
                            <span class="text-gray-300 mx-1.5">|</span>
                            <strong>Location:</strong> {{ $agenda->country?->name ?: 'International' }}{{ $agenda->city ? ', ' . $agenda->city : '' }}
                        </p>
                        <p class="text-xs text-gray-600 leading-snug m-0">
                            <strong>Dates:</strong>
                            Start {{ \Carbon\Carbon::parse($agenda->from)->format('d M Y') }}
                            – End {{ \Carbon\Carbon::parse($agenda->to)->format('d M Y') }}
                        </p>

                        <div class="mt-1 flex flex-wrap gap-2">
                            @if (!$course->courseFeePackages->isEmpty() && $course->fee_visibility == 1)
                                <a href="#eight"
                                   class="border px-3 py-1 border-[#000435] bg-[#000435] text-white rounded uppercase text-center text-[11px] font-semibold leading-none">
                                    Enroll
                                </a>
                            @endif
                            <a href="{{ $course->contact_us_section == 1 ? '#apply' : route('contact') }}"
                               class="border px-3 py-1 border-[#000435] bg-white text-[#000435] rounded uppercase text-center text-[11px] font-semibold leading-none">
                                Enquire
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

    @endif

    @if (!$course->courseFeePackages->isEmpty() && $course->fee_visibility == 1)
        <section id="eight" class="flex flex-col items-center bg-[#000435] py-12 px-6 sm:px-12 lg:px-16">

            <!-- Section Heading -->
            <div class="flex flex-col items-center gap-2 mb-10">
                <div class="flex gap-3 items-center">
                    <div class="bg-yellow w-12 h-[2px]"></div>
                    <span class="text-[22px] sm:text-[28px] md:text-[34px] text-white font-canela tracking-wide">
                        {{ $course->dynamicLabel?->fee_strucutre ?? 'Fee Structure' }}
                    </span>
                    <div class="bg-yellow w-12 h-[2px]"></div>
                </div>
            </div>

            <!-- Pricing Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 w-full max-w-[1400px]">

                @foreach ($course->courseFeePackages as $index => $package)
                    @if ($package->showonwebsite == 1)
                        @php($price = format_package_price($package->price, $package->currency))
                        <div
                            class="relative group bg-white flex flex-col p-6 text-center rounded-2xl shadow-lg border border-gray-100 
                        hover:shadow-2xl hover:border-yellow transition duration-300 ease-in-out w-full max-w-sm mx-auto">

                            <!-- Package Title -->
                            <h3 class="mb-3 text-2xl font-bold text-[#000435] min-h-[50px] leading-tight break-words">
                                {{ $package->package_name }}
                            </h3>

                            <!-- Price -->
                            <div class="flex justify-center items-baseline mb-2">
                                <span class="text-2xl font-bold text-[#000435] leading-tight">
                                    {{ $price['display'] }}
                                </span>
                            </div>

                            <!-- Short Description -->
                            @if ($package->short_description)
                                <p class="text-gray-600 mb-4 leading-relaxed text-sm sm:text-base">
                                    {{ $package->short_description }}
                                </p>
                            @endif

                            @if ($package->key_point)
                                <div class="mb-4">
                                    @foreach (explode(',', $package->key_point) as $point)
                                        <span
                                            class="bg-yellow text-[#000435] text-xs sm:text-sm font-bold py-1 px-3 rounded-full shadow-md">{{ $point }}</span>
                                    @endforeach
                                </div>
                            @endif

                            <!-- Divider -->
                            <div class="w-full h-[2px] bg-yellow mb-3"></div>

                            <!-- Features -->
                            @if ($package->package_feature)
                                <ul class="mb-6 space-y-1 text-left px-2">
                                    @foreach ($package->package_feature as $data)
                                        <li class="flex items-start gap-2">
                                            <img src="{{ asset('frontend/images/svgs/tick.svg') }}"
                                                class="w-4 h-4 mt-0.5 shrink-0" alt="">
                                            <span
                                                class="text-gray-700 text-sm sm:text-base leading-tight min-w-0 flex-1 break-words">{{ $data }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif

                            <!-- CTA Button -->
                            <form method="POST" action="{{ route('cart.create') }}" class="mt-auto">
                                @csrf
                                <input type="hidden" name="package_id" value="{{ $package->id }}">
                                <button type="submit"
                                    class="w-full py-3 bg-[#000435] text-white font-semibold rounded-xl 
                                    hover:bg-yellow hover:text-[#000435] transition duration-300 transform hover:scale-105">
                                    Add To Cart
                                </button>
                            </form>
                        </div>
                    @endif
                @endforeach

            </div>

        </section>
    @endif

    @if ($course->success_stories == 1)
        <section id="nine" class="card-hidden px-6 min-[1200px]:px-[72px] mb-8 mt-8 show">
            <div class="flex flex-col sm:flex-row sm:items-stretch gap-8 lg:gap-10">
                {{-- Left: image --}}
                <div class="sm:w-5/12 lg:w-1/2 shrink-0 overflow-hidden rounded-xl bg-gray-100">
                    <img src="{{ isset($course->dynamicLabel) && $course->dynamicLabel->learner_stories_img
                        ? media_url($course->dynamicLabel->learner_stories_img)
                        : asset('frontend/images/jpg/sheikh.jpg') }}"
                        class="w-full h-full min-h-[320px] sm:min-h-full object-cover object-top"
                        loading="lazy" width="1200" height="800"
                        alt="{{ course_image_alt($course, 'learner_stories_img', $course->dynamicLabel?->success_stories ?? 'Learner stories') }}">
                </div>

                {{-- Right: title, quote, benefits, link --}}
                <div class="sm:w-7/12 lg:w-1/2 flex flex-col gap-4 min-w-0">
                    <h2 class="font-canela text-[26px] md:text-[32px] lg:text-[36px] text-dark leading-tight">
                        {{ $course->dynamicLabel->success_stories ?? 'Success Stories' }}
                    </h2>

                    @if (!empty($course->dynamicLabel?->alumni_benefits))
                        <div class="editor text-[16px] leading-relaxed text-gray-800 border-l-4 border-primary_orange pl-4">
                            {!! $course->dynamicLabel->alumni_benefits !!}
                        </div>
                    @endif

                    @if (empty($course->alumni_benefits_description))
                        <div class="flex flex-col gap-3">
                            <h3 class="font-semibold text-[18px] text-dark">Alumni Benefits</h3>
                            <div class="flex items-start gap-3">
                                <img src="{{ asset('frontend/images/svgs/tick.svg') }}" class="w-8 h-8 shrink-0 mt-0.5" alt="" />
                                <p class="text-[16px] leading-relaxed min-w-0">Exclusive Networking Events: Access invitations to industry-leading events and thought-leadership gatherings featuring renowned speakers.</p>
                            </div>
                            <div class="flex items-start gap-3">
                                <img src="{{ asset('frontend/images/svgs/tick.svg') }}" class="w-8 h-8 shrink-0 mt-0.5" alt="" />
                                <p class="text-[16px] leading-relaxed min-w-0">Monthly Updates: Stay informed with a newsletter highlighting the latest research, events, and activities from the school.</p>
                            </div>
                            <div class="flex items-start gap-3">
                                <img src="{{ asset('frontend/images/svgs/tick.svg') }}" class="w-8 h-8 shrink-0 mt-0.5" alt="" />
                                <p class="text-[16px] leading-relaxed min-w-0">LinkedIn Community Access: Join the Executive Education LinkedIn group for networking and professional development opportunities.</p>
                            </div>
                            <div class="flex items-start gap-3">
                                <img src="{{ asset('frontend/images/svgs/tick.svg') }}" class="w-8 h-8 shrink-0 mt-0.5" alt="" />
                                <p class="text-[16px] leading-relaxed min-w-0">Educational Discounts: Enjoy a 20% discount on open-enrollment programs and access to workshops focused on emerging trends.</p>
                            </div>
                            <div class="flex items-start gap-3">
                                <img src="{{ asset('frontend/images/svgs/tick.svg') }}" class="w-8 h-8 shrink-0 mt-0.5" alt="" />
                                <p class="text-[16px] leading-relaxed min-w-0">Global Alumni Network: Connect with a diverse alumni community through the Berkeley School’s online network and engage in country and interest groups.</p>
                            </div>
                        </div>
                    @else
                        <div class="editor text-[16px] leading-relaxed min-w-0">
                            {!! $course->alumni_benefits_description !!}
                        </div>
                    @endif

                    @if (!empty($course->dynamicLabel?->success_stories_link) && $course->dynamicLabel->success_stories_link !== 'javascript:void(0)')
                        <a href="{{ $course->dynamicLabel->success_stories_link }}" class="inline-flex items-center gap-2 mt-2 text-primary font-semibold hover:underline" target="_blank" rel="noopener">
                            <span>{{ $course->dynamicLabel->success_stories_link_text ?? 'Visit our Alumni' }}</span>
                            <img src="{{ asset('frontend/images/svgs/arrow-right.svg') }}" class="w-5 h-3" alt="">
                        </a>
                    @endif
                </div>
            </div>
        </section>
    @endif


    @if ($course->career_path_section == 1)
        <section class="card-hidden px-6  lg:px-[48px]  mb-8 show">
            <div class="flex flex-col gap-5 xl:gap-0 lg:flex-row items-stretch  gap-y-10 min-h-[645px]">

                <div class="relative flex justify-center items-center py-4 xl:bg-[#f0f6ff] w-full basis-full">
                    <div
                        class="flex-1 xl:px-8 bg-white w-full max-w-full min-w-0 xl:py-2 min-[1340px]:py-8 my-2 xl:relative xl:right-0 gap-2 flex flex-col">

                        <div class="flex gap-3 items-center">
                            <div class="bg-yellow w-[50px] h-[2px]"></div>
                            <h3
                                class="text-[20px] sm:text-[24px] text-dark md:text-[32px] font-canela section-heading text-center sm:text-left">
                                {{ $course->dynamicLabel->career_path_heading ?? 'how the ' . $course->title . ' serves your career path' }}
                            </h3>
                            <div class="bg-yellow w-[50px] h-[2px]"></div>
                        </div>
                        <div class="flex flex-col gap-2">
                            <p class="text-[16px] mb-0 editor">{!! $course->career_path !!}</p>
                        </div>
                    </div>
                </div>

                <div class="flex-1 w-full basis-full">
                    <img src="{{ isset($course->dynamicLabel) && $course->dynamicLabel->career_path_section_img ? media_url($course->dynamicLabel->career_path_section_img) : (media_url('images/courses/cma2.jpeg') ?: media_url('admin/courses/cma2.jpeg')) }}"
                        alt="{{ course_image_alt($course, 'career_path_section_img', $course->dynamicLabel?->career_path_section ?? 'Career path') }}" class="w-full h-full object-cover">
                </div>
            </div>
        </section>
    @endif

    @if ($course->custom_section_01 == 1)
        <section class="card-hidden px-6 lg:px-[72px] bg-crimson mb-0 mt-8 py-8">
            <div class="flex gap-3 items-center justify-center pb-4">
                <div class="bg-yellow w-[50px] h-[2px]"></div>
                <h3 class="text-[20px] sm:text-[24px] text-white md:text-[32px] font-canela section-heading text-center">
                    {{ $course->dynamicLabel->custom_section_01 ?? 'custom section 01' }}</h3>
                <div class="bg-yellow w-[50px] h-[2px]"></div>
            </div>

            <div class="text-left pb-6 text-white editor">
                {!! $course->custom_section_01_description !!}
            </div>

        </section>
    @endif

    @if ($course->benefits_section == 1)
        <section id="ten"
            class="card-hidden flex items-center justify-center flex-col py-12  bg-[#f5f5f5] px-4 md:px-8 lg:px-[140px]">
            <div class="flex gap-3 items-center">
                <div class="bg-yellow w-[50px] h-[2px]"></div>
                <h3 class="text-[20px] sm:text-[24px] text-dark md:text-[32px] font-canela section-heading">
                    {{ $course->dynamicLabel->what_you_earn ?? 'what you earn' }}
                </h3>
                <div class="bg-yellow w-[50px] h-[2px]"></div>
            </div>
            <p class="text-[16px] mt-3">
                {!! $course->dynamicLabel->what_you_earn_des ??
                    'You will get a certificate of completion, which is highly reputed and accepted by
                            employers.' !!}</p>
            <div class="max-w-[900px]">
                <div class="flex flex-col lg:flex-row gap-8 lg:gap-16 pt-6 w-full max-w-full">
                    <div class="flex items-center justify-center md:justify-start shrink-0">
                        <img src="{{ isset($course->dynamicLabel) && $course->dynamicLabel->what_you_earn_img ? media_url($course->dynamicLabel->what_you_earn_img) : asset('frontend/images/jpg/Berkeley-Square-School-of-Arts-Certificate.jpg') }}"
                            alt="{{ course_image_alt($course, 'what_you_earn_img', $course->dynamicLabel?->what_you_earn ?? 'Certificate') }}"
                            class="w-full max-w-[275px] h-auto max-h-[350px] object-contain transition-all hover:scale-110 ease-in duration-200 delay-100">
                    </div>

                    <div class="flex-1 w-full min-w-0 max-w-full">
                        <div class="flex flex-col gap-2">
                            @foreach ($course->benifits ?? [] as $index => $data)
                                <div class="flex flex-row justify-between gap-4">
                                    <div class="flex gap-2 flex-col">
                                        <div class="flex gap-1 flex-col">
                                            <h3 class="font-semibold">{!! $data['title'] !!}</h3>
                                            <div class="w-[80px] h-[2px] bg-yellow"></div>
                                            <div class="text-[16px] editor">{!! $data['description'] !!}</div>
                                        </div>
                                    </div>
                                </div>
                                <!-- <div class="w-full bg-primary h-[1px]"></div> -->
                            @endforeach

                        </div>
                    </div>
                </div>
            </div>


        </section>
    @endif

    @if (!$course->relatedCourses->isEmpty())
        <section class="card-hidden px-4 bg-[#eeeeee]   py-[44px] min-[1200px]:px-[72px]">

            <div class="flex gap-3 items-center w-full justify-center">
                <div class="bg-yellow w-[50px] h-[2px]"></div>
                <h3 class="text-[20px] sm:text-[24px] text-dark md:text-[32px] font-canela section-heading">
                    {{ $course->dynamicLabel?->related_courses ?? 'Related courses' }}</h3>
                <div class="bg-yellow w-[50px] h-[2px]"></div>
            </div>

            <div
                class="grid grid-cols-1  w-full min-[550px]:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3 place-content-between pt-8">

                @foreach ($course->relatedCourses as $key => $related_course)
                    <div class="flex flex-col row-span-1  w-full  border rounded overflow-hidden bg-white p-[20px]">

                        <div class="flex flex-col gap-2 ">
                            <a href="{{ route('course.details', $related_course->slug) }}"
                                class=" text-[20px] capitalize min-h-[52px]"
                                target="_blank">{{ $related_course->title }}</a>
                            <div class="bg-yellow w-[50px] h-[2px]"></div>
                            <div class="text-[16px] min-h-[195px] max-h-[195px]" style="overflow:hidden;">
                                {!! $related_course->short_description !!}</div>
                            <a href="{{ route('course.details', $related_course->slug) }}"
                                class="mt-auto w-full gap-2 shadow capitalize p-2 bg-[#000435] text-white text-center"
                                target="_blank">Read More</a>
                        </div>


                    </div>
                @endforeach

            </div>

        </section>
    @endif

    @if (!$course->courseFaq->isEmpty() && $course->faq_section == 1)
        <section id="eleven"
            class="card-hidden faq flex flex-col px-4 bg-[#000435] py-[44px] items-center min-[1200px]:px-[72px]" style="margin-bottom: 0px !important;">
            <div class="max-w-[900px]">
                <div class="flex gap-3 items-center justify-center border-white border-b pb-3 w-full">
                    <div class="bg-yellow w-[50px] h-[2px]"></div>
                    <h2
                        class="text-[20px] sm:text-[24px] text-white md:text-[32px] font-canela section-heading text-center">
                        {{ $course->dynamicLabel?->faq_heading ?? 'FAQ: ' . $course->title }}</h2>
                    <div class="bg-yellow w-[50px] h-[2px]"></div>
                    <!-- <a href="#" class="text-[24px] text-white hover:underline">All FAQs</a> -->
                </div>
                <div class="accordion flex flex-col gap-3">

                    <div class="accordion flex flex-col gap-3 mt-4">
                        @foreach ($course->courseFaq as $index => $courseFaq)
                            <div class="accordion-item py-4 px-5 bg-[#ffffff] ">
                                <button class="accordion-button hover:underline text-dark text-[14px] md:text-[16px]"
                                    aria-expanded="false">
                                    {{ $courseFaq->title }}
                                </button>
                                <div class="accordion-content flex flex-col text-dark mt-1 text-[16px] editor"
                                    aria-hidden="true">
                                    {!! $courseFaq->short_description !!}
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

        </section>
    @endif

    @if ($course->contact_us_section == 1)
        <section id="apply"
            class="card-hidden flex flex-col px-4 bg-[#e7a70b] py-[44px] items-center min-[1200px]:px-[72px]" style="margin-bottom: 0px !important;">
            <div class="max-w-[845px]">
                <h2 class="text-dark text-[18px] sm:text-[20px] md:text-[28px] section-heading text-center">
                    {!! $course->contact_us_text ??
                        'contact us for more information or to apply for admission. Seats fill up quickly, so we encourage early registration!' !!}
                </h2>
            </div>
        </section>

        {!! $course->reg_iframe !!}
    @endif



@endsection

@push('script')
    <script>
        // Card scrolling start
        document.addEventListener('DOMContentLoaded', function() {
            const addToCartButtons = document.querySelectorAll('.add-to-cart-btn');

            addToCartButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const packageId = this.dataset.packageId;

                    fetch('/cart/add', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                package_id: packageId
                            })
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                alert('Package added to cart!');
                                window.location.href = '/cart';
                            }
                        });
                });
            });
        });
    </script>

    <script>
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                e.preventDefault();

                const targetId = this.getAttribute('href').substring(1);
                const targetElement = document.getElementById(targetId);
                const headerOffset = 125; // Adjust this value as needed
                const elementPosition = targetElement.getBoundingClientRect().top;
                const offsetPosition = elementPosition + window.pageYOffset - headerOffset;

                window.scrollTo({
                    top: offsetPosition,
                    behavior: 'smooth'
                });
            });
        });
    </script>
    <!-- vidoe section
    lecture plan 1/0
    image or youtube -->
@endpush