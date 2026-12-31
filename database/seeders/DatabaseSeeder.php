<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Faculty;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Demo data. Safe to run again: existing records are kept.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // The demo logins use a well-known password.
        if (app()->isProduction()) {
            throw new RuntimeException('The demo data must not be seeded in production.');
        }

        ActivityLog::$muted = true;

        try {
            $faculties = $this->seedFaculties();
            $this->seedUsers($faculties['MU-FCA-001']);
            $this->seedPublications($faculties);
        } finally {
            ActivityLog::$muted = false;
        }
    }

    /** @return array<string, Faculty> */
    private function seedFaculties(): array
    {
        $rows = [
            ['MU-FCA-001', 'Dr. Asha Mehta', 'asha.mehta@example.edu', 'Computer Applications', 'Associate Professor', '9876543210'],
            ['MU-CE-002', 'Dr. Ramesh Iyer', 'ramesh.iyer@example.edu', 'Computer Engineering', 'Professor', '9876543211'],
            ['MU-IT-003', 'Neha Trivedi', 'neha.trivedi@example.edu', 'Information Technology', 'Assistant Professor', '9876543212'],
            ['MU-MG-004', 'Dr. Vikram Rao', 'vikram.rao@example.edu', 'Management', 'Professor', null],
        ];

        $faculties = [];
        foreach ($rows as [$code, $name, $email, $department, $designation, $phone]) {
            $faculties[$code] = Faculty::firstOrCreate(['employee_code' => $code], compact('name', 'email', 'department', 'designation', 'phone'));
        }

        return $faculties;
    }

    private function seedUsers(Faculty $faculty): void
    {
        User::firstOrCreate(['email' => 'admin@example.com'], ['name' => 'Admin', 'password' => 'password', 'role' => 'admin']);
        User::firstOrCreate(['email' => 'staff@example.com'], ['name' => 'Research Cell', 'password' => 'password', 'role' => 'staff']);
        User::firstOrCreate(['email' => $faculty->email], [
            'name' => $faculty->name, 'password' => 'password', 'role' => 'faculty', 'faculty_id' => $faculty->id,
        ]);
    }

    /** @param  array<string, Faculty>  $faculties */
    private function seedPublications(array $faculties): void
    {
        // code, title, type, venue, co-authors, date, volume, issue, pages, issn, doi, indexing, quartile, impact, citations, status, approval
        $rows = [
            ['MU-FCA-001', 'A Study of Web Application Security in Academic Portals', 'Journal Article', 'International Journal of Computer Applications', 'R. Shah, K. Patel', '2025-06-15', '187', '4', '12-19', '0975-8887', '10.1000/ijca.2025.0615', 'UGC-CARE', null, 0.9, 6, 'Published', 'approved'],
            ['MU-FCA-001', 'Lightweight Role Based Access Control for University Systems', 'Conference Paper', 'National Conference on Secure Computing', 'K. Patel', '2024-02-10', null, null, '101-108', null, null, 'Scopus', null, null, 11, 'Published', 'approved'],
            ['MU-FCA-001', 'Predicting Student Performance with Ensemble Models', 'Journal Article', 'Journal of Educational Data Studies', 'S. Joshi', '2026-09-05', '8', '2', '33-47', null, null, 'Scopus', 'Q2', 2.4, 1, 'Published', 'pending'],
            ['MU-CE-002', 'Energy Aware Scheduling in Edge Clusters', 'Journal Article', 'Journal of Distributed Systems Research', 'P. Nair, L. Fernandes', '2023-11-20', '41', '6', '620-641', null, null, 'Web of Science', 'Q1', 5.125, 38, 'Published', 'approved'],
            ['MU-CE-002', 'Adaptive Load Balancing Apparatus for Micro Data Centres', 'Patent', 'Indian Patent Office', 'P. Nair', '2025-01-08', null, null, null, null, null, 'None', null, null, 0, 'Published', 'approved'],
            ['MU-IT-003', 'Gujarati Handwritten Character Recognition using CNN', 'Conference Paper', 'International Conference on Language Technology', 'M. Desai', '2026-03-14', null, null, '55-61', null, null, 'Scopus', null, null, 3, 'Published', 'approved'],
            ['MU-IT-003', 'Internet of Things for Smart Campus', 'Book Chapter', 'Smart Infrastructure Handbook', null, '2026-07-01', null, null, '210-232', null, null, 'Other', null, null, 0, 'Accepted', 'approved'],
            ['MU-MG-004', 'Digital Payments and Small Retailers in Saurashtra', 'Journal Article', 'Indian Management Review', 'H. Vyas', '2022-08-30', '15', '3', '77-90', null, null, 'UGC-CARE', null, 1.1, 19, 'Published', 'approved'],
        ];

        $columns = [
            'publication_type', 'venue', 'co_authors', 'publication_date', 'volume', 'issue', 'pages', 'issn_isbn',
            'doi', 'indexing', 'quartile', 'impact_factor', 'citations', 'status', 'approval_status',
        ];

        foreach ($rows as $row) {
            [$code, $title] = $row;
            $values = array_slice($row, 2);
            $record = Publication::withTrashed()->firstOrNew(['faculty_id' => $faculties[$code]->id, 'title' => $title]);

            if (! $record->exists) {
                $record->forceFill(array_combine($columns, $values))->save();
            }
        }
    }
}
