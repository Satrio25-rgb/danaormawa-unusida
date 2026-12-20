<?php

namespace Tests;

use Illuminate\Contracts\Auth\Authenticatable as UserContract;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Setiap pengguna yang "login" di tes memakai sesi baru, seperti browser yang terpisah.
     *
     * Sejak AuthenticateSession aktif, sesi menyimpan hash password pemiliknya. Tanpa
     * flush, hash milik pengguna sebelumnya terbawa saat tes berganti pengguna dan
     * dianggap sebagai sesi basi (padahal di dunia nyata tiap pengguna punya sesi sendiri).
     *
     * Catatan: panggil withSession([...]) SETELAH actingAs(), bukan sebelumnya.
     *
     * @param  string|null  $guard
     * @return $this
     */
    public function actingAs(UserContract $user, $guard = null)
    {
        $this->flushSession();

        return parent::actingAs($user, $guard);
    }
}
