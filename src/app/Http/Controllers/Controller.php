<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    // $this->authorize()（Policy の呼び出し）を使えるようにする
    use AuthorizesRequests;
}
