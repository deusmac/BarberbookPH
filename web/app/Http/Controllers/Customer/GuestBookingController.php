<?php

namespace App\Http\Controllers\Customer;

use App\Exceptions\SlotTakenException;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Customer\Concerns\BuildsSchedule;
use App\Models\Booking;
use App\Services\BookingService;
use App\Support\Ics;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/** Manage a booking through its private link (no account needed). The random token is the credential. */
class GuestBookingController extends Controller
{
    use BuildsSchedule;

    private function find(string $token): Booking
    {
        abort_unless(strlen($token) === 32, 404);

        return Booking::with(['barber', 'service', 'style', 'shop'])->where('manage_token', $token)->firstOrFail();
    }

    public function show(string $token)
    {
        return view('guest.booking', ['b' => $this->find($token), 'reasons' => BookingsController::REASONS]);
    }

    public function ics(string $token)
    {
        return Ics::response($this->find($token));
    }

    public function cancel(Request $request, string $token, BookingService $svc)
    {
        $b = $this->find($token);
        $v = $request->validate(['reason' => ['required', Rule::in(BookingsController::REASONS)]], ['reason.required' => 'Please choose a reason for cancelling.']);
        try {
            $svc->cancel($b, $v['reason']);
        } catch (InvalidArgumentException $e) {
            return back()->with('toast_error', $e->getMessage());
        }

        return redirect()->route('guest.booking', $token)->with('toast', 'Booking '.$b->reference.' cancelled.');
    }

    public function rescheduleForm(Request $request, string $token)
    {
        $b = $this->find($token);
        if (! $b->isUpcoming()) {
            return redirect()->route('guest.booking', $token)->with('toast_error', 'This booking can no longer be changed.');
        }
        $s = $this->scheduleData($b->shop, $b->barber_id, (int) $b->duration, $b->id, $request->query('date'), $request->query('month'));

        return view('customer.reschedule', $s + [
            'booking' => $b, 'dur' => (int) $b->duration, 'd' => ['date' => null, 'start_min' => null], 'assigned' => null,
            'barberModel' => $b->barber, 'guestToken' => $token,
            'saveRoute' => route('guest.booking.reschedule.save', $token), 'pageRoute' => route('guest.booking.reschedule', $token),
            'slotsBarber' => $b->barber_id,
        ]);
    }

    public function reschedule(Request $request, string $token, BookingService $svc)
    {
        $b = $this->find($token);
        $v = $request->validate(['date' => 'required|date_format:Y-m-d', 'start_min' => 'required|integer|min:0|max:1439']);
        try {
            $svc->reschedule($b, $v['date'], (int) $v['start_min'], $b->barber_id);
        } catch (SlotTakenException $e) {
            return redirect()->route('guest.booking.reschedule', [$token, 'date' => $v['date']])->withErrors(['slot' => $e->getMessage()]);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('guest.booking', $token)->with('toast_error', $e->getMessage());
        }

        return redirect()->route('guest.booking', $token)->with('toast', 'Rescheduled. Your reference '.$b->reference.' stays the same.');
    }

    public function findForm()
    {
        return view('guest.find');
    }

    public function lookup(Request $request)
    {
        $v = $request->validate(['reference' => 'required|string|max:30', 'mobile' => 'required|string|max:30']);
        $mobile = preg_replace('/\D+/', '', $v['mobile']);
        $b = Booking::with('user')->where('reference', strtoupper(trim($v['reference'])))->first();
        $key = 'find:'.strtoupper(trim($v['reference']));
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['reference' => 'Too many tries for this reference. Please wait a few minutes.']);
        }
        RateLimiter::hit($key, 600);
        $ok = $b && ! $b->user_id && $mobile !== '' && $this->tail($b->contactMobile()) === $this->tail($mobile);
        if (! $ok || ! $b->manage_token) {
            return back()->withInput($request->only('reference'))->withErrors(['reference' => 'We could not find a guest booking with that reference and mobile number. If you booked with an account, sign in and open My bookings.']);
        }

        return redirect()->route('guest.booking', $b->manage_token);
    }

    /** Compare the last 10 digits so 0917..., 63917... and +63917... all match. */
    private function tail(?string $m): string
    {
        return substr(preg_replace('/\D+/', '', (string) $m), -10);
    }
}
