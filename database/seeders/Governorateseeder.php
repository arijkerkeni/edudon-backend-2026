<?php
 
namespace Database\Seeders;
 
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
 
class GovernorateSeeder extends Seeder
{
    public function run()
    {
        $governorates = [
            ['name' => 'Ariana',     'name_ar' => 'أريانة',       'code' => 'AR'],
            ['name' => 'Béja',       'name_ar' => 'باجة',          'code' => 'BJ'],
            ['name' => 'Ben Arous',  'name_ar' => 'بن عروس',      'code' => 'BA'],
            ['name' => 'Bizerte',    'name_ar' => 'بنزرت',         'code' => 'BZ'],
            ['name' => 'Gabès',      'name_ar' => 'قابس',          'code' => 'GB'],
            ['name' => 'Gafsa',      'name_ar' => 'قفصة',          'code' => 'GF'],
            ['name' => 'Jendouba',   'name_ar' => 'جندوبة',        'code' => 'JD'],
            ['name' => 'Kairouan',   'name_ar' => 'القيروان',      'code' => 'KR'],
            ['name' => 'Kasserine',  'name_ar' => 'القصرين',       'code' => 'KS'],
            ['name' => 'Kébili',     'name_ar' => 'قبلي',          'code' => 'KB'],
            ['name' => 'Kef',        'name_ar' => 'الكاف',         'code' => 'KF'],
            ['name' => 'Mahdia',     'name_ar' => 'المهدية',       'code' => 'MH'],
            ['name' => 'Manouba',    'name_ar' => 'منوبة',         'code' => 'MN'],
            ['name' => 'Médenine',   'name_ar' => 'مدنين',         'code' => 'MD'],
            ['name' => 'Monastir',   'name_ar' => 'المنستير',      'code' => 'MS'],
            ['name' => 'Nabeul',     'name_ar' => 'نابل',          'code' => 'NB'],
            ['name' => 'Sfax',       'name_ar' => 'صفاقس',         'code' => 'SF'],
            ['name' => 'Sidi Bouzid','name_ar' => 'سيدي بوزيد',   'code' => 'SB'],
            ['name' => 'Siliana',    'name_ar' => 'سليانة',        'code' => 'SL'],
            ['name' => 'Sousse',     'name_ar' => 'سوسة',          'code' => 'SS'],
            ['name' => 'Tataouine',  'name_ar' => 'تطاوين',        'code' => 'TT'],
            ['name' => 'Tozeur',     'name_ar' => 'توزر',          'code' => 'TZ'],
            ['name' => 'Tunis',      'name_ar' => 'تونس',          'code' => 'TN'],
            ['name' => 'Zaghouan',   'name_ar' => 'زغوان',         'code' => 'ZG'],
        ];
 
        foreach ($governorates as $gov) {
            DB::table('governorates')->insertOrIgnore(array_merge($gov, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }
    }
}