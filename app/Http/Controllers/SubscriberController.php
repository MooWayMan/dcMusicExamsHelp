<?php

namespace App\Http\Controllers;

use App\Jobs\SyncSubscriberToHubSpot;
use App\Mail\LeadMagnetDelivery;
use App\Models\Subscriber;
use App\Support\NewsAnswer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SubscriberController extends Controller
{
    /**
     * The free Trinity Exam Checklist form: name, email and a yes or no to
     * news. The checklist is emailed either way.
     *
     * Source is hard-coded to `trinity_checklist` so admin reports can
     * always see where the subscriber came from.
     */
    public function leadMagnet(Request $request): JsonResponse
    {
        // Honeypot — silently swallow bot submissions. Particularly important
        // here because a successful POST triggers a real email send (the
        // PDF attachment) — an unprotected endpoint is a free email-bombing
        // tool. See dev-rules.md "Public forms" rule.
        if (filled($request->input('website_url'))) {
            return response()->json([
                'success' => true,
                'message' => 'Thanks — your Trinity Exam Checklist is on its way.',
            ]);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            ...NewsAnswer::RULES,
            'website_url' => 'nullable|string|max:255',
        ], NewsAnswer::MESSAGES);

        $wantsNews = (bool) $validated['marketing_consent'];

        $subscriber = Subscriber::firstOrNew(['email' => $validated['email']]);
        $subscriber->fill([
            'name' => $validated['name'],
            'source' => 'trinity_checklist',
        ]);

        // Only a yes brings back someone who had unsubscribed.
        if (! $subscriber->exists || ($wantsNews && $subscriber->unsubscribed_at)) {
            $subscriber->subscribed_at = now();
            $subscriber->unsubscribed_at = null;
        }

        $subscriber->answerAboutNews($wantsNews);
        $subscriber->save();

        // A no has to reach HubSpot as well. The job skips anyone HubSpot has never had.
        SyncSubscriberToHubSpot::dispatchAfterResponse($subscriber);

        // Deliver the PDF. Failure is logged but doesn't block the
        // success response — Paul can re-trigger from the admin panel
        // if the bounce rate ever spikes.
        try {
            Mail::to($subscriber->email)->send(
                new LeadMagnetDelivery(subscriberName: $subscriber->name)
            );
        } catch (\Exception $e) {
            Log::error('LeadMagnetDelivery email failed: '.$e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => "Thanks {$subscriber->name} — your Trinity Exam Checklist is on its way.",
        ]);
    }
}
