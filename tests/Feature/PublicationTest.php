<?php

namespace Tests\Feature;

use App\Models\Faculty;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->staff()->create());
    }

    private function faculty(): Faculty
    {
        return Faculty::create([
            'employee_code' => 'MU-FCA-001',
            'name' => 'Dr. Asha Mehta',
            'email' => 'asha.mehta@example.edu',
            'department' => 'Computer Applications',
            'designation' => 'Associate Professor',
        ]);
    }

    private function data(Faculty $faculty, array $override = []): array
    {
        return array_merge([
            'faculty_id' => $faculty->id,
            'title' => 'Web Application Security in Academic Portals',
            'publication_type' => 'Journal Article',
            'venue' => 'International Journal of Computer Applications',
            'publication_date' => '2025-06-15',
            'indexing' => 'UGC-CARE',
            'status' => 'Published',
        ], $override);
    }

    public function test_valid_publication_is_stored(): void
    {
        $faculty = $this->faculty();

        $this->post(route('publications.store'), $this->data($faculty))
            ->assertRedirect(route('publications.show', Publication::sole()));

        $this->assertDatabaseHas('publications', [
            'title' => 'Web Application Security in Academic Portals',
        ]);
    }

    public function test_title_is_required(): void
    {
        $faculty = $this->faculty();

        $this->post(route('publications.store'), $this->data($faculty, ['title' => '']))
            ->assertSessionHasErrors('title');
    }

    public function test_future_publication_date_is_rejected(): void
    {
        $faculty = $this->faculty();
        $future = now()->addYear()->format('Y-m-d');

        $this->post(route('publications.store'), $this->data($faculty, ['publication_date' => $future]))
            ->assertSessionHasErrors('publication_date');
    }

    public function test_duplicate_doi_is_rejected(): void
    {
        $faculty = $this->faculty();
        $doi = '10.1000/ijca.2025.0615';

        $this->post(route('publications.store'), $this->data($faculty, ['doi' => $doi]));
        $this->post(route('publications.store'), $this->data($faculty, [
            'title' => 'A Different Title For The Same DOI',
            'doi' => $doi,
        ]))->assertSessionHasErrors('doi');
    }
}
