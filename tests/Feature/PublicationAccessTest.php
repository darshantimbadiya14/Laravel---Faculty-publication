<?php

namespace Tests\Feature;

use App\Models\Faculty;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicationAccessTest extends TestCase
{
    use RefreshDatabase;

    private function formData(Publication $publication, array $override = []): array
    {
        return array_merge($publication->only([
            'faculty_id', 'title', 'publication_type', 'venue', 'indexing', 'status',
        ]), ['publication_date' => $publication->publication_date->format('Y-m-d')], $override);
    }

    public function test_every_page_opens_for_an_admin(): void
    {
        $this->seed();
        $this->actingAs(User::where('role', 'admin')->sole());
        $publication = Publication::firstOrFail();

        foreach ([
            route('dashboard'), route('publications.index'), route('publications.create'),
            route('publications.show', $publication), route('publications.edit', $publication),
            route('publications.report'), route('publications.import'), route('publications.import.template'),
            route('publications.trash'), route('faculties.index'), route('faculties.create'),
            route('faculties.show', $publication->faculty), route('faculties.edit', $publication->faculty), route('logs.index'),
        ] as $url) {
            $this->assertSame(200, $this->get($url)->getStatusCode(), $url);
        }
    }

    public function test_demo_data_can_be_seeded_twice(): void
    {
        $this->seed();
        $count = Publication::count();

        $this->seed();

        $this->assertSame($count, Publication::count());
    }

    public function test_login_works_and_is_rate_limited(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.attempt'), ['email' => 'other@example.com', 'password' => 'wrong']);
        }
        $this->post(route('login.attempt'), ['email' => 'other@example.com', 'password' => 'wrong'])->assertTooManyRequests();

        $this->post(route('login.attempt'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_faculty_submission_is_pending_and_always_their_own(): void
    {
        [$own, $other] = Faculty::factory()->count(2)->create();
        $draft = Publication::factory()->make(['faculty_id' => $other->id]);

        $this->actingAs(User::factory()->forFaculty($own)->create())
            ->post(route('publications.store'), $this->formData($draft, ['approval_status' => 'approved']))
            ->assertSessionHasNoErrors();

        $saved = Publication::sole();
        $this->assertSame($own->id, $saved->faculty_id);
        $this->assertSame('pending', $saved->approval_status);
    }

    public function test_faculty_cannot_change_another_members_publication(): void
    {
        $user = User::factory()->forFaculty(Faculty::factory()->create())->create();
        $publication = Publication::factory()->create();
        $this->actingAs($user);

        $this->get(route('publications.edit', $publication))->assertForbidden();
        $this->put(route('publications.update', $publication), $this->formData($publication))->assertForbidden();
        $this->delete(route('publications.destroy', $publication))->assertForbidden();
        $this->patch(route('publications.review', $publication), ['decision' => 'approved'])->assertForbidden();
        $this->assertNotSoftDeleted($publication);
    }

    public function test_pending_record_is_hidden_from_other_faculty_everywhere(): void
    {
        $publication = Publication::factory()->pending()->create(['title' => 'Secret Unreviewed Work', 'document_path' => 'publications/x.pdf']);
        $this->actingAs(User::factory()->forFaculty(Faculty::factory()->create())->create());

        $this->get(route('publications.show', $publication))->assertForbidden();
        $this->get(route('publications.document', $publication))->assertForbidden();

        foreach ([route('publications.index'), route('publications.report'), route('dashboard'), route('faculties.show', $publication->faculty)] as $url) {
            $this->get($url)->assertOk()->assertDontSee('Secret Unreviewed Work');
        }
    }

    public function test_faculty_edit_sends_an_approved_record_back_for_review(): void
    {
        $publication = Publication::factory()->create();

        $this->actingAs(User::factory()->forFaculty($publication->faculty)->create())
            ->put(route('publications.update', $publication), $this->formData($publication, ['citations' => 99]))
            ->assertSessionHasNoErrors();

        $this->assertSame('pending', $publication->refresh()->approval_status);
        $this->assertSame(99, $publication->citations);
    }

    public function test_rejection_needs_remarks(): void
    {
        $publication = Publication::factory()->pending()->create();
        $this->actingAs(User::factory()->staff()->create());

        $this->patch(route('publications.review', $publication), ['decision' => 'rejected'])->assertSessionHasErrors('remarks');
        $this->assertSame('pending', $publication->refresh()->approval_status);

        $this->patch(route('publications.review', $publication), ['decision' => 'rejected', 'remarks' => 'Wrong ISSN entered'])
            ->assertSessionHasNoErrors();
        $this->assertSame('rejected', $publication->refresh()->approval_status);
    }

    public function test_approval_without_remarks_is_accepted_from_the_form(): void
    {
        $publication = Publication::factory()->pending()->create();

        $this->actingAs(User::factory()->staff()->create())
            ->patch(route('publications.review', $publication), ['decision' => 'approved', 'remarks' => ''])
            ->assertSessionHasNoErrors();

        $this->assertSame('approved', $publication->refresh()->approval_status);
    }

    public function test_deleted_record_can_be_restored_and_only_admin_deletes_permanently(): void
    {
        $publication = Publication::factory()->create();
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->delete(route('publications.destroy', $publication));
        $this->assertSoftDeleted($publication);

        $this->delete(route('publications.force-delete', $publication))->assertForbidden();
        $this->patch(route('publications.restore', $publication))->assertRedirect();
        $this->assertNotSoftDeleted($publication);

        $publication->delete();
        $this->actingAs(User::factory()->admin()->create())->delete(route('publications.force-delete', $publication));
        $this->assertModelMissing($publication);
    }

    public function test_faculty_member_with_publications_in_the_bin_is_not_deleted(): void
    {
        $publication = Publication::factory()->create();
        $publication->delete();
        $this->actingAs(User::factory()->admin()->create());

        $this->delete(route('faculties.destroy', $publication->faculty))->assertSessionHas('error');
        $this->assertModelExists($publication->faculty);
    }

    public function test_admin_creates_a_faculty_login_and_staff_cannot(): void
    {
        $faculty = Faculty::factory()->create();
        $password = ['password' => 'secret123', 'password_confirmation' => 'secret123'];

        $this->actingAs(User::factory()->staff()->create())->put(route('faculties.login', $faculty), $password)->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->put(route('faculties.login', $faculty), $password)->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => $faculty->email, 'role' => 'faculty', 'faculty_id' => $faculty->id]);
    }

    public function test_activity_log_is_for_admin_only(): void
    {
        $this->actingAs(User::factory()->staff()->create())->get(route('logs.index'))->assertForbidden();
    }

    public function test_h_index_counts_approved_publications_only(): void
    {
        $faculty = Faculty::factory()->create();
        foreach ([10, 5, 3, 2] as $citations) {
            Publication::factory()->for($faculty)->create(['citations' => $citations]);
        }
        Publication::factory()->for($faculty)->pending()->create(['citations' => 50]);

        $this->assertSame(3, $faculty->hIndex());
    }
}
