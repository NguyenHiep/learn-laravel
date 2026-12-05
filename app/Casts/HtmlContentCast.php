<?php

namespace App\Casts;

use App\Support\HtmlContent;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

class HtmlContentCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return config('html_content.encoded') ? HtmlContent::decode($value) : $value;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return config('html_content.encoded') ? HtmlContent::encode($value) : $value;
    }
}
