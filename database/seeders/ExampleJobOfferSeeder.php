<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Course;
use App\Models\Organization;
use App\Support\Logo;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

/**
 * Example organisations (password "password") and job offers in every state:
 * published, featured, waiting for approval, approved for later and expired.
 * The organisations are made up.
 */
class ExampleJobOfferSeeder extends Seeder
{
    /**
     * Centres of the towns of the example offers: latitude, longitude
     *
     * @var array<string, array{float, float}>
     */
    private const array TOWNS = [
        'Ilmenau' => [50.6838, 10.9195],
        'Erfurt' => [50.9787, 11.0328],
        'Arnstadt' => [50.8342, 10.9464],
    ];

    private const array ORGANIZATIONS = [
        'test@example.com' => [
            'name' => 'Muster GmbH',
            'website' => 'muster.example',
            'description' => 'Die Muster GmbH entwickelt seit über 20 Jahren Mess- und Prüfsysteme für die Industrie. Mit rund 80 Mitarbeitenden in Ilmenau verbinden wir Elektronik, Software und Mechanik zu Lösungen aus einer Hand.',
        ],
        'jobs@softwarewerk.example' => [
            'name' => 'Thüringer Softwarewerk GmbH',
            'website' => 'softwarewerk.example',
            'logo' => [[37, 99, 235], 'circle'],
            'linkedin' => 'thueringer-softwarewerk',
            'description' => 'Das Thüringer Softwarewerk entwickelt Webanwendungen und Plattformen für Verwaltungen, Hochschulen und den Mittelstand. Unser Team arbeitet agil, hybrid und mit kurzen Wegen zwischen Entwicklung und Kundschaft.',
        ],
        'karriere@optik-praezision.example' => [
            'name' => 'Optik & Präzision Ilmenau AG',
            'website' => 'optik-praezision.example',
            'logo' => [[13, 148, 136], 'ring'],
            'description' => 'Wir fertigen hochpräzise optische Komponenten und Messsysteme für Medizintechnik, Halbleiterindustrie und Forschung. Unsere Entwicklungsabteilung arbeitet eng mit Hochschulen in der Region zusammen.',
        ],
        'personal@energie-netze.example' => [
            'name' => 'Erfurter Energie- und Netztechnik GmbH',
            'website' => 'energie-netze.example',
            'logo' => [[234, 179, 8], 'diamond'],
            'xing' => 'energie-netze-erfurt',
            'description' => 'Als regionaler Netzbetreiber sorgen wir für eine sichere Strom- und Wärmeversorgung in Mittelthüringen. Wir treiben die Digitalisierung unserer Netze und den Ausbau erneuerbarer Energien voran.',
        ],
        'team@campus-medienhaus.example' => [
            'name' => 'Campus Medienhaus e. V.',
            'website' => 'campus-medienhaus.example',
            'instagram' => 'campusmedienhaus',
            'mastodon' => 'social.example/@campusmedienhaus',
            'description' => 'Der Campus Medienhaus e. V. betreibt ein studentisches Radio, ein Online-Magazin und eine Videoredaktion. Bei uns lernen Studierende Medienproduktion in der Praxis.',
        ],
        'bewerbung@fahrzeugtechnik-thueringen.example' => [
            'name' => 'Fahrzeugtechnik Thüringen GmbH',
            'website' => 'fahrzeugtechnik-thueringen.example',
            'logo' => [[220, 38, 38], 'bars'],
            'description' => 'Wir entwickeln und erproben Antriebs- und Fahrwerkskomponenten für Elektrofahrzeuge. An unseren Prüfständen in Arnstadt arbeiten Ingenieurinnen, Techniker und Studierende Hand in Hand.',
        ],
    ];

    /**
     * status: published, pending (waiting for approval), scheduled (approved,
     * visible later) or expired
     */
    private const array CONTACTS = [
        'Anna Schröder', 'Jonas Becker', 'Lea Hoffmann', 'Mehmet Yılmaz', 'Sophie Wagner',
        'Lukas Richter', 'Mia Krüger', 'Paul Neumann', 'Emilia Schulz', 'Ben Zimmermann',
    ];

    private const array OFFERS = [
        [
            'organization' => 'jobs@softwarewerk.example', 'status' => 'published', 'featured' => true,
            'title' => 'Werkstudent:in Webentwicklung (Laravel/Livewire)', 'category' => 'Werkstudium',
            'courses' => ['Informatik', 'Ingenieurinformatik', 'Wirtschaftsinformatik'],
            'place' => 'Ilmenau', 'remote' => true, 'salary' => '16 € pro Stunde, 10–20 Stunden pro Woche', 'link' => 'softwarewerk.example/karriere/werkstudium-web',
            'tasks' => ['Weiterentwicklung unserer Webanwendungen mit Laravel und Livewire', 'Umsetzung von Oberflächen mit Tailwind CSS', 'Schreiben automatisierter Tests', 'Mitarbeit in einem agilen Team mit Code-Reviews'],
            'profile' => ['Studium der Informatik oder eines verwandten Fachs', 'Erste Erfahrung mit PHP und JavaScript', 'Interesse an sauberem, wartbarem Code'],
        ],
        [
            'organization' => 'jobs@softwarewerk.example', 'status' => 'published',
            'title' => 'Abschlussarbeit: Barrierefreiheit in Webformularen automatisiert prüfen', 'category' => 'Abschlussarbeit',
            'courses' => ['Informatik', 'Angewandte Medien- und Kommunikationswissenschaft'],
            'place' => 'Ilmenau', 'remote' => true,
            'tasks' => ['Analyse bestehender Werkzeuge zur Prüfung der Barrierefreiheit', 'Konzeption und prototypische Umsetzung automatisierter Prüfungen', 'Evaluation mit echten Formularen aus unseren Projekten'],
            'profile' => ['Bachelor- oder Masterstudium', 'Kenntnisse in HTML und JavaScript', 'Interesse an digitaler Barrierefreiheit'],
        ],
        [
            'organization' => 'jobs@softwarewerk.example', 'status' => 'pending',
            'title' => 'Praktikum DevOps und Cloud-Infrastruktur', 'category' => 'Praktikum',
            'courses' => ['Informatik', 'Ingenieurinformatik'],
            'place' => 'Erfurt', 'remote' => false, 'salary' => '1.200 € pro Monat',
            'tasks' => ['Automatisierung von Deployments mit CI/CD-Pipelines', 'Betrieb von Containern und Datenbanken', 'Überwachung und Optimierung unserer Systeme'],
            'profile' => ['Grundkenntnisse in Linux', 'Interesse an Automatisierung', 'Verfügbarkeit für mindestens drei Monate'],
        ],
        [
            'organization' => 'karriere@optik-praezision.example', 'status' => 'published', 'featured' => true,
            'title' => 'Praktikum Optikdesign und Simulation', 'category' => 'Praktikum',
            'courses' => ['Optische Systemtechnik/Optronik', 'Technische Physik'],
            'place' => 'Ilmenau', 'remote' => false, 'salary' => '1.100 € pro Monat',
            'tasks' => ['Simulation optischer Systeme mit Zemax', 'Unterstützung bei der Auslegung neuer Objektive', 'Messungen im Optiklabor'],
            'profile' => ['Studium der Optik, Physik oder eines verwandten Fachs', 'Grundkenntnisse in geometrischer Optik', 'Sorgfältige Arbeitsweise'],
        ],
        [
            'organization' => 'karriere@optik-praezision.example', 'status' => 'published',
            'title' => 'Masterarbeit: KI-gestützte Fehlererkennung in optischen Oberflächen', 'category' => 'Abschlussarbeit',
            'courses' => ['Informatik', 'Optische Systemtechnik/Optronik', 'Technische Kybernetik und Systemtheorie'],
            'place' => 'Ilmenau', 'remote' => false,
            'tasks' => ['Aufbau eines Datensatzes aus Prüfbildern', 'Training und Vergleich von Modellen zur Fehlererkennung', 'Integration in unsere Prüfstrecke'],
            'profile' => ['Masterstudium', 'Erfahrung mit Python und maschinellem Lernen', 'Interesse an Bildverarbeitung'],
        ],
        [
            'organization' => 'karriere@optik-praezision.example', 'status' => 'expired',
            'title' => 'Studentische Hilfskraft Messtechnik', 'category' => 'Studentische Hilfskraft',
            'courses' => ['Technische Physik', 'Maschinenbau'],
            'place' => 'Ilmenau', 'remote' => false, 'salary' => '14 € pro Stunde',
            'tasks' => ['Durchführung von Messreihen', 'Auswertung und Dokumentation der Ergebnisse'],
            'profile' => ['Studium im technischen Bereich', 'Zuverlässigkeit'],
        ],
        [
            'organization' => 'personal@energie-netze.example', 'status' => 'published',
            'title' => 'Werkstudent:in Netzplanung und erneuerbare Energien', 'category' => 'Werkstudium',
            'courses' => ['Elektrotechnik und Informationstechnik', 'Wirtschaftsingenieurwesen'],
            'place' => 'Erfurt', 'remote' => true, 'salary' => '15,50 € pro Stunde',
            'tasks' => ['Unterstützung bei der Planung von Netzanschlüssen für Photovoltaik- und Windanlagen', 'Netzberechnungen mit PowerFactory', 'Aufbereitung von Daten für Genehmigungsverfahren'],
            'profile' => ['Studium der Elektrotechnik oder des Wirtschaftsingenieurwesens', 'Interesse an der Energiewende', 'Gute Kenntnisse in Excel'],
        ],
        [
            'organization' => 'personal@energie-netze.example', 'status' => 'scheduled',
            'title' => 'Berufseinstieg als Ingenieur:in Schutztechnik', 'category' => 'Berufseinstieg',
            'courses' => ['Elektrotechnik und Informationstechnik'],
            'place' => 'Erfurt', 'remote' => false, 'salary' => 'Nach Tarifvertrag',
            'tasks' => ['Parametrierung und Prüfung von Schutzgeräten', 'Störungsanalysen im Hochspannungsnetz', 'Mitarbeit in Projekten zur Netzdigitalisierung'],
            'profile' => ['Abgeschlossenes Studium der Elektrotechnik', 'Kenntnisse der elektrischen Energietechnik', 'Führerschein Klasse B'],
        ],
        [
            'organization' => 'personal@energie-netze.example', 'status' => 'published',
            'title' => 'Bachelorarbeit: Lastprognosen für Wärmepumpen im Verteilnetz', 'category' => 'Abschlussarbeit',
            'courses' => ['Elektrotechnik und Informationstechnik', 'Mathematik', 'Wirtschaftsinformatik'],
            'place' => 'Erfurt', 'remote' => true,
            'tasks' => ['Analyse von Messdaten aus Ortsnetzstationen', 'Entwicklung eines Prognosemodells', 'Bewertung der Ergebnisse für die Netzplanung'],
            'profile' => ['Bachelorstudium', 'Kenntnisse in Statistik und Python oder R'],
        ],
        [
            'organization' => 'team@campus-medienhaus.example', 'status' => 'published',
            'title' => 'Videoredakteur:in auf Minijob-Basis', 'category' => 'Minijob',
            'courses' => ['Medientechnologie', 'Angewandte Medien- und Kommunikationswissenschaft', 'Medienwirtschaft'],
            'place' => 'Ilmenau', 'remote' => false, 'salary' => '556 € pro Monat',
            'tasks' => ['Drehen und Schneiden kurzer Beiträge über das Campusleben', 'Betreuung unseres Videokanals', 'Einarbeitung neuer Mitglieder'],
            'profile' => ['Erfahrung mit Kamera und Schnittsoftware', 'Kreativität und Teamgeist'],
        ],
        [
            'organization' => 'team@campus-medienhaus.example', 'status' => 'published',
            'title' => 'Studentische Hilfskraft Social Media', 'category' => 'Studentische Hilfskraft',
            'courses' => ['Medienwirtschaft', 'Angewandte Medien- und Kommunikationswissenschaft'],
            'place' => 'Ilmenau', 'remote' => true, 'salary' => '13,50 € pro Stunde, 8 Stunden pro Woche',
            'tasks' => ['Planung und Erstellung von Beiträgen für unsere Kanäle', 'Auswertung der Reichweite', 'Absprache mit den Redaktionen'],
            'profile' => ['Sicherer Umgang mit sozialen Netzwerken', 'Gutes Gespür für Sprache'],
        ],
        [
            'organization' => 'bewerbung@fahrzeugtechnik-thueringen.example', 'status' => 'published', 'featured' => true,
            'title' => 'Praktikum Prüfstandsversuche E-Antriebe', 'category' => 'Praktikum',
            'courses' => ['Fahrzeugtechnik', 'Maschinenbau', 'Mechatronik'],
            'place' => 'Arnstadt', 'remote' => false, 'salary' => '1.300 € pro Monat',
            'tasks' => ['Vorbereitung und Durchführung von Versuchen an Antriebsprüfständen', 'Auswertung von Messdaten mit MATLAB', 'Mitarbeit bei der Weiterentwicklung der Prüfstände'],
            'profile' => ['Studium der Fahrzeugtechnik, des Maschinenbaus oder der Mechatronik', 'Praktische Veranlagung', 'Grundkenntnisse in MATLAB'],
        ],
        [
            'organization' => 'bewerbung@fahrzeugtechnik-thueringen.example', 'status' => 'published',
            'title' => 'Werkstudent:in Konstruktion Fahrwerk', 'category' => 'Werkstudium',
            'courses' => ['Maschinenbau', 'Fahrzeugtechnik'],
            'place' => 'Arnstadt', 'remote' => false, 'salary' => '15 € pro Stunde',
            'tasks' => ['Konstruktion von Bauteilen in CATIA', 'Erstellung von Zeichnungen und Stücklisten', 'Abstimmung mit Fertigung und Versuch'],
            'profile' => ['Kenntnisse in einem 3D-CAD-System', 'Verständnis für Fertigungsverfahren'],
        ],
        [
            'organization' => 'bewerbung@fahrzeugtechnik-thueringen.example', 'status' => 'expired',
            'title' => 'Ferienjob Montage', 'category' => 'Teilzeit',
            'courses' => ['Maschinenbau', 'Mechatronik', 'Fahrzeugtechnik'],
            'place' => 'Arnstadt', 'remote' => false, 'salary' => '14 € pro Stunde',
            'tasks' => ['Unterstützung bei der Montage von Prototypen'],
            'profile' => ['Handwerkliches Geschick'],
        ],
        [
            'organization' => 'test@example.com', 'status' => 'published',
            'title' => 'Werkstudent:in Embedded Software', 'category' => 'Werkstudium',
            'courses' => ['Ingenieurinformatik', 'Elektrotechnik und Informationstechnik', 'Mechatronik'],
            'place' => 'Ilmenau', 'remote' => false, 'salary' => '15 € pro Stunde',
            'tasks' => ['Entwicklung von Firmware für Mikrocontroller in C', 'Inbetriebnahme neuer Elektronikbaugruppen', 'Automatisierte Tests mit Python'],
            'profile' => ['Kenntnisse in C', 'Grundlagen der Elektronik', 'Freude am Arbeiten nah an der Hardware'],
        ],
        [
            'organization' => 'test@example.com', 'status' => 'pending',
            'title' => 'Teilzeitstelle Qualitätssicherung', 'category' => 'Teilzeit',
            'courses' => ['Werkstoffwissenschaft', 'Maschinenbau'],
            'place' => 'Ilmenau', 'remote' => false, 'salary' => '20 Stunden pro Woche, nach Vereinbarung',
            'tasks' => ['Prüfung eingehender Bauteile', 'Pflege der Prüfdokumentation'],
            'profile' => ['Technisches Studium', 'Genaue Arbeitsweise'],
        ],
        [
            'organization' => 'test@example.com', 'status' => 'published',
            'title' => 'Studentische Hilfskraft Datenauswertung', 'category' => 'Studentische Hilfskraft',
            'courses' => ['Mathematik', 'Technische Kybernetik und Systemtheorie', 'Biomedizinische Technik'],
            'place' => null, 'remote' => true, 'salary' => '14 € pro Stunde',
            'tasks' => ['Auswertung von Messreihen aus Kundenprojekten', 'Erstellung von Diagrammen und Kurzberichten'],
            'profile' => ['Sicherer Umgang mit Python oder MATLAB', 'Selbstständige Arbeitsweise'],
        ],
    ];

    public function run(): void
    {
        $categories = Category::all()->keyBy(fn (Category $category): string => $category->title['de']);
        $courses = Course::all()->keyBy(fn (Course $course): string => $course->title['de']);
        $password = Hash::make('password');

        $organizations = [];
        foreach (self::ORGANIZATIONS as $email => $data) {
            $organization = Organization::firstOrCreate(['email' => $email], [
                'name' => $data['name'],
                'password' => $password,
                'description' => '<p>'.e($data['description']).'</p>',
                'website' => $data['website'],
                'linkedin' => $data['linkedin'] ?? null,
                'xing' => $data['xing'] ?? null,
                'instagram' => $data['instagram'] ?? null,
                'mastodon' => $data['mastodon'] ?? null,
            ]);

            // not mass assignable: the example accounts are ready to use
            if (! $organization->hasVerifiedEmail()) {
                $organization->markEmailAsVerified();
            }

            if (isset($data['logo']) && $organization->logo === null) {
                $this->drawLogo($organization, ...$data['logo']);
            }

            $organizations[$email] = $organization;
        }

        foreach (self::OFFERS as $index => $offer) {
            $organization = $organizations[$offer['organization']];

            if ($organization->jobOffers()->where('title', $offer['title'])->exists()) {
                continue;
            }

            [$from, $until] = $this->period($offer['status'], $index);
            $town = self::TOWNS[$offer['place'] ?? ''] ?? null;

            $jobOffer = $organization->jobOffers()->make([
                'title' => $offer['title'],
                'description' => $this->description($offer['tasks'], $offer['profile']),
                'categories' => [$categories->get($offer['category'])?->id],
                'courses' => collect($offer['courses'])->map(fn (string $title) => $courses->get($title)?->id)->filter()->values()->all(),
                'place' => $offer['place'],
                'remote' => $offer['remote'],
                'link' => $offer['link'] ?? null,
                'salary' => $offer['salary'] ?? null,
                'published_from' => $from,
                'published_until' => $until,
                'contact_person' => self::CONTACTS[$index % count(self::CONTACTS)],
                'contact_email' => $offer['organization'],
                'contact_phone' => $index % 2 === 0 ? sprintf('+49 3677 69%04d', 1000 + $index * 37) : null,
                'contact_public' => $index % 3 !== 0,
            ]);

            $jobOffer->forceFill([
                // somewhere in the town, a little apart for each offer
                'latitude' => $town !== null ? round($town[0] + ($index % 5 - 2) * 0.003, 6) : null,
                'longitude' => $town !== null ? round($town[1] + ($index % 3 - 1) * 0.005, 6) : null,
                'approved' => $offer['status'] !== 'pending',
                'approved_at' => $offer['status'] === 'pending' ? null : $from,
                'featured' => $offer['featured'] ?? false,
            ])->save();
        }
    }

    /**
     * @return array{Carbon, Carbon}
     */
    private function period(string $status, int $index): array
    {
        return match ($status) {
            'scheduled' => [today()->addWeeks(2), today()->addWeeks(10)],
            'expired' => [today()->subMonths(3), today()->subWeeks(2)],
            // spread over the last weeks, so the list has an order
            default => [today()->subDays($index * 3), today()->addWeeks(4 + $index % 8)],
        };
    }

    /**
     * @param  list<string>  $tasks
     * @param  list<string>  $profile
     */
    private function description(array $tasks, array $profile): string
    {
        $list = fn (array $items): string => '<ul>'.implode('', array_map(fn (string $item): string => '<li><p>'.e($item).'</p></li>', $items)).'</ul>';

        return '<h2>Deine Aufgaben</h2>'.$list($tasks)
            .'<h2>Dein Profil</h2>'.$list($profile)
            .'<p>Wir freuen uns auf deine <strong>Bewerbung</strong>!</p>';
    }

    /**
     * A simple made-up logo: a white shape on a coloured square, stored the
     * same way as an upload.
     *
     * @param  array{int<0, 255>, int<0, 255>, int<0, 255>}  $rgb
     */
    private function drawLogo(Organization $organization, array $rgb, string $shape): void
    {
        $size = 600;
        $image = imagecreatetruecolor($size, $size);
        $background = imagecolorallocate($image, ...$rgb);
        $white = imagecolorallocate($image, 255, 255, 255);
        if ($background === false || $white === false) {
            return;
        }

        imagefill($image, 0, 0, $background);
        match ($shape) {
            'circle' => imagefilledellipse($image, 300, 300, 320, 320, $white),
            'ring' => [imagefilledellipse($image, 300, 300, 360, 360, $white), imagefilledellipse($image, 300, 300, 200, 200, $background)],
            'diamond' => imagefilledpolygon($image, [300, 110, 490, 300, 300, 490, 110, 300], $white),
            default => [imagefilledrectangle($image, 140, 160, 460, 220, $white), imagefilledrectangle($image, 140, 270, 400, 330, $white), imagefilledrectangle($image, 140, 380, 340, 440, $white)],
        };

        $path = tempnam(sys_get_temp_dir(), 'logo');
        if ($path === false) {
            return;
        }

        imagepng($image, $path);
        Logo::store($organization, new UploadedFile($path, 'logo.png', 'image/png', null, true), 0, 0, $size);
        File::delete($path);
    }
}
