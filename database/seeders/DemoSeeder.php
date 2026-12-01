<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\ListingStatus;
use App\Enums\PetSize;
use App\Enums\PetSpecies;
use App\Enums\WalletEntryType;
use App\Models\Booking;
use App\Models\Listing;
use App\Models\ListingRate;
use App\Models\Pet;
use App\Models\Review;
use App\Models\User;
use App\Services\PricingService;
use App\Services\SettlementCalculator;
use App\Support\Shares;
use Carbon\CarbonImmutable;
use Faker\Generator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * HP-55 (EAP 1.6.2): fictitious data for the demonstration (RNF-03), run on purpose with
 * `php artisan db:seed --class=DemoSeeder`. Every account uses the password "password". Dates
 * are relative to the moment of the seed, so each booking shows its deadline alive on the day
 * of the presentation.
 *
 * Four accounts walk through the whole flow:
 * - carol@example.com (host): answers a request, has a stay under way and one to release;
 * - bruno@example.com (host): has an accepted booking waiting for payment;
 * - lucia@example.com and marcos@example.com (pet owners): pay, confirm a return and review.
 *
 * Around them, a crowd of hosts and pet owners fills the search: about 100 listings with a year
 * of stays behind them, their reviews and wallet entries, and some bookings ahead.
 */
class DemoSeeder extends Seeder
{
    private const CROWD_HOSTS = 40;

    private const CROWD_PET_OWNERS = 70;

    private const LISTINGS = 100;

    /** Neighborhoods of Montes Claros, each with the preposition its name takes. */
    private const NEIGHBORHOODS = [
        'Centro' => 'no', 'Ibituruna' => 'no', 'Jardim São Luiz' => 'no', 'Major Prates' => 'no',
        'Morada do Parque' => 'na', 'Todos os Santos' => 'no', 'Vila Brasília' => 'na', 'Cidade Nova' => 'na',
        'Melo' => 'no', 'Augusta Mota' => 'no', 'São José' => 'no', 'Santo Expedito' => 'no',
        'Delfino Magalhães' => 'no', 'Canelas' => 'em', 'Esplanada' => 'na', 'Vila Mauricéia' => 'na',
    ];

    /** Other cities of the region, so the city filter has something to choose. */
    private const OTHER_CITIES = ['Bocaiúva', 'Janaúba', 'Pirapora', 'Francisco Sá', 'Salinas'];

    /**
     * Kinds of place, each with the pets it takes ("species.size") and how often it shows up:
     * most hosts take dogs and cats, a few specialize in cats, birds or small pets.
     */
    private const PROFILES = [
        'dogs_and_cats' => [
            'weight' => 14,
            'places' => ['Casa com quintal', 'Apartamento pet friendly', 'Chácara espaçosa', 'Sobrado com área verde', 'Casa térrea aconchegante', 'Casa com varanda', 'Sítio com muito espaço', 'Casa com jardim murado'],
            'pets' => ['dog.small', 'dog.medium', 'dog.large', 'cat.small', 'cat.medium', 'cat.large'],
        ],
        'cats' => [
            'weight' => 2,
            'places' => ['Lar tranquilo para gatos', 'Apartamento com tela de proteção'],
            'pets' => ['cat.small', 'cat.medium', 'cat.large'],
        ],
        'birds' => [
            'weight' => 2,
            'places' => ['Casa com viveiro para pássaros', 'Varanda ampla para aves'],
            'pets' => ['bird.small', 'bird.medium', 'bird.large'],
        ],
        'small_pets' => [
            'weight' => 3,
            'places' => ['Cantinho para pets pequenos', 'Lar para coelhos e roedores', 'Casa com jardim para pets pequenos'],
            'pets' => ['rabbit.small', 'rabbit.medium', 'guinea_pig.small', 'hamster.small', 'turtle.small', 'turtle.medium', 'bird.small'],
        ],
    ];

    /** Base daily rates in cents, before the variation of each host. */
    private const RATES = [
        'dog.small' => 5000, 'dog.medium' => 7000, 'dog.large' => 9000,
        'cat.small' => 4500, 'cat.medium' => 5000, 'cat.large' => 5500,
        'bird.small' => 2500, 'bird.medium' => 3000, 'bird.large' => 4500,
        'rabbit.small' => 3000, 'rabbit.medium' => 3500, 'guinea_pig.small' => 2500,
        'hamster.small' => 2000, 'turtle.small' => 2500, 'turtle.medium' => 3000,
    ];

    private const DESCRIPTIONS = [
        'shared' => [
            'Trabalho em casa, então os pets nunca ficam sozinhos.',
            'Envio fotos e vídeos todos os dias para o tutor acompanhar.',
            'Tenho experiência com pets idosos e com remédios de uso contínuo.',
            'Já cuidei de pets de amigos e vizinhos por muitos anos.',
            'Ambiente calmo, sem crianças pequenas em casa.',
        ],
        'dogs_and_cats' => [
            'Quintal gramado e murado, com sombra o dia todo.',
            'Passeios duas vezes ao dia, de manhã cedo e no fim da tarde.',
            'Todas as janelas têm tela de proteção.',
            'Há uma área coberta para os dias de chuva.',
            'Moro perto de uma praça arborizada, ótima para os passeios.',
            'Cada pet tem sua caminha e potes próprios.',
            'Tenho um cão dócil que adora companhia.',
        ],
        'cats' => [
            'Todas as janelas têm tela de proteção.',
            'Arranhadores, prateleiras e caixas de areia limpas todos os dias.',
            'Casa silenciosa, sem cães.',
        ],
        'birds' => [
            'Viveiro amplo, protegido do sol forte e da chuva.',
            'Gaiolas limpas todos os dias e água sempre fresca.',
            'Casa sem gatos, tranquila para as aves.',
        ],
        'small_pets' => [
            'Casa sem cães e gatos, tranquila para pets pequenos.',
            'Gaiolas e terrários limpos todos os dias.',
            'Ofereço verduras frescas de acordo com a dieta de cada pet.',
            'Tenho experiência com coelhos, roedores e tartarugas.',
        ],
    ];

    private const COLORS = ['#C1633A', '#3E5C4E', '#E0A458', '#7A4E3B', '#5B7F95', '#A3B18A', '#B5838D', '#6D597A', '#D08C60', '#4A6670'];

    private const FOODS = [
        'dog' => ['Golden Fórmula Adultos', 'Premier Pet Adultos', 'Royal Canin Mini Adult', 'Pedigree Nutrição Essencial', 'Biofresh Adultos', 'Quatree Supreme'],
        'cat' => ['Whiskas Gatos Adultos', 'Golden Gatos Castrados', 'Premier Gatos Adultos', 'Royal Canin Indoor'],
        'bird' => ['Megazoo Calopsitas', 'Alcon Club Periquitos', 'Nutrópica Papagaios'],
        'rabbit' => ['Nutricon Coelhos', 'Supra Funny Bunny'],
        'guinea_pig' => ['Alcon Club Porquinho-da-índia', 'Nutrópica Porquinho-da-índia'],
        'hamster' => ['Alcon Club Hamster', 'Zootekna Hamster'],
        'turtle' => ['Reptolife Tartarugas', 'Alcon Reptomix'],
    ];

    /** The sizes each species comes in, the most common first and repeated. */
    private const SIZES = [
        'dog' => ['small', 'medium', 'large'],
        'cat' => ['small', 'small', 'medium'],
        'bird' => ['small', 'small', 'medium', 'large'],
        'rabbit' => ['small', 'medium'],
        'guinea_pig' => ['small'],
        'hamster' => ['small'],
        'turtle' => ['small', 'medium'],
    ];

    /** How common each species is among the pet owners, in shares of 100. */
    private const SPECIES_SHARES = ['dog' => 45, 'cat' => 25, 'bird' => 9, 'rabbit' => 7, 'guinea_pig' => 6, 'hamster' => 5, 'turtle' => 3];

    private const PET_NAMES = [
        'Thor', 'Mel', 'Luna', 'Bob', 'Nina', 'Max', 'Belinha', 'Fred', 'Lola', 'Pipoca', 'Simba', 'Amora', 'Toby', 'Mia',
        'Paçoca', 'Bidu', 'Frida', 'Zeca', 'Cacau', 'Pandora', 'Rex', 'Jade', 'Chico', 'Kiara', 'Oliver', 'Maya', 'Bento', 'Duda',
        'Piu', 'Kiwi', 'Floquinho', 'Pingo', 'Bolinha', 'Manteiga', 'Tico', 'Teco', 'Lua', 'Jujuba',
    ];

    private const BREEDS = [
        'dog.small' => ['Shih-tzu', 'Poodle', 'Yorkshire', 'Pinscher', 'Lhasa Apso', 'Vira-lata'],
        'dog.medium' => ['Beagle', 'Border Collie', 'Cocker Spaniel', 'Bulldog Francês', 'Vira-lata'],
        'dog.large' => ['Labrador', 'Golden Retriever', 'Pastor Alemão', 'Rottweiler', 'Husky Siberiano'],
        'cat.small' => ['Siamês', 'Persa', 'Vira-lata', 'Angorá'],
        'cat.medium' => ['Maine Coon', 'Ragdoll', 'Vira-lata'],
        'cat.large' => ['Maine Coon', 'Savannah'],
        'bird.small' => ['Periquito', 'Calopsita', 'Canário'],
        'bird.medium' => ['Agapornis', 'Calopsita'],
        'bird.large' => ['Papagaio', 'Arara'],
        'rabbit.small' => ['Mini Lop', 'Holandês Anão'],
        'rabbit.medium' => ['Lionhead', 'Fuzzy Lop'],
        'guinea_pig.small' => ['Inglês', 'Peruano', 'Abissínio'],
        'hamster.small' => ['Sírio', 'Anão Russo', 'Chinês'],
        'turtle.small' => ['Tigre-d\'água'],
        'turtle.medium' => ['Jabuti-piranga', 'Tigre-d\'água'],
    ];

    /** Comments by rating (RN-21). */
    private const COMMENTS = [
        5 => [
            'Voltou para casa feliz e tranquilo! Recebi fotos e novidades todos os dias.',
            'Anfitriã atenciosa, casa limpa e muito carinho. Com certeza voltaremos.',
            'Melhor hospedagem que já encontrei. Seguiu certinho a rotina e os remédios.',
            'Espaço ótimo e comunicação excelente durante toda a estadia.',
        ],
        4 => [
            'Muito bem cuidado. Só demorou um pouco para responder as mensagens.',
            'Ambiente agradável e seguro. Recomendo!',
            'Gostei bastante, voltou cansado de tanto brincar.',
        ],
        3 => [
            'Foi tudo bem, mas esperava mais fotos durante a estadia.',
            'Atendeu ao combinado, nada além disso.',
        ],
        2 => ['O espaço era menor do que nas fotos.'],
        1 => ['Não seguiram as instruções de alimentação.'],
    ];

    private const MESSAGES = [
        ['owner', 'Oi! Ele come duas vezes ao dia, às 8h e às 18h. Levo a ração dele, tudo bem?'],
        ['host', 'Tudo certo! Pode trazer, vou seguir os horários direitinho.'],
        ['owner', 'Combinado. Chego por volta das 10h no dia da entrada.'],
        ['host', 'Perfeito, estarei em casa. Qualquer coisa me chama por aqui.'],
    ];

    private Generator $faker;

    public function __construct(
        private readonly PricingService $pricing,
        private readonly SettlementCalculator $calculator,
    ) {}

    public function run(): void
    {
        if (app()->isProduction() || User::where('email', 'carol@example.com')->exists()) {
            return;
        }

        $this->faker = fake('pt_BR');
        $this->faker->seed(2026);

        $this->scriptedFlow();
        $this->crowd();
    }

    /**
     * The accounts of the presentation, with one booking in each state of the flow (ERS section 3).
     */
    private function scriptedFlow(): void
    {
        $carol = $this->user('Carol Andrade', 'carol@example.com', 'Jardim São Luiz', monthsAgo: 9);
        $bruno = $this->user('Bruno Lima', 'bruno@example.com', 'Ibituruna', monthsAgo: 4);
        $lucia = $this->user('Lúcia Ferreira', 'lucia@example.com', 'Centro', monthsAgo: 6);
        $marcos = $this->user('Marcos Silva', 'marcos@example.com', 'Major Prates', monthsAgo: 3);

        $thor = $this->pet($lucia, 'Thor', PetSpecies::Dog, PetSize::Medium, 'Golden Retriever', 4);
        $mia = $this->pet($lucia, 'Mia', PetSpecies::Cat, PetSize::Small, 'Siamês', 2);
        $bob = $this->pet($marcos, 'Bob', PetSpecies::Dog, PetSize::Small, 'Shih-tzu', 6);
        $luna = $this->pet($marcos, 'Luna', PetSpecies::Dog, PetSize::Large, 'Labrador', 3);

        $apartment = $this->listing($carol, 'Apto São Luiz', 'Montes Claros', 'Jardim São Luiz', 2,
            'Apartamento térreo e tranquilo, com área gramada e rotina de passeios duas vezes ao dia. Envio fotos e vídeos todos os dias.',
            ['dog.small' => 6000, 'dog.medium' => 8000, 'cat.small' => 5000],
            ['dog.small' => ['Golden Fórmula Adultos Pequeno Porte', 1000], 'dog.medium' => ['Golden Fórmula Adultos', 1100], 'cat.small' => ['Whiskas Gatos Adultos', 900]], '#C1633A');
        $farm = $this->listing($carol, 'Chácara Morada do Parque', 'Montes Claros', 'Morada do Parque', 5,
            'Chácara com muito espaço para cães de grande porte correrem, piscina para pets e monitoramento 24 horas.',
            ['dog.medium' => 8500, 'dog.large' => 10000],
            ['dog.large' => ['Premier Raças Grandes', 1200]], '#3E5C4E');
        $house = $this->listing($bruno, 'Casa com quintal no Ibituruna', 'Montes Claros', 'Ibituruna', 3,
            'Casa com quintal murado e sombra o dia todo. Trabalho em casa, então os pets nunca ficam sozinhos.',
            ['dog.small' => 5500, 'dog.medium' => 7000, 'dog.large' => 9000], [], '#E0A458');
        $house->unavailablePeriods()->create(['starts_at' => $this->day(25), 'ends_at' => $this->day(32)]);

        // Past stays, already released and reviewed (RF-28).
        $this->stay($apartment, $lucia, [[$thor, true]], -40, -37, BookingStatus::Completed, released: true,
            review: [5, 'O Thor voltou para casa feliz e tranquilo! A Carol mandou fotos e novidades todos os dias.']);
        $this->stay($apartment, $marcos, [[$bob, true]], -25, -22, BookingStatus::Completed, released: true,
            review: [4, 'O Bob foi muito bem cuidado. Recebi vídeos dos passeios e ele voltou sem estresse.']);
        $this->stay($farm, $marcos, [[$luna, true]], -15, -12, BookingStatus::Completed, released: true,
            review: [5, 'A Luna adorou a chácara. Ambiente calmo, seguro e com muito espaço.']);
        $this->stay($house, $lucia, [[$thor, false]], -10, -8, BookingStatus::Completed, released: true,
            review: [4, 'Casa ótima e anfitrião atencioso. Recomendo!']);

        // One booking in each state of the flow.
        $this->stay($apartment, $marcos, [[$bob, true]], 10, 13, BookingStatus::Requested);
        $this->stay($house, $lucia, [[$thor, false]], 5, 8, BookingStatus::Accepted);
        $this->conversation($this->stay($house, $marcos, [[$luna, false]], 15, 18, BookingStatus::Confirmed));
        $this->conversation($this->stay($apartment, $lucia, [[$mia, false]], -1, 2, BookingStatus::InProgress));
        $this->stay($farm, $marcos, [[$luna, true]], -4, -1, BookingStatus::Completed);
        $this->stay($farm, $lucia, [[$thor, false]], 20, 23, BookingStatus::Cancelled);
    }

    /**
     * Hosts, pet owners and their pets, the listings that complete about a hundred, and their
     * history: stays over the last year with reviews and wallet entries, and bookings ahead.
     */
    private function crowd(): void
    {
        $hosts = collect(range(1, self::CROWD_HOSTS))->map(fn (int $index): User => $this->crowdUser($index));
        $owners = collect(range(1, self::CROWD_PET_OWNERS))->map(fn (int $index): User => $this->crowdUser(self::CROWD_HOSTS + $index));

        // Pet owners have one to three pets; some hosts have pets too (RN-01: one account for both).
        $people = $owners->merge($hosts->random(10));
        $people->each(fn (User $person) => collect(range(1, $this->faker->numberBetween(1, 3)))->each(fn () => $this->crowdPet($person)));
        $people = User::with('pets')->whereKey($people->pluck('id'))->get();

        $remaining = self::LISTINGS - Listing::count();

        foreach (range(1, $remaining) as $index) {
            $listing = $this->crowdListing($hosts[$index % $hosts->count()], $index);

            if (in_array($listing->status, [ListingStatus::Published, ListingStatus::Paused, ListingStatus::Archived], true)) {
                $this->crowdHistory($listing, $people);
            }
        }
    }

    private function crowdUser(int $index): User
    {
        $first = $this->faker->firstName();
        $last = $this->faker->lastName();
        $email = Str::slug("{$first}.{$last}", '.').".{$index}@example.com";

        return $this->user("{$first} {$last}", $email, $this->faker->randomElement(array_keys(self::NEIGHBORHOODS)), $this->faker->numberBetween(1, 18));
    }

    private function crowdPet(User $owner): Pet
    {
        $species = PetSpecies::from($this->weighted(self::SPECIES_SHARES));
        $size = PetSize::from($this->faker->randomElement(self::SIZES[$species->value]));
        $maximumAge = in_array($species, [PetSpecies::Hamster, PetSpecies::GuineaPig], true) ? 5 : 14;

        return $this->pet($owner, $this->faker->randomElement(self::PET_NAMES), $species, $size,
            $this->faker->randomElement(self::BREEDS["{$species->value}.{$size->value}"] ?? ['Sem raça definida']), $this->faker->numberBetween(1, $maximumAge));
    }

    /**
     * One of the keys, drawn in proportion to its weight.
     *
     * @param  array<string, int>  $weights
     */
    private function weighted(array $weights): string
    {
        $draw = $this->faker->numberBetween(1, array_sum($weights));

        foreach ($weights as $key => $weight) {
            $draw -= $weight;

            if ($draw <= 0) {
                return $key;
            }
        }

        return array_key_first($weights);
    }

    private function crowdListing(User $host, int $index): Listing
    {
        $inOtherCity = $this->faker->boolean(15);
        $city = $inOtherCity ? $this->faker->randomElement(self::OTHER_CITIES) : 'Montes Claros';
        $neighborhood = $inOtherCity ? 'Centro' : $this->faker->randomElement(array_keys(self::NEIGHBORHOODS));
        $preposition = $inOtherCity ? 'em' : self::NEIGHBORHOODS[$neighborhood];
        $profile = $this->weighted(array_map(fn (array $kind): int => $kind['weight'], self::PROFILES));
        $place = $this->faker->randomElement(self::PROFILES[$profile]['places']);
        $title = $inOtherCity ? "{$place} em {$city}" : "{$place} {$preposition} {$neighborhood}";

        $sentences = [...self::DESCRIPTIONS[$profile], ...self::DESCRIPTIONS['shared']];
        $description = implode(' ', $this->faker->randomElements($sentences, $this->faker->numberBetween(2, 4)));
        [$rates, $foods] = $this->crowdPrices(self::PROFILES[$profile]['pets']);

        $status = match (true) {
            $index % 25 === 0 => ListingStatus::Archived,
            $index % 19 === 0 => ListingStatus::Paused,
            $index % 31 === 0 => ListingStatus::Draft,
            default => ListingStatus::Published,
        };

        $listing = $this->listing($host, $title, $city, $neighborhood, $this->faker->numberBetween(1, 6), $description, $rates, $foods,
            $this->faker->randomElement(self::COLORS), $status, photos: $this->faker->numberBetween(1, 6));

        if ($this->faker->boolean(20)) {
            $start = $this->faker->numberBetween(20, 90);
            $listing->unavailablePeriods()->create(['starts_at' => $this->day($start), 'ends_at' => $this->day($start + $this->faker->numberBetween(3, 10))]);
        }

        return $listing;
    }

    /**
     * RF-08 and RN-08: some of the kinds of pet the place takes, with their daily rates, and the
     * food of some of them.
     *
     * @param  list<string>  $accepted  "species.size" the kind of place takes
     * @return array{0: array<string, int>, 1: array<string, array{0: string, 1: int}>}
     */
    private function crowdPrices(array $accepted): array
    {
        $combinations = $this->faker->randomElements($accepted, $this->faker->numberBetween(1, min(4, count($accepted))));

        $rates = [];
        $foods = [];

        foreach ($combinations as $combination) {
            $rates[$combination] = max(1500, self::RATES[$combination] + $this->faker->numberBetween(-3, 8) * 500);

            if ($this->faker->boolean(45)) {
                $foods[$combination] = [$this->faker->randomElement(self::FOODS[explode('.', $combination)[0]]), $this->faker->numberBetween(6, 15) * 100];
            }
        }

        return [$rates, $foods];
    }

    /**
     * Stays one after the other over the last year, then a few bookings ahead. Each listing has its
     * own quality, so the reviews make a ranking.
     *
     * @param  Collection<int, User>  $people  with their pets loaded
     */
    private function crowdHistory(Listing $listing, Collection $people): void
    {
        $listing->load('rates');
        $quality = $this->faker->randomFloat(1, 2.8, 5);
        $day = -$this->faker->numberBetween(200, 360);

        foreach (range(1, $this->faker->numberBetween(0, 7)) as $ignored) {
            $nights = $this->faker->numberBetween(1, 6);

            if ($day + $nights > -4) {
                break;
            }

            if ($guests = $this->guestsFor($listing, $people)) {
                $status = $this->faker->randomElement([...array_fill(0, 10, BookingStatus::Completed), BookingStatus::Interrupted, BookingStatus::Cancelled]);
                $rating = (int) max(1, min(5, round($quality + $this->faker->randomFloat(1, -1, 1))));
                $review = $status !== BookingStatus::Cancelled && $this->faker->boolean(80)
                    ? [$rating, $this->faker->boolean(85) ? $this->faker->randomElement(self::COMMENTS[$rating]) : null]
                    : null;

                $this->stay($listing, $guests[0], $guests[1], $day, $day + $nights, $status, released: true, review: $review);
            }

            $day += $nights + $this->faker->numberBetween(5, 60);
        }

        if ($listing->status !== ListingStatus::Published) {
            return;
        }

        // Bookings ahead, one after the other, so the slots are never exceeded (RN-03).
        $day = $this->faker->numberBetween(3, 12);

        foreach (range(1, $this->faker->numberBetween(0, 2)) as $ignored) {
            $nights = $this->faker->numberBetween(2, 5);

            if ($guests = $this->guestsFor($listing, $people)) {
                $status = $this->faker->randomElement([BookingStatus::Requested, BookingStatus::Confirmed, BookingStatus::Confirmed]);
                $booking = $this->stay($listing, $guests[0], $guests[1], $day, $day + $nights, $status);

                if ($status === BookingStatus::Confirmed) {
                    $this->conversation($booking);
                }
            }

            $day += $nights + $this->faker->numberBetween(3, 15);
        }
    }

    /**
     * A pet owner other than the host with pets the listing accepts, up to its slots.
     *
     * @param  Collection<int, User>  $people
     * @return array{0: User, 1: list<array{0: Pet, 1: bool}>}|null
     */
    private function guestsFor(Listing $listing, Collection $people): ?array
    {
        $accepted = $listing->rates->filter(fn (ListingRate $rate): bool => $rate->isPriced());

        foreach ($people->shuffle() as $person) {
            if ($person->id === $listing->user_id) {
                continue;
            }

            $pets = $person->pets->filter(fn (Pet $pet): bool => $accepted->contains(fn (ListingRate $rate): bool => $rate->species === $pet->species && $rate->size === $pet->size));

            if ($pets->isNotEmpty()) {
                $chosen = $pets->take(min($listing->capacity, $this->faker->numberBetween(1, 2)));

                return [$person, $chosen->map(fn (Pet $pet): array => [$pet, $listing->rateFor($pet->species, $pet->size)->offersFood() && $this->faker->boolean(60)])->values()->all()];
            }
        }

        return null;
    }

    private function user(string $name, string $email, string $neighborhood, int $monthsAgo): User
    {
        $user = User::factory()->create([
            'name' => $name,
            'email' => $email,
            'phone' => '3899'.$this->faker->numerify('#######'),
            'city' => 'Montes Claros',
            'neighborhood' => $neighborhood,
        ]);
        $user->forceFill(['created_at' => now()->subMonths($monthsAgo)])->save();

        return $user;
    }

    private function pet(User $owner, string $name, PetSpecies $species, PetSize $size, string $breed, int $age): Pet
    {
        return Pet::factory()->create([
            'user_id' => $owner->id,
            'name' => $name,
            'species' => $species,
            'size' => $size,
            'breed' => $breed,
            'age_years' => $age,
        ]);
    }

    /**
     * @param  array<string, int>  $rates  cents by "species.size"
     * @param  array<string, array{0: string, 1: int}>  $foods  description and cents by "species.size" (RN-08)
     */
    private function listing(User $host, string $title, string $city, string $neighborhood, int $capacity, string $description, array $rates, array $foods, string $color, ListingStatus $status = ListingStatus::Published, int $photos = 3): Listing
    {
        $listing = new Listing([
            'title' => $title,
            'description' => $description,
            'zip_code' => '394'.$this->faker->numerify('#####'),
            'street' => $this->faker->streetName(),
            'street_number' => (string) $this->faker->numberBetween(10, 2000),
            'neighborhood' => $neighborhood,
            'city' => $city,
            'state' => 'MG',
            'capacity' => $capacity,
        ]);
        $listing->forceFill([
            'user_id' => $host->id,
            'status' => $status,
            'published_at' => $status === ListingStatus::Draft ? null : now()->subDays($this->faker->numberBetween(30, 400)),
            'archived_at' => $status === ListingStatus::Archived ? now()->subDays($this->faker->numberBetween(1, 20)) : null,
        ])->save();

        foreach ($rates as $combination => $cents) {
            [$species, $size] = explode('.', $combination);
            $listing->rates()->create([
                'species' => $species,
                'size' => $size,
                'daily_rate_cents' => $cents,
                'food_description' => $foods[$combination][0] ?? null,
                'food_daily_price_cents' => $foods[$combination][1] ?? null,
            ]);
        }

        foreach (range(1, $photos) as $position) {
            $listing->photos()->create(['path' => $this->photo($color, $position), 'position' => $position]);
        }

        return $listing;
    }

    /**
     * A plain image in a brand color, so the demonstration has no third-party pictures. The same
     * color and shade give the same file.
     */
    private function photo(string $hex, int $shade): string
    {
        $path = 'listing-photos/demo-'.substr(md5($hex.$shade), 0, 10).'.jpg';

        if (Storage::disk('public')->exists($path)) {
            return $path;
        }

        [$red, $green, $blue] = sscanf($hex, '#%02x%02x%02x');
        $image = imagecreatetruecolor(1200, 900);
        $factor = 1 - ($shade - 1) * 0.12;
        imagefill($image, 0, 0, imagecolorallocate($image, (int) ($red * $factor), (int) ($green * $factor), (int) ($blue * $factor)));

        ob_start();
        imagejpeg($image, null, 80);
        Storage::disk('public')->put($path, ob_get_clean());

        return $path;
    }

    private function day(int $offset): CarbonImmutable
    {
        return CarbonImmutable::now()->startOfDay()->addDays($offset)->setTime(10, 0);
    }

    /**
     * Creates a booking that went through the flow up to $status, with its history and wallet
     * entries as the services would have written them.
     *
     * @param  list<array{0: Pet, 1: bool}>  $pets  each pet and whether it uses the host food
     * @param  array{0: int, 1: string|null}|null  $review
     */
    private function stay(Listing $listing, User $owner, array $pets, int $startDay, int $endDay, BookingStatus $status, bool $released = false, ?array $review = null): Booking
    {
        $startsAt = $this->day($startDay);
        $endsAt = $this->day($endDay);
        $listing->loadMissing('rates');
        $quote = $this->pricing->quote($listing, $startsAt, $endsAt, array_map(fn (array $pet): array => ['pet' => $pet[0], 'uses_host_food' => $pet[1]], $pets));
        $requestedAt = min($startsAt->subDays(4), CarbonImmutable::now()->subHours(6));

        $booking = new Booking([
            'listing_id' => $listing->id,
            'pet_owner_id' => $owner->id,
            'host_id' => $listing->user_id,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'nights' => $quote->nights,
            'base_amount_cents' => $quote->baseCents(),
            'price_cents' => $quote->priceCents(),
            'service_fee_percent' => $quote->feePercent,
            'response_due_at' => $requestedAt->addHours(48)->min($startsAt),
        ]);
        $booking->forceFill(['status' => $status, 'created_at' => $requestedAt])->save();

        foreach ($quote->lines as $line) {
            $booking->pets()->attach($line->pet->id, [
                'species' => $line->pet->species,
                'size' => $line->pet->size,
                'daily_rate_cents' => $line->dailyRateCents,
                'uses_host_food' => $line->usesHostFood,
                'food_daily_price_cents' => $line->usesHostFood ? $line->foodDailyCents : null,
                'food_description' => $line->foodDescription,
            ]);
        }

        $this->history($booking, $status, $requestedAt, $released);

        if ($review !== null) {
            $reviewedAt = $booking->ends_at->toImmutable()->min(CarbonImmutable::now())->addDay()->min(CarbonImmutable::now());
            $saved = new Review(['rating' => $review[0], 'comment' => $review[1]]);
            $saved->forceFill([
                'booking_id' => $booking->id,
                'listing_id' => $listing->id,
                'host_id' => $listing->user_id,
                'pet_owner_id' => $owner->id,
                'created_at' => $reviewedAt,
                'updated_at' => $reviewedAt,
            ])->save();
        }

        return $booking;
    }

    private function history(Booking $booking, BookingStatus $status, CarbonImmutable $requestedAt, bool $released): void
    {
        $owner = $booking->pet_owner_id;
        $host = $booking->host_id;
        $startsAt = $booking->starts_at->toImmutable();
        $endsAt = $booking->ends_at->toImmutable();
        $acceptedAt = $requestedAt->addHours(3);
        $paidAt = $acceptedAt->addHours(2);

        $this->event($booking, null, BookingStatus::Requested, $owner, $requestedAt);

        if ($status === BookingStatus::Requested) {
            return;
        }

        $this->event($booking, BookingStatus::Requested, BookingStatus::Accepted, $host, $acceptedAt);

        if ($status === BookingStatus::Accepted) {
            $booking->forceFill(['payment_due_at' => CarbonImmutable::now()->addHours(20)->min($startsAt)])->save();

            return;
        }

        $this->event($booking, BookingStatus::Accepted, BookingStatus::Confirmed, $owner, $paidAt);
        $this->entry($booking, null, WalletEntryType::Hold, $booking->price_cents, $paidAt);

        if ($status === BookingStatus::Cancelled) {
            // RN-13: cancelled by the host, the pet owner gets everything back.
            $cancelledAt = $paidAt->addDay()->min($startsAt->subHour());
            $shares = $this->calculator->cancellationByHost($booking->price_cents);
            $booking->forceFill(['refund_cents' => $shares->refund, 'payout_cents' => $shares->payout, 'fee_cents' => $shares->fee])->save();
            $this->event($booking, BookingStatus::Confirmed, BookingStatus::Cancelled, $host, $cancelledAt, 'Imprevisto familiar');
            $this->settle($booking, $shares, $cancelledAt);

            return;
        }

        if ($status === BookingStatus::Confirmed) {
            return;
        }

        $this->event($booking, BookingStatus::Confirmed, BookingStatus::InProgress, null, $startsAt);

        if ($status === BookingStatus::InProgress) {
            return;
        }

        if ($status === BookingStatus::Interrupted) {
            // RN-14: the pet owner ends the stay half way; the host gets the whole base amount.
            $endedAt = $startsAt->addMinutes((int) ($startsAt->diffInMinutes($endsAt) / 2));
            $shares = $this->calculator->interruptionByPetOwner($booking->base_amount_cents, $booking->price_cents);
            $booking->forceFill(['interrupted_at' => $endedAt, 'refund_cents' => $shares->refund, 'payout_cents' => $shares->payout, 'fee_cents' => $shares->fee])->save();
            $this->event($booking, BookingStatus::InProgress, BookingStatus::Interrupted, $owner, $endedAt, 'Precisei voltar mais cedo de viagem');
        } else {
            $shares = $this->calculator->completion($booking->base_amount_cents, $booking->price_cents);
            $booking->forceFill(['refund_cents' => $shares->refund, 'payout_cents' => $shares->payout, 'fee_cents' => $shares->fee])->save();
            $endedAt = $endsAt;
            $this->event($booking, BookingStatus::InProgress, BookingStatus::Completed, null, $endsAt);
        }

        if ($released) {
            $releasedAt = $endedAt->addHours(5);
            $this->settle($booking, $shares, $releasedAt);
            $booking->forceFill(['released_at' => $releasedAt])->save();
            $this->event($booking, $status, $status, $owner, $releasedAt, __('bookings.history_notes.released'));
        }
    }

    /**
     * RF-25: a few messages between the parties before the stay.
     */
    private function conversation(Booking $booking): void
    {
        $at = $booking->created_at->toImmutable()->addHours(4);

        foreach (self::MESSAGES as $index => [$author, $body]) {
            $booking->messages()->make([
                'author_id' => $author === 'owner' ? $booking->pet_owner_id : $booking->host_id,
                'body' => $body,
            ])->forceFill([
                'created_at' => $at->addMinutes(37 * $index)->min(CarbonImmutable::now()),
                'read_at' => $at->addMinutes(37 * $index + 10)->min(CarbonImmutable::now()),
            ])->save();
        }
    }

    private function event(Booking $booking, ?BookingStatus $from, BookingStatus $to, ?int $actorId, CarbonImmutable $at, ?string $reason = null): void
    {
        $booking->events()->create(['from_status' => $from, 'to_status' => $to, 'actor_id' => $actorId, 'reason' => $reason, 'occurred_at' => $at]);
    }

    private function settle(Booking $booking, Shares $shares, CarbonImmutable $at): void
    {
        $this->entry($booking, null, WalletEntryType::Hold, -$booking->price_cents, $at);
        $this->entry($booking, $booking->pet_owner_id, WalletEntryType::Refund, $shares->refund, $at);
        $this->entry($booking, $booking->host_id, WalletEntryType::Payout, $shares->payout, $at);
        $this->entry($booking, null, WalletEntryType::Fee, $shares->fee, $at);
    }

    private function entry(Booking $booking, ?int $userId, WalletEntryType $type, int $cents, CarbonImmutable $at): void
    {
        if ($cents !== 0) {
            $booking->walletEntries()->make(['user_id' => $userId, 'type' => $type, 'amount_cents' => $cents])->forceFill(['created_at' => $at])->save();
        }
    }
}
