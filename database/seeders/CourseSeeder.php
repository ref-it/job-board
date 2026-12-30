<?php

namespace Database\Seeders;

use App\Models\Course;
use Illuminate\Database\Seeder;

/**
 * Degree programmes, modelled on the TU Ilmenau
 */
class CourseSeeder extends Seeder
{
    /**
     * @var list<array{de: string, en: string}>
     */
    public const array COURSES = [
        ['de' => 'Elektrotechnik und Informationstechnik', 'en' => 'Electrical Engineering and Information Technology'],
        ['de' => 'Medientechnologie', 'en' => 'Media Technology'],
        ['de' => 'Communications and Signal Processing', 'en' => 'Communications and Signal Processing'],
        ['de' => 'Informatik', 'en' => 'Computer Science'],
        ['de' => 'Ingenieurinformatik', 'en' => 'Computer Engineering'],
        ['de' => 'Biomedizinische Technik', 'en' => 'Biomedical Engineering'],
        ['de' => 'Technische Kybernetik und Systemtheorie', 'en' => 'Engineering Cybernetics and Systems Theory'],
        ['de' => 'Maschinenbau', 'en' => 'Mechanical Engineering'],
        ['de' => 'Fahrzeugtechnik', 'en' => 'Automotive Engineering'],
        ['de' => 'Mechatronik', 'en' => 'Mechatronics'],
        ['de' => 'Optische Systemtechnik/Optronik', 'en' => 'Optical Systems Engineering/Optronics'],
        ['de' => 'Mathematik', 'en' => 'Mathematics'],
        ['de' => 'Technische Physik', 'en' => 'Engineering Physics'],
        ['de' => 'Werkstoffwissenschaft', 'en' => 'Materials Science'],
        ['de' => 'Wirtschaftsingenieurwesen', 'en' => 'Industrial Engineering'],
        ['de' => 'Wirtschaftsinformatik', 'en' => 'Business Informatics'],
        ['de' => 'Medienwirtschaft', 'en' => 'Media Economics'],
        ['de' => 'Angewandte Medien- und Kommunikationswissenschaft', 'en' => 'Applied Media and Communication Science'],
    ];

    public function run(): void
    {
        foreach (self::COURSES as $title) {
            Course::where('title->de', $title['de'])->exists() || Course::create(['title' => $title]);
        }
    }
}
