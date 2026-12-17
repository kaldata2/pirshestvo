<?php

namespace App\Http\Controllers;

use App\Mail\InquiryReceived;
use App\Models\EventInquiry;
use App\Support\Labels;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class EventController extends Controller
{
    /** Ориентировъчна цена в центове. */
    public static function estimate(string $style, int $guests, array $extras): int
    {
        $c = config('site.calculator');
        $sum = ($c['styles'][$style] ?? 0) * $guests;
        if (in_array('drinks', $extras, true)) {
            $sum += $c['extras']['drinks']['per_guest'] * $guests;
        }
        if (in_array('staff', $extras, true)) {
            $sum += (int) ceil($guests / $c['extras']['staff']['per_guests']) * $c['extras']['staff']['price'];
        }
        if (in_array('equipment', $extras, true)) {
            $sum += $c['extras']['equipment']['per_guest'] * $guests;
        }
        if (in_array('decor', $extras, true)) {
            $sum += $c['extras']['decor']['fixed'];
        }

        return $sum;
    }

    public function show()
    {
        return view('theme::events', ['calc' => config('site.calculator')]);
    }

    public function store(Request $request)
    {
        \App\Support\Bots::check($request);
        $c = config('site.calculator');
        $data = $request->validate([
            'event_type' => 'required|in:'.implode(',', array_keys(Labels::EVENT_TYPES)),
            'service_style' => 'required|in:'.implode(',', array_keys($c['styles'])),
            'guests' => 'required|integer|min:'.$c['min_guests'].'|max:5000',
            'extras' => 'nullable|array',
            'extras.*' => 'in:drinks,staff,equipment,decor',
            'event_date' => 'nullable|date_format:Y-m-d|after:today',
            'event_time' => 'nullable|date_format:H:i',
            'venue' => 'nullable|string|max:255',
            'name' => 'required|string|max:120',
            'company' => 'nullable|string|max:160',
            'phone' => 'required|string|max:40',
            'email' => 'required|email|max:160',
            'message' => 'nullable|string|max:3000',
            'website' => 'nullable|max:0',
        ]);
        unset($data['website']);
        $data['extras'] = array_values($data['extras'] ?? []);
        $data['estimate_cents'] = self::estimate($data['service_style'], (int) $data['guests'], $data['extras']);
        $data['locale'] = app()->getLocale();
        $inquiry = EventInquiry::create($data);

        try {
            if ($admin = setting('contact.email')) {
                Mail::to($admin)->locale('bg')->send(new InquiryReceived($inquiry));
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect(lr('events'))->with('sent', true);
    }
}
