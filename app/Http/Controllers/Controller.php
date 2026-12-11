<?php

namespace App\Http\Controllers;

abstract class Controller
{
    // True when the given owner id belongs to the logged-in user.
    protected function mine(mixed $ownerId): bool
    {
        return (int) $ownerId === (int) auth()->id();
    }
}
