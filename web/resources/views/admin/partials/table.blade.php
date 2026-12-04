<div class="scroll-x"><table class="t">
    <thead><tr><th>Ref</th><th>When</th><th>Customer</th><th>Contact</th><th>Service</th><th>Barber</th><th>Status</th><th>Price</th></tr></thead>
    <tbody>
    @forelse ($list as $b)
        <tr>
            <td>{{ $b->reference }}<div class="tiny muted">booked {{ $b->created_at?->format('M j, g:i A') }}</div></td>
            <td>{{ \App\Support\Fmt::dateShort($b->date) }}<div class="tiny muted">{{ $b->timeLabel() }}</div></td>
            <td><b>{{ $b->customerName() }}</b><div class="tiny muted">{{ $b->is_walkin ? 'Walk-in' : ($b->user_id ? 'Account' : 'Guest') }}</div></td>
            <td>{{ $b->contactMobile() ?: 'none' }}<div class="tiny muted">{{ $b->contactEmail() ?: 'no email' }}</div></td>
            <td>{{ $b->service->name }}<div class="tiny muted">{{ $b->style?->name ?? 'No style' }}</div></td>
            <td>{{ $b->barber->name }}<div class="tiny muted">{{ $b->shop->name }}</div></td>
            <td><span class="st-pill st-{{ $b->status }}">{{ $b->statusLabel() }}</span></td>
            <td>{{ \App\Support\Fmt::money($b->price) }}</td>
        </tr>
    @empty
        <tr><td colspan="8" class="muted">No bookings yet.</td></tr>
    @endforelse
    </tbody>
</table></div>
