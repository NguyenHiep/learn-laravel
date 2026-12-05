<?php

namespace App\Http\Controllers;

use App\Model\Medias;

class BackendController extends Controller
{
    protected $medias;

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $this->setMedias();
            return $next($request);
        });
    }

    private function setMedias()
    {
        $this->medias = Medias::getListMedias();
    }
}
