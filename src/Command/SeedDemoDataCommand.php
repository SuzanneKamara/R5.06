<?php

namespace App\Command;

use App\Entity\Category;
use App\Entity\Followed;
use App\Entity\Product;
use App\Entity\Saved;
use App\Entity\User;
use App\Entity\Wishlist;
use App\Repository\CategoryRepository;
use App\Repository\FollowedRepository;
use App\Repository\ProductRepository;
use App\Repository\SavedRepository;
use App\Repository\UserRepository;
use App\Repository\WishlistRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:seed-demo-data', description: 'Create varied demo accounts, wishlists, products and relationships')]
class SeedDemoDataCommand extends Command
{
    private const DEMO_ACCOUNT_DESCRIPTION = 'Compte de démonstration généré automatiquement.';

    /**
     * @var array<string, Category>
     */
    private array $categories = [];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserRepository $userRepository,
        private readonly WishlistRepository $wishlistRepository,
        private readonly ProductRepository $productRepository,
        private readonly CategoryRepository $categoryRepository,
        private readonly SavedRepository $savedRepository,
        private readonly FollowedRepository $followedRepository,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly KernelInterface $kernel,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if ('dev' !== $this->kernel->getEnvironment()) {
            $io->error('Demo data can only be loaded in the dev environment.');

            return Command::FAILURE;
        }

        $now = new \DateTimeImmutable();
        $this->categories = [];

        $result = $this->entityManager->wrapInTransaction(
            function () use ($now): array {
                $profilePassword = bin2hex(random_bytes(8)) . '!A';
                [$profile, $profileCreated] = $this->getOrCreateUser(
                    'demo.profile@wishlist-maker.test',
                    $profilePassword,
                    $now,
                );
                [$alice] = $this->getOrCreateUser(
                    'demo.alice@wishlist-maker.test',
                    bin2hex(random_bytes(16)),
                    $now,
                );
                [$noah] = $this->getOrCreateUser(
                    'demo.noah@wishlist-maker.test',
                    bin2hex(random_bytes(16)),
                    $now,
                );

                [$demoUsers, $demoUsersCreated] = $this->getOrCreateDemoUsers($now);
                $wishlistsCreated = 0;
                $productsCreated = 0;
                $favoritesCreated = 0;
                $wishlistsByDemoUser = [];
                $sampleWishlists = [];

                $sampleWishlistDefinitions = [
                    [$profile, 'Envies de printemps', 'Quelques idées pour les beaux jours.', ['printemps', 'envies']],
                    [$alice, 'Lecture & cocooning', 'De quoi profiter de longs moments de lecture.', ['lecture', 'maison']],
                    [$alice, 'Escapade en Italie', 'Mes indispensables pour un week-end italien.', ['voyage', 'italie']],
                    [$noah, 'Cuisine maison', 'Des accessoires pour cuisiner et recevoir.', ['cuisine', 'maison']],
                ];

                foreach ($sampleWishlistDefinitions as [$owner, $name, $description, $tags]) {
                    [$wishlist, $created] = $this->getOrCreateWishlist(
                        $owner,
                        $name,
                        $description,
                        $tags,
                        Wishlist::VISIBILITY_EVERYONE,
                        [Wishlist::PURCHASE_EVERYONE],
                    );
                    $sampleWishlists[$name] = $wishlist;
                    $wishlistsCreated += (int) $created;
                }

                foreach (['Lecture & cocooning', 'Escapade en Italie', 'Cuisine maison'] as $name) {
                    $wishlist = $sampleWishlists[$name] ?? throw new \LogicException(sprintf(
                        'Sample wishlist "%s" was not created.',
                        $name,
                    ));
                    $favoritesCreated += (int) $this->createFavorite($profile, $wishlist);
                }

                $themes = self::getWishlistThemes();
                $visibilities = Wishlist::getVisibilityChoices();
                foreach ($demoUsers as $userIndex => $user) {
                    $wishlistsByDemoUser[$userIndex] = [];

                    foreach ($themes as $themeIndex => $theme) {
                        $visibility = $visibilities[($userIndex + $themeIndex) % count($visibilities)];
                        $purchaseChoices = match (($userIndex + $themeIndex) % 3) {
                            0 => [Wishlist::PURCHASE_EVERYONE],
                            1 => [Wishlist::PURCHASE_FRIENDS],
                            default => [Wishlist::PURCHASE_LINK],
                        };

                        [$wishlist, $created] = $this->getOrCreateWishlist(
                            $user,
                            $theme['name'],
                            $theme['description'],
                            $theme['tags'],
                            $visibility,
                            $purchaseChoices,
                        );
                        $wishlistsByDemoUser[$userIndex][] = $wishlist;
                        $wishlistsCreated += (int) $created;

                        foreach ($this->getProductsForTheme($themeIndex, $userIndex) as $productOffset => $productData) {
                            [, $productCreated] = $this->getOrCreateProduct(
                                $wishlist,
                                $productData,
                                $userIndex,
                                $themeIndex,
                                $productOffset,
                            );
                            $productsCreated += (int) $productCreated;
                        }
                    }
                }

                $favoritesCreated += $this->createDemoFavorites($demoUsers, $wishlistsByDemoUser);
                $followsCreated = $this->createDemoFollows($demoUsers);

                return [
                    'profileCreated' => $profileCreated,
                    'profilePassword' => $profilePassword,
                    'demoUsersCreated' => $demoUsersCreated,
                    'wishlistsCreated' => $wishlistsCreated,
                    'productsCreated' => $productsCreated,
                    'favoritesCreated' => $favoritesCreated,
                    'followsCreated' => $followsCreated,
                ];
            },
        );

        $io->success(sprintf(
            'Seed terminé : 100 comptes de démonstration disponibles (%d créés), %d listes et %d produits créés, %d listes enregistrées et %d abonnements ajoutés.',
            $result['demoUsersCreated'],
            $result['wishlistsCreated'],
            $result['productsCreated'],
            $result['favoritesCreated'],
            $result['followsCreated'],
        ));
        $io->writeln('Comptes générés : prénom.nom@email.com ; mot de passe : prénom.nom123#.');

        if ($result['profileCreated']) {
            $io->writeln('Compte de profil de démonstration : demo.profile@wishlist-maker.test');
            $io->writeln('Mot de passe temporaire : ' . $result['profilePassword']);
        } else {
            $io->note('Le compte demo.profile existe déjà ; son mot de passe n’a pas été modifié.');
        }

        return Command::SUCCESS;
    }

    /**
     * @return array{User, bool}
     */
    private function getOrCreateUser(string $email, string $plainPassword, \DateTimeImmutable $now): array
    {
        $user = $this->userRepository->findOneBy(['email' => $email]);
        if (null !== $user) {
            return [$user, false];
        }

        $user = new User();
        $user
            ->setEmail($email)
            ->setRoles(['ROLE_USER'])
            ->setPassword($this->passwordHasher->hashPassword($user, $plainPassword))
            ->setCreatedAt($now)
            ->setCguValidatedAt($now)
            ->setVerifiedAt($now)
            ->setDesactivatedAt(null);

        $this->entityManager->persist($user);

        return [$user, true];
    }

    /**
     * @return array{list<User>, int}
     */
    private function getOrCreateDemoUsers(\DateTimeImmutable $now): array
    {
        $firstNames = [
            'alice', 'amelie', 'antoine', 'camille', 'charlotte',
            'chloe', 'clara', 'emile', 'emma', 'gabriel',
            'hugo', 'ines', 'juliette', 'leon', 'louise',
            'lucas', 'manon', 'maelle', 'nathan', 'paul',
        ];
        $lastNames = [
            'bernard', 'bonnet', 'chevalier', 'dubois', 'dufour',
            'fontaine', 'fournier', 'garcia', 'girard', 'lambert',
            'lefevre', 'leroy', 'martin', 'michel', 'moreau',
            'robert', 'roux', 'simon', 'thomas', 'vincent',
        ];
        $users = [];
        $created = 0;

        foreach ($firstNames as $firstName) {
            foreach ($lastNames as $lastName) {
                if (100 === count($users)) {
                    break 2;
                }

                $email = sprintf('%s.%s@email.com', $firstName, $lastName);
                $existingUser = $this->userRepository->findOneBy(['email' => $email]);
                if (null !== $existingUser) {
                    if (self::DEMO_ACCOUNT_DESCRIPTION !== $existingUser->getDescription()) {
                        continue;
                    }

                    $users[] = $existingUser;

                    continue;
                }

                $user = new User();
                $user
                    ->setEmail($email)
                    ->setDescription(self::DEMO_ACCOUNT_DESCRIPTION)
                    ->setRoles(['ROLE_USER'])
                    ->setPassword($this->passwordHasher->hashPassword(
                        $user,
                        sprintf('%s.%s123#', $firstName, $lastName),
                    ))
                    ->setCreatedAt($now->modify(sprintf('-%d days', count($users) * 3)))
                    ->setCguValidatedAt($now)
                    ->setVerifiedAt($now)
                    ->setDesactivatedAt(null);
                $this->entityManager->persist($user);
                $users[] = $user;
                ++$created;
            }
        }

        if (100 !== count($users)) {
            throw new \RuntimeException(sprintf(
                'Seuls %d comptes de démonstration uniques ont pu être obtenus ; 100 sont nécessaires.',
                count($users),
            ));
        }

        return [$users, $created];
    }

    /**
     * @param list<string> $tags
     * @param list<string> $whoCanBuy
     *
     * @return array{Wishlist, bool}
     */
    private function getOrCreateWishlist(
        User $owner,
        string $name,
        string $description,
        array $tags,
        string $visibility,
        array $whoCanBuy,
    ): array {
        $wishlist = $this->wishlistRepository->findOneBy([
            'user' => $owner,
            'name' => $name,
            'deletedAt' => null,
        ]);
        if (null !== $wishlist) {
            return [$wishlist, false];
        }

        $wishlist = (new Wishlist())
            ->setUser($owner)
            ->setName($name)
            ->setDescription($description)
            ->setTags($tags)
            ->setDeletedBy('')
            ->setVisibility($visibility)
            ->setWhoCanBuy($whoCanBuy);

        $this->entityManager->persist($wishlist);

        return [$wishlist, true];
    }

    /**
     * @param array{name: string, brand: string, category: string, price: float, description: string} $data
     *
     * @return array{Product, bool}
     */
    private function getOrCreateProduct(
        Wishlist $wishlist,
        array $data,
        int $userIndex,
        int $themeIndex,
        int $productOffset,
    ): array {
        $product = $this->productRepository->findOneBy([
            'wishlist' => $wishlist,
            'name' => $data['name'],
        ]);
        if (null !== $product) {
            return [$product, false];
        }

        $category = $this->getOrCreateCategory($data['category']);
        $createdAt = new \DateTimeImmutable(sprintf(
            '-%d days',
            14 + (($userIndex * 13 + $themeIndex * 7 + $productOffset * 5) % 700),
        ));
        $product = (new Product())
            ->setWishlist($wishlist)
            ->setName($data['name'])
            ->setBrand($data['brand'])
            ->setCategory($category)
            ->setLink('https://www.amazon.fr/s?k=' . rawurlencode($data['name']))
            ->setPrice($data['price'])
            ->setDescription($data['description'])
            ->setCreatedAt($createdAt)
            ->setQuantity(1 + (($userIndex + $themeIndex + $productOffset) % 3));

        $status = ($userIndex * 8 + $themeIndex * 2 + $productOffset) % 10;
        if ($status >= 6 && $status <= 8) {
            $product->setBroughtAt($createdAt->modify('+3 days'));
        }
        if (8 === $status) {
            $product->setReceivedAt($createdAt->modify('+10 days'));
        } elseif (9 === $status) {
            $product->setInactivatedAt($createdAt->modify('+5 days'));
        }

        $this->entityManager->persist($product);

        return [$product, true];
    }

    private function getOrCreateCategory(string $name): Category
    {
        $key = strtolower($name);
        if (isset($this->categories[$key])) {
            return $this->categories[$key];
        }

        $category = $this->categoryRepository->findOneBy(['name' => $name]);
        if (null === $category) {
            $category = (new Category())->setName($name);
            $this->entityManager->persist($category);
        }

        return $this->categories[$key] = $category;
    }

    /**
     * @return list<array{name: string, description: string, tags: list<string>}>
     */
    private static function getWishlistThemes(): array
    {
        return [
            [
                'name' => 'Lecture & culture',
                'description' => 'Des livres et objets pour nourrir la curiosité et prendre le temps.',
                'tags' => ['lecture', 'culture', 'loisirs'],
            ],
            [
                'name' => 'Maison & décoration',
                'description' => 'Quelques idées pour rendre le quotidien plus chaleureux.',
                'tags' => ['maison', 'deco', 'quotidien'],
            ],
            [
                'name' => 'Cuisine & moments partagés',
                'description' => 'De quoi cuisiner, recevoir et partager de bons repas.',
                'tags' => ['cuisine', 'repas', 'maison'],
            ],
            [
                'name' => 'Escapades & plein air',
                'description' => 'Des accessoires utiles pour voyager et profiter de l’extérieur.',
                'tags' => ['voyage', 'plein-air', 'sport'],
            ],
        ];
    }

    /**
     * @return list<array{name: string, brand: string, category: string, price: float, description: string}>
     */
    private function getProductsForTheme(int $themeIndex, int $userIndex): array
    {
        $catalogues = [
            [
                ['name' => 'Roman Les jours tranquilles', 'brand' => 'Éditions du Rivage', 'category' => 'Livres', 'price' => 19.90, 'description' => 'Un roman contemporain à savourer au fil des soirées.'],
                ['name' => 'Carnet de lecture relié', 'brand' => 'Papier & Plume', 'category' => 'Papeterie', 'price' => 14.50, 'description' => 'Un carnet pour noter ses lectures, citations et impressions.'],
                ['name' => 'Guide des jardins de France', 'brand' => 'Terre Vivante', 'category' => 'Livres', 'price' => 24.00, 'description' => 'Un guide illustré pour découvrir des jardins remarquables.'],
                ['name' => 'Lampe de lecture rechargeable', 'brand' => 'Lumina', 'category' => 'Accessoires', 'price' => 29.90, 'description' => 'Une liseuse compacte à intensité réglable.'],
                ['name' => 'Album photo de voyage', 'brand' => 'Atelier Papier', 'category' => 'Papeterie', 'price' => 22.00, 'description' => 'Un album à compléter avec les souvenirs des prochaines escapades.'],
                ['name' => 'Puzzle paysage côtier 1000 pièces', 'brand' => 'La Fabrique à Jeux', 'category' => 'Loisirs', 'price' => 26.90, 'description' => 'Un puzzle illustré pour une activité à partager.'],
            ],
            [
                ['name' => 'Plaid en coton gaufré', 'brand' => 'Maison Sureau', 'category' => 'Maison', 'price' => 49.00, 'description' => 'Un plaid doux et léger pour le canapé ou la chambre.'],
                ['name' => 'Vase en céramique artisanale', 'brand' => 'Atelier Argile', 'category' => 'Décoration', 'price' => 38.00, 'description' => 'Un vase émaillé fabriqué en petite série.'],
                ['name' => 'Lampe de table en bois', 'brand' => 'Lueur', 'category' => 'Maison', 'price' => 72.00, 'description' => 'Une lampe d’appoint au design sobre pour une lumière douce.'],
                ['name' => 'Housse de coussin en lin', 'brand' => 'Maison Sureau', 'category' => 'Décoration', 'price' => 25.00, 'description' => 'Une housse en lin lavé, facile à associer à différents intérieurs.'],
                ['name' => 'Diffuseur en céramique', 'brand' => 'Néroli', 'category' => 'Bien-être', 'price' => 34.90, 'description' => 'Un diffuseur décoratif pour parfumer délicatement une pièce.'],
                ['name' => 'Boîte de rangement en chêne', 'brand' => 'Bois & Forme', 'category' => 'Rangement', 'price' => 31.50, 'description' => 'Une boîte en bois massif pour organiser les petits objets.'],
            ],
            [
                ['name' => 'Couteau de chef polyvalent', 'brand' => 'Cuisine des Alpes', 'category' => 'Cuisine', 'price' => 59.00, 'description' => 'Un couteau équilibré pour la préparation quotidienne des repas.'],
                ['name' => 'Planche à découper en hêtre', 'brand' => 'Bois & Forme', 'category' => 'Cuisine', 'price' => 32.00, 'description' => 'Une planche robuste en bois certifié, huilée pour le contact alimentaire.'],
                ['name' => 'Moulin à café manuel', 'brand' => 'Café Atelier', 'category' => 'Cuisine', 'price' => 46.90, 'description' => 'Un moulin compact avec réglage de la finesse de mouture.'],
                ['name' => 'Set de bols en grès', 'brand' => 'Atelier Argile', 'category' => 'Arts de la table', 'price' => 42.00, 'description' => 'Quatre bols en grès émaillé pour le petit-déjeuner ou l’apéritif.'],
                ['name' => 'Cocotte en fonte émaillée', 'brand' => 'Le Creuset', 'category' => 'Cuisine', 'price' => 189.00, 'description' => 'Une cocotte durable adaptée aux plats mijotés et à la cuisson au four.'],
                ['name' => 'Carafe filtrante en verre', 'brand' => 'Aqua Claire', 'category' => 'Arts de la table', 'price' => 39.90, 'description' => 'Une carafe en verre avec filtre remplaçable pour la table.'],
            ],
            [
                ['name' => 'Sac à dos cabine 30 L', 'brand' => 'Nomade', 'category' => 'Voyage', 'price' => 89.00, 'description' => 'Un sac à dos compact avec compartiment ordinateur et ouverture valise.'],
                ['name' => 'Gourde isotherme inox 750 ml', 'brand' => 'Monts & Sources', 'category' => 'Plein air', 'price' => 28.50, 'description' => 'Une gourde réutilisable à double paroi pour les sorties et les trajets.'],
                ['name' => 'Serviette de randonnée compacte', 'brand' => 'Sentier Libre', 'category' => 'Sport', 'price' => 18.00, 'description' => 'Une serviette légère qui sèche rapidement après une randonnée.'],
                ['name' => 'Jumelles compactes 8x25', 'brand' => 'Horizon', 'category' => 'Plein air', 'price' => 64.90, 'description' => 'Des jumelles légères pour observer la nature lors des sorties.'],
                ['name' => 'Trousse de voyage imperméable', 'brand' => 'Nomade', 'category' => 'Voyage', 'price' => 21.00, 'description' => 'Une trousse compartimentée facile à glisser dans un bagage cabine.'],
                ['name' => 'Lampe frontale rechargeable', 'brand' => 'Sentier Libre', 'category' => 'Sport', 'price' => 36.00, 'description' => 'Une lampe frontale réglable pour les sorties tôt le matin ou en soirée.'],
            ],
        ];

        $catalogue = $catalogues[$themeIndex];
        $start = ($userIndex * 2) % count($catalogue);

        return [
            $catalogue[$start],
            $catalogue[($start + 1) % count($catalogue)],
        ];
    }

    /**
     * @param list<User> $users
     * @param array<int, list<Wishlist>> $wishlistsByUser
     */
    private function createDemoFavorites(array $users, array $wishlistsByUser): int
    {
        $created = 0;
        $userCount = count($users);

        foreach ($users as $userIndex => $user) {
            foreach ([1, 7, 19] as $offset) {
                $ownerIndex = ($userIndex + $offset) % $userCount;
                $publicWishlists = array_values(array_filter(
                    $wishlistsByUser[$ownerIndex],
                    static fn (Wishlist $wishlist): bool => Wishlist::VISIBILITY_EVERYONE === $wishlist->getVisibility(),
                ));
                if ([] === $publicWishlists) {
                    continue;
                }

                $wishlistIndex = ($userIndex + $offset) % count($publicWishlists);
                $wishlist = $publicWishlists[$wishlistIndex];

                $created += (int) $this->createFavorite($user, $wishlist);
            }
        }

        return $created;
    }

    private function createFavorite(User $user, Wishlist $wishlist): bool
    {
        if (null !== $this->savedRepository->findOneBy([
            'user' => $user,
            'wishlist' => $wishlist,
        ])) {
            return false;
        }

        $this->entityManager->persist(
            (new Saved())
                ->setUser($user)
                ->setWishlist($wishlist),
        );

        return true;
    }

    /**
     * @param list<User> $users
     */
    private function createDemoFollows(array $users): int
    {
        $created = 0;
        $userCount = count($users);

        foreach ($users as $userIndex => $user) {
            $nextUser = $users[($userIndex + 1) % $userCount];
            $created += (int) $this->createFollow($user, $nextUser);
            $created += (int) $this->createFollow($nextUser, $user);

            foreach ([3, 11, 23] as $offset) {
                $followed = $users[($userIndex + $offset) % $userCount];
                if ($followed !== $user && $followed !== $nextUser) {
                    $created += (int) $this->createFollow($user, $followed);
                }
            }
        }

        return $created;
    }

    private function createFollow(User $follower, User $followed): bool
    {
        if (null !== $this->followedRepository->findOneBy([
            'follower' => $follower,
            'followed' => $followed,
        ])) {
            return false;
        }

        $this->entityManager->persist(
            (new Followed())
                ->setFollower($follower)
                ->setFollowed($followed),
        );

        return true;
    }
}
