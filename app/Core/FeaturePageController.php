<?php
declare(strict_types=1);

namespace App\Core;

abstract class FeaturePageController extends Controller
{
    abstract protected function feature(): array;

    public function index(): void
    {
        $feature = $this->feature();
        $this->renderView($feature['view'] . '/index', [
            'title' => 'F' . $feature['id'] . ' - ' . $feature['title'],
            'feature' => $feature,
        ]);
    }
}
