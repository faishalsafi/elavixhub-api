<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Manager account
        $manager = User::create([
            'name'     => 'Alex Manager',
            'email'    => 'manager@elavixhub.com',
            'password' => Hash::make('password'),
            'role'     => 'manager',
        ]);

        // Team members
        $members = collect([
            ['name' => 'Priya Singh',  'email' => 'priya@elavixhub.com'],
            ['name' => 'Ravi Kumar',   'email' => 'ravi@elavixhub.com'],
            ['name' => 'Arjun Patel',  'email' => 'arjun@elavixhub.com'],
        ])->map(fn($m) => User::create([...$m, 'password' => Hash::make('password'), 'role' => 'member']));

        // Projects
        $projects = [
            ['name' => 'elavixHub v1.0', 'description' => 'Main product launch', 'color' => '#2563eb', 'status' => 'active'],
            ['name' => 'Marketing Site',  'description' => 'Company website redesign', 'color' => '#7c3aed', 'status' => 'active'],
            ['name' => 'Mobile App',      'description' => 'React Native app', 'color' => '#dc2626', 'status' => 'on_hold'],
        ];

        foreach ($projects as $pd) {
            $project = Project::create([...$pd, 'created_by' => $manager->id, 'deadline' => now()->addDays(rand(10, 60))]);

            // Create tasks per project
            $taskData = [
                ['title' => 'Design UI wireframes',   'status' => 'done',        'priority' => 'high',   'assigned_to' => $members[0]->id],
                ['title' => 'Set up database schema', 'status' => 'done',        'priority' => 'high',   'assigned_to' => $members[1]->id],
                ['title' => 'Build REST API',          'status' => 'in_progress', 'priority' => 'high',   'assigned_to' => $members[1]->id],
                ['title' => 'Frontend integration',   'status' => 'in_progress', 'priority' => 'medium', 'assigned_to' => $members[0]->id],
                ['title' => 'Write unit tests',       'status' => 'todo',        'priority' => 'medium', 'assigned_to' => $members[2]->id],
                ['title' => 'Deploy to staging',      'status' => 'todo',        'priority' => 'low',    'assigned_to' => $members[2]->id],
            ];

            foreach ($taskData as $td) {
                Task::create([
                    ...$td,
                    'project_id' => $project->id,
                    'created_by' => $manager->id,
                    'due_date'   => now()->addDays(rand(3, 30)),
                ]);
            }
        }

        $this->command->info('✓ Demo data seeded!');
        $this->command->info('  Manager:  manager@elavixhub.com / password');
        $this->command->info('  Member:   priya@elavixhub.com / password');
    }
}
