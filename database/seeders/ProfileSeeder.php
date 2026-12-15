<?php

namespace Database\Seeders;

use App\Models\Profile;
use Illuminate\Database\Seeder;

class ProfileSeeder extends Seeder
{
    public function run(): void
    {
        // Sumber data: config/profile.php (silakan ubah di sana atau langsung di sini).
        $p = config('profile');

        Profile::updateOrCreate(
            ['email' => $p['email']],
            [
                'full_name' => $p['full_name'],
                'headline' => $p['role'],
                'bio' => $p['intro'],
                'photo_url' => $p['photo'],
                'cv_url' => null, // isi setelah file CV tersedia
                'phone' => null,
                'location' => $p['location'],
                'github_url' => $p['github'],
                'linkedin_url' => $p['linkedin'],
                'instagram_url' => $p['instagram'],
            ]
        );
    }
}
