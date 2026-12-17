<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\ProductRepositoryInterface;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\PdoLookupRepository;

/**
 * robots.txt și sitemap.xml, generate din baza de date (paginile publice și toate produsele active).
 */
final class SeoController extends Controller
{
    /** Pagini private: nu au ce căuta în rezultatele motoarelor de căutare. */
    private const PRIVATE_PATHS = ['/admin', '/fermier/', '/comenzi', '/checkout', '/autentificare', '/inregistrare', '/produse/adauga', '/captcha.png'];

    public function robots(Request $request): Response
    {
        $lines = ['User-agent: *', 'Allow: /'];
        foreach (self::PRIVATE_PATHS as $path) {
            $lines[] = 'Disallow: ' . $path;
        }
        $lines[] = '';
        $lines[] = 'Sitemap: ' . $this->absoluteUrl('sitemap.xml');

        return new Response(implode("\n", $lines) . "\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(Request $request): Response
    {
        $urls = [
            ['loc' => $this->absoluteUrl(''), 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => $this->absoluteUrl('produse'), 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => $this->absoluteUrl('despre'), 'priority' => '0.5', 'changefreq' => 'monthly'],
        ];
        foreach ($this->container->get(PdoLookupRepository::class)->categories() as $category) {
            $urls[] = ['loc' => $this->absoluteUrl('produse?categorie=' . rawurlencode($category['slug'])), 'priority' => '0.7', 'changefreq' => 'weekly'];
        }
        $products = $this->container->get(ProductRepositoryInterface::class);
        foreach ($products->search(null, null, 5000) as $product) {
            $urls[] = ['loc' => $this->absoluteUrl('produs/' . $product->getSlug()), 'priority' => '0.8', 'changefreq' => 'weekly'];
        }

        $xml = new \XMLWriter();
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('urlset');
        $xml->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        foreach ($urls as $url) {
            $xml->startElement('url');
            foreach ($url as $name => $value) {
                $xml->writeElement($name, $value);
            }
            $xml->endElement();
        }
        $xml->endElement();
        $xml->endDocument();

        return new Response($xml->outputMemory(), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
