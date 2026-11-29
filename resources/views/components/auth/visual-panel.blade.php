@props(['image', 'chipText' => 'SerendibSuite', 'card1Title', 'card1Subtitle', 'card2Title', 'card2Subtitle', 'statementLabel' => 'SerendibSuite', 'statementQuote'])
<div class="auth-art">
    <img src="{{ $image }}" alt="" class="auth-art-image" fetchpriority="high">
    <span class="art-chip">{{ $chipText }}</span>
    <div class="art-card art-card-first"><small>{{ $card1Title }}</small><strong>{{ $card1Subtitle }}</strong></div>
    <div class="art-card art-card-second"><small>{{ $card2Title }}</small><strong>{{ $card2Subtitle }}</strong></div>
    <div class="art-statement"><small>{{ $statementLabel }}</small><p>{{ $statementQuote }}</p></div>
</div>

