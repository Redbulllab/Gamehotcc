<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /** ?redirect=<url cùng website> => quay lại đúng trang (ví dụ game đang chơi) sau khi đăng nhập */
    protected function rememberRedirect(Request $request): void
    {
        $redirect = (string) $request->input('redirect', '');
        if ($redirect !== '' && parse_url($redirect, PHP_URL_HOST) === parse_url(config('app.url'), PHP_URL_HOST)) {
            $request->session()->put('url.intended', $redirect);
        }
    }
}
