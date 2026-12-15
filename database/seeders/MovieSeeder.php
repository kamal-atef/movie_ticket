<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MovieSeeder extends Seeder
{
    public function run(): void
    {
        $movies = [
            ['title' => 'Parasite', 'title_ar' => 'طفيلي', 'synopsis' => 'A family finds its way into the lives of a wealthy household.', 'synopsis_ar' => 'تتسلل عائلة إلى حياة أسرة ثرية، فتتشابك المصائر في أحداث غير متوقعة.', 'genre' => 'Drama', 'language' => 'Korean', 'rating' => 'R', 'duration_minutes' => 132, 'poster_path' => 'imgae/moives/PARASTIE .jpg'],
            ['title' => 'Carry-On', 'title_ar' => 'حقيبة سفر', 'synopsis' => 'A security agent races to stop a threat during a holiday rush.', 'synopsis_ar' => 'يسابق موظف أمن الزمن لإيقاف تهديد خلال موسم السفر المزدحم.', 'genre' => 'Thriller', 'language' => 'English', 'rating' => 'PG-13', 'duration_minutes' => 119, 'poster_path' => 'imgae/moives/Carry-on.jpg'],
            ['title' => 'Challengers', 'title_ar' => 'المتحدون', 'synopsis' => 'A tennis champion and two former friends meet again on court.', 'synopsis_ar' => 'تتشابك المنافسة والعلاقات القديمة في بطولة تنس مشحونة.', 'genre' => 'Romance', 'language' => 'English', 'rating' => 'R', 'duration_minutes' => 131, 'poster_path' => 'imgae/moives/Challengers.jpg'],
            ['title' => 'Your Fault', 'title_ar' => 'خطؤك', 'synopsis' => 'A young couple faces new challenges in their relationship.', 'synopsis_ar' => 'يواجه شابان تحديات جديدة تختبر علاقتهما.', 'genre' => 'Romance', 'language' => 'Spanish', 'rating' => 'R', 'duration_minutes' => 120, 'poster_path' => 'imgae/moives/Your Faulc.jpg'],
            ['title' => 'Get Smart', 'title_ar' => 'كن ذكيًا', 'synopsis' => 'A newly promoted intelligence agent takes on a dangerous mission.', 'synopsis_ar' => 'يخوض عميل استخبارات جديد مهمة خطيرة مليئة بالمواقف الكوميدية.', 'genre' => 'Comedy', 'language' => 'English', 'rating' => 'PG-13', 'duration_minutes' => 110, 'poster_path' => 'imgae/moives/Get Smart.jpg'],
            ['title' => 'Long Shot', 'title_ar' => 'فرصة أخيرة', 'synopsis' => 'An unexpected romance develops between a journalist and a diplomat.', 'synopsis_ar' => 'تنشأ قصة حب غير متوقعة بين صحفي ودبلوماسية.', 'genre' => 'Comedy', 'language' => 'English', 'rating' => 'R', 'duration_minutes' => 125, 'poster_path' => 'imgae/moives/LONGE SHOT.jpg'],
            ['title' => 'Sisu', 'title_ar' => 'سيسو', 'synopsis' => 'A prospector fights to protect his gold during wartime.', 'synopsis_ar' => 'يقاتل منقّب عن الذهب لحماية ما عثر عليه وسط أهوال الحرب.', 'genre' => 'Action', 'language' => 'Finnish', 'rating' => 'R', 'duration_minutes' => 91, 'poster_path' => 'imgae/moives/SISU.jpg'],
            ['title' => 'Inception', 'title_ar' => 'استهلال', 'synopsis' => 'A specialist enters dreams to plant an idea in a target’s mind.', 'synopsis_ar' => 'يدخل متخصص عالم الأحلام لزرع فكرة في عقل شخص مستهدف.', 'genre' => 'Sci-Fi', 'language' => 'English', 'rating' => 'PG-13', 'duration_minutes' => 148, 'poster_path' => 'imgae/moives/Inception.jpg'],
            ['title' => 'Spider-Man', 'title_ar' => 'الرجل العنكبوت', 'synopsis' => 'A young hero balances everyday life with protecting his city.', 'synopsis_ar' => 'يوازن بطل شاب بين حياته اليومية ومهمته في حماية مدينته.', 'genre' => 'Action', 'language' => 'English', 'rating' => 'PG-13', 'duration_minutes' => 121, 'poster_path' => 'imgae/moives/spider-man.jpg'],
            ['title' => 'Spider-Man 2', 'title_ar' => 'الرجل العنكبوت ٢', 'synopsis' => 'A hero faces a new threat while struggling with his own choices.', 'synopsis_ar' => 'يواجه البطل خطرًا جديدًا ويصارع قراراته ومسؤولياته.', 'genre' => 'Action', 'language' => 'English', 'rating' => 'PG-13', 'duration_minutes' => 127, 'poster_path' => 'imgae/moives/SPIDER-MAN2.jpg'],
        ];

        foreach ($movies as $movie) {
            if (DB::table('movies')->where('title', $movie['title'])->exists()) {
                continue;
            }

            DB::table('movies')->insert($movie + ['active' => true, 'created_at' => now()]);
        }
    }
}
