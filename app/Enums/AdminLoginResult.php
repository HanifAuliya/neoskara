<?php

declare(strict_types=1);

namespace App\Enums;

enum AdminLoginResult
{
    /** Password benar dan admin belum memasang 2FA: login, lalu wajib memasang authenticator dulu. */
    case LoggedIn;

    /** Password benar, admin belum login sampai kode authenticator dimasukkan. */
    case TwoFactorRequired;
}
