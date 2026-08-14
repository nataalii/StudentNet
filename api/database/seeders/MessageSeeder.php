<?php

namespace Database\Seeders;

use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Seeder;

class MessageSeeder extends Seeder
{
    /**
     * Seed a few demo conversations for the demo account.
     */
    public function run(): void
    {
        $demo = User::where('email', 'demo@student.net')->first();
        $nino = User::where('email', 'student1@student.net')->first();
        $giorgi = User::where('email', 'student2@student.net')->first();

        if (! $demo || ! $nino || ! $giorgi) {
            return;
        }

        // Avoid duplicating messages if the seeder runs more than once.
        if (Message::where('sender_id', $demo->id)->orWhere('receiver_id', $demo->id)->exists()) {
            return;
        }

        // Conversation with Nino — last message from Nino is unread.
        $this->line($demo->id, $nino->id, 'Hey Nino! Are you joining the study group tonight?', 240);
        $this->line($nino->id, $demo->id, 'Hi! Yes, definitely. What time does it start?', 236);
        $this->line($demo->id, $nino->id, 'Around 7pm in the library. I will save you a seat.', 233);
        $this->line($nino->id, $demo->id, 'Perfect, thanks! See you there.', 12, unread: true);
        $this->line($nino->id, $demo->id, 'Also, did you finish the algorithms homework?', 8, unread: true);

        // Conversation with Giorgi — all read.
        $this->line($giorgi->id, $demo->id, 'Loved your latest post about the Laravel project!', 180);
        $this->line($demo->id, $giorgi->id, 'Thanks Giorgi! It was a lot of fun to build.', 176);
        $this->line($giorgi->id, $demo->id, 'Would you share the repo sometime?', 170);
        $this->line($demo->id, $giorgi->id, 'For sure, I will send it over this week.', 168);
    }

    private function line(int $from, int $to, string $body, int $minutesAgo, bool $unread = false): void
    {
        $when = now()->subMinutes($minutesAgo);

        Message::forceCreate([
            'sender_id' => $from,
            'receiver_id' => $to,
            'body' => $body,
            'read_at' => $unread ? null : $when,
            'created_at' => $when,
            'updated_at' => $when,
        ]);
    }
}
