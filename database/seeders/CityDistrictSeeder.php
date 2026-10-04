<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\District;
use Illuminate\Database\Seeder;

class CityDistrictSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(
            file_get_contents(database_path('data/turkey-cities-districts.json')),
            true
        );

        foreach ($data as $cityData) {
            $city = City::create([
                'name' => $cityData['name'],
            ]);

            foreach ($cityData['districts'] as $districtData) {
                District::create([
                    'city_id' => $city->id,
                    'name' => $districtData['name'],
                ]);
            }
        }
    }
}