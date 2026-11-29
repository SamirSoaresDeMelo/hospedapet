<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Reputation;
use Illuminate\View\View;

class PublicProfileController extends Controller
{
    /**
     * RF-03: only name, city, neighborhood, photo and reputation are public (RNF-03).
     * The view receives just those values, never the model with contact data.
     */
    public function __invoke(User $user): View
    {
        abort_if($user->anonymized_at !== null, 404);

        return view('users.show', [
            'name' => $user->name,
            'city' => $user->city,
            'neighborhood' => $user->neighborhood,
            'photoUrl' => $user->photoUrl(),
            'reputation' => Reputation::ofHost($user->id),
        ]);
    }
}
