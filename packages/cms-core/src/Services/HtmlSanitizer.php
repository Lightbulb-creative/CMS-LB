<?php

declare(strict_types=1);

namespace Cms\Core\Services;

use HTMLPurifier;
use HTMLPurifier_Config;

class HtmlSanitizer
{
    private ?HTMLPurifier $purifier = null;

    public function clean(?string $html): string
    {
        if (blank($html)) {
            return '';
        }

        return $this->purifier()->purify($html);
    }

    /**
     * Rekurencyjnie oczyszcza pola HTML wewnątrz bloków Buildera.
     *
     * @param  array<int, array<string, mixed>>|null  $blocks
     * @return array<int, array<string, mixed>>
     */
    public function cleanBlocks(?array $blocks): array
    {
        if (empty($blocks)) {
            return [];
        }

        $htmlFields = ['body', 'content', 'answer', 'text', 'description'];

        return array_map(function (array $block) use ($htmlFields): array {
            if (! isset($block['data']) || ! is_array($block['data'])) {
                return $block;
            }

            foreach ($htmlFields as $field) {
                if (isset($block['data'][$field]) && is_string($block['data'][$field])) {
                    $block['data'][$field] = $this->clean($block['data'][$field]);
                }
            }

            if (isset($block['data']['items']) && is_array($block['data']['items'])) {
                $block['data']['items'] = array_map(function (mixed $item) use ($htmlFields): mixed {
                    if (! is_array($item)) {
                        return $item;
                    }
                    foreach ($htmlFields as $field) {
                        if (isset($item[$field]) && is_string($item[$field])) {
                            $item[$field] = $this->clean($item[$field]);
                        }
                    }

                    return $item;
                }, $block['data']['items']);
            }

            return $block;
        }, $blocks);
    }

    private function purifier(): HTMLPurifier
    {
        if ($this->purifier !== null) {
            return $this->purifier;
        }

        $cacheDir = storage_path('framework/cache/htmlpurifier');
        if (! is_dir($cacheDir)) {
            @mkdir($cacheDir, 0755, true);
        }

        $config = HTMLPurifier_Config::createDefault();
        $config->set('Cache.SerializerPath', $cacheDir);
        $config->set('Core.Encoding', 'UTF-8');
        $config->set('HTML.Doctype', 'HTML 4.01 Transitional');
        // Celowo wykluczamy <h1>, <script>, <iframe>, <style>, <object>, atrybuty style i on*
        $config->set(
            'HTML.Allowed',
            'p,br,strong,b,em,i,u,s,sub,sup,h2,h3,h4,h5,h6,ul,ol,li,blockquote,hr,a[href|title|target|rel],table,thead,tbody,tfoot,tr,th[scope|colspan|rowspan],td[colspan|rowspan],caption,img[src|alt|width|height]'
        );
        $config->set('URI.AllowedSchemes', [
            'http' => true,
            'https' => true,
            'mailto' => true,
            'tel' => true,
        ]);
        $config->set('Attr.AllowedFrameTargets', ['_blank']);
        $config->set('HTML.Nofollow', false);
        $config->set('HTML.TargetBlank', false);
        $config->set('Attr.EnableID', false);

        $this->purifier = new HTMLPurifier($config);

        return $this->purifier;
    }
}
