<?php

namespace Tests\Feature;

use App\Http\Controllers\PublicationImportController;
use App\Models\Faculty;
use App\Models\Publication;
use App\Models\User;
use App\Support\Citation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use ZipArchive;

class PublicationDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->staff()->create());
    }

    private function data(array $override = []): array
    {
        return array_merge([
            'faculty_id' => Faculty::factory()->create()->id,
            'title' => 'Web Application Security in Academic Portals',
            'publication_type' => 'Journal Article',
            'venue' => 'International Journal of Computer Applications',
            'publication_date' => '2025-06-15',
            'indexing' => 'Scopus',
            'status' => 'Published',
        ], $override);
    }

    public static function invalidValues(): array
    {
        return [
            'wrong ISSN check digit' => ['issn_isbn', '0975-8888'],
            'wrong ISBN check digit' => ['issn_isbn', '978-0-306-40615-8'],
            'bad page range' => ['pages', 'abc'],
            'negative citations' => ['citations', '-1'],
            'impact factor with 4 decimals' => ['impact_factor', '1.2345'],
            'unknown quartile' => ['quartile', 'Q5'],
            'script link' => ['url', 'javascript:alert(1)'],
            'impossible date' => ['publication_date', '2025-02-30'],
            'bad DOI' => ['doi', 'abc/123'],
        ];
    }

    #[DataProvider('invalidValues')]
    public function test_invalid_value_is_rejected(string $field, string $value): void
    {
        $this->post(route('publications.store'), $this->data([$field => $value]))->assertSessionHasErrors($field);
        $this->assertDatabaseCount('publications', 0);
    }

    public function test_full_valid_record_is_saved_and_a_doi_link_is_cleaned(): void
    {
        $this->post(route('publications.store'), $this->data([
            'doi' => 'https://doi.org/10.1000/ABC.1', 'issn_isbn' => '978-0-306-40615-7', 'pages' => '45-52',
            'quartile' => 'Q1', 'impact_factor' => '3.125', 'citations' => '',
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('publications', ['doi' => '10.1000/abc.1', 'quartile' => 'Q1', 'citations' => 0]);
    }

    public function test_quartile_needs_scopus_or_web_of_science(): void
    {
        $this->post(route('publications.store'), $this->data(['indexing' => 'UGC-CARE', 'quartile' => 'Q1']))
            ->assertSessionHasErrors('quartile');
    }

    public function test_accepted_paper_may_have_a_near_future_date(): void
    {
        $this->post(route('publications.store'), $this->data([
            'status' => 'Accepted', 'publication_date' => now()->addMonths(3)->format('Y-m-d'),
        ]))->assertSessionHasNoErrors();

        $this->post(route('publications.store'), $this->data([
            'status' => 'Accepted', 'publication_date' => now()->addYears(3)->format('Y-m-d'),
        ]))->assertSessionHasErrors('publication_date');
    }

    public function test_pdf_is_stored_replaced_and_removed_with_the_record(): void
    {
        Storage::fake('local');
        $pdf = fn (string $name) => UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n%%EOF");
        $data = $this->data();

        $this->post(route('publications.store'), $data + ['document' => $pdf('first.pdf')])->assertSessionHasNoErrors();
        $publication = Publication::sole();
        $first = $publication->document_path;
        $this->get(route('publications.document', $publication))->assertOk()->assertDownload('first.pdf');

        $this->put(route('publications.update', $publication), $data + ['document' => $pdf('second.pdf')])->assertSessionHasNoErrors();
        $second = $publication->refresh()->document_path;
        Storage::assertMissing($first);
        Storage::assertExists($second);

        $publication->delete();
        Storage::assertExists($second);
        $publication->forceDelete();
        Storage::assertMissing($second);
    }

    public function test_non_pdf_upload_is_rejected(): void
    {
        // A real file: the fake one reports its type from the name, not from the contents.
        $path = tempnam(sys_get_temp_dir(), 'pub');
        file_put_contents($path, '<?php echo 1;');
        $file = new UploadedFile($path, 'paper.pdf', 'application/pdf', test: true);

        $this->post(route('publications.store'), $this->data(['document' => $file]))->assertSessionHasErrors('document');
    }

    public function test_import_saves_valid_rows_and_reports_the_rest(): void
    {
        Faculty::factory()->create(['employee_code' => 'MU-1']);
        $header = 'employee_code,title,publication_type,venue,publication_date,indexing,status,doi';
        $csv = "\xEF\xBB\xBF{$header}\n"
            ."MU-1,\"A Valid Title, With Comma\",Journal Article,Some Journal,2025-01-10,Scopus,Published,10.1000/one\n"
            ."MU-9,Unknown Faculty Paper,Journal Article,Some Journal,2025-01-10,Scopus,Published,\n"
            ."MU-1,Repeated DOI Paper,Journal Article,Some Journal,2025-01-10,Scopus,Published,10.1000/one\n"
            ."MU-1,Bad Date Paper,Journal Article,Some Journal,10/01/2025,Scopus,Published,\n";

        $this->from(route('publications.import'))
            ->post(route('publications.import.store'), ['file' => UploadedFile::fake()->createWithContent('list.csv', $csv)])
            ->assertRedirect(route('publications.import'));

        $this->assertSame('A Valid Title, With Comma', Publication::sole()->title);
        $this->assertSame([3, 4, 5], array_column(session('failures'), 'row'));
        $this->get(route('publications.import'))->assertOk()->assertSee('Unknown Faculty Paper');
    }

    public function test_import_template_can_be_imported(): void
    {
        Faculty::factory()->create(['employee_code' => 'MU-FCA-001']);
        $csv = $this->get(route('publications.import.template'))->streamedContent();

        $this->post(route('publications.import.store'), ['file' => UploadedFile::fake()->createWithContent('t.csv', $csv)])
            ->assertSessionHas('failures', []);

        $this->assertDatabaseCount('publications', 1);
        $this->assertStringContainsString(implode(',', PublicationImportController::COLUMNS), $csv);
    }

    public function test_import_with_missing_columns_is_rejected(): void
    {
        $this->post(route('publications.import.store'), ['file' => UploadedFile::fake()->createWithContent('x.csv', "title\nABC\n")])
            ->assertSessionHasErrors('file');
    }

    public function test_excel_export_follows_the_filters(): void
    {
        Publication::factory()->create(['title' => 'Included & Paper', 'indexing' => 'Scopus']);
        Publication::factory()->create(['title' => 'Excluded Paper', 'indexing' => 'None']);

        $response = $this->get(route('publications.export', ['indexing' => 'Scopus']))->assertOk();

        $zip = new ZipArchive;
        $zip->open($response->baseResponse->getFile()->getPathname());
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        $this->assertStringContainsString('Included &amp; Paper', $sheet);
        $this->assertStringNotContainsString('Excluded Paper', $sheet);
    }

    public function test_filters_and_sorting_work_together(): void
    {
        $faculty = Faculty::factory()->create(['department' => 'Management']);
        Publication::factory()->for($faculty)->create(['title' => 'Low Cited', 'citations' => 1, 'publication_date' => '2024-01-01']);
        Publication::factory()->for($faculty)->create(['title' => 'High Cited', 'citations' => 9, 'publication_date' => '2024-05-01']);
        Publication::factory()->for($faculty)->create(['title' => 'Other Year', 'publication_date' => '2020-05-01']);

        $this->get(route('publications.index', ['department' => 'Management', 'year' => 2024, 'sort' => 'citations']))
            ->assertOk()
            ->assertSeeInOrder(['High Cited', 'Low Cited'])
            ->assertDontSee('Other Year');
    }

    public function test_doi_lookup_returns_form_values(): void
    {
        Http::preventStrayRequests();
        Http::fake(['api.crossref.org/works/*' => Http::response(['message' => [
            'title' => ['Deep <i>Learning</i>'], 'type' => 'journal-article', 'container-title' => ['Nature'],
            'author' => [['given' => 'Yann', 'family' => 'LeCun'], ['given' => 'Yoshua', 'family' => 'Bengio']],
            'issued' => ['date-parts' => [[2015, 5]]], 'volume' => '521', 'page' => '436-444',
        ]])]);

        $this->getJson(route('publications.doi-lookup', ['doi' => 'https://doi.org/10.1038/nature14539']))
            ->assertOk()
            ->assertJson([
                'title' => 'Deep Learning', 'publication_type' => 'Journal Article', 'venue' => 'Nature',
                'co_authors' => 'Yann LeCun, Yoshua Bengio', 'publication_date' => '2015-05-01',
            ]);
    }

    public function test_doi_lookup_handles_unknown_doi_and_outage(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'api.crossref.org/works/10.1000%2Funknown' => Http::response('', 404),
            'api.crossref.org/works/10.1000%2Fdown' => Http::failedConnection(),
        ]);

        $this->getJson(route('publications.doi-lookup', ['doi' => '10.1000/unknown']))->assertNotFound();
        $this->getJson(route('publications.doi-lookup', ['doi' => '10.1000/down']))->assertServiceUnavailable();
        $this->getJson(route('publications.doi-lookup', ['doi' => 'nonsense']))->assertUnprocessable();
    }

    public function test_citations_are_formatted(): void
    {
        $publication = Publication::factory()->for(Faculty::factory()->create(['name' => 'Dr. Asha Mehta']))->create([
            'title' => 'Security & Portals', 'venue' => 'IJCA', 'co_authors' => 'Asha Mehta, R. Shah', 'publication_date' => '2025-06-15',
            'volume' => '12', 'issue' => '3', 'pages' => '45-52', 'doi' => '10.1000/x_1',
        ]);

        $this->assertSame('Asha Mehta, R. Shah (2025). Security & Portals. IJCA, 12(3), 45-52. https://doi.org/10.1000/x_1', Citation::apa($publication));
        $this->assertSame('Asha Mehta, R. Shah, "Security & Portals," IJCA, vol. 12, no. 3, pp. 45-52, Jun. 2025, doi: 10.1000/x_1.', Citation::ieee($publication));
        $this->assertSame(
            "@article{mehta2025n{$publication->id},\n  author = {Asha Mehta and R. Shah},\n  title = {Security \\& Portals},\n  journal = {IJCA},\n"
            ."  year = {2025},\n  volume = {12},\n  number = {3},\n  pages = {45--52},\n  doi = {10.1000/x_1}\n}",
            Citation::bibtex($publication)
        );
    }
}
