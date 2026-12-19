<?php

namespace Database\Seeders;

use App\Enums\AccountType;
use App\Enums\UserRole;
use App\Models\Card;
use App\Models\Company;
use App\Models\Department;
use App\Models\Group;
use App\Models\Page;
use App\Models\Profile;
use App\Models\ProfileHour;
use App\Models\ProfileOffering;
use App\Models\ProfilePollOption;
use App\Models\ProfilePollVote;
use App\Models\ProfilePostComment;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * One invented photographer with every feature filled in, for recording
 * videos and showing the product: php artisan db:seed --class=DemoProfileSeeder
 *
 * Running it again starts the demo over. Nobody in it is real: the addresses
 * are example.com and the phone numbers come from the range the German
 * regulator keeps free for films.
 */
class DemoProfileSeeder extends Seeder
{
    use WithoutModelEvents;

    private const USERNAME = 'lina';

    private const EMAIL = 'lina@example.com';

    /** Name, email, username, job title and avatar of each team member. */
    private const TEAM = [
        ['Jonas Weber', 'demo.jonas@example.com', 'jonasweber', 'Event photographer', 'Rami'],
        ['Mia Schneider', 'demo.mia@example.com', 'miaschneider', 'Studio manager', 'Nadia'],
    ];

    public function run(): void
    {
        $files = $this->files();
        $password = Str::password(14, symbols: false);

        $profile = DB::transaction(function () use ($files, $password): Profile {
            $this->clear();

            $user = $this->user('Lina Hoffmann', self::EMAIL, self::USERNAME, AccountType::Company, $password);
            $profile = $this->profile($user);

            $this->card($profile);
            $this->about($profile);
            $this->media($profile, $files);
            $this->feed($profile, $files);
            $this->inbox($profile, $this->shop($profile, $files));
            $this->polls($profile);
            $this->company($user, $profile);
            $this->community($user, $files);

            return $profile;
        });

        $this->command->table(['', ''], [
            ['Profile', url('/@'.self::USERNAME)],
            ['By card code', $profile->publicUrl()],
            ['Login', self::EMAIL],
            ['Password', $password],
        ]);
    }

    /**
     * Remove an earlier run, and nothing but that.
     */
    private function clear(): void
    {
        $ids = User::whereIn('email', [self::EMAIL, ...array_column(self::TEAM, 1)])->pluck('id');

        User::whereIn('id', $ids)->update(['current_profile_id' => null, 'company_id' => null]);
        Page::whereIn('user_id', $ids)->delete();
        Group::whereIn('user_id', $ids)->delete();
        Profile::whereIn('user_id', $ids)->delete();
        Card::whereIn('user_id', $ids)->delete();
        Company::whereIn('owner_id', $ids)->delete();
        Visitor::where('provider', 'demo')->delete();
        User::whereIn('id', $ids)->delete();
    }

    private function user(string $name, string $email, string $username, AccountType $type, string $password): User
    {
        $user = new User;
        $user->forceFill([
            'name' => $name,
            'email' => $email,
            'username' => $username,
            'email_verified_at' => now(),
            'password' => $password,
            'role' => UserRole::User,
            'account_type' => $type,
            'category' => 'Photographer',
            'locale' => 'en',
            'interface_locale' => 'en',
        ])->save();
        $user->completeOnboarding();

        return $user;
    }

    private function profile(User $user): Profile
    {
        $profile = Profile::create([
            'user_id' => $user->id,
            'code' => Profile::generateCode(),
            'type' => 'business',
            'name' => $user->name,
            'title' => 'Photographer',
            'company_name' => 'Hoffmann Studio',
            'category' => 'Photographer',
            'about' => 'Portraits, events and travel photography from Berlin. I help people and brands show who they are, in pictures that feel natural.',
            'email' => self::EMAIL,
            'phone_country' => 'DE',
            'phone_number' => '171 3920012',
            'location' => 'Alexanderplatz 1, 10178 Berlin, Germany',
            'avatar_style' => 'micah',
            'avatar_seed' => 'Salma',
            'avatar_background' => '#e0f2fe',
            'cover_preset' => 'dawn',
            'is_available' => true,
        ]);

        $profile->forceFill(['locale' => 'en', 'latitude' => 52.5219, 'longitude' => 13.4132])->save();
        $user->forceFill(['current_profile_id' => $profile->id])->save();

        return $profile;
    }

    private function card(Profile $profile): void
    {
        $card = Card::create([
            'serial' => Card::SERIAL_PREFIX.'DEMO'.mb_strtoupper(Str::random(4)),
            'user_id' => $profile->user_id,
            'issued_to_name' => $profile->name,
            'issued_to_email' => $profile->email,
            'type' => 'solo',
            'activated_at' => now()->subMonth(),
        ]);

        $profile->forceFill(['card_id' => $card->id])->save();
    }

    /**
     * Links, contact details, opening hours and projects.
     */
    private function about(Profile $profile): void
    {
        $links = [
            'instagram' => 'https://instagram.com/linahoffmann.demo',
            'tiktok' => 'https://tiktok.com/@linahoffmann.demo',
            'whatsapp' => 'https://wa.me/491713920012',
            'linkedin' => 'https://linkedin.com/in/linahoffmann-demo',
            'youtube' => 'https://youtube.com/@linahoffmann.demo',
            'behance' => 'https://behance.net/linahoffmann-demo',
            'pinterest' => 'https://pinterest.com/linahoffmanndemo',
            'website' => 'https://example.com',
        ];

        foreach (array_keys($links) as $position => $platform) {
            $profile->links()->create(['platform' => $platform, 'url' => $links[$platform], 'position' => $position]);
        }

        foreach ([
            ['phone', 'Studio', '+49 171 3920034'],
            ['email', 'Bookings', 'bookings@example.com'],
            ['address', 'Studio', 'Alexanderplatz 1, 10178 Berlin'],
        ] as $position => [$type, $label, $value]) {
            $profile->contacts()->create(compact('type', 'label', 'value', 'position'));
        }

        // Saturday mornings too, closed on Sunday.
        foreach (array_keys(ProfileHour::DAYS) as $day) {
            $closed = $day === 6;

            $profile->hours()->create([
                'day' => $day,
                'is_closed' => $closed,
                'opens_at' => $closed ? null : ($day === 5 ? '10:00:00' : '09:00:00'),
                'closes_at' => $closed ? null : ($day === 5 ? '14:00:00' : '18:00:00'),
            ]);
        }

        foreach ([
            ['Berlin at Night', 'Photo series, 40 pictures', 'star', '#4f46e5'],
            ['Nordlicht Festival', 'Event photography', 'zap', '#f97316'],
            ['Café Morgen', 'Menu and brand pictures', null, '#10b981'],
            ['Faces of Kreuzberg', 'Portrait exhibition', 'activity', '#ec4899'],
        ] as $position => [$name, $description, $icon, $colour]) {
            $profile->projects()->create([
                ...compact('name', 'description', 'icon', 'colour', 'position'),
                'url' => 'https://example.com/'.Str::slug($name),
            ]);
        }
    }

    /**
     * @param  array<string, string>  $files
     */
    private function media(Profile $profile, array $files): void
    {
        $position = 0;

        foreach ([
            ['p49', 'Santorini', 'Travel'],
            ['p158', 'Live on stage', 'Events'],
            ['p29', 'High mountains', 'Travel'],
            ['p195', 'City lights', 'Events'],
            ['p164', 'Old harbour', 'Travel'],
            ['p177', 'On the trail', 'Portraits'],
            ['p58', 'The lighthouse', 'Black and white'],
            ['p174', 'Balloon morning', 'Travel'],
            ['p43', 'Bridge by night', 'Black and white'],
            ['p82', 'Spring', 'Nature'],
        ] as [$photo, $title, $category]) {
            $profile->media()->create([
                'type' => 'image', 'title' => $title, 'category' => $category,
                'path' => $files[$photo], 'position' => $position++,
            ]);
        }

        $profile->media()->create([
            'type' => 'video', 'title' => 'Spring in bloom', 'category' => 'Nature',
            'path' => $files['video'], 'duration' => '0:05', 'extension' => 'MP4', 'position' => $position++,
        ]);

        $profile->media()->create([
            'type' => 'file', 'title' => 'Price list 2027', 'path' => $files['prices'],
            'file_size' => '1 KB', 'extension' => 'PDF', 'position' => $position,
        ]);
    }

    /**
     * Stories, posts with comments, and reviews.
     *
     * @param  array<string, string>  $files
     */
    private function feed(Profile $profile, array $files): void
    {
        foreach ([
            ['story174', 'Up before sunrise for this one'],
            ['story188', 'The city from above'],
            ['story173', 'Golden hour'],
            ['story77', 'Back from the sea'],
        ] as $position => [$photo, $caption]) {
            $profile->stories()->create([
                'author_name' => $profile->name, 'path' => $files[$photo],
                'caption' => $caption, 'position' => $position,
            ]);
        }

        foreach ([
            ['p195', 'Summer evenings like this are why I love event photography. Dates for next season are open now!', 214, 3, [
                ['Emma Fischer', 'The light in this one is incredible.'],
                ['Paul Wagner', 'You took our party pictures last year. Best decision ever!'],
            ]],
            ['p177', 'Three days in the mountains with one lens. Sometimes less really is more.', 168, 28, [
                ['Noah Becker', 'Which lens did you take?'],
            ]],
            ['p158', 'Front row at the Nordlicht Festival. More pictures are in my media tab.', 305, 75, [
                ['Sofia Klein', 'I was there! What a night.'],
                ['Leon Hartmann', 'Great shot!'],
            ]],
        ] as [$photo, $caption, $likes, $hours, $comments]) {
            $post = $profile->posts()->create(['caption' => $caption, 'path' => $files[$photo], 'likes_count' => $likes]);
            $post->forceFill(['created_at' => now()->subHours($hours)])->save();

            foreach ($comments as [$author, $body]) {
                ProfilePostComment::create([
                    'profile_post_id' => $post->id, 'author_name' => $author, 'body' => $body, 'is_published' => true,
                ])->forceFill(['created_at' => now()->subHours($hours - 1)])->save();
            }
        }

        // The last one still waits to be published from the dashboard.
        foreach ([
            ['Emma Fischer', 5, 'Lina made us feel relaxed from the first minute. The pictures are better than we hoped for.', 4, 'Thank you, Emma! It was a lovely afternoon.'],
            ['Paul Wagner', 5, 'On time, friendly and quick. We had the pictures from our event two days later.', 12, null],
            ['Sofia Klein', 4, 'Beautiful portraits and good advice on what to wear.', 25, null],
            ['Noah Becker', 5, 'The print looks amazing on our living room wall.', 40, null],
            ['Clara Neumann', 5, 'Booked online in a minute, and the shoot was great fun.', 0, null],
        ] as [$author, $rating, $comment, $days, $response]) {
            $profile->reviews()->create([
                'author_name' => $author, 'rating' => $rating, 'comment' => $comment, 'is_published' => $days > 0,
            ])->forceFill([
                'response' => $response,
                'responded_at' => $response === null ? null : now()->subDays($days - 1),
                'created_at' => now()->subDays($days)->subHour(),
            ])->save();
        }
    }

    /**
     * @param  array<string, string>  $files
     * @return array<string, ProfileOffering>
     */
    private function shop(Profile $profile, array $files): array
    {
        $offerings = [];
        $position = 0;

        foreach ([
            'santorini' => ['product', 'Print “Santorini”', 'Fine art print, 50 × 70 cm, signed. Sent rolled in a strong tube.', 89, null, ['p49', 'p164']],
            'lighthouse' => ['product', 'Print “The Lighthouse”', 'Black and white print, 40 × 40 cm, limited to 50 copies.', 65, null, ['p58', 'p43']],
            'harbour' => ['product', 'Print “Old Harbour”', 'Fine art print, 50 × 70 cm, signed.', 89, null, ['p164', 'p174']],
            'portrait' => ['service', 'Portrait session', 'One hour in the studio or outdoors, with 15 edited pictures.', 180, 60, ['p91']],
            'event' => ['service', 'Event photography', 'Two hours at your event, with the best pictures in an online gallery.', 420, 120, ['p158', 'p195']],
            'call' => ['service', 'Free first call', 'Tell me about your idea and we will find the right format.', null, 15, ['p42']],
        ] as $key => [$type, $name, $description, $price, $minutes, $photos]) {
            $offerings[$key] = $profile->offerings()->create([
                'type' => $type, 'name' => $name, 'description' => $description,
                'price' => $price, 'currency' => 'EUR', 'duration_minutes' => $minutes,
                'image_path' => $files[$photos[0]],
                'gallery' => array_map(fn (string $photo): string => $files[$photo], array_slice($photos, 1)),
                'is_active' => true, 'position' => $position++,
            ]);
        }

        return $offerings;
    }

    private function polls(Profile $profile): void
    {
        foreach ([
            ['Which print should come next?', ['Northern lights' => 24, 'Berlin skyline' => 17, 'Wild coast' => 9]],
            ['Where do you like portraits best?', ['Outdoors' => 21, 'In a studio' => 8, 'At home' => 11]],
        ] as $position => [$question, $answers]) {
            $poll = $profile->polls()->create([
                'question' => $question, 'expires_at' => now()->addDays(60),
                'position' => $position, 'is_published' => true,
            ]);

            foreach (array_keys($answers) as $index => $label) {
                $option = ProfilePollOption::create([
                    'profile_poll_id' => $poll->id, 'label' => $label, 'position' => $index,
                ]);

                // One vote per visitor, so each vote needs its own.
                foreach (range(1, $answers[$label]) as $number) {
                    $visitor = Visitor::create([
                        'provider' => 'demo',
                        'provider_id' => "{$poll->id}-{$option->id}-{$number}",
                        'name' => "Guest {$number}",
                    ]);

                    ProfilePollVote::create([
                        'profile_poll_id' => $poll->id,
                        'profile_poll_option_id' => $option->id,
                        'visitor_id' => $visitor->id,
                    ]);
                }
            }
        }
    }

    /**
     * What lands on the owner's side: enquiries, appointments and orders.
     *
     * @param  array<string, ProfileOffering>  $offerings
     */
    private function inbox(Profile $profile, array $offerings): void
    {
        foreach ([
            ['Clara Neumann', 'clara@example.com', 'Hi Lina, are you free on a Saturday in May? We are getting married in Potsdam.', 1, false],
            ['Felix Braun', 'felix@example.com', 'We need team portraits for 12 people. Could you come to our office?', 5, false],
            ['Emma Fischer', 'emma@example.com', 'Do you ship your prints to Austria?', 30, true],
        ] as [$name, $email, $message, $hours, $read]) {
            $profile->inquiries()->create(compact('name', 'email', 'message'))->forceFill([
                'read_at' => $read ? now()->subHours($hours - 1) : null,
                'created_at' => now()->subHours($hours),
            ])->save();
        }

        foreach ([
            ['Felix Braun', 'felix@example.com', 'call', 1, '10:00', 'confirmed'],
            ['Clara Neumann', 'clara@example.com', 'portrait', 2, '14:00', 'pending'],
            ['Paul Wagner', 'paul@example.com', 'event', 4, '16:00', 'confirmed'],
            ['Sofia Klein', 'sofia@example.com', 'portrait', 6, '11:00', 'pending'],
        ] as [$name, $email, $service, $days, $time, $status]) {
            $profile->appointments()->create([
                'profile_offering_id' => $offerings[$service]->id,
                'service_name' => $offerings[$service]->name,
                'guest_name' => $name, 'guest_email' => $email,
                'guest_phone_country' => 'DE', 'guest_phone' => '171 3920056',
                'scheduled_at' => Carbon::today()->addWeekdays($days)->format('Y-m-d').' '.$time.':00',
                'status' => $status, 'locale' => 'en',
            ])->forceFill([
                // Nobody is there to be reminded.
                'reminded_at' => now(), 'reminded_soon_at' => now(),
            ])->save();
        }

        foreach ([
            ['Noah Becker', 'noah@example.com', 'lighthouse', 1, 'new', 'Please wrap it as a gift.', 2],
            ['Emma Fischer', 'emma@example.com', 'santorini', 2, 'confirmed', null, 26],
            ['Leon Hartmann', 'leon@example.com', 'harbour', 1, 'completed', null, 140],
        ] as [$name, $email, $item, $quantity, $status, $note, $hours]) {
            $profile->orders()->create([
                'profile_offering_id' => $offerings[$item]->id, 'item_name' => $offerings[$item]->name,
                'unit_price' => $offerings[$item]->price, 'currency' => 'EUR', 'quantity' => $quantity,
                'name' => $name, 'email' => $email, 'phone_country' => 'DE', 'phone' => '171 3920078',
                'note' => $note, 'status' => $status, 'locale' => 'en',
            ])->forceFill(['created_at' => now()->subHours($hours)])->save();
        }
    }

    /**
     * The studio, with a department and two people on the team.
     */
    private function company(User $owner, Profile $profile): void
    {
        $company = Company::create([
            'owner_id' => $owner->id, 'name' => 'Hoffmann Studio',
            'slug' => 'hoffmann-studio-'.Str::lower(Str::random(4)), 'website' => 'https://example.com',
        ]);
        $company->members()->create([
            'user_id' => $owner->id, 'role' => 'admin', 'job_title' => 'Founder', 'joined_at' => now()->subYear(),
        ]);

        $owner->forceFill(['company_id' => $company->id, 'role' => UserRole::CompanyAdmin])->save();
        $profile->forceFill(['company_id' => $company->id])->save();

        $department = new Department;
        $department->forceFill(['company_id' => $company->id, 'name' => 'Photography', 'position' => 0])->save();

        foreach (self::TEAM as [$name, $email, $username, $title, $seed]) {
            $member = $this->user($name, $email, $username, AccountType::Employee, Str::password(32));

            $company->members()->create([
                'user_id' => $member->id, 'department_id' => $department->id, 'role' => 'member',
                'job_title' => $title, 'joined_at' => now()->subMonths(2),
            ]);

            $card = Profile::create([
                'user_id' => $member->id, 'code' => Profile::generateCode(), 'type' => 'business',
                'name' => $name, 'title' => $title, 'company_name' => $company->name, 'email' => $email,
                'avatar_style' => 'notionists', 'avatar_seed' => $seed, 'avatar_background' => '#e0f2fe',
                'is_available' => true,
            ]);
            $card->forceFill([
                'company_id' => $company->id, 'department_id' => $department->id, 'locale' => 'en',
            ])->save();

            $member->forceFill(['company_id' => $company->id, 'current_profile_id' => $card->id])->save();
        }
    }

    /**
     * A public page with posts, and a group.
     *
     * @param  array<string, string>  $files
     */
    private function community(User $user, array $files): void
    {
        $page = Page::create([
            'user_id' => $user->id, 'name' => 'Hoffmann Studio', 'slug' => Page::generateSlug('Hoffmann Studio'),
            'description' => 'Photo studio in the middle of Berlin: portraits, events and prints.',
            'category' => 'Photography', 'cover_path' => $files['cover128'], 'logo_path' => $files['p91'],
            'phone' => '+49 171 3920034', 'whatsapp' => '+49 171 3920012', 'email' => 'studio@example.com',
            'website' => 'https://example.com', 'address' => 'Alexanderplatz 1, 10178 Berlin', 'is_published' => true,
        ]);
        $page->posts()->create(['body' => 'Our spring portrait days are here. Book your session online.', 'image_path' => $files['p82']]);
        $page->posts()->create(['body' => 'New in the shop: “Old Harbour”, signed and ready to ship.', 'image_path' => $files['p164']]);

        $group = Group::create([
            'user_id' => $user->id, 'name' => 'Berlin Photo Walks', 'slug' => Group::generateSlug('Berlin Photo Walks'),
            'description' => 'We meet every first Sunday, bring a camera and explore a new part of town.', 'privacy' => 'public',
        ]);
        $group->members()->create(['user_id' => $user->id, 'role' => 'admin', 'joined_at' => now()]);
    }

    /**
     * Fetch the pictures once and keep them on the public disk.
     *
     * Photos are from Unsplash by way of picsum.photos (Unsplash licence);
     * the video is MDN's CC0 sample.
     *
     * @return array<string, string> key => path on the public disk
     */
    private function files(): array
    {
        $disk = Storage::disk('public');
        $sources = [];

        foreach ([29, 42, 43, 49, 58, 82, 91, 158, 164, 174, 177, 195] as $photo) {
            $sources["p{$photo}"] = ["{$photo}.jpg", "https://picsum.photos/id/{$photo}/1000/1000.jpg"];
        }

        foreach ([77, 173, 174, 188] as $photo) {
            $sources["story{$photo}"] = ["story-{$photo}.jpg", "https://picsum.photos/id/{$photo}/1080/1920.jpg"];
        }

        $sources['cover128'] = ['cover-128.jpg', 'https://picsum.photos/id/128/1600/600.jpg'];
        $sources['video'] = ['flower.mp4', 'https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4'];

        $files = [];

        foreach ($sources as $key => [$name, $url]) {
            $files[$key] = "demo/lina/{$name}";

            if (! $disk->exists($files[$key])) {
                $disk->put($files[$key], Http::timeout(60)->retry(3, 1000)->get($url)->throw()->body());
            }
        }

        $files['prices'] = 'demo/lina/price-list.pdf';
        $disk->put($files['prices'], $this->pdf([
            'Hoffmann Studio - Price list 2027',
            '',
            'Portrait session, 60 minutes: 180 EUR',
            'Event photography, 2 hours: 420 EUR',
            'Fine art print 50 x 70 cm: 89 EUR',
            'Black and white print 40 x 40 cm: 65 EUR',
        ]));

        return $files;
    }

    /**
     * A one-page PDF with a line of text per entry.
     *
     * @param  array<int, string>  $lines
     */
    private function pdf(array $lines): string
    {
        $text = "BT /F1 16 Tf 60 760 Td 26 TL\n"
            .implode("\n", array_map(fn (string $line): string => "({$line}) Tj T*", $lines))
            ."\nET";

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($text)." >>\nstream\n{$text}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $table = "xref\n0 6\n0000000000 65535 f \n";

        foreach ($objects as $index => $object) {
            $table .= sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= ($index + 1)." 0 obj\n{$object}\nendobj\n";
        }

        return $pdf.$table."trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n".strlen($pdf)."\n%%EOF";
    }
}
