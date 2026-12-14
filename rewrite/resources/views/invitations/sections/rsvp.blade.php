@php
    $rsvpSettings = $invitation['settings'];
    $rsvpEnabled = (bool) ($rsvpSettings['rsvp_enabled'] ?? true);
    $wishesEnabled = (bool) ($rsvpSettings['wishes_wall_enabled'] ?? true);
@endphp

@if ($rsvpEnabled || $wishesEnabled)
    <x-invitation.section id="rsvp" eyebrow="Konfirmasi kehadiran" title="RSVP & Ucapan" title-id="rsvp-heading">
        <div class="gu-rsvp">
            @if ($rsvpEnabled && ! $isPreview && $rsvpOpen)
                <form class="gu-rsvp-form" method="POST" action="{{ $rsvpActionUrl }}">
                    @csrf

                    <div class="gu-rsvp-honeypot" aria-hidden="true">
                        <label for="rsvp-website">Website</label>
                        <input id="rsvp-website" name="website" type="text" tabindex="-1" autocomplete="off">
                    </div>

                    @if ($errors->any())
                        <div class="gu-rsvp-alert" role="alert">
                            <p>Periksa kembali data Anda.</p>
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if (session('status'))
                        <p class="gu-rsvp-status" role="status">{{ session('status') }}</p>
                    @endif

                    <div class="gu-rsvp-field">
                        <label for="rsvp-name">Nama</label>
                        <input id="rsvp-name" name="name" type="text" value="{{ old('name', $invitation['guest_name']) }}" maxlength="100" autocomplete="name" required>
                    </div>

                    <div class="gu-rsvp-field">
                        <label for="rsvp-phone">Nomor WhatsApp <span>(opsional)</span></label>
                        <input id="rsvp-phone" name="phone" type="tel" value="{{ old('phone') }}" maxlength="24" inputmode="tel" autocomplete="tel">
                    </div>

                    <fieldset class="gu-rsvp-field">
                        <legend>Kehadiran</legend>
                        <div class="gu-rsvp-choices">
                            <label>
                                <input name="attendance" type="radio" value="hadir" @checked(old('attendance', 'hadir') === 'hadir')>
                                Hadir
                            </label>
                            <label>
                                <input name="attendance" type="radio" value="tidak_hadir" @checked(old('attendance') === 'tidak_hadir')>
                                Tidak hadir
                            </label>
                        </div>
                    </fieldset>

                    <div class="gu-rsvp-field">
                        <label for="rsvp-guest-count">Jumlah tamu <span>(termasuk Anda)</span></label>
                        <input id="rsvp-guest-count" name="guest_count" type="number" value="{{ old('guest_count', 1) }}" min="1" max="{{ $rsvpSettings['rsvp_max_pax'] }}" inputmode="numeric">
                    </div>

                    <div class="gu-rsvp-field">
                        <label for="rsvp-message">Ucapan &amp; doa <span>(opsional)</span></label>
                        <textarea id="rsvp-message" name="message" rows="4" maxlength="500">{{ old('message') }}</textarea>
                    </div>

                    @if ($wishesEnabled)
                        <input type="hidden" name="show_in_wall" value="0">
                        <label class="gu-rsvp-check">
                            <input name="show_in_wall" type="checkbox" value="1" @checked((string) old('show_in_wall', '1') !== '0')>
                            Tampilkan ucapan saya di dinding ucapan
                        </label>
                    @endif

                    <button class="gu-rsvp-submit" type="submit">Kirim konfirmasi</button>
                </form>
            @elseif ($rsvpEnabled && ! $isPreview)
                <p class="gu-rsvp-note">Pendaftaran RSVP telah ditutup.</p>
            @elseif ($rsvpEnabled && $isPreview)
                <p class="gu-rsvp-preview-note">Form RSVP tidak tersedia dalam mode pratinjau.</p>
            @endif

            @if ($wishesEnabled)
                <div class="gu-wishes">
                    <h3 class="gu-wishes-title">{{ $rsvpSettings['wishes_wall_title'] }}</h3>

                    @forelse ($wishes as $wish)
                        <article class="gu-wish">
                            <p class="gu-wish-name">{{ $wish->name }}</p>
                            <p class="gu-wish-message">{{ $wish->message }}</p>
                            <time datetime="{{ $wish->created_at->toDateString() }}">{{ $wish->created_at->locale('id')->translatedFormat('j F Y') }}</time>
                        </article>
                    @empty
                        <p class="gu-wishes-empty">Belum ada ucapan. Jadilah yang pertama.</p>
                    @endforelse
                </div>
            @endif
        </div>
    </x-invitation.section>
@endif
