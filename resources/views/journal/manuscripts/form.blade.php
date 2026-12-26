@extends('layouts.app')
@section('title', $row->exists ? 'Edit manuscript' : 'Submit manuscript')
@section('content')
<div class="container mx-auto px-4 pb-16 max-w-3xl" style="padding-top:28px;">
    <h1 class="text-2xl font-bold mb-6">{{ $row->exists ? 'Edit manuscript' : 'Submit manuscript' }}</h1>
    @include('journal.public._form-card-styles')
    @include('journal.public._char-limit')
    @if($errors->any())
        <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-800">{{ $errors->first() }}</div>
    @endif
    <form method="POST" enctype="multipart/form-data"
          action="{{ $row->exists ? route('journal.manuscripts.update', $row->id) : route('journal.manuscripts.store') }}"
          class="journal-form-card space-y-4">
        @csrf
        @if($row->exists) @method('PUT') @endif
        <div>
            <label class="block text-sm font-medium mb-1">Main Category</label>
            <select id="journal-ms-discipline" name="discipline_id" class="js-type-find w-full border border-gray-300 p-2" required data-placeholder="Type to find main category">
                <option value="">Select Main Category</option>
                @foreach(($disciplines ?? []) as $discipline)
                    <option value="{{ $discipline->id }}" {{ (string) old('discipline_id', $row->discipline_id) === (string) $discipline->id ? 'selected' : '' }}>{{ $discipline->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Subject</label>
            <select id="journal-ms-subject" name="subject_id" class="js-type-find w-full border border-gray-300 p-2" required data-placeholder="Type to find subject">
                <option value="">Select subject</option>
                @foreach($subjects as $s)
                    <option value="{{ $s->id }}" data-discipline="{{ $s->discipline_id }}" {{ (string) old('subject_id', $row->subject_id) === (string) $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                @endforeach
            </select>
        </div>
        <div id="journal-ms-sub-subject-wrap" style="display:none;">
            <label class="block text-sm font-medium mb-1">Sub-Subject</label>
            @php
                $selectedSubIds = array_map('strval', old('sub_subject_ids', $row->selectedSubSubjectIds()));
            @endphp
            <div id="journal-ms-sub-subject" class="journal-multi-box">
                @forelse(($subSubjects ?? []) as $sub)
                    <label class="journal-multi-option" data-subject="{{ $sub->subject_id }}">
                        <input type="checkbox" name="sub_subject_ids[]" value="{{ $sub->id }}" {{ in_array((string) $sub->id, $selectedSubIds, true) ? 'checked' : '' }}>
                        {{ $sub->name }}
                    </label>
                @empty
                    <p class="journal-multi-empty">No sub-subjects yet. Add them in Admin → Sub-Subjects.</p>
                @endforelse
                @if(($subSubjects ?? collect())->isNotEmpty())
                    <p class="journal-multi-empty journal-ms-sub-empty" style="display:none;">No sub-subjects for this subject yet.</p>
                @endif
            </div>
            <p class="journal-keyword-help">Select one or more sub-subjects for the chosen subject.</p>
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Research Title</label>
            <input type="text" name="title" class="w-full border border-gray-300 p-2" value="{{ old('title', $row->title) }}" required maxlength="500" data-maxlength="500">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Manuscript Type</label>
            <select id="journal-ms-type" name="manuscript_type" class="js-type-find w-full border border-gray-300 p-2" required data-placeholder="Type to find manuscript type">
                <option value="">Select manuscript type</option>
                @foreach(($manuscriptTypes ?? []) as $type)
                    <option value="{{ $type->name }}" data-type-id="{{ $type->id }}" data-methods="{{ implode(',', $type->resolvedMethodologyIds($methodologies ?? collect())) }}" {{ old('manuscript_type', $row->manuscript_type) === $type->name ? 'selected' : '' }}>{{ $type->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Research Methodology</label>
            @php
                $selectedMethods = old('research_methodologies', $row->selectedMethodologies());
            @endphp
            <input type="search" id="journal-ms-method-search" class="w-full border border-gray-300 p-2 mb-2" placeholder="Search research methodology">
            <div id="journal-ms-methodology" class="journal-multi-box">
                @php
                    $methodsByGroup = ($methodologies ?? collect())->groupBy(function ($method) {
                        return (string) ($method->group_id ?: 0);
                    });
                    $ungroupedMethods = $methodsByGroup->get('0', collect());
                @endphp
                @forelse(($methodologyGroups ?? []) as $group)
                    @php $groupMethods = $methodsByGroup->get((string) $group->id, collect()); @endphp
                    @if($groupMethods->isNotEmpty())
                        <div class="journal-method-group" data-group="{{ $group->id }}">
                            <div class="journal-method-group-title">{{ $group->name }}</div>
                            @foreach($groupMethods as $method)
                                <label class="journal-multi-option" data-name="{{ strtolower($method->name) }}" data-method-id="{{ $method->id }}">
                                    <input type="checkbox" name="research_methodologies[]" value="{{ $method->name }}" {{ in_array($method->name, (array) $selectedMethods, true) ? 'checked' : '' }}>
                                    {{ $method->name }}
                                </label>
                            @endforeach
                        </div>
                    @endif
                @empty
                @endforelse
                @if($ungroupedMethods->isNotEmpty())
                    <div class="journal-method-group" data-group="0">
                        <div class="journal-method-group-title">Other</div>
                        @foreach($ungroupedMethods as $method)
                            <label class="journal-multi-option" data-name="{{ strtolower($method->name) }}" data-method-id="{{ $method->id }}">
                                <input type="checkbox" name="research_methodologies[]" value="{{ $method->name }}" {{ in_array($method->name, (array) $selectedMethods, true) ? 'checked' : '' }}>
                                {{ $method->name }}
                            </label>
                        @endforeach
                    </div>
                @endif
                @if(($methodologies ?? collect())->isEmpty())
                    <p class="journal-multi-empty">No methodologies yet. Add groups and methodologies in Admin.</p>
                @endif
                <p id="journal-ms-method-empty" class="journal-multi-empty" style="display:none;">Select a manuscript type to load its research methodologies.</p>
            </div>
            <p class="journal-keyword-help">Select a manuscript type, then search and select one or more of its research methodologies.</p>
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Keywords</label>
            <input id="journal-manuscript-keywords" name="keywords" class="w-full border border-gray-300 p-2" placeholder="Add keywords with comma separated" value="{{ old('keywords', $row->keywords) }}" maxlength="500">
            <p class="journal-keyword-help">Type a keyword and press Enter or comma. Click × to remove.</p>
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Language</label>
            <select name="language" class="js-type-find w-full border border-gray-300 p-2" data-placeholder="Type to find language">
                <option value="">Select language</option>
                @foreach(\App\Models\JournalManuscript::languages() as $language)
                    <option value="{{ $language }}" {{ old('language', $row->language ?: 'English') === $language ? 'selected' : '' }}>{{ $language }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Access</label>
            <select name="access_mode" class="js-type-find w-full border border-gray-300 p-2" data-placeholder="Type to find access">
                <option value="open" {{ old('access_mode', $row->access_mode ?: 'open') !== 'locked' ? 'selected' : '' }}>Open access</option>
                <option value="locked" {{ old('access_mode', $row->access_mode) === 'locked' ? 'selected' : '' }}>Locked access</option>
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Abstract</label>
            <textarea name="abstract" rows="5" class="w-full border border-gray-300 p-2 text-editor" data-maxlength="5000">{!! old('abstract', $row->abstract) !!}</textarea>
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">ORCID (optional)</label>
            <input type="text" name="orcid" class="w-full border border-gray-300 p-2" value="{{ old('orcid', $row->orcid) }}" placeholder="0000-0000-0000-0000" maxlength="40" data-maxlength="40">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Manuscript body (HTML text)</label>
            <textarea name="html_body" rows="8" class="w-full border border-gray-300 p-2 text-editor" data-maxlength="50000">{!! old('html_body', $row->html_body) !!}</textarea>
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">References</label>
            <textarea name="references_text" rows="4" class="w-full border border-gray-300 p-2 text-editor" data-maxlength="20000">{!! old('references_text', $row->references_text) !!}</textarea>
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">PDF upload</label>
            <input type="file" name="pdf_file" accept="application/pdf">
            @if($row->pdf_path)<div class="text-sm mt-1"><a href="{{ asset($row->pdf_path) }}" target="_blank">Current PDF</a></div>@endif
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">AI disclosure</label>
            <textarea name="ai_disclosure" rows="2" class="w-full border border-gray-300 p-2 text-editor" data-maxlength="2000">{!! old('ai_disclosure', $row->ai_disclosure) !!}</textarea>
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Conflict of interest</label>
            <textarea name="conflict_of_interest" rows="2" class="w-full border border-gray-300 p-2 text-editor" data-maxlength="2000">{!! old('conflict_of_interest', $row->conflict_of_interest) !!}</textarea>
        </div>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="ethics_confirmed" value="1" {{ old('ethics_confirmed', $row->ethics_confirmed) ? 'checked' : '' }}>
            I confirm this work complies with the journal ethics policy
        </label>
        @if(($publishingPackages ?? collect())->isNotEmpty() && ! (method_exists($row, 'isSubmissionFeePaid') && $row->isSubmissionFeePaid()))
            <div>
                <label class="block text-sm font-medium mb-2">Publishing package</label>
                <p class="text-sm text-gray-600 mb-3">Choose a publishing package. After you submit, you will pay the submission fee. The processing fee is due after acceptance.</p>
                <div class="grid gap-3">
                    @foreach($publishingPackages as $package)
                        <label class="block border border-gray-200 p-3 cursor-pointer">
                            <div class="flex items-start gap-2">
                                <input type="radio" name="publishing_package_id" value="{{ $package->id }}" {{ (string) old('publishing_package_id', $row->publishing_package_id) === (string) $package->id ? 'checked' : '' }}>
                                <div>
                                    <div class="font-semibold text-[#000435]">{{ $package->name }}</div>
                                    <div class="text-sm text-gray-600">Target Review {{ $package->targetReviewLabel() }}</div>
                                    <div class="text-sm mt-1">Submission fee: {{ $package->currencyCode() }} {{ number_format((float) $package->processing_fee, 2) }}</div>
                                    <div class="text-sm">Processing fee: {{ $package->currencyCode() }} {{ number_format((float) $package->publishing_fee, 2) }}</div>
                                    <div class="text-sm font-semibold mt-1">Total: {{ $package->feeLabel() }}</div>
                                </div>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>
        @elseif(method_exists($row, 'isSubmissionFeePaid') && $row->isSubmissionFeePaid())
            <div class="text-sm text-gray-700">
                <strong>Publishing package:</strong> {{ $row->packageLabel() }}<br>
                <strong>Submission fee:</strong> {{ $row->feePayLabel('submission') }}<br>
                <strong>Processing fee:</strong> {{ $row->feePayLabel('processing') }}
            </div>
        @endif
        <div class="flex gap-3 pt-2">
            <button type="submit" class="bg-gray-200 px-4 py-2" formnovalidate>Save draft</button>
            <button type="submit" name="submit_now" value="1" class="bg-[#000435] text-white px-4 py-2">Submit for review</button>
        </div>
    </form>
</div>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/jquery-tags-input@1.3.5/dist/jquery.tagsinput.min.css">
<style>
    .journal-form-card .ck-editor { width: 100%; margin: 0 0 12px; }
    .journal-form-card .ck-editor__editable { min-height: 140px; }
    .journal-keyword-help {
        margin: -6px 0 12px;
        color: #6b7280;
        font-size: 13px;
    }
    .journal-form-card #journal-manuscript-keywords_tagsinput,
    .journal-form-card .tagsinput {
        width: 100% !important;
        height: auto !important;
        min-height: 42px !important;
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
        border: 1px solid #d1d5db;
        padding: 6px 8px;
        box-sizing: border-box;
        background: #fff;
        margin: 0 0 8px;
    }
    .journal-form-card .tagsinput .tag {
        margin: 0 !important;
        width: auto !important;
    }
    .journal-form-card .tagsinput input,
    .journal-form-card #journal-manuscript-keywords_tag {
        width: auto !important;
        min-width: 140px;
        margin: 0 !important;
        border: 0 !important;
        padding: 4px 6px !important;
    }
    .journal-form-card .tags_clear { display: none !important; }
    .journal-multi-box {
        border: 1px solid #d1d5db;
        background: #fff;
        max-height: 180px;
        overflow: auto;
        padding: 8px 10px;
    }
    #journal-ms-methodology {
        max-height: 280px;
    }
    .journal-multi-option {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 0 0 6px;
        font-weight: 400;
    }
    .journal-multi-empty { margin: 0; color: #6b7280; font-size: 13px; }
    .journal-method-group { margin: 0 0 10px; }
    .journal-method-group-title {
        font-weight: 600;
        color: #000435;
        margin: 0 0 6px;
    }
    .journal-form-card .tagsinput .journal-char-count,
    .journal-form-card .tagsinput .journal-char-warning { display: none !important; }
</style>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jquery-tags-input@1.3.5/dist/jquery.tagsinput.min.js"></script>
<script src="https://cdn.ckeditor.com/ckeditor5/23.0.0/classic/ckeditor.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.journal-form-card .text-editor').forEach(function (editorElement) {
        ClassicEditor.create(editorElement).then(function (editor) {
            if (window.journalBindEditorCharLimit) {
                window.journalBindEditorCharLimit(editor, editorElement);
            }
        }).catch(function (error) {
            console.error(error);
        });
    });

    var $keywords = window.jQuery ? jQuery('#journal-manuscript-keywords') : null;
    if ($keywords && $keywords.length && typeof $keywords.tagsInput === 'function') {
        $keywords.tagsInput({
            defaultText: 'Add keyword',
            unique: true,
            width: '100%',
            height: 'auto',
            onAddTag: function (tag) {
                if (($keywords.val() || '').length > 500) {
                    $keywords.removeTag(tag);
                    updateKeywordLimit(true);
                    return;
                }
                updateKeywordLimit(false);
            },
            onRemoveTag: function () {
                updateKeywordLimit(false);
            }
        });
        updateKeywordLimit(false);
        var tagInput = document.getElementById('journal-manuscript-keywords_tag');
        if (tagInput) {
            tagInput.setAttribute('maxlength', '60');
            tagInput.removeAttribute('data-maxlength');
            var syncTagLimit = function (event) {
                var value = tagInput.value || '';
                if (value.length > 60) {
                    tagInput.value = value.slice(0, 60);
                    value = tagInput.value;
                }
                var tryingMore = event && event.type === 'keydown' && value.length >= 60 && event.key && event.key.length === 1 && !event.ctrlKey && !event.metaKey;
                if (tryingMore) {
                    event.preventDefault();
                }
                updateKeywordLimit(value.length >= 60 || tryingMore, value.length >= 60 ? 60 : null);
            };
            tagInput.addEventListener('keydown', syncTagLimit);
            tagInput.addEventListener('input', syncTagLimit);
            tagInput.addEventListener('blur', function () {
                updateKeywordLimit(false);
            });
        }
        var tagsBox = document.getElementById('journal-manuscript-keywords_tagsinput');
        if (tagsBox) {
            tagsBox.querySelectorAll('.journal-char-count, .journal-char-warning').forEach(function (el) {
                el.remove();
            });
        }
    }

    function updateKeywordLimit(blocked, tagMax) {
        var field = document.getElementById('journal-manuscript-keywords');
        var wrap = document.getElementById('journal-manuscript-keywords_tagsinput');
        if (!field || !wrap || !wrap.parentNode) return;
        wrap.querySelectorAll('.journal-char-count, .journal-char-warning').forEach(function (el) {
            el.remove();
        });
        var max = 500;
        var length = (field.value || '').length;
        var host = wrap.parentNode;
        var count = host.querySelector(':scope > .journal-char-count[data-for="keywords"]');
        var warning = host.querySelector(':scope > .journal-char-warning[data-for="keywords"]');
        if (!count) {
            count = document.createElement('div');
            count.className = 'journal-char-count';
            count.setAttribute('data-for', 'keywords');
            if (wrap.nextSibling) {
                host.insertBefore(count, wrap.nextSibling);
            } else {
                host.appendChild(count);
            }
        }
        if (!warning) {
            warning = document.createElement('div');
            warning.className = 'journal-char-warning';
            warning.setAttribute('data-for', 'keywords');
            if (count.nextSibling) {
                host.insertBefore(warning, count.nextSibling);
            } else {
                host.appendChild(warning);
            }
        }
        count.textContent = length + ' / ' + max + ' characters';
        count.classList.toggle('is-full', length >= max);
        warning.textContent = tagMax
            ? ('Maximum ' + tagMax + ' characters per keyword. You cannot add more.')
            : ('Maximum ' + max + ' characters. You cannot add more.');
        warning.classList.toggle('is-visible', !!blocked || length > max);
    }

    var disciplineSelect = document.getElementById('journal-ms-discipline');
    var subjectSelect = document.getElementById('journal-ms-subject');
    var subSubjectBox = document.getElementById('journal-ms-sub-subject');
    var subSubjectWrap = document.getElementById('journal-ms-sub-subject-wrap');
    var typeSelect = document.getElementById('journal-ms-type');
    var methodSearch = document.getElementById('journal-ms-method-search');
    var methodBox = document.getElementById('journal-ms-methodology');
    function filterHierarchy() {
        var disciplineId = disciplineSelect ? disciplineSelect.value : '';
        var subjectId = subjectSelect ? subjectSelect.value : '';
        if (subjectSelect) {
            Array.prototype.forEach.call(subjectSelect.options, function (option) {
                if (!option.value) return;
                var match = !disciplineId || option.getAttribute('data-discipline') === disciplineId;
                option.hidden = !match;
                option.disabled = !match;
            });
            if (subjectSelect.selectedOptions[0] && subjectSelect.selectedOptions[0].disabled) {
                subjectSelect.value = '';
                subjectId = '';
            }
        }
        if (subSubjectWrap) {
            subSubjectWrap.style.display = subjectId ? 'block' : 'none';
        }
        if (subSubjectBox) {
            var visibleSubs = 0;
            subSubjectBox.querySelectorAll('.journal-multi-option').forEach(function (option) {
                var match = !!subjectId && option.getAttribute('data-subject') === subjectId;
                option.style.display = match ? 'flex' : 'none';
                var input = option.querySelector('input');
                if (input && !match) input.checked = false;
                if (match) visibleSubs++;
            });
            var emptyNote = subSubjectBox.querySelector('.journal-multi-empty');
            if (emptyNote) {
                emptyNote.style.display = subjectId && visibleSubs === 0 ? 'block' : 'none';
                emptyNote.textContent = 'No sub-subjects for this subject yet.';
            }
        }
    }
    function filterMethodologies() {
        var query = methodSearch ? (methodSearch.value || '').toLowerCase().trim() : '';
        var typeChosen = !!(typeSelect && typeSelect.value);
        var allowedMethods = [];
        if (typeSelect && typeSelect.selectedOptions[0]) {
            allowedMethods = (typeSelect.selectedOptions[0].getAttribute('data-methods') || '').split(',').filter(Boolean);
        }
        if (!methodBox) return;
        var anyVisible = 0;
        methodBox.querySelectorAll('.journal-method-group').forEach(function (group) {
            var visible = 0;
            group.querySelectorAll('.journal-multi-option').forEach(function (option) {
                var methodId = option.getAttribute('data-method-id') || '';
                var methodMatch = typeChosen && allowedMethods.indexOf(methodId) !== -1;
                var nameMatch = !query || (option.getAttribute('data-name') || '').indexOf(query) !== -1;
                var match = methodMatch && nameMatch;
                option.style.display = match ? 'flex' : 'none';
                var input = option.querySelector('input');
                if (input && !methodMatch) input.checked = false;
                if (match) visible++;
            });
            group.style.display = visible ? 'block' : 'none';
            anyVisible += visible;
        });
        var emptyNote = document.getElementById('journal-ms-method-empty');
        if (emptyNote) {
            emptyNote.style.display = anyVisible ? 'none' : 'block';
            emptyNote.textContent = typeChosen
                ? 'No research methodologies are assigned to this manuscript type.'
                : 'Select a manuscript type to load its research methodologies.';
        }
    }
    if (disciplineSelect) disciplineSelect.addEventListener('change', filterHierarchy);
    if (subjectSelect) subjectSelect.addEventListener('change', filterHierarchy);
    if (typeSelect) typeSelect.addEventListener('change', filterMethodologies);
    if (methodSearch) methodSearch.addEventListener('input', filterMethodologies);
    filterHierarchy();
    filterMethodologies();

    var form = document.querySelector('.journal-form-card');
    if (form) {
        form.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' && event.target && event.target.closest && event.target.closest('#journal-manuscript-keywords_tagsinput')) {
                return;
            }
            if (event.key === 'Enter' && event.target && event.target.tagName === 'INPUT' && event.target.type !== 'submit') {
                event.preventDefault();
            }
        });
    }
});
</script>
@include('journal.portal._type-find')
@endsection
