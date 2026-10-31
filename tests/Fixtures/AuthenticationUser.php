<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Notifications\Notifiable;

class AuthenticationUser extends User
{
    use Notifiable;

    protected $table = 'users';

    public static bool $rejectSave = false;

    public function sendPasswordResetNotification($token)
    {
        throw new \LogicException('Host notification override must not be used by Panel recovery.');
    }

    public function save(array $options = [])
    {
        return self::$rejectSave ? false : parent::save($options);
    }
}
