@php($gift = $invitation['gift'])

@if ($gift['accounts'] !== [] || $gift['address'] !== '')
    <x-invitation.section id="hadiah" eyebrow="Tanda kasih" title="Hadiah" title-id="gift-heading">
        <div class="gu-gift">
            @if ($gift['accounts'] !== [])
                <div class="gu-gift-accounts">
                    @foreach ($gift['accounts'] as $account)
                        <article class="gu-gift-card">
                            @if ($account['bank'] !== '')
                                <p class="gu-gift-bank">{{ $account['bank'] }}</p>
                            @endif
                            @if ($account['account_name'] !== '')
                                <p class="gu-gift-name">{{ $account['account_name'] }}</p>
                            @endif
                            <p class="gu-gift-number">{{ $account['account_number'] }}</p>
                        </article>
                    @endforeach
                </div>
            @endif

            @if ($gift['address'] !== '')
                <div class="gu-gift-address">
                    <h3>Kirim hadiah</h3>
                    <p>{{ $gift['address'] }}</p>
                    @if ($gift['recipient'] !== '')
                        <p class="gu-gift-recipient">Penerima: {{ $gift['recipient'] }}</p>
                    @endif
                </div>
            @endif
        </div>
    </x-invitation.section>
@endif
