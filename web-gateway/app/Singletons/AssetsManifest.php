<?php

declare(strict_types=1);

namespace App\Singletons;

use Exception;
use Illuminate\Support\HtmlString;

class AssetsManifest
{
    private $manifest;

    public function __construct()
    {
        $manifestPath = public_path('assets/manifest.json');

        if (!file_exists($manifestPath)) {
            throw new Exception('The manifest does not exist.');
        }

        $this->manifest = json_decode(file_get_contents($manifestPath), true);
    }

    public function src(string $resource): HtmlString
    {
        if (!isset($this->manifest[$resource])) {
            throw new Exception("resource not defined: {$resource}.");
        }

        return new HtmlString($this->manifest[$resource]);
    }
}