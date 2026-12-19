<?php

namespace Database\Seeders;

use App\Enums\OnboardingStep;
use App\Models\Card;
use App\Models\Profile;
use App\Models\ProfileHour;
use App\Models\ProfileLink;
use App\Models\ProfileMedium;
use App\Models\ProfilePoll;
use App\Models\ProfilePollOption;
use App\Models\ProfilePollVote;
use App\Models\ProfilePost;
use App\Models\ProfilePostComment;
use App\Models\ProfileProject;
use App\Models\ProfileReview;
use App\Models\ProfileStory;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Whoever runs the platform. Not something the application can grant,
        // so it has to start life here.
        User::factory()->superAdmin()->create([
            'name' => 'Super Admin',
            'email' => 'admin@tawasul.test',
            'username' => 'admin',
        ])->completeOnboarding();

        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'username' => 'testuser',
            'category' => 'Graphic Designer',
        ]);

        $this->publicProfileFor($user);

        // Onboarding runs signed out and creates the account at the end, so
        // walking the flow means visiting "/" as a guest.

        // An account left part-way through, to check the resume behaviour.
        User::factory()
            ->onboarding(OnboardingStep::Preferences)
            ->create([
                'name' => 'Half Way',
                'email' => 'halfway@example.com',
            ]);

        // Blank card stock. Each serial's code stands in for the one printed
        // on the physical card.
        Card::factory()->count(10)->create();

        $this->command->table(
            ['Serial', 'Activation code'],
            Card::whereNull('activated_at')
                ->get(['serial', 'activation_code'])
                ->makeVisible('activation_code')
                ->toArray(),
        );

        $this->command->info('Public profile: '.url('/@'.$user->username));
    }

    /**
     * The palette demo artwork cycles through.
     *
     * @var array<int, string>
     */
    private const DEMO_COLOURS = [
        '#4f46e5', '#0ea5e9', '#14b8a6', '#f97316',
        '#ec4899', '#8b5cf6', '#10b981', '#f59e0b',
    ];

    /**
     * Write a labelled SVG to the public disk and return its stored path.
     *
     * Demo artwork goes through the same disk a real upload would, so the page
     * exercises the genuine path rather than a special case.
     */
    private function artwork(string $key, string $label, int $index, int $width = 800, int $height = 800): string
    {
        $colour = self::DEMO_COLOURS[$index % count(self::DEMO_COLOURS)];
        $text = htmlspecialchars($label, ENT_QUOTES | ENT_XML1);
        $size = (int) round(min($width, $height) / 12);

        $svg = <<<SVG
        <svg xmlns="http://www.w3.org/2000/svg" width="{$width}" height="{$height}" viewBox="0 0 {$width} {$height}" role="img" aria-label="{$text}">
            <rect width="100%" height="100%" fill="{$colour}"/>
            <rect width="100%" height="100%" fill="#000000" opacity="0.12"/>
            <text x="50%" y="50%" fill="#ffffff" opacity="0.92" font-family="system-ui, sans-serif"
                  font-size="{$size}" font-weight="600" text-anchor="middle" dominant-baseline="middle">{$text}</text>
        </svg>
        SVG;

        $path = "demo/{$key}.svg";

        Storage::disk('public')->put($path, $svg);

        return $path;
    }

    /**
     * Give the test user a filled-in profile so /@handle has something to show.
     */
    private function publicProfileFor(User $user): void
    {
        $profile = Profile::create([
            'user_id' => $user->id,
            'code' => Profile::generateCode(),
            'type' => 'business',
            'name' => 'Test User',
            'title' => 'Product Designer',
            'company_name' => 'Tawasul Solutions',
            'category' => $user->category,
            'about' => 'Designerin aus Dubai, entwickelt derzeit smarte Karten bei Tawasul Solutions.',
            'email' => 'hello@tawasul.solutions',
            'phone_country' => 'AE',
            'phone_number' => '50 123 4567',
            'location' => 'Business Bay, Dubai, Vereinigte Arabische Emirate',
            'avatar_style' => 'personas',
            'avatar_seed' => 'Amira',
            'avatar_background' => '#e0f2fe',
            'is_available' => true,
        ]);

        $user->forceFill(['current_profile_id' => $profile->id])->save();

        $links = [
            'website' => 'https://tawasul.solutions',
            'linkedin' => 'https://www.linkedin.com/in/tawasul',
            'instagram' => 'https://instagram.com/tawasul',
            'x' => 'https://x.com/tawasul',
            'github' => 'https://github.com/tawasul',
        ];

        $position = 0;

        foreach ($links as $platform => $url) {
            ProfileLink::create([
                'profile_id' => $profile->id,
                'platform' => $platform,
                'url' => $url,
                'position' => $position++,
            ]);
        }

        $projects = [
            ['Rectangle', 'Produktdesign, Icon-Design', 'square', '#4f46e5'],
            ['Morva labs', 'Visual Design, Branding', null, '#111827'],
            ['Simply', 'Landingpage, Illustration', 'zap', '#f97316'],
            ['Wavelength', 'Musik-App, UI/UX-Design', 'activity', '#3b82f6'],
            ['Northwind', 'Designsystem, Tokens', 'star', '#10b981'],
        ];

        foreach ($projects as $position => [$name, $description, $icon, $colour]) {
            ProfileProject::create([
                'profile_id' => $profile->id,
                'name' => $name,
                'description' => $description,
                'url' => 'https://example.com/'.Str::slug($name),
                'icon' => $icon,
                'colour' => $colour,
                'position' => $position,
            ]);
        }

        $media = [
            ['image', 'Projekt-Mockup', null, null, null],
            ['image', 'UI-Komponenten', null, null, null],
            ['image', 'Markenrichtlinien', null, null, null],
            ['image', 'Website-Design', null, null, null],
            ['image', 'Mobile App', null, null, null],
            ['image', 'Farbpalette', null, null, null],
            ['image', 'Logo-Entwürfe', null, null, null],
            ['image', 'Illustrationen', null, null, null],
            ['video', 'UI-Animation', '2:45', null, null],
            ['video', 'Produktdemo', '4:12', null, null],
            ['video', 'Designprozess', '8:30', null, null],
            ['video', 'Kundenpräsentation', '15:20', null, null],
            ['file', 'Designsystem v2', null, '4.2 MB', 'PDF'],
            ['file', 'Markenrichtlinien', null, '8.5 MB', 'PDF'],
            ['file', 'Projektbriefing', null, '1.8 MB', 'DOCX'],
            ['file', 'Kundenfeedback', null, '2.3 MB', 'XLSX'],
        ];

        foreach ($media as $position => [$type, $title, $duration, $size, $extension]) {
            ProfileMedium::create([
                'profile_id' => $profile->id,
                'type' => $type,
                'title' => $title,
                // Files show an extension tile rather than artwork.
                'path' => $type === 'file' ? null : $this->artwork(
                    'media-'.$position,
                    $title,
                    $position,
                    800,
                    $type === 'video' ? 450 : 800,
                ),
                'duration' => $duration,
                'file_size' => $size,
                'extension' => $extension,
                'position' => $position,
            ]);
        }

        $posts = [
            ['Ich arbeite an einem neuen Designsystem für einen Fintech-Kunden. Bald gibt es mehr zu sehen!', 124, [
                ['Sarah Chen', 'Sieht großartig aus! Ich bin gespannt auf das Endergebnis.'],
                ['Mike Johnson', 'Die Farbpalette passt perfekt!'],
            ]],
            ['Gerade eine neue Website für einen Kunden aus dem Gesundheitswesen veröffentlicht. Schauen Sie mal rein!', 89, [
                ['Jessica Lee', 'Tolle Arbeit, wie immer!'],
            ]],
            ['Ein paar UI-Entwürfe für eine mobile App. Was meinen Sie?', 215, [
                ['David Kim', 'Die Navigation wirkt sehr intuitiv.'],
                ['Emily Wilson', 'Der minimalistische Ansatz gefällt mir sehr!'],
            ]],
        ];

        foreach ($posts as $index => [$caption, $likes, $comments]) {
            $post = ProfilePost::create([
                'profile_id' => $profile->id,
                'caption' => $caption,
                'path' => $this->artwork(
                    'post-'.$index,
                    Str::limit($caption, 28),
                    $index + 3,
                ),
                'likes_count' => $likes,
            ]);

            // Space the posts out so the feed reads as a timeline.
            $post->forceFill([
                'created_at' => now()->subDays($index)->subHours(2),
            ])->save();

            foreach ($comments as [$author, $body]) {
                ProfilePostComment::create([
                    'profile_post_id' => $post->id,
                    'author_name' => $author,
                    'body' => $body,
                    'is_published' => true,
                ]);
            }
        }

        $stories = [
            ['Test User', 'Arbeit an einem neuen Designsystem'],
            ['Sarah Chen', 'Neuester UI-Entwurf'],
            ['Mike Johnson', 'Neue Website gerade gestartet'],
            ['Jessica Lee', 'Neues Branding-Projekt abgeschlossen'],
            ['David Kim', 'Mobile-App-Design in Arbeit'],
            ['Emma Wilson', 'Portfolio-Update'],
        ];

        foreach ($stories as $position => [$author, $caption]) {
            ProfileStory::create([
                'profile_id' => $profile->id,
                'author_name' => $author,
                'caption' => $caption,
                'path' => $this->artwork(
                    'story-'.$position,
                    $author,
                    $position + 6,
                    720,
                    1280,
                ),
                'position' => $position,
            ]);
        }

        $reviews = [
            ['Sarah Johnson', 5, 'Hat unsere Anforderungen perfekt verstanden und ein beeindruckendes Ergebnis geliefert. Die Liebe zum Detail ist bemerkenswert.'],
            ['Michael Chen', 5, 'Professionell, schnell erreichbar und unglaublich talentiert. Die Arbeit hat von unseren Nutzern viel Lob bekommen.'],
            ['Jessica Lee', 4, 'Hochwertige Arbeit im vereinbarten Zeitrahmen. Wir würden jederzeit wieder zusammenarbeiten.'],
            ['David Kim', 5, 'Hat aus unseren vagen Ideen etwas Stimmiges gemacht. Die Kommunikation war durchweg hervorragend.'],
            ['Alex Thompson', 3, 'Insgesamt gute Arbeit. Es gab einige Verzögerungen, aber das Ergebnis war zufriedenstellend.'],
        ];

        foreach ($reviews as [$author, $rating, $comment]) {
            ProfileReview::create([
                'profile_id' => $profile->id,
                'author_name' => $author,
                'rating' => $rating,
                'comment' => $comment,
                'is_published' => true,
            ]);
        }

        foreach (ProfileHour::DAYS as $day => $name) {
            ProfileHour::create([
                'profile_id' => $profile->id,
                'day' => $day,
                'is_closed' => $day >= 5,
                'opens_at' => $day >= 5 ? null : '09:00:00',
                'closes_at' => $day >= 5 ? null : ($day === 4 ? '15:00:00' : '17:00:00'),
            ]);
        }

        $this->polls($profile);
    }

    /**
     * Three running polls, with votes spread across their answers.
     */
    private function polls(Profile $profile): void
    {
        $polls = [
            ['Welches Design-Tool bevorzugen Sie?', 2, [
                ['Figma', 49], ['Sketch', 26], ['Adobe XD', 19], ['Sonstiges', 6],
            ]],
            ['Was ist Ihr liebster Designtrend 2026?', 5, [
                ['Brutalism', 31], ['Glassmorphism', 28], ['Neumorphism', 22], ['Flat 2.0', 19],
            ]],
            ['Wie oft aktualisieren Sie Ihr Portfolio?', 7, [
                ['Jeden Monat', 18], ['Jedes Quartal', 37], ['Einmal im Jahr', 33], ['Nie', 12],
            ]],
        ];

        foreach ($polls as $position => [$question, $days, $answers]) {
            $poll = ProfilePoll::create([
                'profile_id' => $profile->id,
                'question' => $question,
                'expires_at' => now()->addDays($days),
                'position' => $position,
                'is_published' => true,
            ]);

            foreach ($answers as $index => [$label, $votes]) {
                $option = ProfilePollOption::create([
                    'profile_poll_id' => $poll->id,
                    'label' => $label,
                    'position' => $index,
                ]);

                // Every vote belongs to a visitor, so the demo needs one per
                // vote to satisfy the one-vote-each index.
                foreach (range(1, $votes) as $number) {
                    $voter = Visitor::create([
                        'provider' => 'seed',
                        'provider_id' => "{$poll->id}-{$option->id}-{$number}",
                        'name' => "Voter {$number}",
                    ]);

                    ProfilePollVote::create([
                        'profile_poll_id' => $poll->id,
                        'profile_poll_option_id' => $option->id,
                        'visitor_id' => $voter->id,
                    ]);
                }
            }
        }
    }
}
