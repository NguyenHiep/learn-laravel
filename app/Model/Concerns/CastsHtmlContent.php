<?php

namespace App\Model\Concerns;

use App\Casts\HtmlContentCast;
use App\Support\HtmlContent;

trait CastsHtmlContent
{
    public function getCasts()
    {
        return array_replace(
            parent::getCasts(),
            array_fill_keys(HtmlContent::FIELDS_V1[$this->getTable()] ?? [], HtmlContentCast::class)
        );
    }
}
