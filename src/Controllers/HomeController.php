<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\ProductRepositoryInterface;
use App\Contracts\UserRepositoryInterface;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\PdoLookupRepository;

final class HomeController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var ProductRepositoryInterface $products */
        $products = $this->container->get(ProductRepositoryInterface::class);
        /** @var PdoLookupRepository $lookup */
        $lookup = $this->container->get(PdoLookupRepository::class);

        $slides = [
            [
                'image' => 'uploads/default_honey.jpg',
                'alt' => 'Borcane cu miere bio de salcâm de la Ferma Bio Hărman',
                'title' => 'Miere bio, direct de la stupină',
                'text' => 'Produse certificate RO-ECO cu 5% reducere ecologică aplicată automat.',
                'link' => '/produse?categorie=miere-apicultura',
                'cta' => 'Descoperă mierea bio',
            ],
            [
                'image' => 'uploads/default_tomatoes.jpg',
                'alt' => 'Roșii inimă de bou proaspăt culese din grădină',
                'title' => 'Legume culese în dimineața livrării',
                'text' => 'Cumperi direct de la fermierii din județul tău, fără intermediari.',
                'link' => '/produse?categorie=legume',
                'cta' => 'Vezi legumele de sezon',
            ],
            [
                'image' => 'assets/img/carousel/ferma.svg',
                'alt' => 'Ilustrație cu o fermă tradițională românească la răsărit',
                'title' => 'Ești fermier? Vinde online în 5 minute',
                'text' => 'Îți creezi contul, adaugi produsele și îți găsești clienții.',
                'link' => '/inregistrare',
                'cta' => 'Creează cont de fermier',
            ],
        ];

        return $this->render('home/index', [
            'title' => 'AgroLocal – Produse bio și tradiționale direct de la fermierii români',
            'description' => 'Cumpără miere, legume, fructe, lactate și ouă direct de la fermierii români. Produse bio certificate RO-ECO cu 5% reducere.',
            'slides' => $slides,
            'featured' => $products->search(null, null, 6),
            'categories' => $lookup->categories(),
            'jsonLd' => [
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'Organization',
                    'name' => 'AgroLocal',
                    'url' => $this->absoluteUrl(''),
                    'logo' => $this->absoluteUrl('assets/img/favicon.svg'),
                    'description' => 'Piață online care conectează fermierii români cu clienții.',
                ],
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'WebSite',
                    'name' => 'AgroLocal',
                    'url' => $this->absoluteUrl(''),
                    'inLanguage' => 'ro-RO',
                    'potentialAction' => [
                        '@type' => 'SearchAction',
                        'target' => $this->absoluteUrl('produse') . '?q={search_term_string}',
                        'query-input' => 'required name=search_term_string',
                    ],
                ],
            ],
            'stats' => [
                'products' => $products->count(),
                'users' => $this->container->get(UserRepositoryInterface::class)->count(),
            ],
        ]);
    }

    public function about(Request $request): Response
    {
        return $this->render('home/about', [
            'title' => 'Despre AgroLocal – Cum funcționează piața fermierilor',
            'description' => 'Află cum funcționează AgroLocal: calendarul recoltelor, tipurile de produse, și reducerea ecologică de 5%.',
            'seasons' => [
                ['product' => 'Miere de salcâm', 'season' => 'Mai – Iunie', 'region' => 'Brașov, Vrancea', 'type' => 'Bio certificat'],
                ['product' => 'Roșii inimă de bou', 'season' => 'Iulie – Septembrie', 'region' => 'Brașov, Argeș', 'type' => 'Bio certificat'],
                ['product' => 'Mere Ionatan', 'season' => 'Septembrie – Noiembrie', 'region' => 'Dâmbovița (Voinești)', 'type' => 'Bio certificat'],
                ['product' => 'Brânză de burduf', 'season' => 'Tot anul', 'region' => 'Brașov (Moieciu)', 'type' => 'Tradițional'],
                ['product' => 'Ouă de țară', 'season' => 'Tot anul', 'region' => 'Dâmbovița', 'type' => 'Tradițional'],
            ],
        ]);
    }
}
