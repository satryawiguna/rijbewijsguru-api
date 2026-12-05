<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Plan;

class PlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $plans = [
            // DAG (Day) - 25% discount
            [
                'name' => 'DAG',
                'type' => 'B2C',
                'slot' => null, // unlimited practice exams for 24 hours
                'duration' => '1 day',
                'base_price' => 14.95,
                'description' => 'onbeperkt oefenexamens voor 24 uur',
                'is_enable' => true,
                'is_built_in' => false,
            ],
            // WEEK - 38% discount (Most popular)
            [
                'name' => 'WEEK',
                'type' => 'B2C',
                'slot' => null, // unlimited practice exams for 1 week
                'duration' => '7 days',
                'base_price' => 24.99,
                'description' => 'onbeperkt oefenexamens voor 1 week',
                'is_enable' => true,
                'is_built_in' => false,
            ],
            // MAAND (Month) - 45% discount (Most chosen)
            [
                'name' => 'MAAND',
                'type' => 'B2C',
                'slot' => null, // unlimited practice exams for 1 month
                'duration' => '30 days',
                'base_price' => 34.99,
                'description' => 'onbeperkt oefenexamens voor 1 maand',
                'is_enable' => true,
                'is_built_in' => false,
            ],

            // B2B Plans
            // 10 Licenties
            [
                'name' => '10 Licenties',
                'type' => 'B2B',
                'slot' => 10, // nodig tot 10 leerlingen per maand uit
                'duration' => '30 days',
                'base_price' => 49.99,
                'description' => 'Geschikt voor kleinere rijscholen. Nodig eenvoudig leerlingen uit in het systeem. Inclusief alle oefenexamens en AI-ondersteuning. Werkt op mobiel, tablet en computer. Helpt je leerlingen sneller laten slagen.',
                'is_enable' => true,
                'is_built_in' => false,
            ],
            // 20 Licenties (Most chosen)
            [
                'name' => '20 Licenties',
                'type' => 'B2B',
                'slot' => 20, // nodig tot 20 leerlingen per maand uit
                'duration' => '30 days',
                'base_price' => 84.99,
                'description' => 'Populair bij middelgrote rijscholen. Uitnodigen en beheren van leerlingen gaat eenvoudig. Inclusief onbeperkte oefenexamens + AI-assistent. Meer leerlingen begeleiden tegen een lagere prijs per licentie. Verhoogt de slagingskans én waardering van je rijschool.',
                'is_enable' => true,
                'is_built_in' => false,
            ],
            // Op Maat - Vanaf 20+ Leerlingen (Custom)
            [
                'name' => 'Op Maat - Vanaf 20+ Leerlingen',
                'type' => 'B2B',
                'slot' => 20, // meer dan 20 leerlingen per maand
                'duration' => '30 days',
                'base_price' => 0.00, // Custom pricing - contact required
                'description' => 'Perfect voor grote rijscholen of franchise-organisaties. Flexibel aantal licenties, afgestemd op jullie behoeften. Persoonlijk voorstel met scherpe prijsafspraken. Alle voordelen van de standaard pakketten inbegrepen. Direct contact met ons team voor ondersteuning.',
                'is_enable' => true,
                'is_built_in' => false,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::create($plan);
        }

        $this->command->info('Created ' . count($plans) . ' plans successfully!');
    }
}
