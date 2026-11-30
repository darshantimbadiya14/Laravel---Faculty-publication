<?php

namespace Database\Seeders;

use App\Models\Faculty;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $faculty = Faculty::create([
            'employee_code' => 'MU-FCA-001',
            'name' => 'Dr. Asha Mehta',
            'email' => 'asha.mehta@example.edu',
            'department' => 'Computer Applications',
            'designation' => 'Associate Professor',
            'phone' => '9876543210',
        ]);

        $faculty->publications()->create([
            'title' => 'A Study of Web Application Security in Academic Portals',
            'publication_type' => 'Journal Article',
            'venue' => 'International Journal of Computer Applications',
            'co_authors' => 'R. Shah, K. Patel',
            'publication_date' => '2025-06-15',
            'issn_isbn' => '0975-8887',
            'doi' => '10.1000/ijca.2025.0615',
            'indexing' => 'UGC-CARE',
            'status' => 'Published',
        ]);
    }
}
