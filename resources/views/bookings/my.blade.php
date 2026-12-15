                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        @if ($booking->status === 'approved')
                            <a href="{{ $booking->googleCalendarAddUrl() }}" target="_blank" rel="noopener"
                               class="rounded-lg bg-sky-50 border border-sky-200 hover:bg-sky-100 px-3 py-1.5 text-xs font-semibold text-sky-900">
                                + Google Calendar &nearr;
                            </a>
                        @endif
