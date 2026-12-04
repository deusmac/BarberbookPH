<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Shop;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/** Platform-wide numbers and customer data for the admin account. Read-only. */
class DashboardController extends Controller
{
    private function filtered(Request $r)
    {
        $f = $r->validate([
            'shop' => 'nullable|integer', 'status' => 'nullable|in:'.implode(',', array_keys(Booking::STATUSES)),
            'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d', 'q' => 'nullable|string|max:80',
        ]);
        $q = Booking::query()->with(['shop', 'barber', 'service', 'style', 'user'])
            ->when($f['shop'] ?? null, fn ($x, $v) => $x->where('shop_id', $v))
            ->when($f['status'] ?? null, fn ($x, $v) => $x->where('status', $v))
            ->when($f['from'] ?? null, fn ($x, $v) => $x->whereDate('date', '>=', $v))
            ->when($f['to'] ?? null, fn ($x, $v) => $x->whereDate('date', '<=', $v))
            ->when(trim((string) ($f['q'] ?? '')) !== '', function ($x) use ($f) {
                $t = '%'.str_replace(['%', '_'], ['\%', '\_'], trim($f['q'])).'%';
                $x->where(fn ($w) => $w->where('reference', 'like', $t)->orWhere('guest_name', 'like', $t)->orWhere('guest_mobile', 'like', $t)
                    ->orWhere('guest_email', 'like', $t)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $t)->orWhere('email', 'like', $t)->orWhere('mobile', 'like', $t)));
            });

        return [$q, $f];
    }

    public function index()
    {
        $today = now()->format('Y-m-d');
        $all = Booking::query()->get(['id', 'user_id', 'guest_mobile', 'guest_name', 'date', 'start_min', 'status', 'price', 'is_walkin', 'barber_id', 'style_id', 'created_at']);
        $live = $all->whereNotIn('status', ['cancelled', 'noshow']);

        $days = [];
        for ($i = -13; $i <= 14; $i++) {
            $days[now()->addDays($i)->format('Y-m-d')] = 0;
        }
        foreach ($live as $b) {
            if (isset($days[$b->dateString()])) {
                $days[$b->dateString()]++;
            }
        }
        $hours = array_fill(8, 13, 0);
        foreach ($live as $b) {
            $h = intdiv($b->start_min, 60);
            if (isset($hours[$h])) {
                $hours[$h]++;
            }
        }
        $weekdays = array_fill(1, 7, 0);
        foreach ($live as $b) {
            $weekdays[$b->date->dayOfWeekIso]++;
        }
        $keyOf = fn ($b) => $b->user_id ? 'u'.$b->user_id : ($b->guest_mobile ? 'm'.substr($b->guest_mobile, -10) : null);
        $people = $all->map($keyOf)->filter()->unique();

        $topStyles = $live->whereNotNull('style_id')->groupBy('style_id')->map->count()->sortDesc()->take(5);
        $topBarbers = $live->groupBy('barber_id')->map->count()->sortDesc()->take(5);

        return view('admin.dashboard', [
            'total' => $all->count(),
            'status' => $all->countBy('status'),
            'today' => $live->filter(fn ($b) => $b->dateString() === $today)->count(),
            'week' => $live->filter(fn ($b) => $b->dateString() >= $today && $b->dateString() <= now()->addDays(6)->format('Y-m-d'))->count(),
            'month' => $all->filter(fn ($b) => $b->created_at && $b->created_at->gte(now()->subDays(30)))->count(),
            'people' => $people->count(),
            'guests' => $all->whereNull('user_id')->where('is_walkin', false)->count(),
            'accounts' => $all->whereNotNull('user_id')->count(),
            'revenue' => (float) $all->where('status', 'done')->sum('price'),
            'expected' => (float) $live->whereIn('status', ['pending', 'confirmed'])->filter(fn ($b) => $b->dateString() >= $today)->sum('price'),
            'days' => $days, 'hours' => $hours, 'weekdays' => $weekdays, 'today_key' => $today,
            'topStyles' => $topStyles->mapWithKeys(fn ($n, $id) => [\App\Models\Style::find($id)?->name ?? 'Unknown' => $n]),
            'topBarbers' => $topBarbers->mapWithKeys(fn ($n, $id) => [\App\Models\Barber::find($id)?->name ?? 'Unknown' => $n]),
            'recent' => Booking::with(['shop', 'barber', 'service', 'style', 'user'])->latest('id')->take(8)->get(),
        ]);
    }

    public function bookings(Request $request)
    {
        [$q, $f] = $this->filtered($request);
        $rows = $q->orderByDesc('date')->orderByDesc('start_min')->paginate(25)->withQueryString();

        return view('admin.bookings', ['rows' => $rows, 'f' => $f, 'shops' => Shop::orderBy('name')->get(), 'statuses' => Booking::STATUSES]);
    }

    public function export(Request $request)
    {
        [$q] = $this->filtered($request);
        $rows = $q->orderByDesc('date')->orderByDesc('start_min')->get();
        $safe = function ($v) {
            $v = (string) $v;

            return ($v !== '' && strpbrk($v[0], "=+-@\t\r") !== false) ? "'".$v : $v;
        };

        return response()->streamDownload(function () use ($rows, $safe) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Reference', 'Booked on', 'Date', 'Time', 'Shop', 'Barber', 'Customer', 'Type', 'Mobile', 'Email', 'Service', 'Style', 'Status', 'Minutes', 'Price', 'Preferences']);
            foreach ($rows as $b) {
                $p = $b->prefs ?? [];
                fputcsv($out, array_map($safe, [
                    $b->reference, $b->created_at?->format('Y-m-d H:i'), $b->dateString(), $b->timeLabel(), $b->shop->name, $b->barber->name, $b->customerName(),
                    $b->is_walkin ? 'Walk-in' : ($b->user_id ? 'Account' : 'Guest'), $b->contactMobile(), $b->contactEmail(),
                    $b->service->name, $b->style?->name ?? '', $b->statusLabel(), $b->duration, number_format((float) $b->price, 2, '.', ''),
                    $p ? 'Guard '.($p['guard'] ?? 0).', top '.($p['top'] ?? '').', beard '.($p['beard'] ?? '').', extras '.implode('/', (array) ($p['extras'] ?? [])).', notes '.($p['notes'] ?? '') : '',
                ]));
            }
            fclose($out);
        }, 'barberbook-all-bookings-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function customers(Request $request)
    {
        $needle = mb_strtolower(trim((string) $request->query('q', '')));
        $people = Booking::with('user')->get()->groupBy(function ($b) {
            return $b->user_id ? 'u'.$b->user_id : ($b->guest_mobile ? 'm'.substr($b->guest_mobile, -10) : 'w'.$b->id);
        })->map(function ($g) {
            $latest = $g->sortByDesc(fn ($b) => $b->dateString().sprintf('%04d', $b->start_min))->first();
            $name = $latest->user?->name ?? $latest->guest_name ?? 'Walk-in guest';

            return (object) [
                'name' => $name, 'mobile' => $g->map->contactMobile()->filter()->first(), 'email' => $g->map->contactEmail()->filter()->first(),
                'type' => $g->contains(fn ($b) => $b->user_id) ? 'Account' : ($g->every(fn ($b) => $b->is_walkin) ? 'Walk-in' : 'Guest'),
                'count' => $g->count(), 'done' => $g->where('status', 'done')->count(),
                'lost' => $g->whereIn('status', ['cancelled', 'noshow'])->count(),
                'spent' => (float) $g->where('status', 'done')->sum('price'), 'last' => $latest->dateString(),
            ];
        })->filter(fn ($p) => $needle === '' || str_contains(mb_strtolower($p->name.' '.$p->mobile.' '.$p->email), $needle))
            ->sortByDesc('last')->values();
        $page = max(1, (int) $request->query('page', 1));
        $paged = new LengthAwarePaginator($people->forPage($page, 30)->values(), $people->count(), 30, $page, ['path' => $request->url(), 'query' => $request->query()]);

        return view('admin.customers', ['rows' => $paged, 'q' => $needle]);
    }
}
