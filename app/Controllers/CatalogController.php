<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\FeaturePageController;

final class CatalogController extends FeaturePageController
{
    protected function feature(): array { return ['id' => 2, 'title' => 'Course-Based Book Catalogue', 'owner' => 'Faisal', 'model' => 'CourseBookModel', 'view' => 'catalog']; }
}
