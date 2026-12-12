<?php

namespace Database\Seeders;

use App\Models\Level;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class LevelSeeder extends Seeder
{
    public function run(): void
    {
        $levels = [
            // Collège
            ['name' => '1ère Année Collège', 'code' => '1AC', 'cycle' => 'Collège', 'order' => 1],
            ['name' => '2ème Année Collège', 'code' => '2AC', 'cycle' => 'Collège', 'order' => 2],
            ['name' => '3ème Année Collège', 'code' => '3AC', 'cycle' => 'Collège', 'order' => 3],

            // Tronc Commun
            ['name' => 'Tronc Commun Sciences', 'code' => 'TCS', 'cycle' => 'Tronc Commun', 'order' => 4],
            ['name' => 'Tronc Commun Lettres', 'code' => 'TCL', 'cycle' => 'Tronc Commun', 'order' => 5],

            // 1ère Bac
            ['name' => '1ère Bac Sciences Mathématiques', 'code' => '1BACSM', 'cycle' => '1ère Bac', 'order' => 6],
            ['name' => '1ère Bac Sciences Expérimentales', 'code' => '1BACSX', 'cycle' => '1ère Bac', 'order' => 7],
            ['name' => '1ère Bac Sciences Économiques', 'code' => '1BACECO', 'cycle' => '1ère Bac', 'order' => 8],
            ['name' => '1ère Bac Sciences Humaines & Littéraires', 'code' => '1BACSHL', 'cycle' => '1ère Bac', 'order' => 9],

            // 2ème Bac
            ['name' => '2ème Bac Sciences Mathématiques', 'code' => '2BACSM', 'cycle' => '2ème Bac', 'order' => 10],
            ['name' => '2ème Bac Sciences Expérimentales', 'code' => '2BACSX', 'cycle' => '2ème Bac', 'order' => 11],
            ['name' => '2ème Bac Sciences Économiques', 'code' => '2BACECO', 'cycle' => '2ème Bac', 'order' => 12],
            ['name' => '2ème Bac Sciences Humaines & Littéraires', 'code' => '2BACSHL', 'cycle' => '2ème Bac', 'order' => 13],
        ];

        foreach ($levels as $level) {
            Level::updateOrCreate(
                ['code' => $level['code']],
                array_merge($level, ['slug' => Str::slug($level['code'])])
            );
        }
    }
}
