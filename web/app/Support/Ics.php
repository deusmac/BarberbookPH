<?php

namespace App\Support;

use App\Models\Booking;

/** Builds the .ics calendar file for a booking. */
class Ics
{
    public static function response(Booking $booking)
    {
        $booking->load(['barber', 'style', 'shop']);
        $esc = fn ($s) => str_replace(["\\", ';', ',', "\r\n", "\n"], ['\\\\', '\;', '\,', '\n', '\n'], (string) $s);
        $stamp = fn ($m) => $booking->dateString() !== '' ? str_replace('-', '', $booking->dateString()).'T'.sprintf('%02d%02d00', intdiv($m, 60), $m % 60) : '';
        $lines = [
            'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//BarberBook PH//EN', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH', 'BEGIN:VEVENT',
            'UID:'.$booking->reference.'@barberbook.ph', 'DTSTAMP:'.gmdate('Ymd\THis\Z'),
            'DTSTART:'.$stamp($booking->start_min), 'DTEND:'.$stamp($booking->endMin()),
            'SUMMARY:'.$esc('Haircut at '.$booking->shop->name), 'LOCATION:'.$esc($booking->shop->address ?: $booking->shop->area),
            'DESCRIPTION:'.$esc(($booking->style?->name ?? 'Haircut').' with '.$booking->barber->name.'. Ref '.$booking->reference.'. Pay at the shop.'),
            'END:VEVENT', 'END:VCALENDAR',
        ];

        return response(implode("\r\n", $lines)."\r\n", 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$booking->reference.'.ics"',
        ]);
    }
}
