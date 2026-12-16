<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $xml = Cache::remember('sitemap.xml', 3600, function (): string {
            $staticUrls = [
                ['loc' => route('home'), 'changefreq' => 'weekly', 'priority' => '1.0'],
                ['loc' => route('templates.index'), 'changefreq' => 'weekly', 'priority' => '0.9'],
                ['loc' => route('pricing'), 'changefreq' => 'weekly', 'priority' => '0.9'],
                ['loc' => route('cover-letters.guest'), 'changefreq' => 'weekly', 'priority' => '0.8'],
                ['loc' => route('blog.index'), 'changefreq' => 'daily', 'priority' => '0.8'],
                ['loc' => route('about'), 'changefreq' => 'monthly', 'priority' => '0.6'],
                ['loc' => route('contact.show'), 'changefreq' => 'monthly', 'priority' => '0.5'],
                ['loc' => route('privacy'), 'changefreq' => 'yearly', 'priority' => '0.3'],
                ['loc' => route('terms'), 'changefreq' => 'yearly', 'priority' => '0.3'],
            ];

            $posts = BlogPost::published()
                ->latest('published_at')
                ->get(['slug', 'updated_at', 'published_at']);

            $lines = [
                '<?xml version="1.0" encoding="UTF-8"?>',
                '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
            ];

            foreach ($staticUrls as $item) {
                $loc = htmlspecialchars($item['loc'], ENT_XML1, 'UTF-8');
                $lines[] = '  <url>';
                $lines[] = "    <loc>{$loc}</loc>";
                $lines[] = "    <changefreq>{$item['changefreq']}</changefreq>";
                $lines[] = "    <priority>{$item['priority']}</priority>";
                $lines[] = '  </url>';
            }

            foreach ($posts as $post) {
                $loc = htmlspecialchars(route('blog.show', $post->slug), ENT_XML1, 'UTF-8');
                $lastmod = ($post->updated_at ?? $post->published_at ?? now())->toAtomString();
                $lines[] = '  <url>';
                $lines[] = "    <loc>{$loc}</loc>";
                $lines[] = "    <lastmod>{$lastmod}</lastmod>";
                $lines[] = '    <changefreq>monthly</changefreq>';
                $lines[] = '    <priority>0.7</priority>';
                $lines[] = '  </url>';
            }

            $lines[] = '</urlset>';

            return implode("\n", $lines);
        });

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
