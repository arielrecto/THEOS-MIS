<?php

namespace Tests\Feature;

use App\Enums\PaymentType;
use App\Models\AcademicRecord;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\Attachment;
use App\Models\Classroom;
use App\Models\ClassroomStudent;
use App\Models\EmployeeProfile;
use App\Models\Enrollment;
use App\Models\EnrollmentForm;
use App\Models\GeneralAnnouncement;
use App\Models\NotificationLog;
use App\Models\Payment;
use App\Models\PaymentAccount;
use App\Models\Profile;
use App\Models\Strand;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\Task;
use App\Models\TuitionFee;
use App\Models\TuitionFeeBracket;
use App\Models\User;
use App\Support\FeePlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Covers the revisions in System_Revision.pdf. */
class SystemRevisionTest extends TestCase
{
    use RefreshDatabase;

    private AcademicYear $year;
    private Enrollment $enrollment;
    private Strand $kinder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');
        Storage::fake('local');
        Notification::fake();

        foreach (['admin', 'teacher', 'registrar', 'student', 'employee', 'human-resource'] as $role) {
            Role::findOrCreate($role);
        }

        $this->year = AcademicYear::create([
            'name' => '2026-2027', 'start_date' => '2026-06-01', 'end_date' => '2027-03-31', 'status' => 'active',
        ]);
        $this->enrollment = Enrollment::create([
            'name' => '2026-2027', 'academic_year_id' => $this->year->id, 'start_date' => '2026-05-01', 'end_date' => '2026-08-01',
        ]);
        $this->kinder = Strand::create(['name' => 'Kindergarten', 'acronym' => 'Kindergarten', 'descriptions' => 'K']);
    }

    private function user(string $role): User
    {
        return User::factory()->create()->assignRole($role);
    }

    /** Teachers must fill in a profile before they can open their pages. */
    private function teacherWithProfile(): User
    {
        $teacher = $this->user('teacher');
        Profile::create(['user_id' => $teacher->id, 'last_name' => 'Santos', 'first_name' => 'Lea', 'sex' => 'female', 'address' => 'Imus']);

        return $teacher;
    }

    private function kinderFees(): void
    {
        $bracket = TuitionFeeBracket::create(['name' => 'Kinder', 'is_active' => true]);

        foreach ([['Enrollment', 5727.50, false], ['Monthly', 11000, true], ['Books', 3800, false]] as [$name, $amount, $monthly]) {
            $this->kinder->tuitionFees()->attach(TuitionFee::create([
                'name' => $name, 'type' => 'Other', 'amount' => $amount, 'is_active' => true, 'is_monthly' => $monthly,
                'is_onetime_fee' => !$monthly, 'tuition_fee_bracket_id' => $bracket->id,
                'payment_agreement' => $monthly ? 'installment' : 'full',
            ]));
        }
    }

    private function form(User $student, array $attributes = []): EnrollmentForm
    {
        return EnrollmentForm::create($attributes + [
            'school_year' => '2026-2027', 'grade_level' => 'Kindergarten', 'last_name' => 'Cruz', 'first_name' => 'Ana',
            'email' => $student->email, 'user_id' => $student->id, 'type' => 'new', 'status' => 'pending',
            'academic_year_id' => $this->year->id, 'enrollment_id' => $this->enrollment->id, 'birthdate' => '2020-01-01',
        ]);
    }

    /** @return array{0: User, 1: EnrollmentForm, 2: AcademicRecord} */
    private function enrolledStudent(array $profile = []): array
    {
        $student = $this->user('student');
        $form = $this->form($student);
        $profile = StudentProfile::create($profile + [
            'user_id' => $student->id, 'last_name' => 'Cruz', 'first_name' => 'Ana', 'birthdate' => '2020-01-01',
        ]);
        $record = AcademicRecord::create([
            'school_year' => '2026-2027', 'grade_level' => 'Kindergarten', 'enrollment_id' => $this->enrollment->id,
            'academic_year_id' => $this->year->id, 'student_profile_id' => $profile->id,
        ]);

        return [$student, $form, $record];
    }

    private function classroom(?User $teacher = null, array $attributes = []): Classroom
    {
        $subject = Subject::create(['name' => 'English', 'subject_code' => uniqid(), 'description' => 'E']);

        return Classroom::create($attributes + [
            'name' => 'Sampaguita', 'class_code' => uniqid(), 'description' => 'd', 'subject_id' => $subject->id,
            'strand_id' => $this->kinder->id, 'academic_year_id' => $this->year->id,
            'teacher_id' => ($teacher ?? $this->user('teacher'))->id,
        ]);
    }

    private function account(): PaymentAccount
    {
        return PaymentAccount::create(['account_name' => 'Theos', 'account_number' => '09170000000', 'provider' => 'GCash']);
    }

    private function pay(User $student, EnrollmentForm $form, PaymentType $type, float $amount)
    {
        return $this->actingAs($student)->post(route('student.payments.store'), [
            'payment_account_id' => $this->account()->id, 'enrollment_form_id' => $form->id,
            'payment_type' => $type->value, 'amount' => $amount, 'payment_method' => 'gcash',
            'attachment' => UploadedFile::fake()->create('proof.pdf', 10, 'application/pdf'),
        ]);
    }

    private function approved(User $student, float $amount): Payment
    {
        return Payment::create([
            'user_id' => $student->id, 'payment_account_id' => $this->account()->id, 'amount' => $amount, 'status' => 'approved',
        ]);
    }

    // ---- 1. Enrollment form ----

    public function test_public_form_has_a_disabled_lrn_and_no_additional_documents(): void
    {
        $html = $this->get(route('enrollment.form', ['enrollment' => $this->enrollment->id, 'type' => 'new']))->assertOk()->getContent();

        $this->assertStringNotContainsString('name="lrn"', $html);
        $this->assertMatchesRegularExpression('/placeholder="The registrar will provide your LRN" disabled/', $html);
        $this->assertStringNotContainsString('Additional', $html);
    }

    public function test_public_enrollment_ignores_lrn_and_additional_files_and_records_document_types(): void
    {
        $pdf = fn() => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf');

        $this->post(route('enrollment.store'), [
            'school_year' => '2026-2027', 'grade_level' => 'Kindergarten', 'balik_aral' => 'no', 'type' => 'new', 'lrn' => '999999999999',
            'last_name' => 'Cruz', 'first_name' => 'Ana', 'birthdate' => '2020-01-01', 'birthplace' => 'Imus', 'house_no' => '1',
            'street' => 'Main', 'barangay' => 'B', 'city' => 'Imus', 'province' => 'Cavite', 'zip_code' => '4103', 'parent_name' => 'Jo',
            'contact_number' => '09170000000', 'occupation' => 'Cook', 'academic_year_id' => $this->year->id,
            'enrollment_id' => $this->enrollment->id, 'email' => 'ana@example.com',
            'attachments' => ['birth_certificate' => $pdf(), 'form_138' => $pdf(), 'good_moral' => $pdf(), 'additional' => [$pdf()]],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $form = EnrollmentForm::sole();
        $this->assertNull($form->lrn);
        $this->assertEqualsCanonicalizing(['birth_certificate', 'form_138', 'good_moral'], $form->attachments->pluck('document_type')->all());
    }

    public function test_student_can_re_enroll_without_typing_an_lrn(): void
    {
        [$student] = $this->enrolledStudent(['lrn' => '123456789012']);
        $file = fn($name) => UploadedFile::fake()->create($name, 10, str_ends_with($name, 'pdf') ? 'application/pdf' : 'image/png');

        $this->actingAs($student)->get(route('student.enrollment.create'))->assertOk()->assertDontSee('name="lrn"', false);

        $this->actingAs($student)->post(route('student.enrollment.store'), [
            'school_year' => '2027-2028', 'grade_level' => 'Grade 1', 'last_name' => 'Cruz', 'first_name' => 'Ana',
            'birthdate' => '2020-01-01', 'birthplace' => 'Imus', 'email' => $student->email, 'barangay' => 'B', 'city' => 'Imus', 'province' => 'Cavite',
            'documents' => ['form_138' => $file('a.pdf'), 'birth_certificate' => $file('b.pdf'), 'id_picture' => $file('c.png')],
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $form = EnrollmentForm::latest('id')->first();
        $this->assertSame('123456789012', $form->lrn);
        $this->assertSame($this->enrollment->id, (int) $form->enrollment_id);
        $this->assertContains('id_picture', $form->attachments->pluck('document_type')->all());
    }

    // ---- 2. Student classrooms ----

    public function test_classrooms_open_when_the_teacher_has_no_profile(): void
    {
        $student = $this->user('student');
        $joined = $this->classroom();
        $this->classroom();
        ClassroomStudent::create(['classroom_id' => $joined->id, 'student_id' => $student->id]);

        foreach ([0, 1] as $tab) {
            $this->actingAs($student)->get(route('student.classrooms.index', ['activeTab' => $tab]))
                ->assertOk()->assertSee('ui-avatars.com');
        }
        $this->actingAs($student)->get(route('student.classrooms.show', $joined->id))->assertOk();
    }

    // ---- 3. Requirements and payments ----

    public function test_fee_plan_matches_the_schools_kindergarten_example(): void
    {
        $this->kinderFees();
        $plan = FeePlan::forGradeLevel('Kindergarten');

        $this->assertSame(20527.50, $plan->total());
        $this->assertSame(9527.50, $plan->downPayment());
        $this->assertSame(1100.0, $plan->monthlyDue());
        $this->assertSame(20527.50, $plan->amountDue(PaymentType::FULL));
        $this->assertSame(9527.50, $plan->amountDue(PaymentType::INSTALLMENT));

        $dues = $plan->dues();
        $this->assertCount(11, $dues);
        $this->assertSame(array_fill(0, 10, 1100.0), $dues->skip(1)->pluck('amount')->values()->all());
        $this->assertEqualsWithDelta(20527.50, $dues->sum('amount'), 0.001);

        // After the down payment and half of a month.
        $dues = $plan->dues(10077.50);
        $this->assertSame(['paid', 'partial', 'unpaid'], $dues->take(3)->pluck('status')->all());
        $this->assertSame(550.0, $plan->nextDue(10077.50)['balance']);
    }

    public function test_monthly_dues_always_add_up_to_the_monthly_total(): void
    {
        $plan = new FeePlan(collect([new TuitionFee(['name' => 'Monthly', 'amount' => 1000.05, 'is_monthly' => true])]));

        $this->assertSame(1000.05, round($plan->dues()->sum('amount'), 2));
        $this->assertTrue($plan->isSettledBy(1000.05));
        $this->assertFalse($plan->isSettledBy(1000.04));
    }

    public function test_requirements_page_shows_one_total_with_two_ways_to_pay(): void
    {
        $this->kinderFees();
        $student = $this->user('student');
        $form = $this->form($student);
        $this->account();

        $this->actingAs($student)->get(route('student.enrollment.show', $form->id))->assertOk()
            ->assertSee('Pay ₱20,527.50 at once')
            ->assertSee('₱9,527.50')
            ->assertSee('₱1,100.00 / month × 10 months')
            ->assertSee('Month 10 of 10')
            ->assertSee('data-amount="20527.5"', false)
            ->assertSee('data-amount="9527.5"', false)
            ->assertDontSee('Full Payment Total')
            ->assertDontSee('Installment Total');
    }

    public function test_installment_moves_from_down_payment_to_monthly_dues(): void
    {
        $this->kinderFees();
        $student = $this->user('student');
        $form = $this->form($student);

        $this->pay($student, $form, PaymentType::INSTALLMENT, 9527.50)->assertSessionHasNoErrors()->assertSessionHas('success');

        $payment = Payment::sole();
        $this->assertSame(PaymentType::INSTALLMENT, $payment->payment_type);
        $this->assertSame($form->id, $payment->enrollment_form_id);

        $this->get(route('student.enrollment.show', $form->id))->assertSee('data-amount="1100"', false)->assertSee('data-amount="11000"', false);
    }

    public function test_payment_cannot_be_empty_above_the_balance_or_for_another_student(): void
    {
        $this->kinderFees();
        $student = $this->user('student');
        $form = $this->form($student);
        $other = $this->form($this->user('student'));

        $this->pay($student, $form, PaymentType::FULL, 0)->assertSessionHasErrors('amount');
        $this->pay($student, $form, PaymentType::FULL, 20527.51)->assertSessionHas('error');
        $this->pay($student, $other, PaymentType::FULL, 100)->assertSessionHasErrors('enrollment_form_id');
        $this->assertSame(0, Payment::count());

        $this->pay($student, $form, PaymentType::FULL, 20527.50)->assertSessionHas('success');
        $this->pay($student, $form, PaymentType::FULL, 1)->assertSessionHas('error');
        $this->assertSame(1, Payment::count());
    }

    public function test_down_payment_does_not_unlock_the_report_card_but_the_full_total_does(): void
    {
        $this->kinderFees();
        [$student, , $record] = $this->enrolledStudent(['grades_released' => true]);

        $this->approved($student, 9527.50);
        $this->actingAs($student)->get(route('student.report-card.index'))->assertOk()
            ->assertSee('Report Card Locked')->assertSee('₱20,527.50')->assertSee('₱11,000.00')->assertSee('₱1,100.00 / month × 10 months');
        $this->get(route('student.report-card.print', $record->id))->assertForbidden();

        $this->approved($student, 11000);
        $this->get(route('student.report-card.index'))->assertOk()->assertDontSee('Report Card Locked');
        $this->get(route('student.report-card.print', $record->id))->assertOk();
    }

    public function test_registrar_sees_the_same_total_and_balance(): void
    {
        $this->kinderFees();
        [$student] = $this->enrolledStudent();
        $this->approved($student, 9527.50);

        $this->actingAs($this->user('registrar'))->get(route('registrar.students.show', $student->id))->assertOk()
            ->assertSee('₱20,527.50')->assertSee('₱11,000.00')->assertSee('46.4%');
        $this->get(route('registrar.students.data-report', $student->id))->assertOk()->assertSee('46.4%');
    }

    public function test_admin_fee_pages_show_monthly_fees_per_month(): void
    {
        $this->kinderFees();
        $this->actingAs($this->user('admin'));

        $this->get(route('admin.tuition-fee.index'))->assertOk()->assertSee('₱1,100.00 / month × 10 months');
        $this->get(route('admin.strands.show', $this->kinder->id))->assertOk()->assertSee('₱1,100.00 / month × 10 months');
    }

    // ---- 4. LRN verification ----

    public function test_registrar_verifies_an_lrn(): void
    {
        [$student] = $this->enrolledStudent();
        $registrar = $this->user('registrar');
        $show = route('registrar.students.show', $student->id);
        $verify = route('registrar.students.verify-lrn', $student->id);

        $this->actingAs($registrar)->get($show)->assertOk()->assertSee('Pending - For LIS Verification')->assertSee('Edit LRN');

        foreach (['', '12345', '12345678901a', '1234567890123'] as $invalid) {
            $this->patch($verify, ['lrn' => $invalid])->assertSessionHasErrors('lrn');
        }
        $this->assertNull($student->studentProfile()->first()->lrn);

        $this->patch($verify, ['lrn' => '123456789012'])->assertSessionHasNoErrors();
        $profile = $student->studentProfile()->first();
        $this->assertTrue($profile->is_lrn_verified);
        $this->assertSame($registrar->id, (int) $profile->lrn_verified_by);
        $this->get($show)->assertSee('Verified from DepEd LIS')->assertDontSee('Pending - For LIS Verification');
    }

    public function test_lrn_must_be_unique_and_a_later_change_needs_a_new_verification(): void
    {
        $this->enrolledStudent(['lrn' => '111111111111']);
        [$student] = $this->enrolledStudent(['lrn' => '222222222222', 'lrn_verified_at' => now()]);

        $this->actingAs($this->user('registrar'))
            ->patch(route('registrar.students.verify-lrn', $student->id), ['lrn' => '111111111111'])->assertSessionHasErrors('lrn');

        $profile = $student->studentProfile()->first();
        $profile->update(['first_name' => 'Anna']);
        $this->assertTrue($profile->fresh()->is_lrn_verified);
        $profile->update(['lrn' => '333333333333']);
        $this->assertFalse($profile->fresh()->is_lrn_verified);
    }

    public function test_only_a_registrar_can_verify(): void
    {
        [$student, $form] = $this->enrolledStudent();
        $file = $this->requirement($form);

        $this->actingAs($student)->patch(route('registrar.students.verify-lrn', $student->id), ['lrn' => '123456789012']);
        $this->actingAs($student)->patch(route('registrar.students.requirements.verify', [$student->id, $file->id]));

        $this->assertNull($student->studentProfile()->first()->lrn);
        $this->assertNull($file->fresh()->verified_at);
    }

    // ---- 5. Submitted requirements ----

    private function requirement(EnrollmentForm $form, string $type = 'birth_certificate'): Attachment
    {
        return $form->attachments()->create([
            'file_dir' => "enrollments/{$form->id}/{$type}/x.pdf", 'file_name' => 'x.pdf', 'file_type' => 'application/pdf',
            'file_size' => 10, 'document_type' => $type,
        ]);
    }

    public function test_registrar_views_and_verifies_a_requirement(): void
    {
        [$student, $form] = $this->enrolledStudent();
        $file = $this->requirement($form);
        $status = fn() => $student->submittedRequirements()->mapWithKeys(fn($item) => [$item['document']->value => $item['file']?->verified_at !== null])->all();

        $this->actingAs($this->user('registrar'))->get(route('registrar.students.show', $student->id))->assertOk()
            ->assertSee('Submitted Requirements')->assertSee('Good Moral Certificate')->assertSee('Form 137')->assertSee('2x2 ID Photo')
            ->assertSee(asset("storage/enrollments/{$form->id}/birth_certificate/x.pdf"))->assertSee('Missing');
        $this->assertFalse($status()['birth_certificate']);

        $this->patch(route('registrar.students.requirements.verify', [$student->id, $file->id]))->assertSessionHas('success');
        $this->assertTrue($status()['birth_certificate']);

        // A newly submitted copy has to be verified again.
        $this->requirement($form);
        $this->assertFalse($status()['birth_certificate']);
    }

    public function test_a_file_of_another_student_cannot_be_verified(): void
    {
        [$student] = $this->enrolledStudent();
        [, $otherForm] = $this->enrolledStudent();
        $file = $this->requirement($otherForm);

        $this->actingAs($this->user('registrar'))
            ->patch(route('registrar.students.requirements.verify', [$student->id, $file->id]))->assertNotFound();
        $this->assertNull($file->fresh()->verified_at);
    }

    // ---- 6. Employee leaves ----

    public function test_leave_history_is_above_the_calendar(): void
    {
        $employee = $this->user('employee');
        EmployeeProfile::create(['user_id' => $employee->id, 'first_name' => 'Ben', 'last_name' => 'Reyes', 'leave_credit' => 5]);

        $this->actingAs($employee)->get(route('employee.leaves.index'))->assertOk()
            ->assertSeeInOrder(['Approved Leaves', 'Leave History', 'Leave Calendar']);
    }

    // ---- 7. Classroom calendar ----

    public function test_classroom_calendar_has_task_dates_and_opens_on_the_nearest_task(): void
    {
        $this->travelTo('2026-12-21');
        $teacher = $this->teacherWithProfile();
        $classroom = $this->classroom($teacher);
        $task = fn($name, $start, $end) => Task::create([
            'name' => $name, 'start_date' => $start, 'end_date' => $end, 'description' => 'd', 'score' => 0, 'classroom_id' => $classroom->id,
        ]);
        $page = fn() => $this->actingAs($teacher)->get(route('teacher.classrooms.show', $classroom->id))->assertOk();

        $page()->assertSee('data-initial-date="2026-12-21"', false)->assertSee('No tasks yet');

        $task('Activity 1', '2026-07-01', '2026-07-08');
        $page()->assertSee('data-initial-date="2026-07-08"', false)->assertSee('Jul 01, 2026 – Jul 08, 2026')
            ->assertSee(e('"start":"2026-07-01","end":"2026-07-09"'), false);

        $task('Activity 2', '2027-01-10', '2027-01-12');
        $page()->assertSee('data-initial-date="2027-01-10"', false);
    }

    // ---- 8. Announcements ----

    public function test_unassigned_announcement_is_general_only(): void
    {
        $this->classroom();
        $admin = $this->user('admin');
        $this->actingAs($admin)->get(route('admin.general-announcements.create'))->assertOk()->assertSee('Assign to All')->assertSee('Sampaguita');

        $this->post(route('admin.general-announcements.store'), ['title' => 'T', 'description' => 'D', 'is_posted' => 'on'])->assertRedirect();

        $this->assertSame([1, 0], [GeneralAnnouncement::count(), Announcement::count()]);
    }

    public function test_assigned_announcement_reaches_only_the_assigned_classrooms(): void
    {
        $admin = $this->user('admin');
        $assigned = [$this->classroom($this->teacherWithProfile()), $this->classroom()];
        $unassigned = $this->classroom();
        [$inside, $outside] = [$this->user('student'), $this->user('student')];
        foreach ($assigned as $classroom) {
            ClassroomStudent::create(['classroom_id' => $classroom->id, 'student_id' => $inside->id]);
        }
        ClassroomStudent::create(['classroom_id' => $unassigned->id, 'student_id' => $outside->id]);

        $this->actingAs($admin)->post(route('admin.general-announcements.store'), [
            'title' => 'Field trip', 'description' => 'D', 'is_posted' => 'on', 'classroom_ids' => [$assigned[0]->id, $assigned[1]->id],
            'attachments' => [UploadedFile::fake()->create('waiver.pdf', 10)],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame([0, 2], [GeneralAnnouncement::count(), Announcement::count()]);
        $this->assertSame(1, NotificationLog::where('user_id', $inside->id)->count());
        $this->assertSame(0, NotificationLog::where('user_id', $outside->id)->count());
        $this->assertSame(1, NotificationLog::where('user_id', $assigned[0]->teacher_id)->count());

        $this->get(route('admin.general-announcements.index', ['activeTab' => 1]))->assertOk()->assertSee('Field trip');

        $announcement = $assigned[0]->announcements()->first();
        $show = route('student.announcements.show', ['id' => $announcement->id, 'type' => 'classroom']);
        $list = route('student.announcements.index', ['type' => 'classroom']);
        $this->actingAs($inside)->get($list)->assertOk()->assertSee('Field trip');
        $this->get($show)->assertOk()->assertSee($admin->name)->assertSee('waiver.pdf');
        $this->actingAs($outside)->get($list)->assertOk()->assertDontSee('Field trip');
        $this->get($show)->assertNotFound();
        $this->actingAs($assigned[0]->teacher)
            ->get(route('teacher.announcements.show', ['announcement' => $announcement->id, 'type' => 'classroom']))->assertOk()->assertSee('waiver.pdf');

        $this->actingAs($admin)->delete(route('admin.general-announcements.classroom.destroy', $announcement->id))->assertRedirect();
        $this->assertSame(1, Announcement::count());
    }

    public function test_classroom_announcement_needs_is_posted_and_an_open_classroom(): void
    {
        $this->actingAs($this->user('admin'));
        $send = fn(array $data) => $this->post(route('admin.general-announcements.store'), $data + ['title' => 'T', 'description' => 'D']);

        $send(['classroom_ids' => [$this->classroom()->id]])->assertSessionHasErrors('is_posted');
        $archived = $this->classroom(null, ['is_archived' => true]);
        $send(['is_posted' => 'on', 'classroom_ids' => [$archived->id]])->assertSessionHasErrors('classroom_ids.0');

        $this->assertSame([0, 0], [GeneralAnnouncement::count(), Announcement::count()]);
    }

    // ---- 9. Enrollees ----

    public function test_newest_enrollee_is_on_top_and_name_sort_still_works(): void
    {
        $this->travelTo('2026-06-01');
        $this->form($this->user('student'), ['last_name' => 'Abad']);
        $this->travelTo('2026-06-02');
        $this->form($this->user('student'), ['last_name' => 'Zamora']);
        $this->form($this->user('student'), ['last_name' => 'Mendoza']);

        $page = fn(array $query = []) => $this->actingAs($this->user('registrar'))
            ->get(route('registrar.enrollments.show', [$this->enrollment->id, 'tab' => 'enrollees'] + $query))->assertOk();

        $page()->assertSeeInOrder(['Mendoza, ', 'Zamora, ', 'Abad, ']);
        $page(['sort' => 'asc'])->assertSeeInOrder(['Abad, ', 'Mendoza, ', 'Zamora, ']);
        $page(['sort' => 'desc'])->assertSeeInOrder(['Zamora, ', 'Mendoza, ', 'Abad, ']);
        $page(['sort' => 'nonsense'])->assertSeeInOrder(['Mendoza, ', 'Zamora, ', 'Abad, ']);
    }
}
