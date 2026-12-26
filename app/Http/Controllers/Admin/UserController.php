<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use App\Models\Email;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;
use App\Models\Role;
use App\Models\User;
use App\Models\Payment;
use App\Models\Country;
use App\Models\Installment;
use Exception;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str; // ✅ This fixes the "Class not found" error

class UserController extends Controller
{
    public function index(Request $request)
    {
        try {
            if (function_exists('ensure_journal_roles')) {
                ensure_journal_roles();
            }
            if (function_exists('ensure_event_roles')) {
                ensure_event_roles();
            }
            if (class_exists(\App\Services\ConsultingRoleService::class)) {
                \App\Services\ConsultingRoleService::ensureRoles();
            }

            if ($request->query('type') === 'librarian') {
                return redirect()->route('users', ['type' => 'content-writer']);
            }

            $type = $request->query('type', Role::first()?->name);
            $roleIds = role_ids_for_list_type((string) $type);
            User::ensureStudentIdColumn();
            User::backfillMissingStudentIds();

            $usersQuery = User::query()->with('roles')->orderByDesc('created_at');

            if (! empty($roleIds)) {
                $usersQuery->whereHas('roles', function ($query) use ($roleIds) {
                    $query->whereIn('roles.id', $roleIds);
                });
            } else {
                $usersQuery->whereHas('roles', function ($query) use ($type) {
                    $query->where('name', $type);
                });
            }

            $normalizedType = normalize_role_key($type);

            return view('admin.user.index', [
                'type' => is_content_writer_role_key($type) ? 'content-writer' : $type,
                'users' => $usersQuery->get(),
            ]);
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Something went wrong: ' . $e->getMessage());
        }
    }

    public function create(Request $request)
    {
        try {
            if (function_exists('ensure_journal_roles')) {
                ensure_journal_roles();
            }
            if (function_exists('ensure_event_roles')) {
                ensure_event_roles();
            }
            if (class_exists(\App\Services\ConsultingRoleService::class)) {
                \App\Services\ConsultingRoleService::ensureRoles();
            }

            $section = strtolower(trim((string) $request->query('section', 'school')));
            if (! in_array($section, ['school', 'journal', 'events', 'consulting'], true)) {
                $section = 'school';
            }

            $contentWriterIds = content_writer_role_ids();
            $roles = Role::all()->reject(function ($role) use ($contentWriterIds) {
                if (! is_content_writer_role_key($role->name)) {
                    return false;
                }

                return count($contentWriterIds) > 1 && $role->id !== ($contentWriterIds[0] ?? $role->id);
            })->values();

            $roles = $roles->filter(function ($role) use ($section) {
                $isJournal = function_exists('is_journal_role_name')
                    ? is_journal_role_name($role->name)
                    : str_starts_with(strtolower((string) $role->name), 'journal_');
                $isEvent = function_exists('is_event_role_name')
                    ? is_event_role_name($role->name)
                    : str_starts_with(strtolower((string) $role->name), 'event_');
                $isConsulting = class_exists(\App\Services\ConsultingRoleService::class)
                    && \App\Services\ConsultingRoleService::isConsultingRoleName($role->name);

                if ($section === 'journal') {
                    return $isJournal;
                }
                if ($section === 'events') {
                    return $isEvent;
                }
                if ($section === 'consulting') {
                    return $isConsulting;
                }

                return ! $isJournal && ! $isEvent && ! $isConsulting;
            })->values();

            $countries = Country::all();

            return view('admin.user.create', compact('roles', 'countries', 'section'));
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Something went wrong: ' . $e->getMessage());
        }
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'role' => 'required|exists:roles,id',
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'approved' => 'required|boolean',
            'mobile_number' => 'nullable|string|max:20',
            'gender' => 'nullable|in:Male,Female',
            'date_of_birth' => 'nullable|date',
            'nationality' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:255',
            'post_code' => 'nullable|string|max:20',
            'city' => 'nullable|string|max:100',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'country' => 'required|string|max:100',
            'image_path' => 'nullable|string',
            'local_file_input' => lms_profile_image_upload_rule(),
            'short_description' => 'nullable|string',
            'long_description' => 'nullable|string',
            'experience' => 'nullable|string',
            'linkedin' => 'nullable|url|string|max:255',
            'education' => 'nullable|array',
            'education.*' => 'nullable|string|max:255',
            'expertise' => 'nullable|array',
            'expertise.*' => 'nullable|string|max:255',
            'professional_qualifications' => 'nullable|array',
            'professional_qualifications.*' => 'nullable|string|max:255',
            'executive_experience' => 'nullable|string',
            'training_expertise' => 'nullable|string',
            'corporate_training' => 'nullable|string',
            'institutions' => 'nullable|string',
            'teaching_methodology' => 'nullable|array',
            'teaching_methodology.*' => 'nullable|string|max:100',
            'teaching_recognition' => 'nullable|array',
            'teaching_recognition.*' => 'nullable|string|max:100',
            'availability' => 'nullable|array',
            'availability.type' => 'nullable|in:grid',
            'availability.grid' => 'nullable|array',
            'availability.flexible' => 'nullable|in:yes,no',
            'dbs' => 'nullable|array',
            'dbs.holds_certificate' => 'nullable|in:yes,no',
            'dbs.check_level' => 'nullable|in:basic,standard,enhanced,enhanced_barred',
            'dbs.issue_date' => 'nullable|date|before_or_equal:today',
            'dbs.certificate_number' => 'nullable|string|max:100',
            'dbs.update_service_registered' => 'nullable|in:yes,no',
            'dbs.update_service_status' => 'nullable|in:active,expired,not_applicable',
            'dbs.name_on_certificate' => 'nullable|string|max:255',
            'dbs.declaration' => 'nullable',
            'dbs.willing_to_undergo' => 'nullable|in:yes,no',
            'dbs_certificate_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'dbs_remove_certificate' => 'nullable|boolean',
            'conference' => 'nullable|array',
            'conference.existing_image' => 'nullable|string|max:500',
            'conference.items' => 'nullable|array',
            'conference.items.*.name' => 'nullable|string|max:255',
            'conference.items.*.venue' => 'nullable|string|max:255',
            'conference.items.*.date' => 'nullable|date',
            'conference.items.*.link' => 'nullable|url|max:500',
            'conference_image' => 'nullable|file|image|mimes:jpeg,png,jpg,webp|max:300',
            'conference_remove_image' => 'nullable|boolean',
            'awards' => 'nullable|array',
            'awards.*.existing_image' => 'nullable|string|max:500',
            'awards.*.remove_image' => 'nullable',
            'awards.*.name' => 'nullable|string|max:255',
            'awards.*.venue' => 'nullable|string|max:255',
            'awards.*.date' => 'nullable|date',
            'awards.*.link' => 'nullable|url|max:500',
            'awards.*.image' => 'nullable|file|image|mimes:jpeg,png,jpg,webp|max:300',
            'books' => 'nullable|array',
            'books.*.existing_image' => 'nullable|string|max:500',
            'books.*.remove_image' => 'nullable',
            'books.*.name' => 'nullable|string|max:255',
            'books.*.description' => 'nullable|string|max:500',
            'books.*.link' => 'nullable|url|max:500',
            'books.*.image' => 'nullable|file|image|mimes:jpeg,png,jpg,webp|max:300',
            'articles' => 'nullable|array',
            'articles.description' => 'nullable|string|max:5000',
            'articles.topics' => 'nullable|array',
            'articles.topics.*.title' => 'nullable|string|max:255',
            'articles.topics.*.link' => 'nullable|url|max:500',
            'podcasts' => 'nullable|array',
            'podcasts.*.existing_image' => 'nullable|string|max:500',
            'podcasts.*.remove_image' => 'nullable',
            'podcasts.*.name' => 'nullable|string|max:255',
            'podcasts.*.date' => 'nullable|date',
            'podcasts.*.link' => 'nullable|url|max:500',
            'podcasts.*.image' => 'nullable|file|image|mimes:jpeg,png,jpg,webp|max:300',
            'lms_permissions' => 'nullable|array',
            'lms_permissions.*' => 'in:create_folder,edit_folder,assign_student_access,manage_batch,manage_schedule,manage_question_bank,create_student_assessments,assign_student_assessments,manage_student_assessments',
        ], [
            'country.required' => 'Country living is required',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $data = $validator->validated();
        $role = Role::find($data['role']);
        $data['role'] = resolve_content_writer_role_id((int) $data['role']) ?? $data['role'];
        $role = Role::find($data['role']);

        if ($request->hasFile('local_file_input')) {
            $file = $request->file('local_file_input');
            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension();
            $slug = Str::slug($originalName) . '-' . time();
            $fileName = $slug . '.' . $extension;
            $destinationPath = public_path('images/profiles/');
            public_upload_move($file, $destinationPath, $fileName, lms_profile_image_max_kb());
            $image = 'images/profiles/' . $fileName;
        } elseif ($request->filled('image_path')) {
            $image = normalize_profile_image_path($request->image_path);
        }

        $isInstructor = strtolower((string) optional($role)->name) === 'instructor';
        if ($isInstructor) {
            User::ensureInstructorExtraColumns();
            User::ensureLatLngColumns();
        }

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'approved' => $data['approved'],
            'image' => $image ?? 'images/profiles/user.png',
            'mobile_number' => $data['mobile_number'] ?? null,
            'gender' => $data['gender'] ?? null,
            'date_of_birth' => $data['date_of_birth'] ?? null,
            'nationality' => $data['nationality'] ?? null,
            'address' => $data['address'] ?? null,
            'post_code' => $data['post_code'] ?? null,
            'city' => $data['city'] ?? null,
            'latitude' => isset($data['latitude']) && $data['latitude'] !== '' ? (float) $data['latitude'] : null,
            'longitude' => isset($data['longitude']) && $data['longitude'] !== '' ? (float) $data['longitude'] : null,
            'country' => $data['country'] ?? null,
            'experience' => $isInstructor ? ($data['experience'] ?? null) : null,
            'short_description' => $data['short_description'] ?? null,
            'long_description' => $data['long_description'] ?? null,
            'linkedin' => $data['linkedin'] ?? null,
            'education' => $isInstructor ? User::encodeListField($data['education'] ?? []) : null,
        ]);

        if ($isInstructor) {
            $user->applyInstructorExtraFields($request);
            $user->save();
        }

        $user->roles()->sync([$data['role']]);

        // Send email if template exists
        $mailError = null;
        $isJournalRole = function_exists('is_journal_role_name')
            ? is_journal_role_name(optional($role)->name)
            : str_starts_with(strtolower((string) optional($role)->name), 'journal_');

        if ($isJournalRole && class_exists(\App\Services\JournalUserMailer::class)) {
            try {
                \App\Services\JournalUserMailer::sendRegistration($user, (string) $request->password);
            } catch (\Exception $e) {
                $mailError = "Email sending failed: " . $e->getMessage();
            }
        } else {
            $emailTemplate = Email::where('name', 'user-registration')->first();

            if ($emailTemplate) {
                try {
                    $emailBody = str_replace(
                        ['{name}', '{email}', '{password}', '{role}'],
                        [$user->name, $user->email, $request->password, role_display_name($role->name)],
                        $emailTemplate->body
                    );

                    $cc = $emailTemplate->cc ? array_map('trim', explode(',', $emailTemplate->cc)) : [];
                    $bcc = $emailTemplate->bcc ? array_map('trim', explode(',', $emailTemplate->bcc)) : [];

                    Mail::to($user->email)
                        ->cc($cc)
                        ->bcc($bcc)
                        ->send(portal_user_mailable($user, $emailTemplate->subject, $emailBody));
                } catch (\Exception $e) {
                    $mailError = "Email sending failed: " . $e->getMessage();
                }
            }
        }

        $successMessage = 'User created successfully!';
        if ($mailError) {
            $successMessage .= ' But failed to send email: ' . $mailError;
        }

        return redirect()->route('users', ['type' => user_list_type_param($role->name)])->with('success', $successMessage);
    }



    public function edit(Request $request, $id)
    {
        try {
            $user = User::findOrFail($id); // Find the user by ID
            $user->ensureFixedStudentId();
            $roles = Role::all(); // Get all roles for the dropdown
            $countries = Country::all();
            $lmsTab = $request->query('tab') === 'lms';
            return view('admin.user.edit', compact('user', 'roles', 'countries', 'lmsTab')); // Return the edit view with the user and roles data
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Something went wrong: ' . $e->getMessage());
        }
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $mailError = null;

        if ($request->filled('password')) {
            $validator = Validator::make($request->all(), [
                'password' => 'required|string|min:8',
            ]);
            if ($validator->fails()) {
                return back()->withErrors($validator)->withInput();
            }

            $user->password = Hash::make($request->input('password'));
            $user->save();

            $emailTemplate = Email::where('name', 'admin-user-password-changed')->first();
            $placeholders = ['{name}', '{email}', '{password}'];
            $values = [$user->name, $user->email, $request->password];
        } else {
            $rules = [
                'name' => 'required|string|max:255',
                'approved' => 'nullable|boolean',
                'image_path' => 'nullable|string',
                'local_file_input' => lms_profile_image_upload_rule(),
                'city' => 'nullable|string|max:100',
                'country' => 'required|string|max:100',
                'latitude' => 'nullable|numeric|between:-90,90',
                'longitude' => 'nullable|numeric|between:-180,180',
                'linkedin' => 'nullable|url|string|max:255',
                'short_description' => 'nullable|string',
                'long_description' => 'nullable|string',
                'experience' => 'nullable|string',
                'date_of_birth' => 'nullable|date',
                'education' => 'nullable|array',
                'education.*' => 'nullable|string|max:255',
                'expertise' => 'nullable|array',
                'expertise.*' => 'nullable|string|max:255',
                'professional_qualifications' => 'nullable|array',
                'professional_qualifications.*' => 'nullable|string|max:255',
                'executive_experience' => 'nullable|string',
                'training_expertise' => 'nullable|string',
                'corporate_training' => 'nullable|string',
                'institutions' => 'nullable|string',
                'teaching_methodology' => 'nullable|array',
                'teaching_methodology.*' => 'nullable|string|max:100',
                'teaching_recognition' => 'nullable|array',
                'teaching_recognition.*' => 'nullable|string|max:100',
                'availability' => 'nullable|array',
                'availability.type' => 'nullable|in:grid',
                'availability.grid' => 'nullable|array',
                'availability.flexible' => 'nullable|in:yes,no',
                'dbs' => 'nullable|array',
                'dbs.holds_certificate' => 'nullable|in:yes,no',
                'dbs.check_level' => 'nullable|in:basic,standard,enhanced,enhanced_barred',
                'dbs.issue_date' => 'nullable|date|before_or_equal:today',
                'dbs.certificate_number' => 'nullable|string|max:100',
                'dbs.update_service_registered' => 'nullable|in:yes,no',
                'dbs.update_service_status' => 'nullable|in:active,expired,not_applicable',
                'dbs.name_on_certificate' => 'nullable|string|max:255',
                'dbs.declaration' => 'nullable',
                'dbs.willing_to_undergo' => 'nullable|in:yes,no',
                'dbs_certificate_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
                'dbs_remove_certificate' => 'nullable|boolean',
                'conference' => 'nullable|array',
                'conference.existing_image' => 'nullable|string|max:500',
                'conference.items' => 'nullable|array',
                'conference.items.*.name' => 'nullable|string|max:255',
                'conference.items.*.venue' => 'nullable|string|max:255',
                'conference.items.*.date' => 'nullable|date',
                'conference.items.*.link' => 'nullable|url|max:500',
                'conference_image' => 'nullable|file|image|mimes:jpeg,png,jpg,webp|max:300',
                'conference_remove_image' => 'nullable|boolean',
                'awards' => 'nullable|array',
                'awards.*.existing_image' => 'nullable|string|max:500',
                'awards.*.remove_image' => 'nullable',
                'awards.*.name' => 'nullable|string|max:255',
                'awards.*.venue' => 'nullable|string|max:255',
                'awards.*.date' => 'nullable|date',
                'awards.*.link' => 'nullable|url|max:500',
                'awards.*.image' => 'nullable|file|image|mimes:jpeg,png,jpg,webp|max:300',
                'books' => 'nullable|array',
                'books.*.existing_image' => 'nullable|string|max:500',
                'books.*.remove_image' => 'nullable',
                'books.*.name' => 'nullable|string|max:255',
                'books.*.description' => 'nullable|string|max:500',
                'books.*.link' => 'nullable|url|max:500',
                'books.*.image' => 'nullable|file|image|mimes:jpeg,png,jpg,webp|max:300',
                'articles' => 'nullable|array',
                'articles.description' => 'nullable|string|max:5000',
                'articles.topics' => 'nullable|array',
                'articles.topics.*.title' => 'nullable|string|max:255',
                'articles.topics.*.link' => 'nullable|url|max:500',
                'podcasts' => 'nullable|array',
                'podcasts.*.existing_image' => 'nullable|string|max:500',
                'podcasts.*.remove_image' => 'nullable',
                'podcasts.*.name' => 'nullable|string|max:255',
                'podcasts.*.date' => 'nullable|date',
                'podcasts.*.link' => 'nullable|url|max:500',
                'podcasts.*.image' => 'nullable|file|image|mimes:jpeg,png,jpg,webp|max:300',
                'lms_permissions' => 'nullable|array',
                'lms_permissions.*' => 'in:create_folder,edit_folder,assign_student_access,manage_batch,manage_schedule,manage_question_bank,create_student_assessments,assign_student_assessments,manage_student_assessments',
            ];
            if (Auth::guard('admin')->check()) {
                $rules['email'] = 'required|email|unique:users,email,' . $id;
            }
            $validator = Validator::make($request->all(), $rules, [
                'country.required' => 'Country living is required',
            ]);
            if ($validator->fails()) {
                return back()->withErrors($validator)->withInput();
            }

            apply_profile_image_from_request($user, $request, 'local_file_input');

            $user->name = $request->input('name');
            if (Auth::guard('admin')->check()) {
                $user->email = $request->input('email');
            }
            $user->approved = $request->boolean('approved');
            $user->mobile_number = $request->input('mobile_number');
            $user->gender = $request->input('gender');
            $user->date_of_birth = $request->input('date_of_birth');
            $user->nationality = $request->input('nationality');
            $user->address = $request->input('address');
            $user->post_code = $request->input('post_code');
            $user->city = $request->input('city');
            $user->country = $request->input('country');
            \App\Models\User::ensureLatLngColumns();
            \App\Models\User::ensureInstructorExtraColumns();
            $user->latitude = $request->filled('latitude') ? (float) $request->input('latitude') : null;
            $user->longitude = $request->filled('longitude') ? (float) $request->input('longitude') : null;
            $user->short_description = $request->input('short_description');
            if ($request->exists('long_description')) {
                $user->long_description = $request->input('long_description');
            }
            $user->experience = $request->input('experience');
            $user->linkedin = $request->input('linkedin');
            if ($user->roles()->where('name', 'instructor')->exists()) {
                $user->applyInstructorExtraFields($request);
            } else {
                $user->education = json_encode($request->input('education', []));
            }
            $user->save();

            if (Auth::guard('admin')->check() && $request->exists('journal_roles') && function_exists('sync_journal_author_extra_roles')) {
                $journalRoles = array_values(array_filter((array) $request->input('journal_roles', [])));
                if (in_array('journal_author', $journalRoles, true) || $user->roles()->where('name', 'journal_author')->exists()) {
                    attach_journal_role($user, 'journal_author');
                }
                sync_journal_author_extra_roles($user, $journalRoles);
            }

            $emailTemplate = Email::where('name', 'admin-user-update')->first();
            $placeholders = ['{name}', '{email}'];
            $values = [$user->name, $user->email];
        }

        if ($emailTemplate) {
            try {

                $emailBody = str_replace($placeholders, $values, $emailTemplate->body);

                $cc = !empty($emailTemplate->cc) ? array_filter(array_map('trim', explode(',', $emailTemplate->cc))) : [];
                $bcc = !empty($emailTemplate->bcc) ? array_filter(array_map('trim', explode(',', $emailTemplate->bcc))) : [];

                Mail::to($user->email)->cc($cc)->bcc($bcc)
                    ->send(portal_user_mailable($user, $emailTemplate->subject, $emailBody));
            } catch (\Throwable $e) {
                $mailError = "Email sending failed: " . $e->getMessage();
            }
        }

        $successMessage = 'User updated successfully!';
        if ($mailError)
            $successMessage .= ' However, there was an issue sending the email: ' . $mailError;

        $roleName = optional($user->roles()->first())->name ?? 'user';
        return redirect()->route('users', ['type' => user_list_type_param($roleName)])->with('success', $successMessage);
    }

    public function updateLmsPermissions(Request $request, $id)
    {
        abort_unless(Auth::guard('admin')->check(), 403);

        $user = User::findOrFail($id);
        abort_unless($user->roles()->where('name', 'instructor')->exists(), 404);

        $validator = Validator::make($request->all(), [
            'lms_permissions' => 'nullable|array',
            'lms_permissions.*' => 'in:create_folder,edit_folder,assign_student_access,manage_batch,manage_schedule,manage_question_bank,create_student_assessments,assign_student_assessments,manage_student_assessments',
        ]);
        if ($validator->fails()) {
            return redirect()
                ->route('users.edit', ['id' => $user->id, 'tab' => 'lms'])
                ->withErrors($validator)
                ->withInput();
        }

        User::ensureInstructorExtraColumns();
        $user->applyLmsPermissions($request);
        $user->save();

        return redirect()
            ->route('users.edit', ['id' => $user->id, 'tab' => 'lms'])
            ->with('success', 'LMS permissions saved. The instructor profile was not changed and no profile email was sent.');
    }

    public function destroy($id)
    {
        try {
            $user = User::findOrFail($id);
            $user->delete();
            session()->flash('success', 'Record deleted successfully!');
            return redirect()->back();
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Failed to delete user: ' . $e->getMessage());
        }
    }

    public function emailVerification($id)
    {

        $user = User::findOrFail($id);

        if ($user->hasVerifiedEmail()) {
            return redirect($this->redirectTo())->with('message', 'Email already verified.');
        }

        // Generate the new email verification link
        $verificationLink = URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        // Fetch email template from database
        $emailTemplate = Email::where('name', 'email-verification')->first();

        if ($emailTemplate) {
            // Replace placeholders in the email body
            $emailBody = str_replace(
                ['{name}', '{email}', '{email-verification}'],
                [$user->name, $user->email, $verificationLink],
                $emailTemplate->body
            );

            $ccEmails = !empty($emailTemplate->cc) ? array_filter(array_map('trim', explode(',', $emailTemplate->cc))) : [];
            $bccEmails = !empty($emailTemplate->bcc) ? array_filter(array_map('trim', explode(',', $emailTemplate->bcc))) : [];

            Mail::to($user->email)
                ->cc($ccEmails)
                ->bcc($bccEmails)
                ->send(portal_user_mailable($user, $emailTemplate->subject, $emailBody));
        }

        return back()->with('message', 'A new verification link has been generated. Please check your inbox or manually send it.');
    }

    public function status(Request $request)
    {
        $user = User::findOrFail($request->input('id'));

        $user->approved = $request->input('status');
        $user->save();

        $mailError = null;
        $emailTemplate = null;

        // Determine the email template based on status
        if ($user->approved == 0) {
            $emailTemplate = Email::where('name', 'user-suspend')->first();
        } elseif ($user->approved == 1) {
            $emailTemplate = Email::where('name', 'user-active')->first();
        }

        // Send email if template exists
        if ($emailTemplate) {
            try {
                $emailBody = str_replace(
                    ['{name}', '{email}'],
                    [$user->name, $user->email],
                    $emailTemplate->body
                );

                $ccEmails = !empty($emailTemplate->cc) ? array_filter(array_map('trim', explode(',', $emailTemplate->cc))) : [];
                $bccEmails = !empty($emailTemplate->bcc) ? array_filter(array_map('trim', explode(',', $emailTemplate->bcc))) : [];

                Mail::to($user->email)
                    ->cc($ccEmails)
                    ->bcc($bccEmails)
                    ->send(portal_user_mailable($user, $emailTemplate->subject, $emailBody));
            } catch (\Exception $e) {
                $mailError = "Email sending failed: " . $e->getMessage();
            }
        }

        // Prepare response message
        $successMessage = 'User status updated successfully!';
        if ($mailError) {
            $successMessage .= ' However, there was an issue sending the email: ' . $mailError;
        }

        return response()->json(['success' => $successMessage], 200);
    }

    public function updateShowOnWeb(Request $request)
    {
        $user = User::findOrFail($request->input('id'));

        $user->is_on_web = $request->input('status');
        $user->save();

        return response()->json([
            'success' => true,
            'message' => $user->is_on_web
                ? 'User is now visible on website'
                : 'User hidden from website',
        ]);
    }
}