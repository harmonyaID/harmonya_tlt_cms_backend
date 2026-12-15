<?php

namespace Database\Seeders\Configuration;

use App\Models\Configuration\WebsiteInformation;
use Illuminate\Database\Seeder;

class WebsiteInformationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        WebsiteInformation::truncate();

        WebsiteInformation::create([
            'title' => 'The Lembongan Traveller',
            'websiteUrl' => 'https://www.thelembongantraveller.com',
            'emails' => [
                ['title' => 'RESERVATION', 'email' => 'holiday@thelembongantraveller.com'],
                ['title' => 'Villa Management', 'email' => 'ceo@thelembongantraveller.com'],
            ],
            'phones' => [
                ['title' => 'Office', 'phone' => '(+62) 81 3921 83002'],
                ['title' => 'WhatsApp Sales', 'phone' => '+62811223344'],
            ],
            'fax' => null,
            'whatsapp' => 'Sample Whatsapp',
            'country' => 'ID',
            'postalCode' => '80361',
            'address' => 'Nusa Lembongan, Jl. Jungutbatu, Jungutbatu, Kec. Nusa Penida, Kabupaten Klungkung, Bali 80361',
            'mapEmbed' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3944.2800472135436!2d115.45292757685723!3d-8.66489468818693!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2dd26d1fd9a2805d%3A0x53dd9b00e8e16da3!2sThe%20Lembongan%20Traveller!5e0!3m2!1sen!2sid!4v1785496193096!5m2!1sen!2sid" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"',
            'socialMedia' => [
                [
                    'icon' => 'facebook',
                    'key' => 'facebook',
                    'link' => 'https://www.facebook.com/LembonganTraveller',
                    'name' => 'Facebook',
                ],
                [
                    'icon' => 'instagram',
                    'key' => 'instagram',
                    'link' => 'https://www.instagram.com/thelembongantraveller/',
                    'name' => 'Instagram',
                ],
                [
                    'icon' => 'youtube',
                    'key' => 'youtube',
                    'link' => 'https://www.youtube.com/user/lembongantraveller',
                    'name' => 'Youtube',
                ],
                [
                    'icon' => 'tiktok',
                    'key' => 'tiktok',
                    'link' => 'https://www.tiktok.com/@thelembongantraveller',
                    'name' => 'Tiktok',
                ],
            ],
        ]);
    }

}
