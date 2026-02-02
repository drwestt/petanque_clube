<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Member;
use App\Models\Season;
use App\Models\SeasonMember;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    private array $firstNamesMale = [
        'Jean', 'Pierre', 'Michel', 'Philippe', 'Alain', 'Bernard', 'Jacques', 'René', 'André', 'Marcel',
        'Robert', 'Roger', 'Daniel', 'Christian', 'Claude', 'François', 'Gérard', 'Louis', 'Patrick', 'Yves',
        'Paul', 'Henri', 'Georges', 'Maurice', 'Serge', 'Raymond', 'Lucien', 'Jean-Pierre', 'Guy', 'Dominique',
        'Marc', 'Éric', 'Thierry', 'Nicolas', 'Julien', 'Sébastien', 'Laurent', 'David', 'Christophe', 'Stéphane',
        'Bruno', 'Olivier', 'Antoine', 'Maxime', 'Jérôme', 'Pascal', 'Vincent', 'Fabrice', 'Emmanuel', 'Guillaume',
    ];

    private array $firstNamesFemale = [
        'Marie', 'Jeanne', 'Françoise', 'Monique', 'Nicole', 'Jacqueline', 'Anne', 'Martine', 'Catherine', 'Sylvie',
        'Nathalie', 'Isabelle', 'Valérie', 'Christine', 'Véronique', 'Patricia', 'Brigitte', 'Sophie', 'Sandrine', 'Céline',
        'Laurence', 'Stéphanie', 'Corinne', 'Élisabeth', 'Chantal', 'Michèle', 'Dominique', 'Florence', 'Hélène', 'Claire',
        'Agnès', 'Aurélie', 'Émilie', 'Julie', 'Laure', 'Marine', 'Pauline', 'Camille', 'Charlotte', 'Margot',
        'Léa', 'Manon', 'Chloé', 'Emma', 'Sarah', 'Lucie', 'Laura', 'Clara', 'Alice', 'Louise',
    ];

    private array $lastNames = [
        'Martin', 'Bernard', 'Dubois', 'Thomas', 'Robert', 'Richard', 'Petit', 'Durand', 'Leroy', 'Moreau',
        'Simon', 'Laurent', 'Lefebvre', 'Michel', 'Garcia', 'David', 'Bertrand', 'Roux', 'Vincent', 'Fournier',
        'Morel', 'Girard', 'André', 'Lefèvre', 'Mercier', 'Dupont', 'Lambert', 'Bonnet', 'François', 'Martinez',
        'Legrand', 'Garnier', 'Faure', 'Rousseau', 'Blanc', 'Guérin', 'Muller', 'Henry', 'Roussel', 'Nicolas',
        'Perrin', 'Morin', 'Mathieu', 'Clément', 'Gauthier', 'Dumont', 'Lopez', 'Fontaine', 'Chevalier', 'Robin',
        'Masson', 'Sanchez', 'Gérard', 'Nguyen', 'Boyer', 'Denis', 'Lemaire', 'Duval', 'Joly', 'Gautier',
        'Roger', 'Roche', 'Roy', 'Noel', 'Meyer', 'Lucas', 'Mallet', 'Colin', 'Vidal', 'Caron',
        'Picard', 'Arnaud', 'Aubert', 'Renard', 'Giraud', 'Lacroix', 'Gaillard', 'Barbier', 'Baron', 'Schmitt',
    ];

    private array $positions = ['pointeur', 'tireur', 'milieu'];

    private array $levels = ['beginner', 'intermediate', 'advanced', 'professional'];

    public function run(): void
    {
        // Get or create demo user
        $user = User::where('email', 'thierry@test.com')->first();

        if (! $user) {
            $this->command->error('User thierry@test.com not found. Please create it first.');

            return;
        }

        // Rename club to Demo Pétanque and set to PRO
        $user->update([
            'club_name' => 'Demo Pétanque',
            'plan' => 'pro',
            'plan_expires_at' => now()->addYear(),
        ]);

        $this->command->info('Club renamed to "Demo Pétanque" and upgraded to PRO');

        // Delete existing members to start fresh
        $user->members()->delete();

        // Create seasons
        $currentSeason = $this->createSeasons($user);

        // Create 100 members
        $members = $this->createMembers($user, 100);
        $this->command->info('Created 100 members');

        // Add members to current season
        $this->addMembersToSeason($members, $currentSeason);
        $this->command->info('Added members to current season');

        // Create transactions
        $this->createTransactions($user, $currentSeason);
        $this->command->info('Created transactions');

        // Create teams
        $this->createTeams($user, $members);
        $this->command->info('Created teams');

        // Create activity logs
        $this->createActivityLogs($user, $members);
        $this->command->info('Created activity logs');

        $this->command->info('Demo data seeding completed!');
    }

    private function createSeasons(User $user): Season
    {
        // Delete existing seasons
        $user->seasons()->delete();

        // Create past season
        Season::create([
            'user_id' => $user->id,
            'name' => 'Saison 2024-2025',
            'start_date' => Carbon::create(2024, 9, 1),
            'end_date' => Carbon::create(2025, 6, 30),
            'is_current' => false,
        ]);

        // Create current season
        return Season::create([
            'user_id' => $user->id,
            'name' => 'Saison 2025-2026',
            'start_date' => Carbon::create(2025, 9, 1),
            'end_date' => Carbon::create(2026, 6, 30),
            'is_current' => true,
        ]);
    }

    private function createMembers(User $user, int $count): array
    {
        $members = [];

        for ($i = 0; $i < $count; $i++) {
            $isMale = rand(0, 100) > 30; // 70% male, 30% female
            $firstName = $isMale
                ? $this->firstNamesMale[array_rand($this->firstNamesMale)]
                : $this->firstNamesFemale[array_rand($this->firstNamesFemale)];
            $lastName = $this->lastNames[array_rand($this->lastNames)];

            $age = rand(18, 85);
            $level = $this->levels[array_rand($this->levels)];
            $position = $this->positions[array_rand($this->positions)];

            // Rating based on level and experience
            $baseRating = match ($level) {
                'beginner' => rand(100, 300),
                'intermediate' => rand(300, 600),
                'advanced' => rand(600, 900),
                'professional' => rand(900, 1200),
            };

            // Games stats
            $gamesPlayed = match ($level) {
                'beginner' => rand(0, 30),
                'intermediate' => rand(20, 100),
                'advanced' => rand(50, 200),
                'professional' => rand(100, 500),
            };
            $winRate = match ($level) {
                'beginner' => rand(20, 40) / 100,
                'intermediate' => rand(35, 55) / 100,
                'advanced' => rand(50, 70) / 100,
                'professional' => rand(60, 85) / 100,
            };
            $gamesWon = (int) ($gamesPlayed * $winRate);
            $gamesLost = $gamesPlayed - $gamesWon;

            // License info
            $isLicensed = rand(0, 100) > 20; // 80% licensed
            $licenseNumber = $isLicensed ? 'FPQ-'.rand(100000, 999999) : null;
            $licenseExpiry = $isLicensed ? Carbon::now()->addMonths(rand(-2, 10)) : null;

            $member = Member::create([
                'user_id' => $user->id,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => strtolower(str_replace(' ', '', $firstName)).'.'.strtolower($lastName).rand(1, 99).'@example.com',
                'phone' => '06'.rand(10000000, 99999999),
                'birth_date' => Carbon::now()->subYears($age)->subDays(rand(0, 365)),
                'gender' => $isMale ? 'male' : 'female',
                'address' => rand(1, 150).' '.['rue', 'avenue', 'boulevard', 'chemin'][array_rand(['rue', 'avenue', 'boulevard', 'chemin'])].' '.$this->lastNames[array_rand($this->lastNames)].', 13001 Marseille',
                'emergency_contact' => $this->firstNamesMale[array_rand($this->firstNamesMale)].' '.$this->lastNames[array_rand($this->lastNames)],
                'emergency_phone' => '06'.rand(10000000, 99999999),
                'sport' => 'petanque',
                'position' => $position,
                'level' => $level,
                'rating' => $baseRating,
                'games_played' => $gamesPlayed,
                'games_won' => $gamesWon,
                'is_licensed' => $isLicensed,
                'license_number' => $licenseNumber,
                'license_expiry' => $licenseExpiry,
                'has_locker' => rand(0, 100) > 70, // 30% have locker
                'has_member_card' => rand(0, 100) > 40, // 60% have card
                'is_active' => rand(0, 100) > 10, // 90% active
                'joined_at' => Carbon::now()->subMonths(rand(1, 60)),
                'notes' => rand(0, 100) > 80 ? 'Membre assidu, participe régulièrement aux concours.' : null,
            ]);

            $members[] = $member;
        }

        return $members;
    }

    private function addMembersToSeason(array $members, Season $season): void
    {
        $paymentStatuses = ['paid', 'partial', 'pending'];
        $paymentMethods = ['cash', 'check', 'transfer', 'card'];

        foreach ($members as $member) {
            if (! $member->is_active) {
                continue;
            }

            $hasLicense = $member->is_licensed;
            $hasLocker = $member->has_locker;
            $hasCard = $member->has_member_card;

            $totalAmount = 0;
            if ($hasLicense) {
                $totalAmount += 35;
            }
            if ($hasLocker) {
                $totalAmount += 5;
            }
            if ($hasCard) {
                $totalAmount += 15;
            }

            $paymentStatus = $paymentStatuses[array_rand($paymentStatuses)];
            $amountPaid = match ($paymentStatus) {
                'paid' => $totalAmount,
                'partial' => rand(1, $totalAmount - 1),
                'pending' => 0,
            };

            SeasonMember::create([
                'season_id' => $season->id,
                'member_id' => $member->id,
                'has_license' => $hasLicense,
                'has_locker' => $hasLocker,
                'has_card' => $hasCard,
                'total_amount' => $totalAmount,
                'amount_paid' => $amountPaid,
                'payment_status' => $paymentStatus,
                'payment_method' => $paymentStatus !== 'pending' ? $paymentMethods[array_rand($paymentMethods)] : null,
                'paid_at' => $paymentStatus === 'paid' ? Carbon::now()->subDays(rand(1, 90)) : null,
            ]);
        }
    }

    private function createTransactions(User $user, Season $season): void
    {
        // Delete existing transactions
        $user->transactions()->delete();

        // Income categories
        $incomeCategories = ['drinks', 'snacks', 'membership', 'event', 'sponsorship', 'donation', 'other_income'];
        $expenseCategories = ['drinks_purchase', 'snacks_purchase', 'equipment', 'maintenance', 'rent', 'utilities', 'insurance', 'transport', 'event_organization', 'licenses', 'other_expense'];

        $paymentMethods = ['cash', 'check', 'transfer', 'card'];

        // Create income transactions (last 6 months)
        for ($i = 0; $i < 50; $i++) {
            Transaction::create([
                'user_id' => $user->id,
                'season_id' => $season->id,
                'type' => 'income',
                'category' => $incomeCategories[array_rand($incomeCategories)],
                'amount' => rand(10, 500),
                'description' => 'Transaction de recette #'.($i + 1),
                'payment_method' => $paymentMethods[array_rand($paymentMethods)],
                'date' => Carbon::now()->subDays(rand(1, 180)),
            ]);
        }

        // Create expense transactions (last 6 months)
        for ($i = 0; $i < 40; $i++) {
            Transaction::create([
                'user_id' => $user->id,
                'season_id' => $season->id,
                'type' => 'expense',
                'category' => $expenseCategories[array_rand($expenseCategories)],
                'amount' => rand(20, 800),
                'description' => 'Transaction de dépense #'.($i + 1),
                'payment_method' => $paymentMethods[array_rand($paymentMethods)],
                'date' => Carbon::now()->subDays(rand(1, 180)),
            ]);
        }
    }

    private function createTeams(User $user, array $members): void
    {
        // Delete existing teams
        Team::where('user_id', $user->id)->delete();

        // Get active members
        $activeMembers = collect($members)->filter(fn ($m) => $m->is_active)->values();

        // Create some doublette teams
        $teamNames = [
            'Les Invincibles', 'Les Champions', 'Les Marsouins', 'Les Tireurs d\'élite',
            'Les Pointeurs fous', 'Les Vétérans', 'Les Jeunes loups', 'Les As du carreau',
            'Les Rois du cochonnet', 'Les Marseillais', 'Équipe A', 'Équipe B',
        ];

        for ($i = 0; $i < min(10, count($teamNames)); $i++) {
            $format = ['doublette', 'triplette'][array_rand(['doublette', 'triplette'])];
            $teamSize = $format === 'doublette' ? 2 : 3;

            // Get random members for this team
            $teamMembers = $activeMembers->random(min($teamSize, $activeMembers->count()));

            if ($teamMembers->count() < $teamSize) {
                continue;
            }

            $team = Team::create([
                'user_id' => $user->id,
                'name' => $teamNames[$i],
                'format' => $format,
                'description' => 'Équipe formée pour les compétitions',
                'games_played' => rand(5, 50),
                'games_won' => rand(2, 30),
                'games_lost' => rand(2, 20),
                'rating' => $teamMembers->avg('rating'),
                'is_active' => true,
            ]);

            // Add members to team
            $isCaptainSet = false;
            foreach ($teamMembers as $member) {
                TeamMember::create([
                    'team_id' => $team->id,
                    'member_id' => $member->id,
                    'is_captain' => ! $isCaptainSet,
                ]);
                $isCaptainSet = true;
            }
        }
    }

    private function createActivityLogs(User $user, array $members): void
    {
        // Delete existing logs
        ActivityLog::where('user_id', $user->id)->delete();

        $actions = [
            ['type' => 'create', 'desc' => 'Membre créé'],
            ['type' => 'update', 'desc' => 'Informations mises à jour'],
            ['type' => 'update', 'desc' => 'Niveau modifié'],
            ['type' => 'update', 'desc' => 'Licence renouvelée'],
            ['type' => 'update', 'desc' => 'Score mis à jour après compétition'],
        ];

        // Create logs for random members
        $sampleMembers = collect($members)->random(min(30, count($members)));

        foreach ($sampleMembers as $member) {
            $action = $actions[array_rand($actions)];

            $oldValues = null;
            $newValues = $member->toArray();

            if ($action['type'] === 'update') {
                $oldValues = $newValues;
                // Simulate some changes
                $field = ['level', 'rating', 'games_played', 'games_won'][array_rand(['level', 'rating', 'games_played', 'games_won'])];
                if ($field === 'level') {
                    $oldValues['level'] = $this->levels[array_rand($this->levels)];
                } elseif ($field === 'rating') {
                    $oldValues['rating'] = max(0, ($newValues['rating'] ?? 0) - rand(10, 50));
                } else {
                    $oldValues[$field] = max(0, ($newValues[$field] ?? 0) - rand(1, 5));
                }
            }

            ActivityLog::create([
                'user_id' => $user->id,
                'log_type' => $action['type'],
                'model_type' => Member::class,
                'model_id' => $member->id,
                'description' => $action['desc'].': '.$member->full_name,
                'old_values' => $oldValues,
                'new_values' => $newValues,
                'ip_address' => '192.168.1.'.rand(1, 254),
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                'created_at' => Carbon::now()->subDays(rand(1, 90)),
            ]);
        }

        // Add some transaction logs
        $transactions = Transaction::where('user_id', $user->id)->take(10)->get();
        foreach ($transactions as $transaction) {
            ActivityLog::create([
                'user_id' => $user->id,
                'log_type' => 'create',
                'model_type' => Transaction::class,
                'model_id' => $transaction->id,
                'description' => 'Transaction créée: '.$transaction->description,
                'old_values' => null,
                'new_values' => $transaction->toArray(),
                'ip_address' => '192.168.1.'.rand(1, 254),
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                'created_at' => $transaction->created_at,
            ]);
        }
    }
}
