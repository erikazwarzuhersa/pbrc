<?php

namespace App\Console\Commands;

use App\Models\Participant;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('pbrc:anonymize-participants')]
#[Description('Anonymize identity and emergency contact fields 90 days after an event.')]
class AnonymizeParticipants extends Command
{
    public function handle(): int
    {
        $count = 0;
        $cutoff = now()->subDays(90);

        Participant::query()
            ->whereHas('order.event', fn ($query) => $query->where('event_at', '<=', $cutoff))
            ->whereNull('anonymized_at')
            ->chunkById(100, function ($participants) use (&$count): void {
                foreach ($participants as $participant) {
                    $participant->forceFill([
                        'identity_number' => 'ANONIMIZED-'.$participant->id,
                        'identity_hash' => hash('sha256', 'ANONIMIZED-'.$participant->id),
                        'active_key' => null,
                        'emergency_name' => 'Dihapus sesuai masa retensi',
                        'emergency_phone' => 'Dihapus',
                        'anonymized_at' => now(),
                    ])->save();
                    $count++;
                }
            });

        if ($count > 0) {
            DB::table('audit_logs')->insert([
                'action' => 'participants.anonymized',
                'metadata' => json_encode(['participant_count' => $count, 'retention_days' => 90]),
                'created_at' => now(),
            ]);
        }

        $this->info("Anonymized {$count} participant record(s).");

        return self::SUCCESS;
    }
}
