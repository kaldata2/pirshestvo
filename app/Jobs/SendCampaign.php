<?php

namespace App\Jobs;

use App\Mail\CampaignMail;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterSubscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

/** Праща бюлетин на порции: всяка задача - до 40 абоната, после пуска следващата. */
class SendCampaign implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 240;

    public function __construct(public int $campaignId, public int $afterId = 0)
    {
    }

    public function handle(): void
    {
        $campaign = NewsletterCampaign::find($this->campaignId);
        if (! $campaign || $campaign->status !== 'sending') {
            return;
        }
        $batch = NewsletterSubscriber::whereNotNull('confirmed_at')->whereNull('unsubscribed_at')
            ->where('id', '>', $this->afterId)->orderBy('id')->limit(40)->get();
        foreach ($batch as $sub) {
            try {
                Mail::to($sub->email)->locale($sub->locale ?: 'bg')->send(new CampaignMail($campaign, $sub));
                $campaign->increment('sent_count');
            } catch (\Throwable $e) {
                report($e);
            }
        }
        if ($batch->count() === 40) {
            self::dispatch($campaign->id, $batch->last()->id);
        } else {
            $campaign->update(['status' => 'sent', 'sent_at' => now()]);
        }
    }
}
