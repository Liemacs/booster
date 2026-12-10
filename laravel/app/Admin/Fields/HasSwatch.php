<?php

declare(strict_types=1);

namespace App\Admin\Fields;

/** O valoare care se poate arăta ca imagine în admin (culoare, pictogramă, memoji), nu doar ca text. */
interface HasSwatch
{
    public function swatch(): Swatch;
}
