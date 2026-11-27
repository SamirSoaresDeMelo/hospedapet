<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AccountService
{
    /**
     * RF-05: closes an account by removing the personal data. The row and the consents stay,
     * so that records pointing to the account keep their history.
     */
    public function anonymize(User $user): void
    {
        $photo = $user->photo_path;

        DB::transaction(function () use ($user): void {
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();

            $user->forceFill([
                'name' => __('account.anonymized_name'),
                // Frees the real address for a new sign up; ".invalid" never receives e-mail.
                'email' => "anonymized-{$user->id}@example.invalid",
                'phone' => null,
                'city' => null,
                'neighborhood' => null,
                'photo_path' => null,
                'email_verified_at' => null,
                'password' => Str::random(40),
                'remember_token' => null,
                'anonymized_at' => now(),
            ])->save();
        });

        if ($photo !== null) {
            Storage::disk('public')->delete($photo);
        }
    }
}
