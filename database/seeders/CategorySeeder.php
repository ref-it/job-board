<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * @var list<array{de: string, en: string}>
     */
    public const array CATEGORIES = [
        ['de' => 'Werkstudium', 'en' => 'Working student'],
        ['de' => 'Praktikum', 'en' => 'Internship'],
        ['de' => 'Abschlussarbeit', 'en' => 'Thesis'],
        ['de' => 'Studentische Hilfskraft', 'en' => 'Student assistant'],
        ['de' => 'Minijob', 'en' => 'Mini job'],
        ['de' => 'Teilzeit', 'en' => 'Part-time'],
        ['de' => 'Berufseinstieg', 'en' => 'Graduate position'],
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $title) {
            Category::where('title->de', $title['de'])->exists() || Category::create(['title' => $title]);
        }
    }
}
