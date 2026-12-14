<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'demo@buildcost.test'],
            ['name' => 'BuildCost Demo', 'password' => 'password']
        );

        $renovation = Project::updateOrCreate(
            ['code' => 'BC-2026-001'],
            [
                'name' => 'Remodelación de oficinas',
                'description' => 'Proyecto de demostración para probar presupuestos.',
                'start_date' => '2026-12-01',
                'end_date' => '2027-03-31',
                'status' => 'ACTIVE',
                'total_budget' => 85000.00,
            ]
        );

        $renovation->budgetItems()->updateOrCreate(
            ['code' => 'MAT-001'],
            ['name' => 'Materiales de construcción', 'allocated_amount' => 32000.00]
        );
        $renovation->budgetItems()->updateOrCreate(
            ['code' => 'LAB-001'],
            ['name' => 'Mano de obra', 'allocated_amount' => 41000.00]
        );
        $renovation->budgetItems()->updateOrCreate(
            ['code' => 'PER-001'],
            ['name' => 'Permisos y servicios', 'allocated_amount' => 4500.00]
        );

        $equipment = Project::updateOrCreate(
            ['code' => 'BC-2026-002'],
            [
                'name' => 'Instalación de equipo',
                'description' => 'Proyecto de demostración en planeación.',
                'start_date' => '2027-01-15',
                'end_date' => null,
                'status' => 'PLANNING',
                'total_budget' => 24000.00,
            ]
        );

        $equipment->budgetItems()->updateOrCreate(
            ['code' => 'EQP-001'],
            ['name' => 'Equipo principal', 'allocated_amount' => 18500.00]
        );
        $equipment->budgetItems()->updateOrCreate(
            ['code' => 'INS-001'],
            ['name' => 'Instalación', 'allocated_amount' => 3200.00]
        );
    }
}
