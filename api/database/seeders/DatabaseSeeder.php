<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Like;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with demo students and posts.
     */
    public function run(): void
    {
        // A known demo account you can log in with.
        $demo = User::create([
            'name' => 'Demo Student',
            'email' => 'demo@student.net',
            'password' => Hash::make('password'),
            'university' => 'Business and Technology University',
            'bio' => 'Exploring the student network and sharing ideas.',
        ]);

        $students = [
            ['name' => 'Nino Beridze', 'university' => 'BTU', 'bio' => 'CS student, loves algorithms.'],
            ['name' => 'Giorgi Kapanadze', 'university' => 'TSU', 'bio' => 'Studying data science.'],
            ['name' => 'Mariam Lomidze', 'university' => 'BTU', 'bio' => 'Frontend enthusiast.'],
            ['name' => 'Luka Tsereteli', 'university' => 'Ilia State', 'bio' => 'Building side projects.'],
        ];

        $users = collect([$demo]);

        foreach ($students as $i => $s) {
            $users->push(User::create([
                'name' => $s['name'],
                'email' => 'student'.($i + 1).'@student.net',
                'password' => Hash::make('password'),
                'university' => $s['university'],
                'bio' => $s['bio'],
            ]));
        }

        $samplePosts = [
            'Just finished my first Laravel + Vue project.',
            'Anyone else struggling with recursion this week?',
            'Study group for the databases exam — who is in?',
            'Deployed my portfolio today. Feedback welcome!',
            'Coffee and code make for a perfect Saturday.',
            'Found a great free course on APIs, DM me for the link.',
            'Reminder: the project deadline is next Friday.',
            'Hot take: dark mode should be the default everywhere.',
        ];

        foreach ($samplePosts as $i => $body) {
            $author = $users->get($i % $users->count());

            $post = Post::create([
                'user_id' => $author->id,
                'body' => $body,
            ]);

            // A couple of comments per post from other students.
            $commenters = $users->where('id', '!=', $author->id)->random(min(2, $users->count() - 1));
            foreach ($commenters as $c) {
                Comment::create([
                    'user_id' => $c->id,
                    'post_id' => $post->id,
                    'body' => collect(['Nice one!', 'Totally agree.', 'Count me in!', 'Thanks for sharing.'])->random(),
                ]);
            }

            // Random likes from a subset of students.
            foreach ($users->random(rand(1, $users->count())) as $liker) {
                Like::firstOrCreate(['user_id' => $liker->id, 'post_id' => $post->id]);
            }
        }

        $this->call(MessageSeeder::class);
    }
}
